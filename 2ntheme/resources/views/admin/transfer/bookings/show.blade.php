@extends('layouts.admin')
@section('page-title', 'Transfer #' . $booking->booking_ref)

@section('styles')
<style>
.admin-transfer-show-layout {
    align-items: flex-start;
}
.admin-transfer-sidebar-col {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.transfer-air-ticket-card .card-body {
    padding: 16px;
}
.transfer-air-ticket-card__preview {
    background: #f8f9fb;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    padding: 12px;
    text-align: center;
}
.transfer-air-ticket-card__img {
    width: 100%;
    max-height: 320px;
    object-fit: contain;
    border-radius: 8px;
    background: #fff;
    border: 1px solid #dee2e6;
    display: block;
    margin: 0 auto;
}
.transfer-air-ticket-card__pdf {
    width: 100%;
    height: 280px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: #fff;
}
.transfer-trip-details p:last-child {
    margin-bottom: 0;
}
@media (max-width: 991px) {
    .admin-transfer-sidebar-col {
        margin-top: 0;
    }
}
</style>
@endsection

@section('content')
@include('admin.transfer._nav')
<div class="row admin-transfer-show-layout g-4">
    <div class="col-lg-8">
        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Trip</span>
                <span class="badge bg-light text-dark border">#{{ $booking->booking_ref }}</span>
            </div>
            <div class="card-body transfer-trip-details">
                @if($booking->transferRoute)
                <p><strong>Route:</strong> {{ $booking->transferRoute->title }}</p>
                <p><strong>Quoted price:</strong> ฿{{ number_format($booking->quoted_price ?? $booking->transferRoute->price, 0) }}</p>
                @if(($booking->tax_amount ?? 0) > 0)
                <p><strong>Subtotal:</strong> ฿{{ number_format($booking->subtotal_amount ?? 0, 0) }} · <strong>Tax:</strong> ฿{{ number_format($booking->tax_amount, 0) }}</p>
                @endif
                @elseif($booking->quoted_price)
                <p><strong>Quoted price:</strong> ฿{{ number_format($booking->quoted_price, 0) }}</p>
                @if(($booking->tax_amount ?? 0) > 0)
                <p><strong>Subtotal:</strong> ฿{{ number_format($booking->subtotal_amount ?? 0, 0) }} · <strong>Tax:</strong> ฿{{ number_format($booking->tax_amount, 0) }}</p>
                @endif
                @endif
                <p><strong>Pickup:</strong> {{ $booking->pickupLabel() }}</p>
                <p><strong>Drop-off:</strong> {{ $booking->dropoffLabel() }}</p>
                <p><strong>Date:</strong> {{ $booking->travel_date->format('d M Y') }} @if($booking->pickup_time) at {{ $booking->pickup_time }}@endif</p>
                @if($booking->transferRoute?->category === 'intercity')
                <p><strong>Time slot:</strong> {{ $booking->pickup_time ?: '—' }}</p>
                @else
                <p><strong>Time:</strong> {{ $booking->pickup_time ?: '—' }}</p>
                <p><strong>Flight:</strong> {{ $booking->flight_number ?: '—' }}</p>
                @endif
                <p><strong>Passengers:</strong> {{ $booking->passengersLabel() }}</p>
                <p><strong>Transport:</strong> {{ $booking->vehiclesSelectionLabel() }}</p>
                @if($booking->vehicle)
                <p class="text-muted small mb-0">Primary vehicle record: {{ $booking->vehicle->name }}</p>
                @endif
                @if($booking->notes)<p class="mt-3 mb-0"><strong>Notes:</strong> {{ $booking->notes }}</p>@endif
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header">Customer</div>
            <div class="card-body">
                <p class="mb-3">
                    {{ $booking->customer_name }}<br>
                    {{ $booking->customer_email }}<br>
                    <i class="bi bi-whatsapp me-1"></i><strong>WhatsApp:</strong> {{ $booking->customer_phone ?: '—' }}
                </p>
                @if($booking->customer_phone)
                <form action="{{ route('admin.transfer-bookings.resend-whatsapp', $booking) }}" method="POST" onsubmit="return confirm('Resend WhatsApp booking bill to {{ $booking->customer_phone }}?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success w-100">
                        <i class="bi bi-whatsapp me-1"></i> Resend WhatsApp Bill
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4 admin-transfer-sidebar-col">
        <div class="card card-custom">
            <div class="card-header">Update Booking & Assignment</div>
            <div class="card-body">
                <form action="{{ route('admin.transfer-bookings.update', $booking) }}" method="POST">@csrf @method('PUT')
                
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Booking Status</label>
                    <select name="status" class="form-select">
                        @foreach(['pending' => 'Pending', 'assigned' => 'Assigned to Vendor', 'vendor_confirmed' => 'Vendor Confirmed', 'confirmed' => 'Admin Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $sVal => $sLabel)
                        <option value="{{ $sVal }}" {{ $booking->status === $sVal ? 'selected' : '' }}>{{ $sLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Assign Vendor</label>
                    <select name="vendor_id" class="form-select">
                        <option value="">-- Unassigned --</option>
                        @foreach($booking->eligibleVendors() as $vendor)
                        <option value="{{ $vendor->id }}" {{ $booking->vendor_id === $vendor->id ? 'selected' : '' }}>{{ $vendor->name }} ({{ $vendor->vehicles_count ?? $vendor->vehicles()->count() }} vehicles)</option>
                        @endforeach
                    </select>
                    @if($booking->vendor)
                        <div class="text-success small mt-1"><i class="bi bi-check-circle me-1"></i>Assigned: {{ $booking->vendor->name }}</div>
                    @endif
                </div>

                <h6 class="border-top pt-3 mt-3 fw-semibold">Driver &amp; Vehicle Details</h6>
                <p class="text-muted small">Sent to customer 2–3 hours before pickup.</p>
                
                <div class="mb-2">
                    <label class="form-label small text-muted mb-1">Driver Name</label>
                    <input type="text" name="driver_name" class="form-control form-control-sm" value="{{ $booking->driver_name }}" placeholder="e.g. John Doe">
                </div>

                <div class="mb-2">
                    <label class="form-label small text-muted mb-1">Driver Phone</label>
                    <input type="text" name="driver_phone" class="form-control form-control-sm" value="{{ $booking->driver_phone }}" placeholder="e.g. +66 81 234 5678">
                </div>

                <div class="mb-2">
                    <label class="form-label small text-muted mb-1">Vehicle Number</label>
                    <input type="text" name="vehicle_number" class="form-control form-control-sm" value="{{ $booking->vehicle_number }}" placeholder="e.g. 3กข 1234">
                </div>

                <div class="mb-2">
                    <label class="form-label small text-muted mb-1">Vehicle Details</label>
                    <input type="text" name="vehicle_details" class="form-control form-control-sm" value="{{ $booking->vehicle_details }}" placeholder="e.g. Toyota Commuter (White)">
                </div>

                <div class="mb-3">
                    <label class="form-label small text-muted mb-1">Pickup Address</label>
                    <input type="text" name="pickup_address" class="form-control form-control-sm" value="{{ $booking->pickup_address }}" placeholder="e.g. Hotel Main Lobby, Gate 3">
                </div>

                @if($booking->driver_details_sent)
                    <div class="alert alert-success py-1 px-2 small mb-3">
                        <i class="bi bi-send-check me-1"></i> Driver details already sent.
                    </div>
                @else
                    <div class="alert alert-warning py-1 px-2 small mb-3">
                        <i class="bi bi-clock-history me-1"></i> Driver details not sent yet.
                    </div>
                @endif

                <button class="btn btn-primary w-100">Save Booking</button>
                </form>
            </div>
        </div>

        @if($booking->air_ticket)
        <div class="card card-custom transfer-air-ticket-card">
            <div class="card-header">Air ticket</div>
            <div class="card-body">
                <div class="transfer-air-ticket-card__preview">
                    @if($booking->airTicketIsImage())
                        <a href="{{ $booking->airTicketUrl() }}" target="_blank" rel="noopener">
                            <img src="{{ $booking->airTicketUrl() }}" alt="Air ticket for {{ $booking->booking_ref }}" class="transfer-air-ticket-card__img">
                        </a>
                    @elseif($booking->airTicketIsPdf())
                        <embed src="{{ $booking->airTicketUrl() }}#toolbar=0" type="application/pdf" class="transfer-air-ticket-card__pdf">
                    @else
                        <p class="text-muted small mb-0">Uploaded file attached to this booking.</p>
                    @endif
                </div>
                <a href="{{ $booking->airTicketUrl() }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary w-100 mt-3">
                    @if($booking->airTicketIsPdf())
                        Open PDF
                    @else
                        Open full size
                    @endif
                </a>
            </div>
        </div>
        @endif

        @if($booking->hotel_booking)
        <div class="card card-custom mt-3 transfer-air-ticket-card">
            <div class="card-header">Hotel Booking</div>
            <div class="card-body">
                <div class="transfer-air-ticket-card__preview">
                    @if($booking->hotelBookingIsImage())
                        <a href="{{ $booking->hotelBookingUrl() }}" target="_blank" rel="noopener">
                            <img src="{{ $booking->hotelBookingUrl() }}" alt="Hotel booking for {{ $booking->booking_ref }}" class="transfer-air-ticket-card__img">
                        </a>
                    @elseif($booking->hotelBookingIsPdf())
                        <embed src="{{ $booking->hotelBookingUrl() }}#toolbar=0" type="application/pdf" class="transfer-air-ticket-card__pdf">
                    @else
                        <p class="text-muted small mb-0">Uploaded file attached to this booking.</p>
                    @endif
                </div>
                <a href="{{ $booking->hotelBookingUrl() }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary w-100 mt-3">
                    @if($booking->hotelBookingIsPdf())
                        Open PDF
                    @else
                        Open full size
                    @endif
                </a>
            </div>
        </div>
        @endif

        @php
            $identityDocs = [
                'Passport Front' => $booking->passport_front,
                'Passport Back' => $booking->passport_back,
                'PAN Card Registration' => $booking->pan_card_registration,
            ];
            $hasIdentityDocs = collect($identityDocs)->filter()->isNotEmpty();
        @endphp
        @if($hasIdentityDocs)
        <div class="card card-custom mt-3">
            <div class="card-header">Identity documents</div>
            <div class="card-body">
                @foreach($identityDocs as $label => $path)
                    @if($path)
                    <div class="mb-3 {{ !$loop->last ? 'pb-3 border-bottom' : '' }}">
                        <div class="small fw-semibold mb-2">{{ $label }}</div>
                        @if($booking->documentIsImage($path))
                            <a href="{{ $booking->documentUrl($path) }}" target="_blank" rel="noopener">
                                <img src="{{ $booking->documentUrl($path) }}" alt="{{ $label }}" class="transfer-air-ticket-card__img">
                            </a>
                        @elseif($booking->documentIsPdf($path))
                            <embed src="{{ $booking->documentUrl($path) }}#toolbar=0" type="application/pdf" class="transfer-air-ticket-card__pdf">
                        @endif
                        <a href="{{ $booking->documentUrl($path) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary w-100 mt-2">
                            Open {{ $label }}
                        </a>
                    </div>
                    @endif
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
<a href="{{ route('admin.transfer-bookings.index') }}" class="btn btn-light mt-3">← Back</a>
@endsection
