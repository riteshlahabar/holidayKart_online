<?php

namespace App\Models;

use App\Support\PriceMarkup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TransferRoute extends Model
{
    protected $fillable = [
        'title',
        'slug',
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
            if (empty($route->slug) && !empty($route->title)) {
                $route->slug = Str::slug($route->title);
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function pickupSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'pickup_spot_id');
    }

    public function dropoffSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'dropoff_spot_id');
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

    public function formattedPrice(): string
    {
        return '฿' . number_format($this->price, 0);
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

        return '฿' . number_format(PriceMarkup::apply($price), 0);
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
