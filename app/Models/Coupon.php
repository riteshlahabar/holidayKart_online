<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'min_order_amount',
        'max_uses',
        'used_count',
        'max_uses_per_customer',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_uses' => 'integer',
        'used_count' => 'integer',
        'max_uses_per_customer' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function findByCode(string $code): ?self
    {
        return static::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])->first();
    }

    public function typeLabel(): string
    {
        return $this->type === 'flat' ? 'Flat amount' : 'Percentage';
    }

    public function valueLabel(): string
    {
        if ($this->type === 'flat') {
            return '₹'.number_format((float) $this->value, 0);
        }

        return number_format((float) $this->value, 2).'%';
    }

    public function validationError(float $orderTotal, ?Customer $customer = null): ?string
    {
        if (! $this->is_active) {
            return 'This coupon is not active.';
        }

        $now = Carbon::now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return 'This coupon is not valid yet.';
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return 'This coupon has expired.';
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'This coupon has reached its usage limit.';
        }
        if ($orderTotal < (float) $this->min_order_amount) {
            return 'Minimum order amount of ₹'.number_format((float) $this->min_order_amount, 0).' required.';
        }
        if ($this->max_uses_per_customer !== null) {
            $usageQuery = $this->usages();
            if ($customer) {
                $usageQuery->where('customer_id', $customer->id);
            }

            if ($usageQuery->count() >= $this->max_uses_per_customer) {
                return 'You have already used this coupon the maximum number of times.';
            }
        }

        return null;
    }

    public function calculateDiscount(float $orderTotal, string $orderCurrency = 'INR'): float
    {
        if ($this->type === 'flat') {
            // Flat coupon values are configured in INR in admin.
            $flatAmount = \App\Support\ExchangeRateService::convert(
                (float) $this->value,
                'INR',
                strtoupper(trim($orderCurrency)) ?: 'INR'
            );

            return min($flatAmount, $orderTotal);
        }

        $discount = round($orderTotal * ((float) $this->value / 100), 2);

        return min($discount, $orderTotal);
    }

    public function recordUsage(float $discountAmount, ?Customer $customer = null, ?string $email = null, ?string $bookingReference = null): void
    {
        $this->usages()->create([
            'customer_id' => $customer?->id,
            'customer_email' => $email,
            'discount_amount' => $discountAmount,
            'booking_reference' => $bookingReference,
        ]);

        $this->increment('used_count');
    }
}
