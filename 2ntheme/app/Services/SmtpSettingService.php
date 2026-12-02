<?php

namespace App\Services;

use App\Models\SmtpSetting;
use App\Models\Setting;
use App\Mail\TestSmtpMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class SmtpSettingService
{
    /**
     * Get the current SMTP settings or create a default instance.
     *
     * @return SmtpSetting
     */
    public function getSettings(): SmtpSetting
    {
        return SmtpSetting::first() ?? new SmtpSetting();
    }

    /**
     * Save/update the SMTP settings.
     *
     * @param array $data
     * @return SmtpSetting
     */
    public function updateSettings(array $data): SmtpSetting
    {
        $smtp = SmtpSetting::first();

        // Handle password if blank or filled
        if (empty($data['password'])) {
            unset($data['password']); // Keep existing password if not provided
        }

        if ($smtp) {
            $smtp->update($data);
        } else {
            $smtp = SmtpSetting::create($data);
        }

        // Log the activity
        $userId = Auth::id() ?? 'System';
        Log::info("SMTP Settings updated by User ID: {$userId}");

        // Clear cached mailer configuration to apply the new settings immediately
        $this->clearMailerCache();

        return $smtp;
    }

    /**
     * Send a test email using saved configurations.
     *
     * @param string $recipientEmail
     * @return void
     * @throws \Exception
     */
    public function sendTestEmail(string $recipientEmail): void
    {
        $smtp = SmtpSetting::first();

        if (!$smtp) {
            throw new \Exception('SMTP configuration not found. Please save settings before testing.');
        }

        // Keep a record of the original config to restore later
        $originalConfig = [
            'default' => config('mail.default'),
            'smtp_host' => config('mail.mailers.smtp.host'),
            'smtp_port' => config('mail.mailers.smtp.port'),
            'smtp_username' => config('mail.mailers.smtp.username'),
            'smtp_password' => config('mail.mailers.smtp.password'),
            'smtp_encryption' => config('mail.mailers.smtp.encryption'),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        try {
            // Apply current config to runtime config
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $smtp->host,
                'mail.mailers.smtp.port' => $smtp->port,
                'mail.mailers.smtp.username' => $smtp->username,
                'mail.mailers.smtp.password' => $smtp->password,
                'mail.mailers.smtp.encryption' => $smtp->encryption === 'none' ? null : $smtp->encryption,
                'mail.mailers.smtp.scheme' => $smtp->encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.url' => null,
                'mail.from.address' => $smtp->from_email,
                'mail.from.name' => $smtp->from_name,
            ]);

            // Clear mailer instances cache to load the config
            $this->clearMailerCache();

            // Temporary Audit Logging
            Log::info("SMTP Test Config Audit:", [
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'username' => config('mail.mailers.smtp.username'),
                'encryption' => config('mail.mailers.smtp.encryption'),
                'password_length' => strlen(config('mail.mailers.smtp.password') ?? ''),
            ]);

            // Set the flag to bypass disabled-check in AppServiceProvider during test email sending
            MailService::$bypassStatusCheck = true;

            $websiteName = Setting::get('site_name', 'HolidayKart');
            $dateTime = now()->format('Y-m-d H:i:s T');
            $status = 'Connected Successfully';
            $successMessage = 'The connection to SMTP server was established successfully, and the authentication details are correct.';

            // Send test mail
            Mail::to($recipientEmail)->send(
                new TestSmtpMail($websiteName, $dateTime, $status, $successMessage)
            );

            // Log successful test
            $userId = Auth::id() ?? 'System';
            Log::info("SMTP Test Email successfully sent to {$recipientEmail} by User ID: {$userId}");

        } catch (\Throwable $e) {
            // Log the error
            Log::error("SMTP Mail Send Failed: " . $e->getMessage(), [
                'host' => $smtp->host,
                'port' => $smtp->port,
                'username' => $smtp->username,
                'encryption' => $smtp->encryption,
                'exception' => $e,
            ]);

            throw new \Exception("SMTP Connection Error: " . $e->getMessage());
        } finally {
            // Reset bypass flag
            MailService::$bypassStatusCheck = false;

            // Restore original config
            config([
                'mail.default' => $originalConfig['default'],
                'mail.mailers.smtp.host' => $originalConfig['smtp_host'],
                'mail.mailers.smtp.port' => $originalConfig['smtp_port'],
                'mail.mailers.smtp.username' => $originalConfig['smtp_username'],
                'mail.mailers.smtp.password' => $originalConfig['smtp_password'],
                'mail.mailers.smtp.encryption' => $originalConfig['smtp_encryption'],
                'mail.from.address' => $originalConfig['from_address'],
                'mail.from.name' => $originalConfig['from_name'],
            ]);

            $this->clearMailerCache();
        }
    }

    /**
     * Clear the resolved mailer instance cache.
     *
     * @return void
     */
    private function clearMailerCache(): void
    {
        if (app()->has('mail.manager')) {
            app('mail.manager')->forgetMailers();
        }
    }
}
