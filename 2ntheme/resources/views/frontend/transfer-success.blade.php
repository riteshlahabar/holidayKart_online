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
            <a href="{{ route('home') }}" class="primary-btn1 mt-4 d-inline-block"><span>Back to Home</span><span>Back to Home</span></a>
        </div>
    </div>
</div>
@endsection
