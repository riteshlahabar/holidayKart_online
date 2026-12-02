<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\TravelPackage;
use App\Services\BookingService;
use App\Services\TransferBookingService;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
{
    protected $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function index(Request $request)
    {
        $query = Booking::with('package')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('booking_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('package_id')) {
            $query->where('package_id', $request->package_id);
        }

        if ($request->filled('status')) {
            $query->where('booking_status', ucfirst(strtolower($request->status)));
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('admin.bookings.index', compact('bookings'));
    }

    public function show($id)
    {
        $booking = Booking::with('package')->findOrFail($id);
        $packages = TravelPackage::orderBy('title')->get(['id', 'title', 'price', 'discount_price']);

        return view('admin.bookings.show', compact('booking', 'packages'));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:255',
            'package_id' => 'required|exists:travel_packages,id',
            'travel_date' => 'required|date',
            'persons' => 'required|integer|min:1',
            'total_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'booking_status' => 'required|in:Pending,Confirmed,Cancelled,Completed',
            'payment_status' => 'required|in:Pending,Paid,Refunded',
            'vendor_id' => 'nullable|exists:vendors,id',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'vehicle_number' => 'nullable|string|max:255',
            'vehicle_details' => 'nullable|string|max:255',
            'pickup_address' => 'nullable|string|max:255',
        ]);

        $booking = Booking::findOrFail($id);
        $oldStatus = $booking->booking_status;
        $oldVendorId = $booking->vendor_id;

        $this->bookingService->updateBooking($id, $data);

        $booking->refresh();

        // Send WhatsApp notification if vendor changed
        if (isset($data['vendor_id']) && $data['vendor_id'] != $oldVendorId) {
            $vendor = $booking->vendor;
            if ($vendor) {
                $siteName = Setting::get('site_name', 'HolidayKart');
                $packageName = $booking->package ? $booking->package->title : 'N/A';
                $date = $booking->travel_date->format('d M Y');

                $notes = (string) ($booking->notes ?? '');
                $pickupTime = null;
                if (preg_match('/Pickup\/Start\s*time:\s*([^\r\n]+)/i', $notes, $m)) {
                    $pickupTime = trim((string) ($m[1] ?? ''));
                }
                $paxBreakdown = null;
                if (preg_match('/Adults:\s*(\d+)\s*,\s*Children:\s*(\d+)\s*,\s*Infants:\s*(\d+)/i', $notes, $pm)) {
                    $paxBreakdown = sprintf(
                        'Adults %d, Children %d, Infants %d',
                        (int) ($pm[1] ?? 0),
                        (int) ($pm[2] ?? 0),
                        (int) ($pm[3] ?? 0)
                    );
                }

                $msg = "Hello {$vendor->name},\n\n";
                $msg .= "A new Package Booking has been assigned to you by {$siteName}! 🎒\n\n";
                $msg .= "• Booking ID: *{$booking->booking_id}*\n";
                $msg .= "• Package: *{$packageName}*\n";
                $msg .= "• Date: {$date}".($pickupTime ? " at {$pickupTime}" : '')."\n";
                $msg .= "• Guests: {$booking->persons}".($paxBreakdown ? " ({$paxBreakdown})" : '')."\n";
                if (! empty($booking->activity_meta['selected_service_mode'])) {
                    $msg .= '• Service: '.strtoupper((string) $booking->activity_meta['selected_service_mode'])."\n";
                }
                if (! empty($booking->activity_meta['route_title'])) {
                    $msg .= "• Route: {$booking->activity_meta['route_title']}\n";
                }
                if (! empty($booking->flight_number)) {
                    $msg .= "• Flight: {$booking->flight_number}\n";
                }
                if (! empty($booking->hotel_name)) {
                    $msg .= "• Hotel: {$booking->hotel_name}\n";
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

        // Send customer confirmation if status changed to Confirmed
        if ($booking->booking_status === 'Confirmed' && $oldStatus !== 'Confirmed') {
            $siteName = Setting::get('site_name', 'HolidayKart');
            $packageName = $booking->package ? $booking->package->title : 'N/A';
            $date = $booking->travel_date->format('d M Y');

            $msg = "Hello {$booking->customer_name},\n\n";
            $msg .= "Your Package Booking {$booking->booking_id} has been confirmed! 🎉\n\n";
            $msg .= "• Package: *{$packageName}*\n";
            $msg .= "• Date: {$date}\n";
            $msg .= "• Guests: {$booking->persons}\n\n";
            $msg .= "Thank you for choosing {$siteName}!";

            try {
                WhatsappService::sendText($booking->phone, $msg);
            } catch (\Exception $e) {
                Log::error('Failed to send customer confirmation whatsapp: '.$e->getMessage());
            }
        }

        return back()->with('success', 'Booking updated successfully.');
    }

    public function sendDriverDetails(Request $request, $id)
    {
        $data = $request->validate([
            'driver_name' => 'required|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'vehicle_number' => 'nullable|string|max:255',
            'vehicle_details' => 'nullable|string|max:255',
            'pickup_address' => 'nullable|string|max:255',
        ]);

        $booking = Booking::with('package')->findOrFail($id);
        $booking->fill($data)->save();

        $phone = trim((string) $booking->phone);
        if ($phone === '') {
            return back()->with('error', 'Cannot send driver details — this booking has no customer phone number.');
        }

        $siteName = Setting::get('site_name', 'HolidayKart');
        $packageName = $booking->package ? $booking->package->title : 'your booking';
        $date = $booking->travel_date ? $booking->travel_date->format('d M Y') : '';

        $msg = "Hello {$booking->customer_name},\n\n";
        $msg .= "Here are the driver and vehicle details for your booking *{$booking->booking_id}* ({$packageName}): 🚗\n\n";
        $msg .= "• Driver Name: *{$booking->driver_name}*\n";
        if ($booking->driver_phone) {
            $msg .= "• Driver Phone: *{$booking->driver_phone}*\n";
        }
        if ($booking->vehicle_number) {
            $msg .= "• Vehicle Number: *{$booking->vehicle_number}*\n";
        }
        if ($booking->vehicle_details) {
            $msg .= "• Vehicle: {$booking->vehicle_details}\n";
        }
        if ($booking->pickup_address) {
            $msg .= "• Pickup Point: {$booking->pickup_address}\n";
        }
        if ($date) {
            $msg .= "• Travel Date: {$date}\n";
        }
        $msg .= "\nYour driver will meet you at the pickup location. Have a safe trip! Thank you for choosing {$siteName}.";

        $result = WhatsappService::sendTextDetailed($phone, $msg);

        if ($result['success']) {
            $booking->update(['driver_details_sent' => true]);

            return back()->with('success', 'Driver details sent to customer on WhatsApp ('.$result['phone'].').');
        }

        return back()->with('error', 'Driver details saved, but WhatsApp failed: '.($result['error'] ?? 'Unknown error.'));
    }

    public function sendMessage(Request $request, $id)
    {
        $data = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $booking = Booking::findOrFail($id);

        $phone = trim((string) $booking->phone);
        if ($phone === '') {
            return back()->with('error', 'Cannot send message — this booking has no customer phone number.');
        }

        $result = WhatsappService::sendTextDetailed($phone, $data['message']);

        if ($result['success']) {
            return back()->with('success', 'Message sent to customer on WhatsApp ('.$result['phone'].').');
        }

        return back()->with('error', 'WhatsApp failed: '.($result['error'] ?? 'Unknown error.'));
    }

    public function document($id, $type)
    {
        $allowed = ['air_ticket', 'hotel_booking', 'passport_front', 'passport_back', 'pan_card_registration'];
        abort_unless(in_array($type, $allowed, true), 404);

        $booking = Booking::findOrFail($id);
        $storedPath = $booking->{$type} ?? null;
        abort_unless($storedPath, 404);

        $fullPath = TransferBookingService::resolveStoredDocumentPath($storedPath);
        abort_unless($fullPath, 404);

        return response()->file($fullPath);
    }

    public function export()
    {
        [$callback, $headers] = $this->bookingService->getCsvExport();

        return response()->stream($callback, 200, $headers);
    }
}
