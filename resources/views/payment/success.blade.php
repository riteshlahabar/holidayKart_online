@extends('layouts.frontend')

@section('title', 'Payment Successful - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
<div class="py-5 bg-light d-flex align-items-center" style="min-height: 70vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm text-center p-5 rounded-4 border-top border-5 border-success">
                    <div class="card-body">
                        <i class="bi bi-check-circle-fill text-success mb-3" style="font-size: 4rem;"></i>
                        <h1 class="h3 mb-3">Payment Successful</h1>
                        <p class="lead text-muted mb-4">
                            Thank you{{ $session->customer_name ? ', ' . $session->customer_name : '' }}.
                            Your Razorpay payment was received and your booking is confirmed.
                        </p>
                        @if(!empty($session->cart_payload['ref']))
                            <p class="mb-4"><strong>Reference:</strong> {{ $session->cart_payload['ref'] }}</p>
                        @endif
                        @if($session->razorpay_payment_id)
                            <p class="small text-muted mb-4">Transaction ID: {{ $session->razorpay_payment_id }}</p>
                        @endif
                        @if(!empty($session->cart_payload['ref']) && auth('customer')->check())
                            <p class="mb-4"><a href="{{ route($session->type === \App\Models\PaymentSession::TYPE_TRANSFER ? 'transfer.pdf' : 'booking.pdf', $session->cart_payload['ref']) }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a></p>
                        @endif
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <a href="{{ route('user.bookings') }}" class="primary-btn1"><span>My Bookings</span><span>My Bookings</span></a>
                            <a href="{{ route('home') }}" class="primary-btn1 black-bg"><span>Home</span><span>Home</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
