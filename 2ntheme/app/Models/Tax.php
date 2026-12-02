<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    protected $fillable = [
        'name',
        'percentage',
        'is_active',
    ];

    protected $casts = [
        'percentage' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function packages()
    {
        return $this->belongsToMany(TravelPackage::class, 'tax_travel_package');
    }

    public function transferRoutes()
    {
        return $this->belongsToMany(TransferRoute::class, 'tax_transfer_route');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
