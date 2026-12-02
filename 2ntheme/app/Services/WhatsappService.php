<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    public static function sendText(string $phone, string $message): bool
    {
        if (! self::isEnabled()) {
            return false;
        }

        $cleanPhone = self::normalizePhone($phone);
        if ($cleanPhone === '') {
            Log::warning("WhatsApp text skipped: invalid phone number '{$phone}'.");
            return false;
        }

        return self::sendTextDetailed($phone, $message)['success'];
    }

    public static function sendPdf(string $phone, string $pdfUrl, string $fileName, string $caption = ''): bool
    {
        return self::sendPdfDetailed($phone, $pdfUrl, $fileName, $caption)['success'];
    }

    /**
     * @return array{success: bool, phone: string, error?: string}
     */
    public static function sendTextDetailed(string $phone, string $message): array
    {
        if (! self::isEnabled()) {
            return ['success' => false, 'phone' => '', 'error' => 'WhatsApp integration is disabled in admin settings.'];
        }

        $cleanPhone = self::normalizePhone($phone);
        if ($cleanPhone === '') {
            Log::warning("WhatsApp text skipped: invalid phone number '{$phone}'.");
            return ['success' => false, 'phone' => '', 'error' => "Invalid phone number: {$phone}"];
        }

        [$baseUrl, $clientId, $apiKey] = self::credentials();
        if ($apiKey === '' || $clientId === '') {
            return ['success' => false, 'phone' => $cleanPhone, 'error' => 'Client ID or API key is not configured.'];
        }

        $result = self::requestDetailed($baseUrl . '/send-text', [
            'clientId' => $clientId,
            'phone' => $cleanPhone,
            'message' => $message,
        ], $apiKey, $cleanPhone, 'message', 45, $clientId);

        return array_merge(['phone' => $cleanPhone], $result);
    }

    /**
     * @return array{success: bool, phone: string, error?: string}
     */
    public static function sendPdfDetailed(string $phone, string $pdfUrl, string $fileName, string $caption = ''): array
    {
        if (! self::isEnabled()) {
            return ['success' => false, 'phone' => '', 'error' => 'WhatsApp integration is disabled in admin settings.'];
        }

        $cleanPhone = self::normalizePhone($phone);
        if ($cleanPhone === '') {
            Log::warning("WhatsApp PDF skipped: invalid phone number '{$phone}'.");
            return ['success' => false, 'phone' => '', 'error' => "Invalid phone number: {$phone}"];
        }

        [$baseUrl, $clientId, $apiKey] = self::credentials();
        if ($apiKey === '' || $clientId === '') {
            return ['success' => false, 'phone' => $cleanPhone, 'error' => 'Client ID or API key is not configured.'];
        }

        $result = self::requestDetailed($baseUrl . '/send-pdf', [
            'clientId' => $clientId,
            'phone' => $cleanPhone,
            'pdfUrl' => $pdfUrl,
            'fileName' => $fileName,
            'caption' => $caption,
        ], $apiKey, $cleanPhone, 'PDF', 25, $clientId);

        return array_merge(['phone' => $cleanPhone], $result);
    }

    /**
     * @return array{success: bool, text_sent: bool, pdf_sent: bool, phone: string, error?: string}
     */
    public static function sendTestBill(string $phone, ?string $pdfUrl = null): array
    {
        $siteName = Setting::get('site_name', 'HolidayKart');
        $message = "Hello,\n\n";
        $message .= "This is a *test transfer booking bill* from {$siteName}. 🚗\n\n";
        $message .= "• Booking Reference: *TRF-TEST*\n";
        $message .= "• Route: *Sample Airport Transfer*\n";
        $message .= "• Date: " . now()->format('d M Y') . " at 10:00 AM\n";
        $message .= "• Passengers: 2\n";
        $message .= "• Amount: ฿1,196\n";
        $message .= "• Status: pending\n\n";
        $message .= "If you received this message, WhatsApp API is working correctly.";

        $textResult = self::sendTextDetailed($phone, $message);
        if (! $textResult['success']) {
            return [
                'success' => false,
                'text_sent' => false,
                'pdf_sent' => false,
                'phone' => $textResult['phone'],
                'error' => $textResult['error'] ?? 'Failed to send test message.',
            ];
        }

        $pdfSent = false;
        if ($pdfUrl) {
            $pdfResult = self::sendPdfDetailed(
                $phone,
                $pdfUrl,
                'transfer_test_bill.pdf',
                'Test Transfer Bill - TRF-TEST'
            );
            $pdfSent = $pdfResult['success'];
            if (! $pdfSent) {
                return [
                    'success' => true,
                    'text_sent' => true,
                    'pdf_sent' => false,
                    'phone' => $textResult['phone'],
                    'error' => $pdfResult['error'] ?? 'Test message sent, but PDF bill failed.',
                ];
            }
        }

        return [
            'success' => true,
            'text_sent' => true,
            'pdf_sent' => $pdfSent,
            'phone' => $textResult['phone'],
        ];
    }

    private static function isEnabled(): bool
    {
        if (! filter_var(Setting::get('whatsapp_enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            Log::info('WhatsApp skipped: integration is disabled in admin settings.');
            return false;
        }

        return true;
    }

    private static function credentials(): array
    {
        $baseUrl = self::normalizeBaseUrl((string) Setting::get('whatsapp_base_url', 'https://otp.turnkeyinfotech.live'));
        $clientId = trim((string) Setting::get('whatsapp_client_id'));
        $apiKey = trim((string) Setting::get('whatsapp_api_key'));

        if ($clientId === '' || $apiKey === '') {
            Log::warning('WhatsApp service is enabled but clientId or apiKey is not configured.');
            return [$baseUrl, '', ''];
        }

        return [$baseUrl, $clientId, $apiKey];
    }

    private static function normalizeBaseUrl(string $baseUrl): string
    {
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '') {
            return 'https://otp.turnkeyinfotech.live';
        }

        // cPanel returns HTML 503 for plain HTTP on this host; HTTPS works.
        if (str_starts_with(strtolower($baseUrl), 'http://')) {
            $baseUrl = 'https://' . substr($baseUrl, 7);
        }

        $baseUrl = rtrim($baseUrl, '/');

        // Strip accidental API paths copied from docs or browser.
        foreach (['/send-text', '/send-pdf', '/send-message', '/send-otp', '/admin'] as $suffix) {
            if (str_ends_with(strtolower($baseUrl), strtolower($suffix))) {
                $baseUrl = substr($baseUrl, 0, -strlen($suffix));
                $baseUrl = rtrim($baseUrl, '/');
            }
        }

        return $baseUrl;
    }

    private static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === '') {
            return '';
        }

        // Local trunk prefix (e.g. 0708334543 → 708334543)
        if (str_starts_with($digits, '0')) {
            $withoutTrunk = ltrim($digits, '0');
            if (strlen($withoutTrunk) >= 9 && strlen($withoutTrunk) <= 10) {
                $digits = $withoutTrunk;
            }
        }

        if (strlen($digits) >= 11) {
            return $digits;
        }

        $defaultCode = preg_replace('/[^0-9]/', '', (string) Setting::get('whatsapp_default_country_code', '91'));

        // 10-digit mobile without country code
        if (strlen($digits) === 10 && preg_match('/^[1-9]/', $digits)) {
            return ($defaultCode !== '' ? $defaultCode : '91') . $digits;
        }

        // 9-digit mobile missing leading 0 (e.g. 708334543)
        if (strlen($digits) === 9 && preg_match('/^[6-9]/', $digits)) {
            return ($defaultCode !== '' ? $defaultCode : '91') . $digits;
        }

        if ($defaultCode !== '' && strlen($digits) >= 8 && strlen($digits) <= 10) {
            return $defaultCode . $digits;
        }

        return strlen($digits) >= 8 ? $digits : '';
    }

    private static function request(string $url, array $payload, string $apiKey, string $cleanPhone, string $label, int $timeout = 45, string $clientId = ''): bool
    {
        return self::requestDetailed($url, $payload, $apiKey, $cleanPhone, $label, $timeout, $clientId)['success'];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    private static function requestDetailed(string $url, array $payload, string $apiKey, string $cleanPhone, string $label, int $timeout = 45, string $clientId = ''): array
    {
        if ($apiKey === '') {
            return ['success' => false, 'error' => 'API key is missing.'];
        }

        $clientId = $clientId !== '' ? $clientId : (string) ($payload['clientId'] ?? '');
        $clientLog = $clientId !== '' ? " clientId={$clientId}" : '';
        $requestLog = " url={$url}";

        $attempts = 3;
        $lastError = 'Unknown WhatsApp API error.';

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'x-api-key' => $apiKey,
                    ])
                    ->post($url, $payload);

                if ($response->successful()) {
                    $body = $response->json();
                    if (is_array($body) && ($body['success'] ?? false) === true) {
                        Log::info("WhatsApp {$label} successfully sent to {$cleanPhone}{$clientLog}");
                        return ['success' => true];
                    }

                    if (is_array($body) && isset($body['error'])) {
                        $lastError = is_string($body['error']) ? $body['error'] : json_encode($body['error']);
                        Log::error("WhatsApp {$label} API returned error for {$cleanPhone}{$clientLog} (attempt {$attempt}): " . json_encode($body));
                    } else {
                        $lastError = self::parseHttpError($response);
                        Log::error("WhatsApp {$label} API unexpected response for {$cleanPhone}{$clientLog} (attempt {$attempt}): " . $response->body());
                    }
                } else {
                    $lastError = self::parseHttpError($response);
                    Log::error("WhatsApp {$label} HTTP {$response->status()} for {$cleanPhone}{$clientLog}{$requestLog} (attempt {$attempt}): " . \Illuminate\Support\Str::limit($response->body(), 500));
                }

                if ($response->status() === 503 && $attempt < $attempts) {
                    usleep(1500000);
                    continue;
                }
            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                Log::error("Failed to send WhatsApp {$label} to {$cleanPhone}{$clientLog} (attempt {$attempt}): " . $e->getMessage());
                if ($attempt < $attempts && str_contains(strtolower($e->getMessage()), 'timed out')) {
                    usleep(500000);
                    continue;
                }
            }

            break;
        }

        return ['success' => false, 'error' => $lastError];
    }

    private static function parseHttpError(\Illuminate\Http\Client\Response $response): string
    {
        $status = $response->status();
        $body = (string) $response->body();

        if ($status === 503) {
            if (str_contains($body, 'temporarily busy') || str_contains($body, 'Service Unavailable')) {
                return 'WhatsApp API returned HTTP 503. If Base URL uses http://, change it to https://otp.turnkeyinfotech.live (HTTP is blocked on this server).';
            }

            return 'WhatsApp API server is down or restarting (HTTP 503). In cPanel open Node.js, restart the otp.turnkeyinfotech.live app, then try again.';
        }

        if ($status === 403) {
            $json = $response->json();
            if (is_array($json) && ! empty($json['error'])) {
                $msg = is_string($json['error']) ? $json['error'] : json_encode($json['error']);
                return $msg . ' Copy the API Secret Key from the OTP admin panel for your Client ID and save it in HolidayKart WhatsApp settings.';
            }
        }

        if ($status === 404) {
            $json = $response->json();
            if (is_array($json) && ! empty($json['error'])) {
                return is_string($json['error']) ? $json['error'] : json_encode($json['error']);
            }

            return 'WhatsApp API returned 404. Check Client ID matches the instance name in the WhatsApp admin panel (e.g. HolidayKart).';
        }

        $json = $response->json();
        if (is_array($json) && ! empty($json['error'])) {
            return is_string($json['error']) ? $json['error'] : json_encode($json['error']);
        }

        if (str_contains($body, '<!DOCTYPE') || str_contains($body, '<html')) {
            if (preg_match('/<title>([^<]+)<\/title>/i', $body, $matches)) {
                return 'HTTP ' . $status . ': ' . trim(html_entity_decode($matches[1]));
            }

            return 'HTTP ' . $status . ': WhatsApp API returned an HTML error page — the Node.js app may be stopped. Restart it in cPanel.';
        }

        return 'HTTP ' . $status . ': ' . \Illuminate\Support\Str::limit($body, 200);
    }

    /**
     * @return array{ok: bool, base_url?: string, client_id?: string, error?: string}
     */
    public static function checkApiHealth(): array
    {
        if (! self::isEnabled()) {
            return ['ok' => false, 'error' => 'WhatsApp integration is disabled in admin settings.'];
        }

        [$baseUrl, $clientId] = self::credentials();
        $healthUrl = $baseUrl . '/health';

        try {
            $response = Http::timeout(10)->get($healthUrl);
            if ($response->successful() && str_contains(strtoupper($response->body()), 'OK')) {
                return ['ok' => true, 'base_url' => $baseUrl, 'client_id' => $clientId];
            }

            return [
                'ok' => false,
                'base_url' => $baseUrl,
                'client_id' => $clientId,
                'error' => self::parseHttpError($response),
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'base_url' => $baseUrl,
                'client_id' => $clientId,
                'error' => 'Cannot reach WhatsApp API at ' . $healthUrl . ' — ' . $e->getMessage(),
            ];
        }
    }
}
