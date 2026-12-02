<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\ExchangeRateService;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

class RazorpayService
{
    public static function isEnabled(): bool
    {
        if (! (bool) Setting::get('razorpay_enabled', false)) {
            return false;
        }

        $creds = self::credentials();

        return $creds['key'] !== '' && $creds['secret'] !== '';
    }

    /**
     * @return array{key: string, secret: string, mode: string}
     */
    public static function credentials(): array
    {
        $mode = Setting::get('razorpay_mode', 'test') === 'live' ? 'live' : 'test';

        if ($mode === 'live') {
            return [
                'key' => trim((string) Setting::get('razorpay_live_key', '')),
                'secret' => trim((string) Setting::get('razorpay_live_secret', '')),
                'mode' => 'live',
            ];
        }

        return [
            'key' => trim((string) Setting::get('razorpay_test_key', '')),
            'secret' => trim((string) Setting::get('razorpay_test_secret', '')),
            'mode' => 'test',
        ];
    }

    public static function api(): Api
    {
        $creds = self::credentials();

        return new Api($creds['key'], $creds['secret']);
    }

    public static function publicKey(): string
    {
        return self::credentials()['key'];
    }

    /**
     * Convert an amount in $fromCurrency to INR for Razorpay charging.
     */
    public static function amountInInr(float $amount, string $fromCurrency = 'INR'): float
    {
        $fromCurrency = strtoupper(trim($fromCurrency)) ?: 'INR';

        return round(ExchangeRateService::convert($amount, $fromCurrency, 'INR'), 2);
    }

    /**
     * @return array{id: string, amount: int, currency: string}
     */
    public static function createOrder(float $amountInr, string $receipt): array
    {
        $paise = (int) round($amountInr * 100);
        if ($paise < 100) {
            throw new \InvalidArgumentException('Minimum Razorpay amount is ₹1.00');
        }

        $order = self::api()->order->create([
            'receipt' => $receipt,
            'amount' => $paise,
            'currency' => 'INR',
            'payment_capture' => 1,
        ]);

        return [
            'id' => $order['id'],
            'amount' => (int) $order['amount'],
            'currency' => (string) $order['currency'],
        ];
    }

    /**
     * @throws SignatureVerificationError
     */
    public static function verifySignature(string $orderId, string $paymentId, string $signature): void
    {
        self::api()->utility->verifyPaymentSignature([
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ]);
    }

    public static function fetchPayment(string $paymentId): array
    {
        $payment = self::api()->payment->fetch($paymentId);

        return is_array($payment) ? $payment : $payment->toArray();
    }
}
