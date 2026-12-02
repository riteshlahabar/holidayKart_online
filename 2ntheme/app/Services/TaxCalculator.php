<?php

namespace App\Services;

use App\Models\TravelPackage;
use App\Models\TransferRoute;
use Illuminate\Support\Collection;

class TaxCalculator
{
    public static function forPackage(TravelPackage $package, float $subtotal, bool $applyTax = true): array
    {
        if (! $applyTax) {
            return self::calculate(collect(), $subtotal);
        }

        $package->loadMissing('taxes');

        $taxes = $package->taxes->filter(fn ($tax) => $tax->is_active);

        return self::calculate($taxes, $subtotal);
    }

    public static function forTransferRoute(TransferRoute $route, float $subtotal): array
    {
        $route->loadMissing('taxes');

        $taxes = $route->taxes->filter(fn ($tax) => $tax->is_active);

        return self::calculate($taxes, $subtotal);
    }

    public static function calculate(Collection $taxes, float $subtotal): array
    {
        $breakdown = [];
        $taxAmount = 0.0;

        foreach ($taxes as $tax) {
            $amount = round($subtotal * ((float) $tax->percentage / 100), 2);
            $taxAmount += $amount;
            $breakdown[] = [
                'tax_id' => $tax->id,
                'name' => $tax->name,
                'percentage' => (float) $tax->percentage,
                'amount' => $amount,
            ];
        }

        return [
            'subtotal' => round($subtotal, 2),
            'tax_amount' => round($taxAmount, 2),
            'breakdown' => $breakdown,
            'total' => round($subtotal + $taxAmount, 2),
        ];
    }
}
