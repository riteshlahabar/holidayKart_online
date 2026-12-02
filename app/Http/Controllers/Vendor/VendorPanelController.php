<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\TransferBooking;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorPanelController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('vendor')->check()) {
            return redirect()->route('vendor.bookings');
        }
        return view('vendor.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::guard('vendor')->attempt($credentials, $request->has('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('vendor.bookings'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('vendor')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('vendor.login');
    }

    public function bookings()
    {
        $vendor = Auth::guard('vendor')->user();

        if ($vendor->vendor_type === 'both') {
            $transferBookings = TransferBooking::where('vendor_id', $vendor->id)
                ->with(['pickupSpot', 'dropoffSpot', 'transferRoute'])
                ->latest()
                ->paginate(10, ['*'], 'transfers');

            $packageBookings = Booking::where('vendor_id', $vendor->id)
                ->with('package')
                ->latest()
                ->paginate(10, ['*'], 'activities');

            return view('vendor.bookings_both', compact('transferBookings', 'packageBookings'));
        }

        if ($vendor->handlesPackage()) {
            $bookings = Booking::where('vendor_id', $vendor->id)
                ->with('package')
                ->latest()
                ->paginate(15);

            return view('vendor.bookings_package', compact('bookings'));
        }

        $bookings = TransferBooking::where('vendor_id', $vendor->id)
            ->with(['pickupSpot', 'dropoffSpot', 'transferRoute'])
            ->latest()
            ->paginate(15);

        return view('vendor.bookings', compact('bookings'));
    }

    public function accept(TransferBooking $booking)
    {
        $vendor = Auth::guard('vendor')->user();
        if ($booking->vendor_id !== $vendor->id || ! $vendor->handlesTransfer()) {
            abort(403);
        }

        if ($booking->status === 'assigned') {
            $booking->update(['status' => 'vendor_confirmed']);

            return back()->with('success', 'Booking accepted successfully.');
        }

        return back()->with('error', 'Booking cannot be accepted in its current state.');
    }

    public function reject(TransferBooking $booking)
    {
        $vendor = Auth::guard('vendor')->user();
        if ($booking->vendor_id !== $vendor->id || ! $vendor->handlesTransfer()) {
            abort(403);
        }

        if ($booking->status === 'assigned') {
            // Revert back to pending, clear the assigned vendor
            $booking->update([
                'status' => 'pending',
                'vendor_id' => null,
            ]);

            return back()->with('success', 'Booking assignment rejected successfully.');
        }

        return back()->with('error', 'Booking cannot be rejected in its current state.');
    }

    public function acceptPackage(Booking $booking)
    {
        $vendor = Auth::guard('vendor')->user();
        if ($booking->vendor_id !== $vendor->id || ! $vendor->handlesPackage()) {
            abort(403);
        }

        // package bookings use booking_status (Pending, Confirmed, Cancelled, Completed)
        // Let's use 'Confirmed' when vendor accepts, or support status flow
        if (strtolower($booking->booking_status) === 'pending') {
            $booking->update(['booking_status' => 'Confirmed']);

            return back()->with('success', 'Booking accepted successfully.');
        }

        return back()->with('error', 'Booking cannot be accepted in its current state.');
    }

    public function rejectPackage(Booking $booking)
    {
        $vendor = Auth::guard('vendor')->user();
        if ($booking->vendor_id !== $vendor->id || ! $vendor->handlesPackage()) {
            abort(403);
        }

        if (strtolower($booking->booking_status) === 'pending') {
            // Clear vendor assignment and revert back
            $booking->update([
                'vendor_id' => null,
            ]);

            return back()->with('success', 'Booking assignment rejected successfully.');
        }

        return back()->with('error', 'Booking cannot be rejected in its current state.');
    }
}
