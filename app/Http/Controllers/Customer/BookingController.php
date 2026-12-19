<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CustomPackageSave;
use App\Models\TransferBooking;
use App\Services\CustomPackageDraftService;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function index(CustomPackageDraftService $drafts)
    {
        $customer = Auth::guard('customer')->user();

        CustomPackageSave::pruneExpired();

        $packageBookings = Booking::with('package')
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere(function ($q2) use ($customer) {
                        $q2->whereNull('customer_id')->where('email', $customer->email);
                    });
            })
            ->latest()
            ->get();

        $transferBookings = TransferBooking::with(['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry'])
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere(function ($q2) use ($customer) {
                        $q2->whereNull('customer_id')->where('customer_email', $customer->email);
                    });
            })
            ->latest()
            ->get();

        $savedCustomPackages = CustomPackageSave::query()
            ->where('customer_id', $customer->id)
            ->active()
            ->latest()
            ->get();

        $customPackageDraft = $drafts->activeFor($customer);

        return view('frontend.user.bookings', compact(
            'customer',
            'packageBookings',
            'transferBookings',
            'savedCustomPackages',
            'customPackageDraft'
        ));
    }
}
