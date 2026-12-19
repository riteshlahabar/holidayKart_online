<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unfinished customise booking, autosaved per customer. May be incomplete,
 * unlike CustomPackageSave which always holds a priced package.
 */
class CustomPackageDraft extends Model
{
    protected $fillable = [
        'customer_id',
        'builder_state',
        'expires_at',
    ];

    protected $casts = [
        'builder_state' => 'array',
        'expires_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function isPlanStep(): bool
    {
        return ($this->builder_state['step'] ?? null) === 'plan';
    }

    public static function pruneExpired(): int
    {
        return static::query()->where('expires_at', '<=', now())->delete();
    }
}
