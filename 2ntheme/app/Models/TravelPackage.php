<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TravelPackage extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'short_description',
        'description',
        'package_details',
        'package_options',
        'price',
        'discount_price',
        'duration',
        'location',
        'country',
        'trading_country_id',
        'featured_image',
        'gallery_images',
        'included_services',
        'excluded_services',
        'policies',
        'itinerary',
        'map_embed',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'card_boxes',
        'status',
        'featured',
        'type',
        'activity_mode',
        'offers_ticket_only',
        'ticket_price',
        'ticket_apply_tax',
        'sic_routes',
        'pvt_routes',
        'weekday_off',
        'time_slots',
        'vendor_id',
        'base_price',
        'admin_commission',
        'discount',
        'person_pricing',
        'package_rates',
    ];

    public function tradingCountry()
    {
        return $this->belongsTo(TradingCountry::class, 'trading_country_id');
    }

    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'tax_travel_package');
    }

    public function activeTaxes()
    {
        return $this->taxes()->where('is_active', true);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    protected $casts = [
        'gallery_images' => 'array',
        'included_services' => 'array',
        'excluded_services' => 'array',
        'itinerary' => 'array',
        'package_options' => 'array',
        'sic_routes' => 'array',
        'pvt_routes' => 'array',
        'weekday_off' => 'array',
        'time_slots' => 'array',
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
        'ticket_price' => 'decimal:2',
        'featured' => 'boolean',
        'offers_ticket_only' => 'boolean',
        'ticket_apply_tax' => 'boolean',
        'person_pricing' => 'array',
        'package_rates' => 'array',
        'card_boxes' => 'array',
    ];
    /**
     * Info boxes shown on package listing cards (Package Theme, etc.).
     *
     * @return array<int, array{title: string, items: array<int, string>}>
     */
    public function cardBoxes(): array
    {
        $boxes = is_array($this->card_boxes) ? $this->card_boxes : [];
        $out = [];

        foreach ($boxes as $box) {
            if (! is_array($box)) {
                continue;
            }
            $title = trim((string) ($box['title'] ?? ''));
            $items = $box['items'] ?? [];
            if (is_string($items)) {
                $items = preg_split('/[,|]+/', $items) ?: [];
            }
            $items = array_values(array_filter(array_map(
                fn ($item) => trim((string) $item),
                is_array($items) ? $items : []
            ), fn ($item) => $item !== ''));

            if ($title === '' || empty($items)) {
                continue;
            }

            $out[] = [
                'title' => $title,
                'items' => array_slice($items, 0, 6),
            ];

            if (count($out) >= 2) {
                break;
            }
        }

        // Fallback: seo_keywords as "Package Theme"
        if (empty($out) && ! empty($this->seo_keywords)) {
            $themes = array_values(array_filter(array_map('trim', preg_split('/[,|]+/', (string) $this->seo_keywords) ?: [])));
            if ($themes) {
                $out[] = [
                    'title' => 'Package Theme',
                    'items' => array_slice($themes, 0, 4),
                ];
            }
        }

        return $out;
    }

    public function calculateUnitPriceForPersons(int $persons, int $adults = 1, int $children = 0, int $infants = 0): ?float
    {
        if (is_array($this->person_pricing) && isset($this->person_pricing[$persons])) {
            $rates = $this->person_pricing[$persons];
            if (is_array($rates)) {
                // Adult/child/infant values are GROUP TOTALS for this pax count (not per-person).
                // e.g. 2 adults with adult=2184 → total 2184, unit 1092.
                $flatTotal = (
                    ($adults * (float) ($rates['adult'] ?? 0)) +
                    ($children * (float) ($rates['child'] ?? 0)) +
                    ($infants * (float) ($rates['infant'] ?? 0))
                ) / max(1, $persons);

                return $persons > 0 ? $flatTotal / $persons : $flatTotal;
            }

            $total = (float) $rates;

            return $persons > 0 ? $total / $persons : $total;
        }

        return null;
    }

    /**
     * Structured package inclusions shown under Package Details tabs.
     *
     * @return array{hotels: array<int, array>, transfers: array<int, array>, sightseeing: array<int, array>, meals: array<int, array>}
     */
    public function packageOptions(): array
    {
        $options = is_array($this->package_options) ? $this->package_options : [];

        return [
            'hotels' => array_values(array_filter($options['hotels'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['hotel_name'] ?? $row['location'] ?? '')) !== '')),
            'transfers' => array_values(array_filter($options['transfers'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['title'] ?? '')) !== '')),
            'sightseeing' => array_values(array_filter($options['sightseeing'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['title'] ?? '')) !== '')),
            'meals' => array_values(array_filter($options['meals'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['title'] ?? '')) !== '')),
        ];
    }

    public function hasPackageOption(string $key): bool
    {
        $options = $this->packageOptions();

        return ! empty($options[$key] ?? []);
    }

    public function hasAnyPackageOptions(): bool
    {
        foreach ($this->packageOptions() as $items) {
            if (! empty($items)) {
                return true;
            }
        }

        return false;
    }

    public function packageRates(): array
    {
        return array_values(array_filter(is_array($this->package_rates) ? $this->package_rates : [], fn ($row) => is_array($row) && trim((string) ($row['pax_type'] ?? '')) !== ''));
    }

    public function currencySymbol(): string
    {
        return \App\Support\CurrencyFormatter::forPackage($this);
    }

    public function currencyCode(): string
    {
        return \App\Support\CurrencyFormatter::code(
            $this->relationLoaded('tradingCountry') ? $this->tradingCountry : ($this->trading_country_id ? $this->tradingCountry : null)
        );
    }

    public function isActivity(): bool
    {
        return $this->type === 'activity';
    }

    public function isPvtActivity(): bool
    {
        return $this->isActivity() && in_array($this->activity_mode, ['pvt', 'both'], true);
    }

    public function isSicActivity(): bool
    {
        return $this->isActivity() && in_array($this->activity_mode, ['sic', 'both'], true);
    }

    public function offersSic(): bool
    {
        return $this->isSicActivity();
    }

    public function offersPvt(): bool
    {
        return $this->isPvtActivity();
    }

    public function offersBothServices(): bool
    {
        return $this->isActivity() && $this->activity_mode === 'both';
    }

    public function offersTicketOnlyBooking(): bool
    {
        return $this->isActivity()
            && (bool) $this->offers_ticket_only
            && (float) $this->ticket_price > 0;
    }

    public function ticketDisplayPrice(): float
    {
        return (float) $this->ticket_price;
    }

    public function sicDisplayPrice(): float
    {
        return (float) ($this->discount_price ?? $this->price);
    }

    public function pvtDisplayPrice(): float
    {
        if ($this->hasPvtRoutes()) {
            $prices = collect($this->pvtRoutes())->map(fn ($route) => $this->routeSalePrice($route, 'pvt'));
            $min = $prices->filter(fn ($p) => $p > 0)->min();

            return (float) ($min ?: $this->sicDisplayPrice());
        }

        return $this->sicDisplayPrice();
    }

    public function sicRoutes(): array
    {
        return $this->sic_routes ?? [];
    }

    public function pvtRoutes(): array
    {
        return $this->pvt_routes ?? [];
    }

    /** Routes for the given service mode (sic or pvt). */
    public function activityRoutes(?string $serviceMode = null): array
    {
        if (! $this->isActivity()) {
            return [];
        }

        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');

        return $mode === 'pvt' ? $this->pvtRoutes() : $this->sicRoutes();
    }

    public function hasSicRoutes(): bool
    {
        return $this->isActivity() && ! empty($this->sic_routes);
    }

    public function hasPvtRoutes(): bool
    {
        return $this->isActivity() && ! empty($this->pvt_routes);
    }

    public function hasActivityRoutes(?string $serviceMode = null): bool
    {
        if (! $this->isActivity()) {
            return false;
        }

        if ($serviceMode === 'sic') {
            return $this->hasSicRoutes();
        }

        if ($serviceMode === 'pvt') {
            return $this->hasPvtRoutes();
        }

        if ($this->offersSic() && $this->hasSicRoutes()) {
            return true;
        }

        return $this->offersPvt() && $this->hasPvtRoutes();
    }

    public function routeCountLabel(): string
    {
        $parts = [];
        if ($this->offersSic() && $this->hasSicRoutes()) {
            $parts[] = count($this->sicRoutes()) . ' SIC';
        }
        if ($this->offersPvt() && $this->hasPvtRoutes()) {
            $parts[] = count($this->pvtRoutes()) . ' PVT';
        }

        return $parts ? implode(' - ', $parts) . ' route(s)' : '0 routes';
    }

    public function routePvtPrice(array $route): float
    {
        $base = floatval($route['base_price'] ?? 0);
        $commission = floatval($route['admin_commission'] ?? 0);
        $discount = floatval($route['discount'] ?? 0);

        return ($base + $commission) - $discount;
    }

    public function routeSicPrice(array $route): float
    {
        $base = floatval($route['base_price'] ?? 0);
        $commission = floatval($route['admin_commission'] ?? 0);
        $discount = floatval($route['discount'] ?? 0);

        $total = ($base + $commission) - $discount;

        return $total > 0 ? $total : 0.0;
    }

    /** Vehicles configured on a PVT activity route (id + activity-only price). */
    public function routeActivityVehicles(array $route): array
    {
        if (! empty($route['activity_vehicles']) && is_array($route['activity_vehicles'])) {
            return collect($route['activity_vehicles'])
                ->map(fn ($entry) => [
                    'vehicle_id' => (int) ($entry['vehicle_id'] ?? $entry['id'] ?? 0),
                    'price' => \App\Support\PriceMarkup::apply(max(0, (float) ($entry['price'] ?? 0))),
                ])
                ->filter(fn ($entry) => $entry['vehicle_id'] > 0)
                ->values()
                ->all();
        }

        return collect($route['allowed_vehicle_ids'] ?? [])
            ->map(fn ($id) => ['vehicle_id' => (int) $id, 'price' => 0.0])
            ->filter(fn ($entry) => $entry['vehicle_id'] > 0)
            ->values()
            ->all();
    }

    public function routeActivityVehiclePrice(array $route, int $vehicleId): float
    {
        foreach ($this->routeActivityVehicles($route) as $entry) {
            if ($entry['vehicle_id'] === $vehicleId) {
                return (float) $entry['price'];
            }
        }

        return 0.0;
    }

    public function routeSalePrice(array $route, ?string $serviceMode = null): float
    {
        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');

        if ($mode === 'sic') {
            $routePrice = $this->routeSicPrice($route);
            return $routePrice > 0 ? $routePrice : $this->sicDisplayPrice();
        }

        $routePrice = $this->routePvtPrice($route);

        return $routePrice > 0 ? $routePrice : $this->sicDisplayPrice();
    }

    public function routeSalePriceAtIndex(int $index, ?string $serviceMode = null): float
    {
        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');
        $routes = $this->activityRoutes($mode);

        return isset($routes[$index]) ? $this->routeSalePrice($routes[$index], $mode) : $this->displayPrice($mode);
    }

    public function routeStartingPrice(?string $serviceMode = null): ?float
    {
        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');

        if (! $this->hasActivityRoutes($mode)) {
            return null;
        }

        $prices = collect($this->activityRoutes($mode))->map(fn ($route) => $this->routeSalePrice($route, $mode));

        return $prices->isEmpty() ? null : (float) $prices->min();
    }

    /** @deprecated Use routeStartingPrice() */
    public function pvtStartingPrice(): ?float
    {
        return $this->routeStartingPrice('pvt');
    }

    public function displayPrice(?string $serviceMode = null): float
    {
        if (! $this->isActivity()) {
            return (float) ($this->discount_price ?? $this->price);
        }

        if ($serviceMode === 'sic') {
            return $this->hasSicRoutes() && count($this->sicRoutes()) > 1
                ? ($this->routeStartingPrice('sic') ?? $this->sicDisplayPrice())
                : $this->sicDisplayPrice();
        }

        if ($serviceMode === 'pvt') {
            return $this->hasPvtRoutes()
                ? ($this->routeStartingPrice('pvt') ?? $this->sicDisplayPrice())
                : $this->sicDisplayPrice();
        }

        $candidates = [];
        if ($this->offersSic()) {
            $candidates[] = $this->sicDisplayPrice();
        }
        if ($this->offersPvt()) {
            $candidates[] = $this->hasPvtRoutes()
                ? ($this->routeStartingPrice('pvt') ?? $this->sicDisplayPrice())
                : $this->sicDisplayPrice();
        }

        return ! empty($candidates) ? (float) min($candidates) : (float) ($this->discount_price ?? $this->price);
    }

    /** Customer-facing price including hidden platform markup (not shown separately in breakdown). */
    public function customerDisplayPrice(?string $serviceMode = null): float
    {
        return \App\Support\PriceMarkup::apply($this->displayPrice($serviceMode));
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'package_id');
    }

    /**
     * Returns the weekday numbers (0=Sun … 6=Sat) that are off for this activity.
     */
    public function offDays(): array
    {
        return $this->weekday_off ?? [];
    }

    /**
     * Check if a given date falls on an off-day.
     */
    public function isDateOff(string|\DateTimeInterface $date): bool
    {
        $dayOfWeek = $date instanceof \DateTimeInterface
            ? (int) $date->format('w')
            : (int) date('w', strtotime($date));

        return in_array($dayOfWeek, $this->offDays(), true);
    }

    /**
     * Bookable time slots (["HH:MM", ...]) admins define for this activity.
     * Returns a sorted, de-duplicated list.
     */
    public function bookingTimeSlots(): array
    {
        $slots = $this->time_slots ?? [];
        if (! is_array($slots)) {
            return [];
        }

        $slots = array_values(array_unique(array_filter(array_map('trim', $slots), fn ($s) => $s !== '')));
        sort($slots);

        return $slots;
    }
}
