<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\PaymentSession;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentCheckoutService
{
    public function __construct(
        protected BookingService $bookingService,
        protected TransferBookingService $transferBookingService,
    ) {}

    /**
     * Fulfill a paid cart payment session: create all bookings as Paid/Confirmed.
     *
     * @return array{created: array<int, array{type: string, ref: string, title: string}>, name: string, email: string}
     */
    public function fulfillCartSession(PaymentSession $session): array
    {
        if ($session->type !== PaymentSession::TYPE_CART) {
            throw new \InvalidArgumentException('Not a cart payment session.');
        }

        if ($session->isPaid() && ! empty($session->cart_payload['created_bookings'] ?? null)) {
            return [
                'created' => $session->cart_payload['created_bookings'],
                'name' => $session->customer_name ?? '',
                'email' => $session->customer_email ?? '',
            ];
        }

        $payload = $session->cart_payload ?? [];
        $items = $payload['items'] ?? [];
        $meta = $payload['meta'] ?? [];

        return DB::transaction(function () use ($session, $items, $meta, $payload) {
            $created = [];

            foreach ($items as $item) {
                $type = $item['type'] ?? '';
                $data = $item['data'] ?? [];
                $title = $item['title'] ?? 'Booking';

                $data['payment_method'] = 'razor_pay';
                $data['payment_transaction_id'] = $session->razorpay_payment_id;
                $data['payment_session_id'] = $session->id;
                $data['payment_status'] = 'Paid';

                if ($type === 'package') {
                    $data['booking_status'] = 'Confirmed';
                    $booking = $this->bookingService->createBooking($data);
                    $created[] = [
                        'type' => 'package',
                        'ref' => $booking->booking_id,
                        'title' => $title,
                    ];
                } elseif ($type === 'transfer') {
                    $data['status'] = 'confirmed';
                    $booking = $this->transferBookingService->create($data, null, 'confirmed');
                    $created[] = [
                        'type' => 'transfer',
                        'ref' => $booking->booking_ref,
                        'title' => $title,
                    ];
                }
            }

            $this->applyPointsAndCoupon($meta, $created, $session->customer_email);

            $payload['created_bookings'] = $created;
            $session->cart_payload = $payload;
            $session->status = PaymentSession::STATUS_PAID;
            $session->save();

            return [
                'created' => $created,
                'name' => $session->customer_name ?? '',
                'email' => $session->customer_email ?? '',
            ];
        });
    }

    public function startBookingPayment(Booking $booking): ?PaymentSession
    {
        $baseCurrency = CurrencyFormatter::codeForBooking($booking);
        $amount = RazorpayService::amountInInr((float) $booking->total_amount, $baseCurrency);

        if ($amount < 1) {
            return null;
        }

        return PaymentSession::create([
            'type' => PaymentSession::TYPE_BOOKING,
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentSession::STATUS_PENDING,
            'booking_id' => $booking->id,
            'customer_id' => Auth::guard('customer')->id(),
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->email,
            'customer_phone' => $booking->phone,
            'cart_payload' => [
                'title' => $booking->package?->title ?? 'Package booking',
                'ref' => $booking->booking_id,
                'base_currency' => $baseCurrency,
                'base_amount' => (float) $booking->total_amount,
            ],
        ]);
    }

    public function fulfillBookingSession(PaymentSession $session): Booking|TransferBooking
    {
        if ($session->isPaid()) {
            if ($session->type === PaymentSession::TYPE_BOOKING && $session->booking_id) {
                return Booking::findOrFail($session->booking_id);
            }
            if ($session->type === PaymentSession::TYPE_TRANSFER && $session->transfer_booking_id) {
                return TransferBooking::findOrFail($session->transfer_booking_id);
            }
        }

        return DB::transaction(function () use ($session) {
            if ($session->type === PaymentSession::TYPE_BOOKING) {
                $booking = Booking::findOrFail($session->booking_id);
                if (strtolower((string) $booking->payment_status) === 'paid') {
                    $session->status = PaymentSession::STATUS_PAID;
                    $session->save();

                    return $booking;
                }

                $oldStatus = $booking->booking_status;
                $booking->update([
                    'payment_status' => 'Paid',
                    'booking_status' => 'Confirmed',
                    'payment_method' => 'razor_pay',
                    'payment_transaction_id' => $session->razorpay_payment_id,
                    'payment_session_id' => $session->id,
                ]);
                $booking->refresh();

                if ($oldStatus !== 'Confirmed') {
                    $this->sendPackagePaidConfirmation($booking);
                }

                $session->status = PaymentSession::STATUS_PAID;
                $session->save();

                return $booking;
            }

            if ($session->type === PaymentSession::TYPE_TRANSFER) {
                $booking = TransferBooking::findOrFail($session->transfer_booking_id);
                if (strtolower((string) $booking->payment_status) === 'paid') {
                    $session->status = PaymentSession::STATUS_PAID;
                    $session->save();

                    return $booking;
                }

                $oldStatus = $booking->status;
                $booking->update([
                    'payment_status' => 'Paid',
                    'status' => 'confirmed',
                    'payment_method' => 'razor_pay',
                    'payment_transaction_id' => $session->razorpay_payment_id,
                    'payment_session_id' => $session->id,
                ]);
                $booking->refresh()->loadMissing('transferRoute.tradingCountry');

                if ($oldStatus !== 'confirmed') {
                    TransferBookingService::deliverBookingNotifications($booking);
                }

                $session->status = PaymentSession::STATUS_PAID;
                $session->save();

                return $booking;
            }

            throw new \InvalidArgumentException('Unsupported payment session type.');
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<int, array{type: string, ref: string, title: string}>  $created
     */
    private function applyPointsAndCoupon(array $meta, array $created, ?string $email): void
    {
        $loggedInCustomerId = $meta['customer_id'] ?? null;
        $pointsEnabled = (bool) ($meta['points_enabled'] ?? false);
        $redeemedPoints = (int) ($meta['redeemed_points'] ?? 0);
        $totalPointsEarned = (int) ($meta['total_points_earned'] ?? 0);
        $couponId = $meta['coupon_id'] ?? null;
        $couponDiscountTotal = (float) ($meta['coupon_discount_total'] ?? 0);

        if ($couponId && $couponDiscountTotal > 0) {
            $coupon = Coupon::find($couponId);
            if ($coupon) {
                $customer = $loggedInCustomerId ? Customer::find($loggedInCustomerId) : null;
                $refs = collect($created)->pluck('ref')->filter()->implode(', ');
                $coupon->recordUsage($couponDiscountTotal, $customer, $email, $refs ?: null);
            }
        }

        if ($loggedInCustomerId && $pointsEnabled) {
            $customer = Customer::find($loggedInCustomerId);
            if ($customer) {
                $customer->points = max(0, $customer->points - $redeemedPoints + $totalPointsEarned);
                $customer->save();
            }
        }
    }

    private function sendPackagePaidConfirmation(Booking $booking): void
    {
        $package = $booking->package;
        if (! $package) {
            return;
        }

        try {
            $this->bookingService->deliverBookingNotifications(
                $booking,
                $package,
                (int) $booking->persons,
                (float) $booking->total_amount,
                [],
                is_array($booking->activity_meta) ? $booking->activity_meta : [],
            );
        } catch (\Throwable $e) {
            Log::error('Paid booking confirmation notify failed: '.$e->getMessage());
        }
    }
}
