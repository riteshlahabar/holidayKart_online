<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Support\BookingPriceSummary;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;

/** Builds the ticket PDFs shared by the website download, email and WhatsApp. */
class BookingPdfService
{
    public static function make(Booking|TransferBooking $booking): PdfDocument
    {
        $isTransfer = $booking instanceof TransferBooking;

        $booking->loadMissing($isTransfer
            ? ['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry', 'vehicle']
            : ['package.tradingCountry']);

        return Pdf::loadView($isTransfer ? 'pdf.transfer-ticket' : 'pdf.booking-ticket', [
            'booking' => $booking,
            'summary' => BookingPriceSummary::for($booking),
            'logo' => Setting::get('site_logo'),
            'siteName' => Setting::get('site_name', 'HolidayKart'),
            'email' => Setting::get('contact_email', 'info@holidaykart.com'),
            'phone' => Setting::get('contact_phone', '+916289684135'),
            'address' => Setting::get('contact_address', 'Jaipur, Rajasthan, India'),
        ]);
    }
}
