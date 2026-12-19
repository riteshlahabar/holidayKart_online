@extends('layouts.frontend')

@section('title', 'Transfer Request Received')

@section('content')
<div class="container py-5 mb-100">
    <div class="row justify-content-center">
        <div class="col-lg-8 text-center">
            <div class="mb-4"><i class="bi bi-check-circle-fill text-success" style="font-size:4rem;"></i></div>
            <h2>Transfer Request Submitted</h2>
            <p class="text-muted">Reference: <strong>{{ $booking->booking_ref }}</strong></p>
            <p>Thank you, {{ $booking->customer_name }}. We have received your transfer request from <strong>{{ $booking->pickupLabel() }}</strong> to <strong>{{ $booking->dropoffLabel() }}</strong> on {{ $booking->travel_date->format('d M Y') }} for {{ $booking->passengersLabel() }}.</p>
            <p>Transport: <strong>{{ $booking->vehiclesSelectionLabel() }}</strong></p>
            <p>Our team will confirm availability and contact you on WhatsApp at <strong>{{ $booking->customer_phone }}</strong> shortly.</p>
            @if($booking->payment_status)
            <div class="alert alert-info mt-3 text-start">
                <p class="mb-1"><strong>Payment Status:</strong> <span class="badge {{ strtolower($booking->payment_status) === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $booking->payment_status }}</span></p>
                <p class="mb-1"><strong>Payment Method:</strong> {{ $booking->payment_method ?: 'N/A' }}</p>
                @if($booking->payment_transaction_id)
                <p class="mb-0"><strong>Transaction ID:</strong> {{ $booking->payment_transaction_id }}</p>
                @endif
            </div>
            @endif
            @if(\App\Support\BookingPdfAccess::canDownload($booking))
            <div class="mt-3"><a href="{{ route('transfer.pdf', $booking->booking_ref) }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a></div>
            @endif
            <a href="{{ route('home') }}" class="primary-btn1 mt-4 d-inline-block"><span>Back to Home</span><span>Back to Home</span></a>
        </div>
    </div>
</div>
@endsection
