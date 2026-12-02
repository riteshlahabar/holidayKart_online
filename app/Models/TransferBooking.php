<?php

namespace App\Models;

use App\Services\TransferBookingService;
use Illuminate\Database\Eloquent\Model;

class TransferBooking extends Model
{
    protected $fillable = [
        'customer_id',
        'booking_ref', 'transfer_route_id', 'quoted_price',
        'subtotal_amount', 'tax_amount', 'tax_breakdown',
        'display_currency_code', 'source_currency_code', 'source_currency_symbol',
        'pickup_spot_id', 'dropoff_spot_id', 'pickup_custom', 'dropoff_custom',
        'travel_date', 'pickup_time', 'flight_number', 'passengers', 'vehicle_id', 'vehicle_selection',
        'air_ticket', 'hotel_booking', 'passport_front', 'passport_back', 'pan_card_registration',
        'customer_name', 'customer_email', 'customer_phone', 'billing_state', 'customer_whatsapp', 'notes', 'status',
        'payment_status', 'payment_method', 'payment_transaction_id', 'payment_session_id',
        'points_earned', 'points_redeemed', 'vendor_id', 'driver_name', 'driver_phone', 'vehicle_number', 'vehicle_details', 'pickup_address', 'driver_details_sent',
        'base_price', 'admin_commission', 'discount',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function getVehicleTypesAttribute(): array
    {
        if (! empty($this->vehicle_selection)) {
            return array_keys(array_filter($this->vehicle_selection, fn ($qty) => $qty > 0));
        }
        if ($this->vehicle) {
            return [$this->vehicle->vehicle_type];
        }

        return [];
    }

    public function eligibleVendors()
    {
        $types = $this->vehicle_types;
        $query = Vendor::where('is_active', true)
            ->whereIn('vendor_type', ['transfer', 'both']);

        if (empty($types)) {
            return $query->get();
        }

        return $query->whereHas('vehicles', function ($q) use ($types) {
            $q->whereIn('vehicle_type', $types)->where('is_active', true);
        })->get();
    }

    protected $casts = [
        'travel_date' => 'date',
        'vehicle_selection' => 'array',
        'quoted_price' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'tax_breakdown' => 'array',
        'points_earned' => 'integer',
        'points_redeemed' => 'integer',
        'base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
    ];

    public function pickupSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'pickup_spot_id');
    }

    public function dropoffSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'dropoff_spot_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(TransferVehicle::class, 'vehicle_id');
    }

    public function transferRoute()
    {
        return $this->belongsTo(TransferRoute::class, 'transfer_route_id');
    }

    public function currencyCode(): string
    {
        if ($this->source_currency_code) {
            return strtoupper($this->source_currency_code);
        }

        $this->loadMissing('transferRoute.tradingCountry');

        return $this->transferRoute?->currencyCode() ?? 'THB';
    }

    public function currencySymbol(): string
    {
        if ($this->source_currency_symbol) {
            return $this->source_currency_symbol;
        }

        $this->loadMissing('transferRoute.tradingCountry');

        return $this->transferRoute?->currencySymbol() ?? '฿';
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function pickupLabel(): string
    {
        return $this->pickupSpot?->name ?? $this->pickup_custom ?? '—';
    }

    public function dropoffLabel(): string
    {
        return $this->dropoffSpot?->name ?? $this->dropoff_custom ?? '—';
    }

    public function vehiclesSelectionLabel(): string
    {
        if (empty($this->vehicle_selection)) {
            return $this->vehicle?->name ?? '—';
        }

        return TransferVehicle::mixSummaryLabel($this->vehicle_selection);
    }

    public static function passengerBreakdownNote(int $adults, int $children, int $infants): string
    {
        return sprintf('Adults: %d, Children: %d, Infants: %d', $adults, $children, $infants);
    }

    public static function formatPassengerBreakdown(int $adults, int $children, int $infants): string
    {
        $parts = [];

        if ($adults > 0) {
            $parts[] = $adults.' Adult'.($adults === 1 ? '' : 's');
        }
        if ($children > 0) {
            $parts[] = $children.' Child'.($children === 1 ? '' : 'ren');
        }
        if ($infants > 0) {
            $parts[] = $infants.' Infant'.($infants === 1 ? '' : 's');
        }

        return $parts ? implode(', ', $parts) : '0 Passengers';
    }

    public function passengersLabel(): string
    {
        $breakdown = $this->passengerBreakdownFromNotes();
        if ($breakdown) {
            return self::formatPassengerBreakdown(
                $breakdown['adults'],
                $breakdown['children'],
                $breakdown['infants']
            );
        }

        $count = max(0, (int) $this->passengers);

        return $count === 1 ? '1 Adult' : ($count.' Passengers');
    }

    /**
     * @return array{adults: int, children: int, infants: int}|null
     */
    public function passengerBreakdownFromNotes(): ?array
    {
        $notes = (string) ($this->notes ?? '');

        if (! preg_match('/Adults:\s*(\d+)/i', $notes, $adultsMatch)) {
            return null;
        }

        $children = 0;
        $infants = 0;

        if (preg_match('/Children:\s*(\d+)/i', $notes, $childrenMatch)) {
            $children = (int) $childrenMatch[1];
        }
        if (preg_match('/Infants:\s*(\d+)/i', $notes, $infantsMatch)) {
            $infants = (int) $infantsMatch[1];
        }

        return [
            'adults' => (int) $adultsMatch[1],
            'children' => $children,
            'infants' => $infants,
        ];
    }

    public function airTicketUrl(): ?string
    {
        if (! $this->air_ticket) {
            return null;
        }

        if (str_starts_with($this->air_ticket, 'http://') || str_starts_with($this->air_ticket, 'https://')) {
            return $this->air_ticket;
        }

        $publicPath = public_path(ltrim($this->air_ticket, '/'));
        if (is_file($publicPath)) {
            return asset($this->air_ticket);
        }

        if (TransferBookingService::resolveAirTicketPath($this->air_ticket)) {
            return route('admin.transfer-bookings.air-ticket', $this);
        }

        return asset($this->air_ticket);
    }

    public function airTicketIsImage(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $this->air_ticket);
    }

    public function airTicketIsPdf(): bool
    {
        return (bool) preg_match('/\.pdf$/i', (string) $this->air_ticket);
    }

    public function documentUrl(?string $storedPath): ?string
    {
        if (! $storedPath) {
            return null;
        }

        if (str_starts_with($storedPath, 'http://') || str_starts_with($storedPath, 'https://')) {
            return $storedPath;
        }

        $publicPath = public_path(ltrim($storedPath, '/'));
        if (is_file($publicPath)) {
            return asset($storedPath);
        }

        if (TransferBookingService::resolveStoredDocumentPath($storedPath)) {
            return asset($storedPath);
        }

        return asset($storedPath);
    }

    public function documentIsImage(?string $storedPath): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $storedPath);
    }

    public function documentIsPdf(?string $storedPath): bool
    {
        return (bool) preg_match('/\.pdf$/i', (string) $storedPath);
    }

    public function hotelBookingUrl(): ?string
    {
        if (! $this->hotel_booking) {
            return null;
        }

        if (str_starts_with($this->hotel_booking, 'http://') || str_starts_with($this->hotel_booking, 'https://')) {
            return $this->hotel_booking;
        }

        $publicPath = public_path(ltrim($this->hotel_booking, '/'));
        if (is_file($publicPath)) {
            return asset($this->hotel_booking);
        }

        if (TransferBookingService::resolveStoredDocumentPath($this->hotel_booking)) {
            return route('admin.transfer-bookings.hotel-booking', $this);
        }

        return asset('storage/'.$this->hotel_booking);
    }

    public function hotelBookingIsImage(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $this->hotel_booking);
    }

    public function hotelBookingIsPdf(): bool
    {
        return (bool) preg_match('/\.pdf$/i', (string) $this->hotel_booking);
    }
}
