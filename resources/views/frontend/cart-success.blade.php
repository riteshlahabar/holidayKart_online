@extends('layouts.frontend')

@section('title', 'Booking Submitted Successfully - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
<div class="cart-success-page py-5 bg-light d-flex align-items-center" style="min-height: 80vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm text-center p-5 rounded-4 border-top border-5 border-success">
                    <div class="card-body">
                        <div class="success-icon mb-4">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                        </div>
                        
                        <h1 class="text-dark mb-3">
                            {{ !empty($paymentSuccess) ? 'Payment Successful!' : 'Booking Request Submitted!' }}
                        </h1>
                        <p class="lead text-muted mb-4">
                            Thank you, <strong>{{ $name }}</strong>.
                            @if(!empty($paymentSuccess))
                                Your Razorpay payment was received and your booking(s) are confirmed. Details were sent to <strong>{{ $email }}</strong>.
                            @else
                                We have received your booking requests and sent a confirmation details email to <strong>{{ $email }}</strong>.
                            @endif
                        </p>

                        <div class="booking-items-list text-start p-4 bg-light rounded-3 mb-4 border text-dark">
                            <h5 class="mb-3 text-dark border-bottom pb-2"><i class="bi bi-card-list me-2"></i>Created Bookings</h5>
                            <ul class="list-unstyled mb-0">
                                @foreach($createdBookings as $b)
                                    <li class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <span class="badge bg-{{ $b['type'] === 'package' ? 'info' : 'primary' }} me-2">
                                                {{ strtoupper($b['type']) }}
                                            </span>
                                            <strong>{{ $b['title'] }}</strong>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="text-muted fw-bold">
                                                Ref: {{ $b['ref'] }}
                                            </div>
                                            <a href="{{ route(($b['type'] ?? '') === 'transfer' ? 'transfer.pdf' : 'booking.pdf', $b['ref']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
                                            @if(empty($paymentSuccess) && \App\Services\RazorpayService::isEnabled() && auth('customer')->check())
                                                @if(($b['type'] ?? '') === 'package')
                                                    <a href="{{ route('user.pay.booking', $b['ref']) }}" class="btn btn-sm btn-primary">Pay now</a>
                                                @elseif(($b['type'] ?? '') === 'transfer')
                                                    <a href="{{ route('user.pay.transfer', $b['ref']) }}" class="btn btn-sm btn-primary">Pay now</a>
                                                @endif
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <p class="text-muted small mb-4">
                            @if(!empty($paymentSuccess))
                                You can view your confirmed bookings anytime from My Bookings.
                            @else
                                Our team is currently reviewing your details. We will contact you via phone or WhatsApp shortly to confirm availability and proceed with any payment instructions.
                            @endif
                        </p>

                        <div class="d-flex justify-content-center gap-3">
                            <a href="{{ route('home') }}" class="primary-btn1"><span>Back to Home</span><span>Back to Home</span></a>
                            <a href="{{ route('packages') }}" class="primary-btn1 black-bg"><span>Explore More</span><span>Explore More</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
