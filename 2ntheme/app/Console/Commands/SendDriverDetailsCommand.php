<?php

namespace App\Console\Commands;

use App\Models\TransferBooking;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendDriverDetailsCommand extends Command
{
    protected $signature = 'bookings:send-driver-details';
    protected $description = 'Send driver and vehicle details to customers shortly (2-3 hours) before pickup';

    public function handle()
    {
        Log::info('bookings:send-driver-details started.');

        // Find bookings that are confirmed, driver details are set, and not sent yet.
        $bookings = TransferBooking::where('status', 'confirmed')
            ->where('driver_details_sent', false)
            ->whereNotNull('driver_name')
            ->whereNotNull('vehicle_number')
            ->get();

        $sentCount = 0;

        foreach ($bookings as $booking) {
            try {
                // Parse the travel date and pickup time to get the pickup datetime
                $timeStr = $booking->pickup_time ?: '00:00';
                $pickupDatetime = Carbon::parse($booking->travel_date->format('Y-m-d') . ' ' . $timeStr);

                // Check if pickup is within 3 hours from now and in the future
                // (or slightly past if we missed it by a few minutes, so we use now()->subMinutes(30) to now()->addHours(3))
                $windowStart = now()->subMinutes(30);
                $windowEnd = now()->addHours(3);

                if ($pickupDatetime->isBetween($windowStart, $windowEnd)) {
                    $siteName = \App\Models\Setting::get('site_name', 'HolidayKart');
                    
                    $msg = "Hello {$booking->customer_name},\n\n";
                    $msg .= "Here are the driver and vehicle details for your transfer booking *{$booking->booking_ref}* today: 🚗\n\n";
                    $msg .= "• Driver Name: *{$booking->driver_name}*\n";
                    if ($booking->driver_phone) {
                        $msg .= "• Driver Phone: *{$booking->driver_phone}*\n";
                    }
                    $msg .= "• Vehicle Number: *{$booking->vehicle_number}*\n";
                    if ($booking->vehicle_details) {
                        $msg .= "• Vehicle Details: {$booking->vehicle_details}\n";
                    }
                    if ($booking->pickup_address) {
                        $msg .= "• Pickup Address: {$booking->pickup_address}\n";
                    }
                    $msg .= "• Pickup Time: {$booking->pickup_time}\n\n";
                    $msg .= "Your driver will meet you at the pickup location. Have a safe trip! Thank you for choosing {$siteName}.";

                    $phone = $booking->customer_whatsapp ?: $booking->customer_phone;
                    WhatsappService::sendText($phone, $msg);

                    $booking->update(['driver_details_sent' => true]);
                    $sentCount++;

                    $this->info("Sent driver details for booking Reference: {$booking->booking_ref}");
                    Log::info("Sent driver details for booking Reference: {$booking->booking_ref}");
                }
            } catch (\Exception $e) {
                $this->error("Error sending driver details for booking #{$booking->id}: " . $e->getMessage());
                Log::error("Error sending driver details for booking #{$booking->id}: " . $e->getMessage());
            }
        }

        $this->info("Completed sending driver details. Total sent: {$sentCount}");
        Log::info("bookings:send-driver-details completed. Total sent: {$sentCount}");
    }
}
