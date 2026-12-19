@extends('layouts.frontend')

@section('title', 'My Bookings - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
    <div class="breadcrumb-section four user-auth-banner">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>My Bookings</li>
                </ul>
                <h1>My Bookings</h1>
                <p class="banner-subtitle">Your tour packages and airport transfers in one dashboard.</p>
            </div>
        </div>
    </div>

    <div class="user-bookings-section mb-100 mt-60">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success mb-4">{{ session('success') }}</div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <p class="text-muted mb-0">Signed in as <strong>{{ $customer->name }}</strong> ({{ $customer->email }})</p>
                </div>
                <form action="{{ route('user.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Sign Out</button>
                </form>
            </div>

            @if($customPackageDraft)
                <div class="user-bookings-block mb-5">
                    <div class="border rounded-3 p-3 bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h3 class="mb-2"><i class="bi bi-hourglass-split me-2"></i>Continue your customise booking</h3>
                            <p class="text-muted small mb-0">
                                You stopped at: <strong>{{ $customPackageDraft->isPlanStep() ? 'Transfers & activities' : 'Trip details' }}</strong>
                                · Last saved {{ $customPackageDraft->updated_at->timezone('Asia/Kolkata')->format('d-m-Y H:i') }}
                                · Kept until {{ $customPackageDraft->expires_at->timezone('Asia/Kolkata')->format('d-m-Y') }}
                            </p>
                        </div>
                        <a href="{{ route('packages', ['tab' => 'customize']) }}" class="btn btn-primary">Continue</a>
                    </div>
                </div>
            @endif

            @if(isset($savedCustomPackages) && $savedCustomPackages->isNotEmpty())
                <div class="user-bookings-block mb-5">
                    <h3 class="mb-2"><i class="bi bi-bookmark-heart me-2"></i>Saved Custom Packages</h3>
                    <p class="text-muted small mb-3">Each save is valid for 7 days, then it is auto-deleted.</p>
                    <div class="row g-3">
                        @foreach($savedCustomPackages as $saved)
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100 bg-white">
                                    <div class="d-flex justify-content-between gap-2 mb-2">
                                        <strong>{{ $saved->title }}</strong>
                                        <span class="badge bg-warning text-dark">Valid for {{ $saved->daysRemaining() }} day{{ $saved->daysRemaining() === 1 ? '' : 's' }}</span>
                                    </div>
                                    <p class="small text-muted mb-2">
                                        Travel date {{ $saved->travel_date->format('d M Y') }}
                                        · {{ $saved->days }} day{{ $saved->days > 1 ? 's' : '' }}
                                        · {{ $saved->adults }} adult{{ $saved->adults !== 1 ? 's' : '' }}
                                    </p>
                                    <p class="mb-3">
                                        {{ $saved->currency_symbol }}{{ number_format((float) $saved->total_amount, 2) }}
                                        <span class="text-muted small">{{ $saved->currency_code }}</span>
                                    </p>
                                    <p class="small mb-3">Auto-deletes on {{ $saved->expires_at->format('d M Y') }}.</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ route('packages', ['tab' => 'customize', 'save' => $saved->id]) }}" class="btn btn-sm btn-primary">Continue</a>
                                        <a href="{{ route('packages.custom.save.pdf', $saved) }}" class="btn btn-sm btn-outline-secondary">Download PDF</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="user-bookings-block mb-5">
                <h3 class="mb-3"><i class="bi bi-suitcase-lg me-2"></i>Tour Package Bookings</h3>
                @if($packageBookings->isEmpty())
                    <div class="user-bookings-empty p-4 border rounded text-center text-muted">
                        <p class="mb-2">No tour package bookings on your account yet.</p>
                        <a href="{{ route('packages') }}" class="primary-btn1">
                            <span>Browse Packages</span>
                            <span>Browse Packages</span>
                        </a>
                    </div>
                @else
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Booking ID</th>
                                    <th>Package</th>
                                    <th>Travel Date</th>
                                    <th>Guests</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($packageBookings as $booking)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-primary">#{{ $booking->booking_id }}</td>
                                        <td>
                                            {{ $booking->package->title ?? 'N/A' }}
                                            @if($booking->email && $booking->email !== $customer->email)
                                                <br><small class="text-muted">Traveler: {{ $booking->email }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $booking->travel_date->format('d M Y') }}</td>
                                        <td>{{ $booking->persons }}</td>
                                        <td>{{ \App\Support\CurrencyFormatter::formatInrForBooking($booking, $booking->total_amount) }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ ucfirst($booking->booking_status) }}</span>
                                            <span class="badge bg-light text-muted border ms-1">{{ ucfirst($booking->payment_status) }}</span>
                                        </td>
                                        <td class="pe-4">
                                            <a href="{{ route('booking.pdf', $booking->booking_id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
                                            @if(\App\Services\RazorpayService::isEnabled() && strtolower((string) $booking->payment_status) !== 'paid')
                                                <a href="{{ route('user.pay.booking', $booking->booking_id) }}" class="btn btn-sm btn-primary">Pay now</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="user-bookings-block">
                <h3 class="mb-3"><i class="bi bi-car-front me-2"></i>Transfer Bookings</h3>
                @if($transferBookings->isEmpty())
                    <div class="user-bookings-empty p-4 border rounded text-center text-muted">
                        <p class="mb-2">No transfer bookings on your account yet.</p>
                        <a href="{{ route('transfer') }}" class="primary-btn1">
                            <span>Book a Transfer</span>
                            <span>Book a Transfer</span>
                        </a>
                    </div>
                @else
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Reference</th>
                                    <th>Route</th>
                                    <th>Date</th>
                                    <th>Passengers</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th class="pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transferBookings as $booking)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-primary">#{{ $booking->booking_ref }}</td>
                                        <td>
                                            {{ $booking->pickupLabel() }}
                                            <i class="bi bi-arrow-right mx-1"></i>
                                            {{ $booking->dropoffLabel() }}
                                            @if($booking->customer_email && $booking->customer_email !== $customer->email)
                                                <br><small class="text-muted">Traveler: {{ $booking->customer_email }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $booking->travel_date->format('d M Y') }}</td>
                                        <td>{{ $booking->passengers }}</td>
                                        <td>{{ \App\Support\CurrencyFormatter::formatForTransferBooking($booking, $booking->quoted_price ?? 0) }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ ucfirst($booking->status ?? 'pending') }}</span>
                                            <span class="badge bg-light text-muted border ms-1">{{ ucfirst($booking->payment_status ?? 'Pending') }}</span>
                                        </td>
                                        <td class="pe-4">
                                            <a href="{{ route('transfer.pdf', $booking->booking_ref) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
                                            @if(\App\Services\RazorpayService::isEnabled() && strtolower((string) ($booking->payment_status ?? 'Pending')) !== 'paid')
                                                <a href="{{ route('user.pay.transfer', $booking->booking_ref) }}" class="btn btn-sm btn-primary">Pay now</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
