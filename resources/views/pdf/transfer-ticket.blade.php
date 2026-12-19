<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Transfer Confirmation - {{ $booking->booking_ref }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    @php
        $fmt = fn($amount) => \App\Support\CurrencyFormatter::formatPdfForTransferBooking($booking, $amount);
    @endphp
    <div class="footer">
        Thank you for booking your transfer with {{ $siteName }}!<br>
        For any queries or updates regarding your transfer, please contact us at {{ $email }} or {{ $phone }}.
    </div>

    @include('pdf.partials.header')

    <h2 class="title">Transfer Booking Confirmation</h2>

    <table class="details-table">
        <tr>
            <th colspan="2">Customer Details</th>
            <th colspan="2">Booking Details</th>
        </tr>
        <tr>
            <td><strong>Name:</strong></td>
            <td>{{ $booking->customer_name }}</td>
            <td><strong>Booking Ref:</strong></td>
            <td>{{ $booking->booking_ref }}</td>
        </tr>
        <tr>
            <td><strong>Email:</strong></td>
            <td>{{ $booking->customer_email }}</td>
            <td><strong>Booking Date:</strong></td>
            <td>{{ $booking->created_at->timezone('Asia/Kolkata')->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td><strong>Phone:</strong></td>
            <td>{{ $booking->customer_phone }}</td>
            <td><strong>Travel Date:</strong></td>
            <td>{{ $booking->travel_date->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td><strong>Booking Status:</strong></td>
            <td><span style="text-transform: uppercase; font-weight: bold; color: {{ $booking->status === 'confirmed' ? '#2e7d32' : '#e65100' }}">{{ $booking->status }}</span></td>
            <td><strong>Payment Status:</strong></td>
            <td>{{ ucfirst((string) ($booking->payment_status ?: 'Pending')) }}</td>
        </tr>
    </table>

    <table class="details-table">
        <thead>
            <tr>
                <th colspan="2">Transfer Route Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="width: 30%;"><strong>Route:</strong></td>
                <td>{{ $booking->transferRoute->title ?? 'Custom Route' }}</td>
            </tr>
            <tr>
                <td><strong>Pickup Location:</strong></td>
                <td>{{ $booking->pickupLabel() }}</td>
            </tr>
            <tr>
                <td><strong>Drop-off Location:</strong></td>
                <td>{{ $booking->dropoffLabel() }}</td>
            </tr>
            <tr>
                <td><strong>Date &amp; Time:</strong></td>
                <td>{{ $booking->travel_date->format('d-m-Y') }} at {{ $booking->pickup_time }} HRS</td>
            </tr>
            @if($booking->flight_number)
            <tr>
                <td><strong>Flight Number:</strong></td>
                <td>{{ $booking->flight_number }}</td>
            </tr>
            @endif
            <tr>
                <td><strong>Passengers:</strong></td>
                <td>{{ $booking->passengersLabel() }}</td>
            </tr>
            <tr>
                <td><strong>Transport Type:</strong></td>
                <td>{{ $booking->vehiclesSelectionLabel() }}</td>
            </tr>
        </tbody>
    </table>

    @include('pdf.partials.price-summary')

    @if($booking->notes)
    <div class="notes">
        <strong>Special Instructions / Notes:</strong>
        <p>{!! nl2br(e($booking->notes)) !!}</p>
    </div>
    @endif
</body>
</html>
