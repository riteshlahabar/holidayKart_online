<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

/**
 * Tickets hold personal details, so a booking reference alone must not open one.
 * Allowed: the signed link we send out, the customer who owns the booking, the
 * browser session that made it, and admin staff who may see bookings.
 */
class BookingPdfAccess
{
    private const SESSION_KEY = 'booking_pdf_refs';

    /** Works without login, for WhatsApp. Signed without the host so a proxy or domain change cannot break it. */
    public static function signedUrl(Booking|TransferBooking $booking): string
    {
        [$route, $parameter] = $booking instanceof TransferBooking
            ? ['transfer.pdf', 'booking_ref']
            : ['booking.pdf', 'booking_id'];

        return url(URL::signedRoute($route, [$parameter => self::ref($booking)], null, false));
    }

    /** Let the current browser download tickets for bookings it has just made. */
    public static function remember(string ...$refs): void
    {
        $known = session(self::SESSION_KEY, []);

        session([self::SESSION_KEY => array_slice(array_values(array_unique([...$known, ...$refs])), -50)]);
    }

    public static function allows(Request $request, Booking|TransferBooking $booking): bool
    {
        return $request->hasValidSignature(false) || self::canDownload($booking);
    }

    public static function canDownload(Booking|TransferBooking $booking): bool
    {
        return in_array(self::ref($booking), session(self::SESSION_KEY, []), true)
            || self::ownedByCustomer($booking)
            || (bool) Auth::guard('web')->user()?->hasPermission('bookings');
    }

    /** Same rule as the My Bookings list: own bookings, or guest bookings under the same email. */
    private static function ownedByCustomer(Booking|TransferBooking $booking): bool
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return false;
        }

        if ($booking->customer_id !== null) {
            return (int) $booking->customer_id === (int) $customer->id;
        }

        $email = $booking instanceof TransferBooking ? $booking->customer_email : $booking->email;

        return strcasecmp((string) $email, (string) $customer->email) === 0;
    }

    private static function ref(Booking|TransferBooking $booking): string
    {
        return (string) ($booking instanceof TransferBooking ? $booking->booking_ref : $booking->booking_id);
    }
}
