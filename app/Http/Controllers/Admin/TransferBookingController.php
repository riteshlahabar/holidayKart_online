<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use App\Services\TransferBookingService;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TransferBookingController extends Controller
{
    public function index()
    {
        $bookings = TransferBooking::with(['pickupSpot', 'dropoffSpot', 'vehicle', 'transferRoute.tradingCountry'])
            ->latest()
            ->paginate(20);

        return view('admin.transfer.bookings.index', compact('bookings'));
    }

    public function create()
    {
        return view('admin.transfer.bookings.create', [
            'routes' => TransferRoute::with('tradingCountry')->orderBy('sort_order')->orderBy('title')->get(),
            'spots' => TransferSpot::orderBy('sort_order')->orderBy('name')->get(),
            'vehicles' => TransferVehicle::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TransferBookingService $bookingService)
    {
        $data = $request->validate([
            'transfer_route_id' => 'nullable|exists:transfer_routes,id',
            'pickup_spot_id' => 'nullable|exists:transfer_spots,id',
            'dropoff_spot_id' => 'nullable|exists:transfer_spots,id',
            'pickup_custom' => 'nullable|string|max:255',
            'dropoff_custom' => 'nullable|string|max:255',
            'travel_date' => 'required|date',
            'pickup_time' => 'nullable|string|max:50',
            'flight_number' => 'nullable|string|max:100',
            'passengers' => 'required|integer|min:1|max:99',
            'vehicle_id' => 'nullable|exists:transfer_vehicles,id',
            'quoted_price' => 'nullable|numeric|min:0',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'notes' => 'nullable|string|max:2000',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'air_ticket' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if (
            empty($data['pickup_spot_id'])
            && empty(trim((string) ($data['pickup_custom'] ?? '')))
            && empty(trim((string) ($data['dropoff_custom'] ?? '')))
            && empty($data['dropoff_spot_id'])
        ) {
            return back()->withInput()->withErrors([
                'pickup_custom' => 'Enter pickup and drop-off (spot or custom text).',
            ]);
        }

        if (empty($data['pickup_spot_id']) && empty(trim((string) ($data['pickup_custom'] ?? '')))) {
            return back()->withInput()->withErrors(['pickup_custom' => 'Pickup location is required.']);
        }
        if (empty($data['dropoff_spot_id']) && empty(trim((string) ($data['dropoff_custom'] ?? '')))) {
            return back()->withInput()->withErrors(['dropoff_custom' => 'Drop-off location is required.']);
        }

        $booking = $bookingService->create(
            $data,
            $request->file('air_ticket'),
            $data['status']
        );

        return redirect()
            ->route('admin.transfer-bookings.show', $booking)
            ->with('success', 'Transfer booking created successfully.');
    }

    public function show(TransferBooking $transfer_booking)
    {
        $transfer_booking->load(['pickupSpot', 'dropoffSpot', 'vehicle', 'transferRoute.tradingCountry']);

        return view('admin.transfer.bookings.show', ['booking' => $transfer_booking]);
    }

    public function airTicket(TransferBooking $transfer_booking): BinaryFileResponse
    {
        $fullPath = TransferBookingService::resolveAirTicketPath($transfer_booking->air_ticket);

        abort_unless($fullPath, 404);

        return response()->file($fullPath);
    }

    public function hotelBooking(TransferBooking $transfer_booking): BinaryFileResponse
    {
        $fullPath = TransferBookingService::resolveStoredDocumentPath($transfer_booking->hotel_booking);

        abort_unless($fullPath, 404);

        return response()->file($fullPath);
    }

    public function update(Request $request, TransferBooking $transfer_booking)
    {
        $data = $request->validate([
            'status' => 'nullable|in:pending,assigned,vendor_confirmed,confirmed,completed,cancelled',
            'vendor_id' => 'nullable|exists:vendors,id',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'vehicle_number' => 'nullable|string|max:255',
            'vehicle_details' => 'nullable|string|max:255',
            'pickup_address' => 'nullable|string|max:255',
        ]);

        $oldStatus = $transfer_booking->status;

        // If vendor is being assigned/changed, automatically transition status to 'assigned'
        if (isset($data['vendor_id']) && $data['vendor_id'] != $transfer_booking->vendor_id) {
            $data['status'] = 'assigned';
        }

        $transfer_booking->update($data);

        // Send WhatsApp notifications if vendor changed
        if (isset($data['vendor_id']) && $transfer_booking->wasChanged('vendor_id')) {
            $vendor = $transfer_booking->vendor;
            if ($vendor) {
                $siteName = Setting::get('site_name', 'HolidayKart');
                $routeName = $transfer_booking->transferRoute ? $transfer_booking->transferRoute->title : 'Custom Route';
                $date = $transfer_booking->travel_date->format('d M Y');
                $time = trim((string) ($transfer_booking->pickup_time ?? ''));
                $pickup = $transfer_booking->pickupLabel();
                $dropoff = $transfer_booking->dropoffLabel();
                $paxLabel = $transfer_booking->passengersLabel();

                $msg = "Hello {$vendor->name},\n\n";
                $msg .= "A new booking has been assigned to you by {$siteName}! 🚗\n\n";
                $msg .= "• Reference: *{$transfer_booking->booking_ref}*\n";
                $msg .= "• Route: *{$routeName}*\n";
                $msg .= "• Pickup: *{$pickup}*\n";
                $msg .= "• Drop-off: *{$dropoff}*\n";
                $msg .= "• Date: {$date}".($time !== '' ? " at {$time}" : '')."\n";
                $msg .= "• Passengers: {$paxLabel}\n";
                if (! empty($transfer_booking->flight_number)) {
                    $msg .= "• Flight: {$transfer_booking->flight_number}\n";
                }

                $phone = $vendor->whatsapp_number ?: $vendor->phone;
                if ($phone) {
                    try {
                        WhatsappService::sendText($phone, $msg);
                    } catch (\Exception $e) {
                        Log::error('Failed to send vendor assignment whatsapp: '.$e->getMessage());
                    }
                }
            }
        }

        // Send WhatsApp notification if status changed to confirmed (Admin Confirmed)
        if ($transfer_booking->status === 'confirmed' && $oldStatus !== 'confirmed') {
            $siteName = Setting::get('site_name', 'HolidayKart');
            $routeName = $transfer_booking->transferRoute ? $transfer_booking->transferRoute->title : 'Custom Route';
            $date = $transfer_booking->travel_date->format('d M Y');

            $msg = "Hello {$transfer_booking->customer_name},\n\n";
            $msg .= "Great news! Your booking {$transfer_booking->booking_ref} has been confirmed. 🎉\n\n";
            $msg .= "• Route: *{$routeName}*\n";
            $msg .= "• Date: {$date} at {$transfer_booking->pickup_time}\n";
            $msg .= "• Passengers: {$transfer_booking->passengers}\n\n";

            if (! empty($transfer_booking->driver_name) && ! empty($transfer_booking->vehicle_number)) {
                $msg .= "Here are your driver and vehicle details: 🚗\n";
                $msg .= "• Driver Name: *{$transfer_booking->driver_name}*\n";
                if ($transfer_booking->driver_phone) {
                    $msg .= "• Driver Phone: *{$transfer_booking->driver_phone}*\n";
                }
                $msg .= "• Vehicle Number: *{$transfer_booking->vehicle_number}*\n";
                if ($transfer_booking->vehicle_details) {
                    $msg .= "• Vehicle Details: {$transfer_booking->vehicle_details}\n";
                }
                if ($transfer_booking->pickup_address) {
                    $msg .= "• Pickup Address: {$transfer_booking->pickup_address}\n";
                }
                $transfer_booking->update(['driver_details_sent' => true]);
            } else {
                $msg .= 'We will send the driver and vehicle details 2-3 hours before your pickup.';
            }
            $msg .= "\n\nThank you for choosing {$siteName}!";

            $phone = $transfer_booking->customer_whatsapp ?: $transfer_booking->customer_phone;
            try {
                WhatsappService::sendText($phone, $msg);
            } catch (\Exception $e) {
                Log::error('Failed to send customer confirmation whatsapp: '.$e->getMessage());
            }
        } elseif ($transfer_booking->status === 'confirmed' &&
            ! empty($transfer_booking->driver_name) &&
            ! empty($transfer_booking->vehicle_number) &&
            (! $transfer_booking->driver_details_sent || $transfer_booking->wasChanged('driver_name') || $transfer_booking->wasChanged('vehicle_number'))
        ) {
            // If it was already confirmed but driver details just got added/updated
            $siteName = Setting::get('site_name', 'HolidayKart');

            $msg = "Hello {$transfer_booking->customer_name},\n\n";
            $msg .= "Here are the driver and vehicle details for your transfer booking *{$transfer_booking->booking_ref}*: 🚗\n\n";
            $msg .= "• Driver Name: *{$transfer_booking->driver_name}*\n";
            if ($transfer_booking->driver_phone) {
                $msg .= "• Driver Phone: *{$transfer_booking->driver_phone}*\n";
            }
            $msg .= "• Vehicle Number: *{$transfer_booking->vehicle_number}*\n";
            if ($transfer_booking->vehicle_details) {
                $msg .= "• Vehicle Details: {$transfer_booking->vehicle_details}\n";
            }
            if ($transfer_booking->pickup_address) {
                $msg .= "• Pickup Address: {$transfer_booking->pickup_address}\n";
            }
            $msg .= "• Pickup Time: {$transfer_booking->pickup_time}\n\n";
            $msg .= "Your driver will meet you at the pickup location. Have a safe trip! Thank you for choosing {$siteName}.";

            $phone = $transfer_booking->customer_whatsapp ?: $transfer_booking->customer_phone;
            try {
                WhatsappService::sendText($phone, $msg);
                $transfer_booking->update(['driver_details_sent' => true]);
            } catch (\Exception $e) {
                Log::error('Failed to send driver details whatsapp: '.$e->getMessage());
            }
        }

        return back()->with('success', 'Booking updated successfully.');
    }

    public function resendWhatsapp(TransferBooking $transfer_booking)
    {
        $transfer_booking->loadMissing('transferRoute');
        $routeName = $transfer_booking->transferRoute?->title ?? 'Custom Route';
        $result = TransferBookingService::deliverBookingNotifications($transfer_booking, $routeName, false);

        if ($result['text_sent']) {
            return back()->with('success', 'WhatsApp message sent to '.$result['phone'].($result['pdf_sent'] ? ' (message + PDF).' : '. PDF failed: '.($result['error'] ?? 'unknown error')));
        }

        return back()->with('error', 'WhatsApp failed: '.($result['error'] ?? 'Could not send to '.($result['phone'] ?: 'invalid number')));
    }

    public function destroy(TransferBooking $transfer_booking)
    {
        $transfer_booking->delete();

        return redirect()->route('admin.transfer-bookings.index')->with('success', 'Booking deleted.');
    }
}
