<?php

namespace App\Models;

use App\Support\PriceMarkup;
use Illuminate\Database\Eloquent\Model;

class TransferVehicle extends Model
{
    protected $fillable = [
        'name', 'vehicle_type', 'capacity', 'luggage_capacity', 'price', 'description', 'image', 'sort_order', 'is_active',
        'available_for_activity', 'activity_capacity', 'is_luxury',
        'cancel_policy_1', 'cancel_policy_2', 'vendor_id',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public static function defaultTypes(): array
    {
        return [
            'sedan' => 'Sedan',
            'hatchback' => 'Hatchback',
            'suv' => 'SUV',
            'muv' => 'MUV',
            'van' => 'Van',
            'luxury' => 'Luxury',
            'bus' => 'Mini Bus / Coach',
            'other' => 'Other',
        ];
    }

    /** slug => label for selects and badges */
    public static function types(): array
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('transfer_vehicle_types')) {
            $fromDb = TransferVehicleType::query()
                ->orderBy('sort_order')
                ->orderBy('label')
                ->pluck('label', 'slug')
                ->all();
            if ($fromDb !== []) {
                return $fromDb;
            }
        }

        return self::defaultTypes();
    }

    /** Active types for new vehicles; keeps current slug when editing inactive types */
    public static function typesForForm(?string $currentSlug = null): array
    {
        $types = self::types();
        if (\Illuminate\Support\Facades\Schema::hasTable('transfer_vehicle_types')) {
            $active = TransferVehicleType::active()->pluck('label', 'slug')->all();
            if ($active !== []) {
                $types = $active;
            }
        }
        if ($currentSlug && ! isset($types[$currentSlug])) {
            $all = self::types();
            $types[$currentSlug] = ($all[$currentSlug] ?? ucfirst(str_replace('_', ' ', $currentSlug))) . ' (inactive)';
        }

        return $types;
    }

    public static function validTypeSlugs(): array
    {
        return array_keys(self::types());
    }

    public function typeLabel(): string
    {
        return self::types()[$this->vehicle_type] ?? ucfirst(str_replace('_', ' ', $this->vehicle_type ?? 'vehicle'));
    }

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'available_for_activity' => 'boolean',
        'is_luxury' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->whereIn('is_active', [1, true])->orderBy('sort_order')->orderBy('capacity');
    }

    public function scopeForActivity($query)
    {
        return $query->where('available_for_activity', true);
    }

    /** Active vehicles marked for PVT activity bookings. */
    public static function forActivityBooking()
    {
        return static::active()->forActivity()->orderBy('sort_order')->orderBy('capacity')->get();
    }

    /** Effective passenger capacity for activity bookings (falls back to transfer capacity). */
    public function effectiveActivityCapacity(): int
    {
        if ($this->available_for_activity && $this->activity_capacity) {
            return (int) $this->activity_capacity;
        }

        return (int) $this->capacity;
    }

    public static function suggestForPassengers(int $passengers)
    {
        return static::active()
            ->where('capacity', '>=', max(1, $passengers))
            ->orderBy('capacity')
            ->orderBy('price')
            ->get();
    }

    /** One row per vehicle_type for mix-and-match booking UI. */
    public static function transportTypeOptions(?array $allowedVehicleIds = null, ?array $vehiclePrices = null): array
    {
        $query = static::active();
        if ($allowedVehicleIds !== null && count($allowedVehicleIds) > 0) {
            $query = $query->whereIn('id', $allowedVehicleIds);
        }
        return $query->get()
            ->map(function ($vehicle) use ($vehiclePrices) {
                $price = self::resolveRoutePrice($vehiclePrices, $vehicle->id);
                if ($price !== null) {
                    $vehicle->price = $price;
                }
                return $vehicle;
            })
            ->groupBy('vehicle_type')
            ->map(function ($group, $type) {
                $representative = $group->sortBy('price')->first();
                $isLuxury = $group->contains(fn ($v) => (bool) $v->is_luxury);

                return [
                    'type' => $type,
                    'label' => strtoupper(self::types()[$type] ?? $type),
                    'capacity' => (int) $group->max('capacity'),
                    'price' => PriceMarkup::apply((float) $representative->price),
                    'vehicle_id' => $representative->id,
                    'luggage_capacity' => $group->max('luggage_capacity'),
                    'is_luxury' => $isLuxury,
                ];
            })
            ->sortBy('capacity')
            ->values()
            ->all();
    }

    /** Resolve a route-specific vehicle price, supporting both the legacy flat-number
     *  format and the newer base/commission/discount breakdown array format. */
    public static function resolveRoutePrice(?array $vehiclePrices, int $vehicleId): ?float
    {
        if (!$vehiclePrices || !isset($vehiclePrices[$vehicleId])) {
            return null;
        }

        $entry = $vehiclePrices[$vehicleId];

        if (is_array($entry)) {
            $price = $entry['price'] ?? null;
            return (is_numeric($price) && (float) $price > 0) ? (float) $price : null;
        }

        return (is_numeric($entry) && (float) $entry > 0) ? (float) $entry : null;
    }

    /**
     * Suggest vehicle quantities per type for a passenger count (mix & match).
     *
     * @return array<string, int> e.g. ['sedan' => 1, 'suv' => 0, 'van' => 0]
     */
    public static function suggestMixForPassengers(int $passengers, ?array $typeOptions = null): array
    {
        $options = collect($typeOptions ?? static::transportTypeOptions());
        if ($options->isEmpty()) {
            return [];
        }

        $mix = $options->pluck('type')->mapWithKeys(fn ($type) => [$type => 0])->all();
        $remaining = max(1, $passengers);

        // Exclude luxury types from auto-suggestion (customers pick luxury manually)
        $autoOptions = $options->filter(fn ($t) => empty($t['is_luxury']));
        if ($autoOptions->isEmpty()) {
            $autoOptions = $options;
        }
        $byCapacityAsc = $autoOptions->sortBy('capacity')->values();
        $byCapacityDesc = $autoOptions->sortByDesc('capacity')->values();

        $guard = 0;
        while ($remaining > 0 && $guard < 50) {
            $guard++;
            $fit = $byCapacityAsc->first(fn ($t) => $t['capacity'] >= $remaining);

            if ($fit) {
                $mix[$fit['type']] = ($mix[$fit['type']] ?? 0) + 1;
                $remaining = 0;
                break;
            }

            $largest = $byCapacityDesc->first();
            if (!$largest) {
                break;
            }

            $mix[$largest['type']] = ($mix[$largest['type']] ?? 0) + 1;
            $remaining -= $largest['capacity'];
        }

        return $mix;
    }

    public static function totalCapacityForMix(array $mix, ?array $typeOptions = null): int
    {
        $options = collect($typeOptions ?? static::transportTypeOptions())->keyBy('type');

        return collect($mix)->sum(function ($qty, $type) use ($options) {
            $cap = $options->get($type)['capacity'] ?? 0;

            return max(0, (int) $qty) * $cap;
        });
    }

    /** Upper bound for total seats (prevents adding many extra vehicles). */
    public static function maxAllowedCapacity(int $passengers, array $mix, ?array $typeOptions = null): int
    {
        $options = collect($typeOptions ?? static::transportTypeOptions())->keyBy('type');
        $selectedCaps = collect($mix)
            ->filter(fn ($qty) => (int) $qty > 0)
            ->map(fn ($qty, $type) => (int) ($options->get($type)['capacity'] ?? 0));

        $largestSelected = $selectedCaps->isNotEmpty()
            ? $selectedCaps->max()
            : (int) ($options->max('capacity') ?? 0);

        return max(1, $passengers) + max(1, $largestSelected) - 1;
    }

    public static function mixExceedsPassengerLimit(int $passengers, array $mix, ?array $typeOptions = null): bool
    {
        $total = static::totalCapacityForMix($mix, $typeOptions);

        return $total > static::maxAllowedCapacity($passengers, $mix, $typeOptions);
    }

    public static function mixSummaryLabel(array $mix, ?array $typeOptions = null): string
    {
        $options = collect($typeOptions ?? static::transportTypeOptions())->keyBy('type');
        $parts = [];

        foreach ($mix as $type => $qty) {
            if ((int) $qty < 1) {
                continue;
            }
            $label = $options->get($type)['label'] ?? strtoupper($type);
            $parts[] = $qty . ' x ' . $label;
        }

        return $parts ? implode(', ', $parts) : 'N/A';
    }

    /** @param  array<int|string, int>  $selection  vehicle_id => qty */
    public static function activityMixSummaryLabel(array $selection): string
    {
        $parts = [];
        foreach ($selection as $vehicleId => $qty) {
            $qty = (int) $qty;
            if ($qty < 1) {
                continue;
            }
            $vehicle = static::find((int) $vehicleId);
            $label = $vehicle ? ($vehicle->typeLabel() . ' - ' . $vehicle->name) : ('Vehicle #' . $vehicleId);
            $parts[] = $qty . ' x ' . $label;
        }

        return $parts ? implode(', ', $parts) : 'N/A';
    }

    /** @param  array<int|string, int>  $selection */
    public static function totalCapacityForActivitySelection(array $selection): int
    {
        $total = 0;
        foreach ($selection as $vehicleId => $qty) {
            $qty = (int) $qty;
            if ($qty < 1) {
                continue;
            }
            $vehicle = static::find((int) $vehicleId);
            if ($vehicle) {
                $total += $vehicle->effectiveActivityCapacity() * $qty;
            }
        }

        return $total;
    }
}

