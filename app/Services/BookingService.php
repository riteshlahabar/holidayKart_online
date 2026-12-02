<?php

namespace App\Services;

use App\Mail\BookingMail;
use App\Models\Setting;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use App\Repositories\Contracts\BookingRepositoryInterface;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Support\CurrencyFormatter;
use App\Support\ExchangeRateService;
use App\Support\PriceMarkup;
use App\Support\QuoteDisplayRounding;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingService
{
    protected $bookingRepo;

    protected $packageRepo;

    public function __construct(
        BookingRepositoryInterface $bookingRepo,
        PackageRepositoryInterface $packageRepo
    ) {
        $this->bookingRepo = $bookingRepo;
        $this->packageRepo = $packageRepo;
    }

    public function createBooking(array $data)
    {
        $package = $this->packageRepo->find($data['package_id']);
        if ($package) {
            $package->loadMissing(['tradingCountry', 'taxes']);
        }

        if (! empty($data['is_custom'])) {
            $totalAmount = (float) ($data['custom_price'] ?? 0);
            $couponDiscount = floatval($data['coupon_discount'] ?? 0);
            $pointsValue = (float) Setting::get('points_value', 1.0);
            $pointsRedeemed = intval($data['points_redeemed'] ?? 0);
            $discount = $pointsRedeemed * $pointsValue;
            $totalAmount = max(0.00, $totalAmount - $discount - $couponDiscount);

            $customMeta = is_array($data['activity_meta'] ?? null) ? $data['activity_meta'] : [];
            $customMeta = $this->withPassengerMeta($customMeta, $data);

            $bookingData = array_merge($data, [
                'subtotal_amount' => (float) ($data['custom_price'] ?? 0),
                'tax_amount' => 0.00,
                'tax_breakdown' => [],
                'total_amount' => $totalAmount,
                'booking_status' => $data['booking_status'] ?? 'Pending',
                'payment_status' => $data['payment_status'] ?? 'Pending',
                'base_price' => (float) ($data['custom_price'] ?? 0),
                'admin_commission' => 0.00,
                'discount' => $discount + $couponDiscount,
                'activity_meta' => $customMeta,
            ]);

            $booking = $this->bookingRepo->create($bookingData);
            try {
                $this->deliverBookingNotifications(
                    $booking,
                    $package ?: new TravelPackage,
                    (int) $data['persons'],
                    $totalAmount,
                    $data,
                    $bookingData['activity_meta']
                );
            } catch (\Throwable $e) {
                Log::error('Package booking notification error: '.$e->getMessage());
            }

            return $booking;
        }

        $this->validateWeekdayOff($package, $data);
        $this->validateActivityVehicle($package, $data);

        $persons = intval($data['persons']);
        $quote = $this->quotePackage($package, $data);
        $unitPrice = (float) ($quote['unit_price'] ?? 0);
        $activityMeta = $this->resolveActivityMeta($package, $data, $unitPrice);

        $marked = [
            'unit_price' => $unitPrice,
            'vehicle_surcharge' => (float) ($quote['vehicle_surcharge'] ?? 0),
            'subtotal' => (float) ($quote['subtotal'] ?? 0),
            'tax_amount' => (float) ($quote['tax_amount'] ?? 0),
            'tax_breakdown' => $quote['tax_breakdown'] ?? [],
            'total_price' => (float) ($quote['total_price'] ?? 0),
        ];

        $pointsValue = (float) Setting::get('points_value', 1.0);
        $pointsRedeemed = intval($data['points_redeemed'] ?? 0);
        $discount = $pointsRedeemed * $pointsValue;
        $couponDiscount = floatval($data['coupon_discount'] ?? 0);
        $totalAmount = max(0.00, $marked['total_price'] - $discount - $couponDiscount);

        $fromCode = $package->currencyCode();
        $displayCode = ! empty($data['display_currency_code'])
            ? strtoupper((string) $data['display_currency_code'])
            : $fromCode;

        $exchangeRate = ExchangeRateService::convert(1.0, $fromCode, $displayCode);

        $activityMeta = $activityMeta ?? [];
        $activityMeta['exchange_rate'] = $exchangeRate;
        if (! isset($activityMeta['unit_price'])) {
            $activityMeta['unit_price'] = $unitPrice;
        }
        $activityMeta = $this->withPassengerMeta($activityMeta, $data);
        if (! empty($data['activity_vehicle_qty'])) {
            $activityMeta['activity_vehicle_qty'] = (int) $data['activity_vehicle_qty'];
        }
        $vehicleSelection = $this->normalizeActivityVehicleSelection($data);
        if (! empty($vehicleSelection)) {
            $activityMeta['vehicle_selection'] = $vehicleSelection;
            $activityMeta['vehicle_mix_label'] = TransferVehicle::activityMixSummaryLabel($vehicleSelection);
        }

        $bookingData = array_merge($data, [
            'subtotal_amount' => $marked['subtotal'],
            'tax_amount' => $marked['tax_amount'],
            'tax_breakdown' => $marked['tax_breakdown'],
            'total_amount' => $totalAmount,
            'display_currency_code' => ! empty($data['display_currency_code'])
                ? strtoupper((string) $data['display_currency_code'])
                : null,
            'booking_status' => $data['booking_status'] ?? 'Pending',
            'payment_status' => $data['payment_status'] ?? 'Pending',
            'base_price' => $package->base_price,
            'admin_commission' => $package->admin_commission,
            'discount' => $package->discount,
            'activity_meta' => $activityMeta,
        ]);

        $booking = $this->bookingRepo->create($bookingData);

        try {
            $this->deliverBookingNotifications(
                $booking,
                $package,
                $persons,
                $totalAmount,
                $data,
                $activityMeta,
            );
        } catch (\Throwable $e) {
            Log::error('Package booking notification error: '.$e->getMessage());
        }

        return $booking;
    }

    public function deliverBookingNotifications($booking, $package, int $persons, float $totalAmount, array $data, ?array $activityMeta): void
    {
        $phone = trim((string) ($booking->phone ?? ''));
        if ($phone === '') {
            Log::warning("Booking #{$booking->booking_id}: WhatsApp skipped — no phone number on booking.");

            return;
        }

        try {
            $siteName = Setting::get('site_name', 'HolidayKart');
            $packageName = $package->title ?? 'Package';
            $isActivity = $package->isActivity();
            $paxInfo = $persons.' '.($persons === 1 ? 'Person' : 'People');
            $baseCode = CurrencyFormatter::codeForPackage($package);
            $displayCode = $booking->display_currency_code ?: ($data['display_currency_code'] ?? null);
            $amount = ExchangeRateService::formatForDisplay($totalAmount, $baseCode, $displayCode);
            $date = $booking->travel_date ? $booking->travel_date->format('d M Y') : ($data['travel_date'] ?? '');

            $msg = "Hello {$booking->customer_name},\n\n";
            $msg .= 'Thank you for booking with '.$siteName.'! '.($isActivity ? "🎯\n\n" : "✈️\n\n");
            $msg .= 'Your '.($isActivity ? 'activity' : 'package')." booking for *{$packageName}* is successfully initiated.\n";
            $msg .= "• Booking ID: #{$booking->booking_id}\n";

            if ($isActivity && $activityMeta) {
                if (($activityMeta['booking_type'] ?? 'full') === 'ticket_only') {
                    $msg .= "• Booking Type: Entry Ticket Only\n";
                } else {
                    $mode = strtoupper((string) ($activityMeta['selected_service_mode'] ?? 'sic'));
                    $msg .= '• Service: '.($mode === 'PVT' ? 'PVT Private' : 'SIC Shared')."\n";
                    if (! empty($activityMeta['route_title'])) {
                        $msg .= "• Route: *{$activityMeta['route_title']}*\n";
                    }
                    if (! empty($activityMeta['route_from']) || ! empty($activityMeta['route_to'])) {
                        $path = trim(($activityMeta['route_from'] ?? '').' → '.($activityMeta['route_to'] ?? ''));
                        if ($path !== '→') {
                            $msg .= "• Pickup/Drop: {$path}\n";
                        }
                    }
                    if (! empty($activityMeta['selected_spots'])) {
                        $msg .= '• Add-ons: '.implode(', ', $activityMeta['selected_spots'])."\n";
                    }
                    if (! empty($activityMeta['vehicle_name'])) {
                        $msg .= "• Vehicle: *{$activityMeta['vehicle_name']}* ({$activityMeta['vehicle_type']})\n";
                    }
                }
            }

            $pickupTime = $this->extractPickupTimeFromNotes($booking->notes ?? '');
            if ($pickupTime !== '') {
                $msg .= "• Start Time: {$pickupTime}\n";
            }

            if (! empty($booking->flight_number)) {
                $msg .= "• Flight: {$booking->flight_number}\n";
            }
            if (! empty($booking->hotel_name)) {
                $msg .= "• Hotel: {$booking->hotel_name}\n";
            }

            $msg .= "• Travel Date: {$date}\n";
            $msg .= "• Guests: {$paxInfo}\n";
            $msg .= "• Total Amount: {$amount}\n";
            $isPaidConfirmed = strtolower((string) ($booking->payment_status ?? '')) === 'paid'
                && strtolower((string) ($booking->booking_status ?? '')) === 'confirmed';
            if ($isPaidConfirmed) {
                $msg .= "• Payment Status: Paid\n";
                $msg .= "• Booking Status: Confirmed\n\n";
                $msg .= 'Your payment was received successfully. Have a great day!';
            } else {
                $msg .= "• Booking Status: Pending Confirmation\n\n";
                $msg .= 'Our team will contact you shortly to confirm details. Have a great day!';
            }

            $textSent = WhatsappService::sendText($phone, $msg);

            if ($textSent) {
                $pdfUrl = url(route('booking.pdf', ['booking_id' => $booking->booking_id], false));
                $fileName = "booking_{$booking->booking_id}.pdf";
                $caption = ($isActivity ? 'Activity' : 'Package').' Confirmation Ticket - #'.$booking->booking_id;
                WhatsappService::sendPdf($phone, $pdfUrl, $fileName, $caption);
            }

            try {
                Mail::to($booking->email)->send(new BookingMail($booking));
            } catch (\Exception $mailEx) {
                Log::error('Failed to send package booking email: '.$mailEx->getMessage());
            }
        } catch (\Exception $e) {
            Log::error('Failed to send package booking whatsapp: '.$e->getMessage());
        }
    }

    private function extractPickupTimeFromNotes(string $notes): string
    {
        if (preg_match('/Pickup\/Start time:\s*(.+)/i', $notes, $matches)) {
            return trim(explode("\n", $matches[1])[0]);
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withPassengerMeta(array $meta, array $data): array
    {
        $persons = max(1, (int) ($data['persons'] ?? 1));
        $adults = (int) ($data['adults'] ?? 0);
        $children = (int) ($data['children'] ?? 0);
        $infants = (int) ($data['infants'] ?? 0);

        if ($adults + $children + $infants < 1) {
            $adults = $persons;
        }

        $meta['adults'] = $adults;
        $meta['children'] = $children;
        $meta['infants'] = $infants;

        return $meta;
    }

    public function quotePackage(TravelPackage $package, array $data): array
    {
        $package->loadMissing(['tradingCountry', 'taxes']);
        $persons = (int) ($data['persons'] ?? 1);
        $infants = (int) ($data['infants'] ?? 0);
        $adults = (int) ($data['adults'] ?? $persons);
        $children = (int) ($data['children'] ?? 0);

        // Infants are not charged for activities — bill only adults + children.
        $billingPersons = $persons;
        if ($package->isActivity() && $infants > 0) {
            $billingPersons = max(1, $persons - $infants);
        }

        $usesPersonPricing = $package->calculateUnitPriceForPersons($persons, $adults, $children, $infants) !== null;
        $serviceMode = $this->isTicketOnlyBooking($data) ? 'sic' : $this->resolveServiceMode($package, $data);
        $selectedRoute = $this->resolveSelectedActivityRoute($package, $data, $serviceMode);
        $usesAgePricing = $package->isActivity()
            && ! $this->isTicketOnlyBooking($data)
            && ! $usesPersonPricing
            && $package->hasActivityAgePricing($selectedRoute, $serviceMode);

        if ($usesAgePricing) {
            $adultRate = PriceMarkup::apply($package->activityAdultSalePrice($selectedRoute, $serviceMode));
            $childRate = PriceMarkup::apply($package->activityChildSalePrice($selectedRoute, $serviceMode));
            $billingAdults = max(0, $adults);
            $billingChildren = max(0, $children);
            $spotAddonsTotal = $this->resolveActivitySpotAddonsTotal(
                $selectedRoute,
                $data,
                $billingAdults,
                $billingChildren,
                $billingPersons
            );
            // Person/route rates only — vehicle stays in vehicle_surcharge so cart UI
            // can show route + car separately without double-counting.
            $personSubtotal = ($billingAdults * $adultRate)
                + ($billingChildren * $childRate)
                + $spotAddonsTotal;
            // Vehicle prices from routeActivityVehiclePrice() already include customer markup.
            $vehicleSurcharge = round($this->resolveActivityVehicleSurcharge($package, $data), 2);
            $subtotal = $personSubtotal + $vehicleSurcharge;
            $unitPrice = $billingPersons > 0 ? round($personSubtotal / $billingPersons, 2) : $adultRate;
        } else {
            $routeUnit = $this->resolveRouteUnitPrice($package, $data);
            $unitPrice = $usesPersonPricing ? round($routeUnit, 2) : PriceMarkup::apply($routeUnit);
            $billingAdults = max(0, $adults);
            $billingChildren = max(0, $children);
            if ($billingAdults === 0 && $billingChildren === 0) {
                $billingAdults = max(1, $billingPersons);
            }
            $spotAddonsTotal = $this->resolveActivitySpotAddonsTotal(
                $selectedRoute,
                $data,
                $billingAdults,
                $billingChildren,
                $billingPersons
            );
            // Vehicle prices from routeActivityVehiclePrice() already include customer markup.
            $vehicleSurcharge = round($this->resolveActivityVehicleSurcharge($package, $data), 2);
            $personSubtotal = ($unitPrice * $billingPersons) + $spotAddonsTotal;
            $subtotal = $personSubtotal + $vehicleSurcharge;
            if ($billingPersons > 0 && $spotAddonsTotal > 0) {
                $unitPrice = round($personSubtotal / $billingPersons, 2);
            }
        }

        $applyTax = ! $this->isTicketOnlyBooking($data) || (bool) $package->ticket_apply_tax;
        $taxResult = TaxCalculator::forPackage(
            $package,
            $subtotal,
            $applyTax,
            $data['billing_state'] ?? null
        );

        $quote = QuoteDisplayRounding::apply(PriceMarkup::applyQuote([
            'unit_price' => $unitPrice,
            'vehicle_surcharge' => $vehicleSurcharge,
            'subtotal' => $taxResult['subtotal'],
            'tax_amount' => $taxResult['tax_amount'],
            'tax_breakdown' => $taxResult['breakdown'],
            'total_price' => $taxResult['total'],
        ]));

        if ($usesAgePricing) {
            $quote['uses_age_pricing'] = true;
            $quote['adult_unit_price'] = round($adultRate, 2);
            $quote['child_unit_price'] = round($childRate, 2);
        }

        return $quote;
    }

    private function isTicketOnlyBooking(array $data): bool
    {
        return ($data['activity_booking_type'] ?? 'full') === 'ticket_only';
    }

    private function resolveUnitPrice($package, array $data): float
    {
        return $this->resolveRouteUnitPrice($package, $data);
    }

    /**
     * Route / package unit price only (excludes optional spot add-ons).
     */
    private function resolveRouteUnitPrice($package, array $data): float
    {
        if ($this->isTicketOnlyBooking($data)) {
            if (! $package->offersTicketOnlyBooking()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'activity_booking_type' => 'Ticket-only booking is not available for this activity.',
                ]);
            }

            return $package->ticketDisplayPrice();
        }

        $persons = (int) ($data['persons'] ?? 1);
        $adults = (int) ($data['adults'] ?? $persons);
        $children = (int) ($data['children'] ?? 0);
        $infants = (int) ($data['infants'] ?? 0);
        $customUnitPrice = $package->calculateUnitPriceForPersons($persons, $adults, $children, $infants);
        if ($customUnitPrice !== null) {
            return $customUnitPrice;
        }

        $serviceMode = $this->resolveServiceMode($package, $data);

        if (! $package->hasActivityRoutes($serviceMode)) {
            if ($serviceMode === 'pvt' && $package->offersPvt()) {
                return $package->pvtDisplayPrice();
            }

            return $package->sicDisplayPrice();
        }

        $routes = $package->activityRoutes($serviceMode);
        $routeIndex = intval($data['activity_route_index'] ?? 0);
        $route = $routes[$routeIndex] ?? null;

        if (! $route) {
            return (float) $package->displayPrice($serviceMode);
        }

        return $package->routeSalePrice($route, $serviceMode);
    }

    private function resolveSelectedActivityRoute($package, array $data, string $serviceMode): ?array
    {
        if (! $package->isActivity() || ! $package->hasActivityRoutes($serviceMode)) {
            return null;
        }

        $routes = $package->activityRoutes($serviceMode);
        $routeIndex = intval($data['activity_route_index'] ?? 0);

        return $routes[$routeIndex] ?? null;
    }

    /**
     * Per-person adult/child rates for selected spot add-ons.
     *
     * @return array{adult: float, child: float}
     */
    private function resolveSelectedSpotRates(?array $route, array $data): array
    {
        if (! $route) {
            return ['adult' => 0.0, 'child' => 0.0];
        }

        $selectedSpots = $data['activity_spots'] ?? [];
        if (is_string($selectedSpots)) {
            $selectedSpots = json_decode($selectedSpots, true) ?: [];
        }

        $adult = 0.0;
        $child = 0.0;
        foreach ($selectedSpots as $spotName) {
            foreach ($route['spots'] ?? [] as $spot) {
                if (($spot['name'] ?? '') !== $spotName) {
                    continue;
                }
                $adultPrice = (float) ($spot['price'] ?? 0);
                $childPrice = array_key_exists('child_price', $spot) && $spot['child_price'] !== null && $spot['child_price'] !== ''
                    ? (float) $spot['child_price']
                    : $adultPrice;
                $adult += $adultPrice;
                $child += $childPrice;
                break;
            }
        }

        return ['adult' => $adult, 'child' => $child];
    }

    private function resolveActivitySpotAddonsTotal(
        ?array $route,
        array $data,
        int $adults,
        int $children,
        int $billingPersons
    ): float {
        $rates = $this->resolveSelectedSpotRates($route, $data);
        if ($adults <= 0 && $children <= 0) {
            return $rates['adult'] * max(1, $billingPersons);
        }

        return ($adults * $rates['adult']) + ($children * $rates['child']);
    }

    private function resolveServiceMode($package, array $data): string
    {
        if ($this->isTicketOnlyBooking($data)) {
            return 'sic';
        }

        $requested = $data['activity_service_mode'] ?? null;

        if ($package->offersBothServices()) {
            if (! in_array($requested, ['sic', 'pvt'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'activity_service_mode' => 'Please select SIC or PVT service.',
                ]);
            }
            if ($requested === 'sic' && ! $package->offersSic()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'activity_service_mode' => 'SIC is not available for this activity.',
                ]);
            }
            if ($requested === 'pvt' && ! $package->offersPvt()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'activity_service_mode' => 'PVT is not available for this activity.',
                ]);
            }

            return $requested;
        }

        if ($package->offersPvt() && ! $package->offersSic()) {
            return 'pvt';
        }

        return 'sic';
    }

    /** @return array<int, int> vehicle_id => qty */
    private function normalizeActivityVehicleSelection(array $data): array
    {
        $selection = $data['activity_vehicle_selection'] ?? null;
        if (is_string($selection)) {
            $selection = json_decode($selection, true);
        }
        if (is_array($selection)) {
            $normalized = [];
            foreach ($selection as $vehicleId => $qty) {
                $id = (int) $vehicleId;
                $count = (int) $qty;
                if ($id > 0 && $count > 0) {
                    $normalized[$id] = $count;
                }
            }
            if (! empty($normalized)) {
                return $normalized;
            }
        }

        $vehicleId = (int) ($data['activity_vehicle_id'] ?? 0);
        if ($vehicleId < 1) {
            return [];
        }

        $qty = (int) ($data['activity_vehicle_qty'] ?? 0);

        return [$vehicleId => max(1, $qty)];
    }

    private function resolveActivityMeta($package, array $data, float $unitPrice): ?array
    {
        if (! $package->isActivity()) {
            return null;
        }

        $meta = [
            'mode' => $package->activity_mode,
            'booking_type' => $this->isTicketOnlyBooking($data) ? 'ticket_only' : 'full',
            'unit_price' => $unitPrice,
        ];

        if ($meta['booking_type'] === 'ticket_only') {
            return $meta;
        }

        $meta['selected_service_mode'] = $this->resolveServiceMode($package, $data);

        if ($package->hasActivityRoutes($meta['selected_service_mode'])) {
            $routeIndex = intval($data['activity_route_index'] ?? 0);
            $routes = $package->activityRoutes($meta['selected_service_mode']);
            $route = $routes[$routeIndex] ?? null;
            $selectedSpots = $data['activity_spots'] ?? [];
            if (is_string($selectedSpots)) {
                $selectedSpots = json_decode($selectedSpots, true) ?: [];
            }

            $meta['route_index'] = $routeIndex;
            $meta['route_title'] = $route['title'] ?? null;
            $meta['route_from'] = $route['from'] ?? null;
            $meta['route_to'] = $route['to'] ?? null;
            $meta['selected_spots'] = $selectedSpots;
        }

        $vehicleSelection = $this->normalizeActivityVehicleSelection($data);

        if (! empty($vehicleSelection)) {
            $meta['vehicle_selection'] = $vehicleSelection;
            $meta['vehicle_mix_label'] = TransferVehicle::activityMixSummaryLabel($vehicleSelection);
            $firstId = (int) array_key_first($vehicleSelection);
            $vehicle = TransferVehicle::find($firstId);
            if ($vehicle && $vehicle->available_for_activity) {
                $meta['vehicle_id'] = $vehicle->id;
                $meta['vehicle_name'] = TransferVehicle::activityMixSummaryLabel($vehicleSelection);
                $meta['vehicle_type'] = count($vehicleSelection) > 1 ? 'Mixed fleet' : $vehicle->typeLabel();
                $meta['vehicle_capacity'] = TransferVehicle::totalCapacityForActivitySelection($vehicleSelection);
            }
        } elseif (! empty($data['activity_vehicle_id'])) {
            $vehicle = TransferVehicle::find($data['activity_vehicle_id']);
            if ($vehicle && $vehicle->available_for_activity) {
                $meta['vehicle_id'] = $vehicle->id;
                $meta['vehicle_name'] = $vehicle->name;
                $meta['vehicle_type'] = $vehicle->typeLabel();
                $meta['vehicle_capacity'] = $vehicle->effectiveActivityCapacity();
                if ($meta['selected_service_mode'] === 'pvt') {
                    $routes = $package->activityRoutes('pvt');
                    $routeIndex = (int) ($data['activity_route_index'] ?? 0);
                    $route = $routes[$routeIndex] ?? null;
                    if ($route) {
                        $meta['vehicle_price'] = $package->routeActivityVehiclePrice($route, $vehicle->id);
                    }
                }
            }
        }

        return $meta;
    }

    private function resolveActivityVehicleSurcharge(TravelPackage $package, array $data): float
    {
        if ($this->isTicketOnlyBooking($data)) {
            return 0.0;
        }

        if ($this->resolveServiceMode($package, $data) !== 'pvt') {
            return 0.0;
        }

        $selection = $this->normalizeActivityVehicleSelection($data);
        if (empty($selection)) {
            return 0.0;
        }

        $routeIndex = (int) ($data['activity_route_index'] ?? 0);
        $routes = $package->activityRoutes('pvt');
        $route = $routes[$routeIndex] ?? null;

        if (! $route) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($selection as $vehicleId => $qty) {
            $total += $package->routeActivityVehiclePrice($route, (int) $vehicleId) * (int) $qty;
        }

        return $total;
    }

    private function validateActivityVehicle(TravelPackage $package, array $data): void
    {
        if (! $package->isActivity() || $this->isTicketOnlyBooking($data)) {
            return;
        }

        if ($this->resolveServiceMode($package, $data) !== 'pvt') {
            return;
        }

        $vehicles = TransferVehicle::forActivityBooking();
        if ($vehicles->isEmpty()) {
            return;
        }

        $selection = $this->normalizeActivityVehicleSelection($data);
        if (empty($selection)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'activity_vehicle_selection' => 'Please select at least one vehicle for your activity booking.',
            ]);
        }

        $capacityPax = (int) ($data['adults'] ?? 0) + (int) ($data['children'] ?? 0);
        if ($capacityPax < 1) {
            $capacityPax = (int) ($data['persons'] ?? 1);
        }

        $totalCap = 0;
        foreach ($selection as $vehicleId => $qty) {
            $vehicle = $vehicles->firstWhere('id', (int) $vehicleId);
            if (! $vehicle) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'activity_vehicle_selection' => 'One or more selected vehicles are not available.',
                ]);
            }
            $totalCap += $vehicle->effectiveActivityCapacity() * (int) $qty;
        }

        if ($capacityPax > $totalCap) {
            $remaining = $capacityPax - $totalCap;
            throw \Illuminate\Validation\ValidationException::withMessages([
                'activity_vehicle_selection' => 'Selected vehicles seat '.$totalCap.' passengers. Please add vehicle(s) for '.$remaining.' more guest(s).',
            ]);
        }
    }

    public function updateStatus($id, $bookingStatus, $paymentStatus)
    {
        return $this->bookingRepo->update($id, [
            'booking_status' => $bookingStatus,
            'payment_status' => $paymentStatus,
        ]);
    }

    private function validateWeekdayOff(TravelPackage $package, array $data): void
    {
        if (! $package->isActivity()) {
            return;
        }

        $travelDate = $data['travel_date'] ?? null;
        if (! $travelDate) {
            return;
        }

        if ($package->isDateOff($travelDate)) {
            $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            $dow = (int) date('w', strtotime($travelDate));

            throw \Illuminate\Validation\ValidationException::withMessages([
                'travel_date' => 'This activity is not available on '.$dayNames[$dow].'.',
            ]);
        }
    }

    public function updateBooking(int $id, array $data)
    {
        return $this->bookingRepo->update($id, $data);
    }

    public function getCsvExport()
    {
        $bookings = $this->bookingRepo->all();

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=bookings_'.date('Y-m-d').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Booking ID', 'Customer Name', 'Email', 'Phone', 'Package', 'Travel Date', 'Persons', 'Total Amount', 'Booking Status', 'Payment Status', 'Created At'];

        $callback = function () use ($bookings, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($bookings as $booking) {
                fputcsv($file, [
                    $booking->booking_id,
                    $booking->customer_name,
                    $booking->email,
                    $booking->phone,
                    $booking->package->title ?? 'N/A',
                    $booking->travel_date->format('Y-m-d'),
                    $booking->persons,
                    $booking->total_amount,
                    $booking->booking_status,
                    $booking->payment_status,
                    $booking->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return [$callback, $headers];
    }
}
