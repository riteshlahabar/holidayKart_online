<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Contracts\DestinationRepositoryInterface::class,
            \App\Repositories\Eloquent\DestinationRepository::class
        );
        $this->app->bind(
            \App\Repositories\Contracts\HotelRepositoryInterface::class,
            \App\Repositories\Eloquent\HotelRepository::class
        );
        $this->app->bind(
            \App\Repositories\Contracts\PackageRepositoryInterface::class,
            \App\Repositories\Eloquent\PackageRepository::class
        );
        $this->app->bind(
            \App\Repositories\Contracts\BookingRepositoryInterface::class,
            \App\Repositories\Eloquent\BookingRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Programmatic schema update for transfer_bookings table
        try {
            if (class_exists(\Illuminate\Support\Facades\Schema::class) && \Illuminate\Support\Facades\Schema::hasTable('transfer_bookings')) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('transfer_bookings', 'hotel_booking')) {
                    \Illuminate\Support\Facades\Schema::table('transfer_bookings', function ($table) {
                        $table->string('hotel_booking')->nullable()->after('air_ticket');
                    });
                }
            }
        } catch (\Throwable $e) {
            // Ignore failure
        }

        // Dynamically load SMTP settings from database
        try {
            if (class_exists(\Illuminate\Support\Facades\Schema::class) && \Illuminate\Support\Facades\Schema::hasTable('smtp_settings')) {
                $smtp = \App\Models\SmtpSetting::first();
                if ($smtp && $smtp->status) {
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

                    \Illuminate\Support\Facades\Log::info("SMTP Boot Config Audit:", [
                        'host' => config('mail.mailers.smtp.host'),
                        'port' => config('mail.mailers.smtp.port'),
                        'username' => config('mail.mailers.smtp.username'),
                        'encryption' => config('mail.mailers.smtp.encryption'),
                        'password_length' => strlen(config('mail.mailers.smtp.password') ?? ''),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Avoid failing during migrations or CLI commands when database connection is not ready
        }

        // Intercept outgoing emails to prevent dispatches if SMTP is globally disabled
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Mail\Events\MessageSending::class,
            function (\Illuminate\Mail\Events\MessageSending $event) {
                if (\App\Services\MailService::$bypassStatusCheck) {
                    return;
                }

                try {
                    if (class_exists(\Illuminate\Support\Facades\Schema::class) && \Illuminate\Support\Facades\Schema::hasTable('smtp_settings')) {
                        $smtp = \App\Models\SmtpSetting::first();
                        if (!$smtp || !$smtp->status) {
                            throw new \Exception('Email sending is disabled. Please enable and configure SMTP in the Admin Panel.');
                        }
                    } else {
                        throw new \Exception('SMTP Settings table does not exist. Please run database migrations.');
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('SMTP Mail Sending Prevented: ' . $e->getMessage());
                    throw $e;
                }
            }
        );
    }
}
