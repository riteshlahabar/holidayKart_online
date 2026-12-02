<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\TransferBooking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransferBookingMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;

    public function __construct(TransferBooking $booking)
    {
        $this->booking = $booking->loadMissing('transferRoute.tradingCountry');
    }

    public function envelope(): Envelope
    {
        $siteName = Setting::get('site_name', 'HolidayKart');

        return new Envelope(
            subject: 'Transfer Booking Confirmation - '.$this->booking->booking_ref.' | '.$siteName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.transfer-booking',
        );
    }

    public function attachments(): array
    {
        $logo = Setting::get('site_logo');
        $siteName = Setting::get('site_name', 'HolidayKart');
        $email = Setting::get('contact_email', 'info@holidaykart.com');
        $phone = Setting::get('contact_phone', '+916289684135');
        $address = Setting::get('contact_address', 'Jaipur, Rajasthan, India');

        $pdf = Pdf::loadView('pdf.transfer-ticket', [
            'booking' => $this->booking,
            'logo' => $logo,
            'siteName' => $siteName,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
        ]);

        return [
            Attachment::fromData(fn () => $pdf->output(), "transfer_{$this->booking->booking_ref}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
