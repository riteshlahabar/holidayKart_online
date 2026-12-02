@extends('layouts.frontend')

@section('title', 'Booking Confirmed - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Your travel package booking has been confirmed with HolidayKart.')

@section('content')

    {{-- Page Banner --}}
    <div class="inner-banner-section">
        <div class="container">
            <div class="inner-banner-content">
                <h1>Booking Confirmed!</h1>
                <ul class="bread-crumb">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Booking Success</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Booking Success Section --}}
    <div class="booking-success-section mb-100 mt-60">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <div class="booking-success-card text-center p-5 border rounded shadow-sm">

                        {{-- Success Icon --}}
                        <div class="success-icon mb-4">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:90px; height:90px; background:linear-gradient(135deg, #4CAF50, #2E7D32);">
                                <i class="bi bi-check-lg text-white" style="font-size:40px;"></i>
                            </div>
                        </div>

                        <h2 class="mb-2">Booking Request Received!</h2>
                        <p class="text-muted mb-4">Thank you, <strong>{{ $booking->customer_name }}</strong>! We've received your booking request and our team will contact you shortly to confirm the details.</p>

                        {{-- Booking Details --}}
                        <div class="booking-details bg-light p-4 rounded text-start mb-4">
                            <h5 class="mb-3 text-center">Booking Summary</h5>
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <td class="text-muted fw-semibold" style="width:40%;">Booking ID</td>
                                    <td><strong class="text-primary">#{{ $booking->booking_id }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Package</td>
                                    <td><strong>{{ $booking->package->title ?? 'N/A' }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Customer</td>
                                    <td>{{ $booking->customer_name }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Email</td>
                                    <td>{{ $booking->email }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Phone</td>
                                    <td>{{ $booking->phone }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Travel Date</td>
                                    <td>{{ \Carbon\Carbon::parse($booking->travel_date)->format('d M Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Persons</td>
                                    <td>{{ $booking->persons }} Person(s)</td>
                                </tr>
                                @if($booking->package)
                                <tr>
                                    <td class="text-muted fw-semibold">Estimated Total</td>
                                    <td><strong class="text-success">₹{{ number_format($booking->package->price * $booking->persons) }}</strong></td>
                                </tr>
                                @endif
                            </table>
                        </div>

                        {{-- Status Badge --}}
                        <div class="mb-4">
                            @if(strtolower((string) $booking->payment_status) === 'paid')
                                <span class="badge bg-success px-4 py-2 fs-6">
                                    <i class="bi bi-check2-circle me-2"></i>Paid &amp; Confirmed
                                </span>
                            @else
                                <span class="badge bg-warning text-dark px-4 py-2 fs-6">
                                    <i class="bi bi-clock-history me-2"></i>Status: Pending Confirmation
                                </span>
                            @endif
                        </div>

                        @if(\App\Services\RazorpayService::isEnabled() && strtolower((string) $booking->payment_status) !== 'paid' && auth('customer')->check())
                            <div class="mb-4">
                                <a href="{{ route('user.pay.booking', $booking->booking_id) }}" class="primary-btn1">
                                    <span>Pay now with Razorpay</span>
                                    <span>Pay now with Razorpay</span>
                                </a>
                            </div>
                        @endif

                        {{-- What's Next --}}
                        <div class="whats-next bg-light p-4 rounded text-start mb-4">
                            <h6 class="mb-3"><i class="bi bi-info-circle-fill text-primary me-2"></i>What happens next?</h6>
                            <ul class="list-unstyled mb-0">
                                @if(strtolower((string) $booking->payment_status) === 'paid')
                                    <li class="mb-2"><i class="bi bi-1-circle text-primary me-2"></i>Your payment was received successfully.</li>
                                    <li class="mb-2"><i class="bi bi-2-circle text-primary me-2"></i>Our team will share trip details shortly.</li>
                                    <li><i class="bi bi-3-circle text-primary me-2"></i>Get ready for your amazing journey!</li>
                                @else
                                    <li class="mb-2"><i class="bi bi-1-circle text-primary me-2"></i>Our team will review your booking request.</li>
                                    <li class="mb-2"><i class="bi bi-2-circle text-primary me-2"></i>You'll receive a confirmation call/email within 24 hours.</li>
                                    <li class="mb-2"><i class="bi bi-3-circle text-primary me-2"></i>Payment details will be shared upon confirmation.</li>
                                    <li><i class="bi bi-4-circle text-primary me-2"></i>Get ready for your amazing journey!</li>
                                @endif
                            </ul>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="d-flex gap-3 justify-content-center flex-wrap">
                            <a href="{{ route('home') }}" class="primary-btn1">
                                <span><i class="bi bi-house me-2"></i>Back to Home</span>
                                <span><i class="bi bi-house me-2"></i>Back to Home</span>
                            </a>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', \App\Models\Setting::get('contact_phone', '+916289684135')) }}?text={{ urlencode('Hi, I just made a booking #' . $booking->booking_id . ' for ' . ($booking->package->title ?? 'a package') . '. Please confirm.') }}" target="_blank" class="btn btn-success">
                                <i class="bi bi-whatsapp me-2"></i>WhatsApp Us
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
