@extends('layouts.frontend')

@section('title', 'Booking #' . $booking->booking_id . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
    <div class="breadcrumb-section four user-auth-banner">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('user.bookings') }}">My Bookings</a></li>
                    <li>#{{ $booking->booking_id }}</li>
                </ul>
                <h1>Booking Details</h1>
                <p class="banner-subtitle">Reference #{{ $booking->booking_id }}</p>
            </div>
        </div>
    </div>

    <div class="user-bookings-section mb-100 mt-60">
        <div class="container">
            <div class="border rounded shadow-sm p-4 p-md-5 bg-white">
                @include('frontend.partials.booking-details-card', ['booking' => $booking, 'showPdf' => true])
            </div>
            <div class="mt-4">
                <a href="{{ route('user.bookings') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to My Bookings</a>
            </div>
        </div>
    </div>
@endsection
