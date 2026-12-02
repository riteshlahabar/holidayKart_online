<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\TravelPackage;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\TransferBooking;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'destinations' => Destination::count(),
            'hotels' => Hotel::count(),
            'packages' => TravelPackage::count(),
            'bookings' => Booking::count(),
            'transfer_bookings' => TransferBooking::count(),
            'transfer_pending' => TransferBooking::where('status', 'pending')->count(),
            'revenue' => Booking::where('booking_status', 'Confirmed')
                                ->orWhere('payment_status', 'Paid')
                                ->sum('total_amount'),
            'inquiries' => Inquiry::count(),
        ];

        $recentBookings = Booking::with('package')->latest()->take(5)->get();
        $recentTransferBookings = TransferBooking::with(['transferRoute', 'pickupSpot', 'dropoffSpot'])
            ->latest()
            ->take(5)
            ->get();
        $recentInquiries = Inquiry::latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentBookings', 'recentTransferBookings', 'recentInquiries'));
    }
}
