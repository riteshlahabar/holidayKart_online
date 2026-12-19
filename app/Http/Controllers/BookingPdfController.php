<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Services\BookingPdfService;
use App\Support\BookingPdfAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BookingPdfController extends Controller
{
    public function booking(Request $request, string $bookingId): Response
    {
        return $this->ticket($request, Booking::where('booking_id', $bookingId)->first(), $bookingId);
    }

    public function transfer(Request $request, string $bookingRef): Response
    {
        return $this->ticket($request, TransferBooking::where('booking_ref', $bookingRef)->first(), $bookingRef);
    }

    private function ticket(Request $request, Booking|TransferBooking|null $booking, string $ref): Response
    {
        if ($booking && BookingPdfAccess::allows($request, $booking)) {
            return BookingPdfService::make($booking)->stream($ref.'.pdf');
        }

        // Same answer whether or not the reference exists, so references cannot be probed.
        if (! Auth::guard('customer')->check()) {
            return redirect()->guest(route('user.login'));
        }

        abort(404);
    }
}
