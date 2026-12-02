<?php

namespace App\Models;

use App\Support\PriceMarkup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TransferRoute extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'trading_country_id',
        'duration',
        'price',
        'category',
        'image',
        'gallery_images',
        'pickup_spot_id',
        'dropoff_spot_id',
        'pickup_label',
        'dropoff_label',
        'description',
        'sort_order',
        'is_active',
        'allowed_vehicle_ids',
        'vehicle_prices',
        'base_price',
        'admin_commission',
        'discount',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
        'is_active' => 'boolean',
        'gallery_images' => 'array',
        'allowed_vehicle_ids' => 'array',
        'vehicle_prices' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (TransferRoute $route) {
            if (empty($route->slug) && ! empty($route->title)) {
                $route->slug = Str::slug($route->title);
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Find the active route for a pickup → drop-off pair (e.g. homepage search).
     */
    public static function findActiveForSpots(int $pickupSpotId, int $dropoffSpotId): ?self
    {
        if ($pickupSpotId <= 0 || $dropoffSpotId <= 0) {
            return null;
        }

        return static::with(['taxes', 'tradingCountry'])
            ->active()
            ->where('pickup_spot_id', $pickupSpotId)
            ->where('dropoff_spot_id', $dropoffSpotId)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->first();
    }

    public static function findActiveForLabels(string $pickupLabel, string $dropoffLabel): ?self
    {
        $pickupLabel = trim($pickupLabel);
        $dropoffLabel = trim($dropoffLabel);

        if ($pickupLabel === '' || $dropoffLabel === '') {
            return null;
        }

        return static::with(['taxes', 'tradingCountry'])
            ->active()
            ->whereRaw('LOWER(TRIM(pickup_label)) = ?', [mb_strtolower($pickupLabel)])
            ->whereRaw('LOWER(TRIM(dropoff_label)) = ?', [mb_strtolower($dropoffLabel)])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->first();
    }

    /**
     * Resolve an active route from homepage / book query params.
     * Supports spot IDs, custom labels, and mixed combinations.
     */
    public static function findActiveForEndpoints(
        ?int $pickupSpotId = null,
        ?int $dropoffSpotId = null,
        ?string $pickupCustom = null,
        ?string $dropoffCustom = null,
    ): ?self {
        $pickupSpotId = $pickupSpotId && $pickupSpotId > 0 ? $pickupSpotId : null;
        $dropoffSpotId = $dropoffSpotId && $dropoffSpotId > 0 ? $dropoffSpotId : null;
        $pickupCustom = trim((string) $pickupCustom);
        $dropoffCustom = trim((string) $dropoffCustom);

        if (! $pickupSpotId && $pickupCustom === '' && ! $dropoffSpotId && $dropoffCustom === '') {
            return null;
        }

        if ($pickupSpotId && $dropoffSpotId) {
            $route = static::findActiveForSpots($pickupSpotId, $dropoffSpotId);
            if ($route) {
                return $route;
            }
        }

        if ($pickupCustom !== '' && $dropoffCustom !== '') {
            $route = static::findActiveForLabels($pickupCustom, $dropoffCustom);
            if ($route) {
                return $route;
            }
        }

        $spots = TransferSpot::query()
            ->when($pickupSpotId || $dropoffSpotId, function ($q) use ($pickupSpotId, $dropoffSpotId) {
                $ids = array_values(array_filter([$pickupSpotId, $dropoffSpotId]));
                $q->whereIn('id', $ids);
            })
            ->get()
            ->keyBy('id');

        $pickupNames = static::endpointNameCandidates($pickupSpotId, $pickupCustom, $spots);
        $dropoffNames = static::endpointNameCandidates($dropoffSpotId, $dropoffCustom, $spots);

        if ($pickupNames === [] || $dropoffNames === []) {
            return null;
        }

        $routes = static::with(['taxes', 'tradingCountry', 'pickupSpot', 'dropoffSpot'])
            ->active()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        foreach ($routes as $route) {
            $routePickupNames = static::routeEndpointNames($route, true);
            $routeDropoffNames = static::routeEndpointNames($route, false);

            if (static::namesOverlap($pickupNames, $routePickupNames)
                && static::namesOverlap($dropoffNames, $routeDropoffNames)) {
                return $route;
            }
        }

        return null;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, TransferSpot>  $spots
     * @return array<int, string>
     */
    protected static function endpointNameCandidates(?int $spotId, string $custom, $spots): array
    {
        $names = [];
        if ($custom !== '') {
            $names[] = mb_strtolower($custom);
        }
        if ($spotId && $spots->has($spotId)) {
            $spot = $spots->get($spotId);
            $names[] = mb_strtolower(trim((string) $spot->name));
            if ($spot->city) {
                $names[] = mb_strtolower(trim((string) $spot->city));
            }
        }
        if ($spotId) {
            $names[] = 'spot:'.$spotId;
        }

        return array_values(array_unique(array_filter($names)));
    }

    /**
     * @return array<int, string>
     */
    protected static function routeEndpointNames(self $route, bool $pickup): array
    {
        $names = [];
        $label = trim((string) ($pickup ? $route->pickup_label : $route->dropoff_label));
        if ($label !== '') {
            $names[] = mb_strtolower($label);
        }

        $spot = $pickup ? $route->pickupSpot : $route->dropoffSpot;
        if ($spot) {
            $names[] = mb_strtolower(trim((string) $spot->name));
            if ($spot->city) {
                $names[] = mb_strtolower(trim((string) $spot->city));
            }
        }

        $spotId = $pickup ? (int) $route->pickup_spot_id : (int) $route->dropoff_spot_id;
        if ($spotId > 0) {
            $names[] = 'spot:'.$spotId;
        }

        return array_values(array_unique(array_filter($names)));
    }

    /**
     * @param  array<int, string>  $left
     * @param  array<int, string>  $right
     */
    protected static function namesOverlap(array $left, array $right): bool
    {
        foreach ($left as $a) {
            foreach ($right as $b) {
                if ($a === $b) {
                    return true;
                }
                if ($a !== '' && $b !== '' && (str_contains($a, $b) || str_contains($b, $a))) {
                    return true;
                }
            }
        }

        return false;
    }

    public function pickupSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'pickup_spot_id');
    }

    public function dropoffSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'dropoff_spot_id');
    }

    public function tradingCountry(): BelongsTo
    {
        return $this->belongsTo(TradingCountry::class, 'trading_country_id');
    }

    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'tax_transfer_route');
    }

    public function activeTaxes()
    {
        return $this->taxes()->where('is_active', true);
    }

    public function pathLabel(): string
    {
        return $this->title;
    }

    public function durationLabel(): string
    {
        return $this->duration ? strtoupper($this->duration) : 'TRANSFERS';
    }

    public function currencyCode(): string
    {
        $this->loadMissing('tradingCountry');

        return $this->tradingCountry?->currency_code ?: 'THB';
    }

    public function currencySymbol(): string
    {
        $this->loadMissing('tradingCountry');

        return $this->tradingCountry?->currency_symbol ?: '฿';
    }

    public function formattedPrice(float|int|string|null $amount = null): string
    {
        return $this->currencySymbol().number_format((float) ($amount ?? $this->price), 0);
    }

    public function lowestVehiclePrice(): ?float
    {
        $prices = [];

        $vehicleIds = is_array($this->allowed_vehicle_ids) && count($this->allowed_vehicle_ids) > 0
            ? $this->allowed_vehicle_ids
            : null;

        $vehicles = TransferVehicle::active()
            ->when($vehicleIds, fn ($q) => $q->whereIn('id', $vehicleIds))
            ->get();

        foreach ($vehicles as $vehicle) {
            $routePrice = $this->vehiclePriceFor($vehicle->id);
            if ($routePrice !== null && $routePrice > 0) {
                $prices[] = $routePrice;

                continue;
            }
            if ((float) $vehicle->price > 0) {
                $prices[] = (float) $vehicle->price;
            }
        }

        if (empty($prices) && is_array($this->vehicle_prices)) {
            foreach (array_keys($this->vehicle_prices) as $vehicleId) {
                $routePrice = $this->vehiclePriceFor((int) $vehicleId);
                if ($routePrice !== null && $routePrice > 0) {
                    $prices[] = $routePrice;
                }
            }
        }

        if (! empty($prices)) {
            return min($prices);
        }

        return (float) $this->price > 0 ? (float) $this->price : null;
    }

    public function formattedLowestVehiclePrice(): string
    {
        $price = $this->lowestVehiclePrice();

        if ($price === null || $price <= 0) {
            return '—';
        }

        return $this->formattedPrice(PriceMarkup::apply($price));
    }

    /**
     * Final per-route sale price for a vehicle (base + commission - discount),
     * as configured on this route. Returns null when not configured.
     */
    public function vehiclePriceFor(int $vehicleId): ?float
    {
        $entry = is_array($this->vehicle_prices) ? ($this->vehicle_prices[$vehicleId] ?? null) : null;

        if ($entry === null) {
            return null;
        }

        if (is_array($entry)) {
            $price = $entry['price'] ?? null;
            if (is_numeric($price) && (float) $price > 0) {
                return (float) $price;
            }

            $base = (float) ($entry['base_price'] ?? 0);
            $commission = (float) ($entry['admin_commission'] ?? 0);
            $discount = (float) ($entry['discount'] ?? 0);
            $computed = $base + $commission - $discount;

            return $computed > 0 ? $computed : null;
        }

        return (is_numeric($entry) && (float) $entry > 0) ? (float) $entry : null;
    }

    /**
     * Base price / admin commission / discount breakdown for a vehicle on this route.
     */
    public function vehicleBreakdownFor(int $vehicleId): array
    {
        $entry = is_array($this->vehicle_prices) ? ($this->vehicle_prices[$vehicleId] ?? null) : null;

        if (is_array($entry)) {
            return [
                'base_price' => (float) ($entry['base_price'] ?? 0),
                'admin_commission' => (float) ($entry['admin_commission'] ?? 0),
                'discount' => (float) ($entry['discount'] ?? 0),
            ];
        }

        return ['base_price' => 0.0, 'admin_commission' => 0.0, 'discount' => 0.0];
    }

    public function imageUrl(): string
    {
        if ($this->image) {
            return asset($this->image);
        }

        return asset('assets/img/home1/tour-package-img1.jpg');
    }
}
