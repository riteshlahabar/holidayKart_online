<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\TransferBooking;
use App\Services\BookingPdfService;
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
        $pdf = BookingPdfService::make($this->booking);

        return [
            Attachment::fromData(fn () => $pdf->output(), "transfer_{$this->booking->booking_ref}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
