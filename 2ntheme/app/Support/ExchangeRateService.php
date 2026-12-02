<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    private const API_URL = 'https://open.er-api.com/v6/latest/USD';

    private const SYMBOLS = [
        'INR' => '₹',
        'THB' => '฿',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'AUD' => 'A$',
        'SGD' => 'S$',
        'JPY' => '¥',
        'CNY' => '¥',
        'MYR' => 'RM',
        'AED' => 'AED',
        'IDR' => 'IDR',
        'VND' => 'VND',
    ];

    public static function convert(float $amount, string $fromCode, string $toCode): float
    {
        $fromCode = strtoupper(trim($fromCode));
        $toCode = strtoupper(trim($toCode));

        if ($fromCode === $toCode) {
            return $amount;
        }

        $rates = self::rates();
        $fromRate = $rates[$fromCode] ?? null;
        $toRate = $rates[$toCode] ?? null;

        if (! $fromRate || ! $toRate) {
            return $amount;
        }

        $converted = ($amount / $fromRate) * $toRate;

        return is_finite($converted) ? round($converted, 2) : $amount;
    }

    public static function formatForDisplay(float $amount, string $fromCode, ?string $displayCode = null, int $decimals = 0): string
    {
        $fromCode = strtoupper(trim($fromCode));
        $displayCode = strtoupper(trim((string) ($displayCode ?: $fromCode)));

        $value = $displayCode === $fromCode
            ? $amount
            : self::convert($amount, $fromCode, $displayCode);

        $symbol = self::symbol($displayCode);

        return $symbol . ' ' . number_format($value, $decimals);
    }

    public static function symbol(string $code): string
    {
        $code = strtoupper(trim($code));

        return self::SYMBOLS[$code] ?? $code;
    }

    private static function rates(): array
    {
        return Cache::remember('hk_exchange_rates_usd', 60 * 60 * 24, function () {
            try {
                $response = Http::timeout(10)->get(self::API_URL);
                if ($response->successful()) {
                    $rates = $response->json('rates');
                    if (is_array($rates) && $rates !== []) {
                        return $rates;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to fetch exchange rates: ' . $e->getMessage());
            }

            return [];
        });
    }
}
