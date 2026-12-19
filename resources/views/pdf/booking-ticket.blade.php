<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Booking Confirmation - {{ $booking->booking_id }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    @php
        $package = $booking->package;
        $meta = $booking->activity_meta ?? [];
        $isCustom = !empty($meta['is_custom']);
        $fmt = fn($amount) => \App\Support\CurrencyFormatter::formatPdfForBooking($booking, $amount);
        $chargeCode = strtoupper(\App\Support\CurrencyFormatter::codeForBooking($booking));
        $displayCode = strtoupper((string) $booking->display_currency_code);
        $persons = max(1, (int) $booking->persons);
    @endphp
    <div class="footer">
        Thank you for choosing {{ $siteName }}! We wish you a safe and memorable journey.<br>
        For any queries or modifications, please contact us at {{ $email }} or {{ $phone }}.
    </div>

    @include('pdf.partials.header')

    <h2 class="title">Booking Confirmation Ticket</h2>
    @if($displayCode !== '' && $displayCode !== $chargeCode)
    <p class="currency-note">Prices shown in {{ $displayCode }} (approximate). Booking is charged in {{ $chargeCode }}.</p>
    @endif

    <table class="details-table">
        <tr>
            <th colspan="2">Customer Details</th>
            <th colspan="2">Booking Details</th>
        </tr>
        <tr>
            <td><strong>Name:</strong></td>
            <td>{{ $booking->customer_name }}</td>
            <td><strong>Booking ID:</strong></td>
            <td>#{{ $booking->booking_id }}</td>
        </tr>
        <tr>
            <td><strong>Email:</strong></td>
            <td>{{ $booking->email }}</td>
            <td><strong>Booking Date:</strong></td>
            <td>{{ $booking->created_at->timezone('Asia/Kolkata')->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td><strong>Phone:</strong></td>
            <td>{{ $booking->phone }}</td>
            <td><strong>Travel Date:</strong></td>
            <td>{{ $booking->travel_date->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td><strong>Booking Status:</strong></td>
            <td>{{ ucfirst((string) $booking->booking_status) }}</td>
            <td><strong>Payment Status:</strong></td>
            <td>{{ ucfirst((string) ($booking->payment_status ?: 'Pending')) }}</td>
        </tr>
    </table>

    @if($isCustom)
    <p style="font-size: 13px; margin: 0 0 8px;">
        <strong>{{ $meta['title'] ?? 'Custom Package' }}</strong>
        <span class="muted">| Guests: {{ $booking->persons }}</span>
    </p>
    @include('pdf.partials.custom-itinerary')
    @else
    <table class="details-table">
        <thead>
            <tr>
                <th>Package Description</th>
                <th class="center">Guests</th>
                <th class="right">Unit Price</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $package->title ?? 'N/A' }}</strong><br>
                    <span class="muted">Location: {{ $package->location ?? 'N/A' }} | Duration: {{ $package->duration ?? 'N/A' }}</span>
                    @if(($meta['booking_type'] ?? 'full') === 'ticket_only')
                    <br><span class="muted">Booking: Entry Ticket Only</span>
                    @endif
                    @if(!empty($meta['selected_service_mode']))
                    <br><span class="muted">Service: {{ strtoupper($meta['selected_service_mode']) }}</span>
                    @endif
                    @if(!empty($meta['route_title']))
                    <br><span class="muted">Route: {{ $meta['route_title'] }}</span>
                    @endif
                    @if(!empty($meta['selected_spots']))
                    <br><span class="muted">Add-ons: {{ implode(', ', $meta['selected_spots']) }}</span>
                    @endif
                </td>
                <td class="center">{{ $booking->persons }}</td>
                {{-- Before tax and discounts, so it matches the subtotal below. --}}
                <td class="right">{{ $fmt(round($summary['subtotal'] / $persons, 2)) }}</td>
                <td class="right">{{ $fmt($summary['subtotal']) }}</td>
            </tr>
        </tbody>
    </table>
    @endif

    @include('pdf.partials.price-summary')

    @if($booking->notes)
    <div class="notes">
        <strong>Special Instructions:</strong>
        <p>{!! nl2br(e($booking->notes)) !!}</p>
    </div>
    @endif
</body>
</html>
