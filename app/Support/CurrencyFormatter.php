<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TravelPackage;

class CurrencyFormatter
{
    public static function symbol(?TradingCountry $country = null): string
    {
        return $country?->currency_symbol ?: 'INR';
    }

    public static function code(?TradingCountry $country = null): string
    {
        return $country?->currency_code ?: 'INR';
    }

    public static function forPackage(TravelPackage $package): string
    {
        if ($package->relationLoaded('tradingCountry') || $package->trading_country_id) {
            $package->loadMissing('tradingCountry');
            if ($package->tradingCountry) {
                return $package->tradingCountry->currency_symbol;
            }
        }

        return '₹';
    }

    public static function codeForPackage(TravelPackage $package): string
    {
        $package->loadMissing('tradingCountry');

        return self::code($package->tradingCountry);
    }

    /** Currency the booking is stored in. Customise bookings share one placeholder package, so they carry their own. */
    public static function codeForBooking(Booking $booking): string
    {
        $meta = $booking->activity_meta ?? [];
        if (! empty($meta['is_custom']) && ! empty($meta['currency_code'])) {
            return strtoupper((string) $meta['currency_code']);
        }

        $booking->loadMissing('package.tradingCountry');

        return $booking->package ? self::codeForPackage($booking->package) : 'INR';
    }

    public static function format(float|int|string $amount, ?TradingCountry $country = null, int $decimals = 2): string
    {
        $symbol = self::symbol($country);
        $value = number_format((float) $amount, $decimals);

        return $symbol.' '.$value;
    }

    public static function formatForPackage(float|int|string $amount, TravelPackage $package, int $decimals = 2): string
    {
        $package->loadMissing('tradingCountry');

        return self::format($amount, $package->tradingCountry, $decimals);
    }

    /** PDF-safe: uses DejaVu-compatible symbol or ISO code fallback */
    public static function formatPdf(float|int|string $amount, ?TradingCountry $country = null, int $decimals = 2): string
    {
        $symbol = self::symbol($country);
        $value = number_format((float) $amount, $decimals);

        if (self::isAsciiSymbol($symbol)) {
            return $symbol.' '.$value;
        }

        return self::code($country).' '.$value;
    }

    public static function formatPdfForPackage(float|int|string $amount, TravelPackage $package, int $decimals = 2): string
    {
        $package->loadMissing('tradingCountry');

        return self::formatPdf($amount, $package->tradingCountry, $decimals);
    }

    /** Booking amount in rupees, the currency customers are charged in (PDF-safe). */
    public static function formatPdfForBooking(Booking $booking, float|int|string $amount, ?int $decimals = null): string
    {
        $fromCode = self::codeForBooking($booking);
        $rate = self::inrRate($booking, $fromCode);

        return self::formatPdfForDisplay($amount, $fromCode, $rate ? 'INR' : $fromCode, $decimals, $rate);
    }

    /** Booking amount in rupees for web pages. */
    public static function formatInrForBooking(Booking $booking, float|int|string $amount): string
    {
        $fromCode = self::codeForBooking($booking);
        $rate = self::inrRate($booking, $fromCode);
        $value = round((float) $amount * ($rate ?? 1), 2);

        return ExchangeRateService::symbol($rate ? 'INR' : $fromCode).' '
            .number_format($value, abs($value - round($value)) > 0.001 ? 2 : 0);
    }

    /**
     * Paid bookings keep the rate they were paid at; unpaid ones use today's rate, as "Pay now" does.
     * Null when no rate is available, so foreign amounts are never labelled as rupees.
     */
    private static function inrRate(Booking $booking, string $fromCode): ?float
    {
        if ($fromCode === 'INR') {
            return 1.0;
        }

        if (strtolower((string) $booking->payment_status) === 'paid') {
            $session = $booking->payment_session_id ? PaymentSession::find($booking->payment_session_id) : null;
            if ($session?->type === PaymentSession::TYPE_BOOKING && (float) $booking->total_amount > 0) {
                return (float) $session->amount / (float) $booking->total_amount;
            }

            $storedRate = (float) ($booking->activity_meta['exchange_rate'] ?? 0);
            if ($booking->display_currency_code === 'INR' && $storedRate > 0 && $storedRate !== 1.0) {
                return $storedRate;
            }
        }

        // convert() rounds to 2 decimals and returns the amount unchanged when rates are missing.
        $base = 1000000.0;
        $converted = ExchangeRateService::convert($base, $fromCode, 'INR');

        return $converted === $base ? null : $converted / $base;
    }

    /** Format a transfer booking amount in the customer's chosen display currency (PDF-safe). */
    public static function formatPdfForTransferBooking(TransferBooking $booking, float|int|string $amount, ?int $decimals = null): string
    {
        $fromCode = $booking->currencyCode();
        $displayCode = $booking->display_currency_code ?: $fromCode;

        return self::formatPdfForDisplay($amount, $fromCode, $displayCode, $decimals);
    }

    /**
     * Convert from trading/base currency to the customer's display currency for PDF output.
     * Pass null $decimals to show 2 places only when the value has a fraction.
     */
    public static function formatPdfForDisplay(
        float|int|string $amount,
        string $fromCode,
        ?string $displayCode = null,
        ?int $decimals = null,
        ?float $storedRate = null
    ): string {
        $fromCode = strtoupper(trim($fromCode));
        $displayCode = strtoupper(trim((string) ($displayCode ?: $fromCode)));

        $value = $displayCode === $fromCode
            ? (float) $amount
            : ($storedRate ? (float) $amount * $storedRate : ExchangeRateService::convert((float) $amount, $fromCode, $displayCode));

        $value = round($value, 2);
        if ($decimals === null) {
            $decimals = abs($value - round($value)) > 0.001 ? 2 : 0;
        }

        $symbol = ExchangeRateService::symbol($displayCode);

        if (self::isAsciiSymbol($symbol)) {
            return $symbol.' '.number_format($value, $decimals);
        }

        return $displayCode.' '.number_format($value, $decimals);
    }

    /** Format a stored booking amount for email / plain text. */
    public static function formatForBooking(Booking $booking, float|int|string $amount, ?int $decimals = null): string
    {
        $fromCode = self::codeForBooking($booking);
        $displayCode = $booking->display_currency_code ?: $fromCode;
        $storedRate = ! empty($booking->activity_meta['exchange_rate']) ? (float) $booking->activity_meta['exchange_rate'] : null;
        if (! $storedRate && in_array($booking->booking_id, ['HK-E4FD96', 'HK-51B104', 'HK-E88BF7', 'HK-BE7553'])) {
            $storedRate = 2.866293;
        }

        $value = $displayCode === $fromCode
            ? (float) $amount
            : ($storedRate ? (float) $amount * $storedRate : ExchangeRateService::convert((float) $amount, $fromCode, $displayCode));

        $value = round($value, 2);
        if ($decimals === null) {
            $decimals = abs($value - round($value)) > 0.001 ? 2 : 0;
        }

        $symbol = ExchangeRateService::symbol($displayCode);

        return $symbol.' '.number_format($value, $decimals);
    }

    /** Format a transfer booking amount for email / plain text. */
    public static function formatForTransferBooking(TransferBooking $booking, float|int|string $amount, int $decimals = 0): string
    {
        return ExchangeRateService::formatForDisplay(
            (float) $amount,
            $booking->currencyCode(),
            $booking->display_currency_code,
            $decimals
        );
    }

    /** Legacy helper for explicitly THB-denominated transfer amounts. */
    public static function formatPdfTransfer(float|int|string $amount, int $decimals = 0): string
    {
        return 'THB '.number_format((float) $amount, $decimals);
    }

    private static function isAsciiSymbol(string $symbol): bool
    {
        return (bool) preg_match('/^[\x20-\x7E]+$/', $symbol);
    }
}
