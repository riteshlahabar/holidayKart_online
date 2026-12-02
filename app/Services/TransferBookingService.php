<?php

namespace App\Services;

use App\Mail\TransferBookingMail;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Support\CurrencyFormatter;
use App\Support\QuoteDisplayRounding;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TransferBookingService
{
    /**
     * @return array{subtotal: float, tax_amount: float, tax_breakdown: array<int, array<string, mixed>>, total_price: float}
     */
    public static function quoteFromSubtotal(?TransferRoute $route, float $subtotal, ?string $customerState = null): array
    {
        $taxResult = $route
            ? TaxCalculator::forTransferRoute($route, $subtotal, $customerState)
            : TaxCalculator::calculate(collect(), $subtotal, $customerState);

        return QuoteDisplayRounding::apply([
            'subtotal' => (float) $taxResult['subtotal'],
            'tax_amount' => (float) $taxResult['tax_amount'],
            'tax_breakdown' => $taxResult['breakdown'],
            'total_price' => (float) $taxResult['total'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $airTicket = null, string $defaultStatus = 'pending'): TransferBooking
    {
        $route = null;
        if (! empty($data['transfer_route_id'])) {
            $route = TransferRoute::with('tradingCountry')->find($data['transfer_route_id']);
        }

        if (empty($data['pickup_spot_id']) && empty(trim((string) ($data['pickup_custom'] ?? '')))) {
            if ($route?->pickup_spot_id) {
                $data['pickup_spot_id'] = $route->pickup_spot_id;
            }
        }
        if (empty($data['dropoff_spot_id']) && empty(trim((string) ($data['dropoff_custom'] ?? '')))) {
            if ($route?->dropoff_spot_id) {
                $data['dropoff_spot_id'] = $route->dropoff_spot_id;
            }
        }

        if (! empty($data['vehicle_id'])) {
            $vehicle = TransferVehicle::find($data['vehicle_id']);
            if ($vehicle && empty($data['vehicle_selection'])) {
                $type = $vehicle->vehicle_type ?? 'other';
                $data['vehicle_selection'] = [$type => 1];
            }
        }

        if ($route) {
            if (empty($data['quoted_price']) && ! isset($data['subtotal_amount'])) {
                $data['quoted_price'] = $route->price;
            }
            $data['base_price'] = $route->base_price;
            $data['admin_commission'] = $route->admin_commission;
            $data['discount'] = $route->discount;
            $data['source_currency_code'] = $route->currencyCode();
            $data['source_currency_symbol'] = $route->currencySymbol();
        } else {
            $data['source_currency_code'] = $data['source_currency_code'] ?? 'THB';
            $data['source_currency_symbol'] = $data['source_currency_symbol'] ?? '฿';
        }

        if (! array_key_exists('subtotal_amount', $data) || $data['subtotal_amount'] === null) {
            $subtotal = (float) ($data['quoted_price'] ?? 0);
            $quote = self::quoteFromSubtotal($route, $subtotal, $data['billing_state'] ?? null);
            $data['subtotal_amount'] = $quote['subtotal'];
            $data['tax_amount'] = $quote['tax_amount'];
            $data['tax_breakdown'] = $quote['tax_breakdown'];
            $data['quoted_price'] = $quote['total_price'];
        }

        $pointsValue = (float) Setting::get('points_value', 1.0);
        $pointsRedeemed = intval($data['points_redeemed'] ?? 0);
        $discount = $pointsRedeemed * $pointsValue;
        $couponDiscount = floatval($data['coupon_discount'] ?? 0);
        if (isset($data['quoted_price'])) {
            $data['quoted_price'] = max(0.00, (float) $data['quoted_price'] - $discount - $couponDiscount);
        }

        if ($airTicket) {
            $data['air_ticket'] = self::storeAirTicket($airTicket);
        }

        $data['booking_ref'] = $data['booking_ref'] ?? ('TRF-'.strtoupper(Str::random(8)));
        $data['status'] = $data['status'] ?? $defaultStatus;
        $data['payment_status'] = $data['payment_status'] ?? 'Pending';
        if (! empty($data['display_currency_code'])) {
            $data['display_currency_code'] = strtoupper((string) $data['display_currency_code']);
        }

        $booking = TransferBooking::create($data);

        $booking->loadMissing('transferRoute.tradingCountry');
        $routeName = $route ? $route->title : ($booking->transferRoute?->title ?? 'Custom Route');

        try {
            self::deliverBookingNotifications($booking->fresh(['transferRoute.tradingCountry']), $routeName);
        } catch (\Throwable $e) {
            Log::error('Transfer booking notification error: '.$e->getMessage());
        }

        return $booking;
    }

    /**
     * @return array{text_sent: bool, pdf_sent: bool, phone: string, error?: string}
     */
    public static function deliverBookingNotifications(TransferBooking $booking, ?string $routeName = null, bool $sendEmail = true): array
    {
        $routeName = $routeName ?: ($booking->transferRoute?->title ?? 'Custom Route');
        $phone = trim((string) ($booking->customer_whatsapp ?: $booking->customer_phone));

        if ($phone === '') {
            Log::warning("Transfer booking {$booking->booking_ref}: WhatsApp skipped — no phone number on booking.");

            return ['text_sent' => false, 'pdf_sent' => false, 'phone' => '', 'error' => 'No phone number on booking.'];
        }

        $result = ['text_sent' => false, 'pdf_sent' => false, 'phone' => $phone];

        try {
            $siteName = Setting::get('site_name', 'HolidayKart');
            $amount = CurrencyFormatter::formatForTransferBooking($booking, (float) $booking->quoted_price);
            $date = Carbon::parse($booking->travel_date)->format('d M Y');
            $pax = $booking->passengersLabel();

            $msg = "Hello {$booking->customer_name},\n\n";
            $msg .= "Thank you for booking with {$siteName}! 🚗\n\n";
            $msg .= "Your Airport/Hotel Transfer is successfully booked.\n";
            $msg .= "• Booking Reference: *{$booking->booking_ref}*\n";
            $msg .= "• Route: *{$routeName}*\n";
            $msg .= "• Date: {$date} at {$booking->pickup_time}\n";
            $msg .= "• Passengers: {$pax}\n";
            $msg .= "• Amount: {$amount}\n";
            $msg .= "• Status: {$booking->status}\n";
            if (strtolower((string) ($booking->payment_status ?? '')) === 'paid') {
                $msg .= "• Payment: Paid\n\n";
                $msg .= 'Your payment was received successfully. We will assign your driver and update you soon. Thank you!';
            } else {
                $msg .= "\nWe will assign your driver and update you soon. Thank you!";
            }

            $textResult = WhatsappService::sendTextDetailed($phone, $msg);
            $result['text_sent'] = $textResult['success'];
            $result['phone'] = $textResult['phone'] ?: $phone;

            if ($textResult['success']) {
                $pdfUrl = url(route('transfer.pdf', ['booking_ref' => $booking->booking_ref], false));
                $fileName = "transfer_{$booking->booking_ref}.pdf";
                $caption = "Transfer Confirmation Ticket - #{$booking->booking_ref}";
                $pdfResult = WhatsappService::sendPdfDetailed($phone, $pdfUrl, $fileName, $caption);
                $result['pdf_sent'] = $pdfResult['success'];
                if (! $pdfResult['success']) {
                    $result['error'] = $pdfResult['error'] ?? 'Text sent but PDF failed.';
                    Log::warning("Transfer booking {$booking->booking_ref}: WhatsApp text sent but PDF failed for {$pdfUrl}");
                }
            } else {
                $result['error'] = $textResult['error'] ?? 'Failed to send WhatsApp message.';
                Log::warning("Transfer booking {$booking->booking_ref}: WhatsApp text failed for phone {$phone}");
            }

            if ($sendEmail) {
                try {
                    Mail::to($booking->customer_email)->send(new TransferBookingMail($booking));
                } catch (\Exception $mailEx) {
                    Log::error('Failed to send transfer booking email: '.$mailEx->getMessage());
                }
            }
        } catch (\Exception $e) {
            $result['error'] = $e->getMessage();
            Log::error('Failed to send transfer booking whatsapp: '.$e->getMessage());
        }

        return $result;
    }

    public static function storeAirTicket(UploadedFile $file): string
    {
        return self::storeCustomerDocument($file, 'transfer-tickets');
    }

    public static function storeCustomerDocument(UploadedFile $file, string $folder = 'customer-documents'): string
    {
        $folderPath = 'uploads/'.trim($folder, '/');
        $destinationPath = public_path($folderPath);

        if (! is_dir($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $filename = time().'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
        $file->move($destinationPath, $filename);

        return $folderPath.'/'.$filename;
    }

    public static function resolveStoredDocumentPath(?string $storedPath): ?string
    {
        return self::resolveAirTicketPath($storedPath);
    }

    public static function resolveAirTicketPath(?string $storedPath): ?string
    {
        if (! $storedPath) {
            return null;
        }

        $storedPath = ltrim($storedPath, '/');

        $candidates = [
            public_path($storedPath),
        ];

        if (str_starts_with($storedPath, 'storage/')) {
            $relative = substr($storedPath, strlen('storage/'));
            $candidates[] = storage_path('app/public/'.$relative);
            $candidates[] = public_path('storage/'.$relative);
        } else {
            $candidates[] = storage_path('app/public/'.$storedPath);
            $candidates[] = public_path('storage/'.$storedPath);
        }

        foreach ($candidates as $fullPath) {
            if ($fullPath && is_file($fullPath)) {
                return $fullPath;
            }
        }

        return null;
    }
}
