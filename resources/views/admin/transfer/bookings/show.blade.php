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
.admin-transfer-sidebar-col::-webkit-scrollbar {
    width: 6px;
}
.admin-transfer-sidebar-col::-webkit-scrollbar-track {
    background: transparent;
}
.admin-transfer-sidebar-col::-webkit-scrollbar-thumb {
    background: rgba(1, 47, 99, 0.18);
    border-radius: 3px;
}
.admin-transfer-sidebar-col::-webkit-scrollbar-thumb:hover {
    background: rgba(1, 47, 99, 0.3);
}

/* Keep the right sidebar visible on desktop; scroll inside it when tall */
@media (min-width: 992px) {
    .admin-transfer-sidebar-col {
        position: sticky;
        top: 96px; /* below the admin top navbar */
        max-height: calc(100vh - 120px);
        overflow-y: auto;
        padding-bottom: 12px;
    }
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
        position: static;
        max-height: none;
        overflow: visible;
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
                <div class="row g-3">
                    <!-- Route & Locations -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt text-primary me-2"></i>Route Details</h6>
                            <div class="mb-2">
                                <small class="text-muted d-block">Route</small>
                                <strong>{{ $booking->transferRoute ? $booking->transferRoute->title : 'Custom' }}</strong>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Pickup</small>
                                <strong>{{ $booking->pickupLabel() }}</strong>
                            </div>
                            <div>
                                <small class="text-muted d-block">Drop-off</small>
                                <strong>{{ $booking->dropoffLabel() }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Date & Time -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event text-primary me-2"></i>Schedule</h6>
                            <div class="mb-2">
                                <small class="text-muted d-block">Travel Date</small>
                                <strong>{{ $booking->travel_date->format('d M Y') }}</strong>
                            </div>
                            @if($booking->transferRoute?->category === 'intercity')
                            <div class="mb-2">
                                <small class="text-muted d-block">Time Slot</small>
                                <strong>{{ $booking->pickup_time ?: '—' }}</strong>
                            </div>
                            @else
                            <div class="mb-2">
                                <small class="text-muted d-block">Pickup Time</small>
                                <strong>{{ $booking->pickup_time ?: '—' }}</strong>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Flight</small>
                                <strong>{{ $booking->flight_number ?: '—' }}</strong>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Passengers & Transport -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-people text-primary me-2"></i>Passengers & Transport</h6>
                            <div class="mb-2">
                                <small class="text-muted d-block">Passengers</small>
                                <strong>{{ $booking->passengersLabel() }}</strong>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Transport Selection</small>
                                <strong>{{ $booking->vehiclesSelectionLabel() }}</strong>
                            </div>
                            @if($booking->vehicle)
                            <div class="mb-2">
                                <small class="text-muted d-block">Primary Vehicle Record</small>
                                <strong>{{ $booking->vehicle->name }}</strong>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Pricing & Payment -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-credit-card text-primary me-2"></i>Payment Details</h6>
                            
                            <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                <span class="text-muted">Quoted Price</span>
                                <strong>{{ \App\Support\CurrencyFormatter::formatForTransferBooking($booking, $booking->quoted_price ?? ($booking->transferRoute ? $booking->transferRoute->price : 0)) }}</strong>
                            </div>
                            
                            @if(($booking->tax_amount ?? 0) > 0)
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Subtotal</span>
                                <strong>{{ \App\Support\CurrencyFormatter::formatForTransferBooking($booking, $booking->subtotal_amount ?? 0) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                <span class="text-muted">Tax</span>
                                <strong>{{ \App\Support\CurrencyFormatter::formatForTransferBooking($booking, $booking->tax_amount) }}</strong>
                            </div>
                            @endif

                            @php
                                $trfBaseTotal = (float) ($booking->quoted_price ?? ($booking->transferRoute ? $booking->transferRoute->price : 0));
                                $trfBaseSubtotal = (float) ($booking->subtotal_amount ?? 0);
                                $trfBaseTax = (float) ($booking->tax_amount ?? 0);
                                $trfInrTotal = \App\Support\ExchangeRateService::convert($trfBaseTotal, $booking->currencyCode(), 'INR');
                                $trfInrSubtotal = $trfBaseSubtotal > 0 ? \App\Support\ExchangeRateService::convert($trfBaseSubtotal, $booking->currencyCode(), 'INR') : 0;
                                $trfInrTax = $trfBaseTax > 0 ? \App\Support\ExchangeRateService::convert($trfBaseTax, $booking->currencyCode(), 'INR') : 0;
                            @endphp
                            <div class="mt-2 p-2 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small fw-semibold text-success">₹ INR Equivalent</span>
                                    <span class="fw-bold text-success">₹{{ number_format($trfInrTotal, 0) }}</span>
                                </div>
                                @if($trfBaseSubtotal > 0)
                                <div class="d-flex justify-content-between small text-muted mt-1">
                                    <span>Subtotal</span>
                                    <span>₹{{ number_format($trfInrSubtotal, 0) }}</span>
                                </div>
                                @endif
                                @if($trfBaseTax > 0)
                                <div class="d-flex justify-content-between small text-muted">
                                    <span>Tax</span>
                                    <span>₹{{ number_format($trfInrTax, 0) }}</span>
                                </div>
                                @endif
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="text-muted">Status</span>
                                <span class="badge {{ strtolower($booking->payment_status) === 'paid' ? 'bg-success' : 'bg-warning text-dark' }} px-2 py-1">{{ $booking->payment_status ?? 'Pending' }}</span>
                            </div>
                            
                            @if($booking->payment_method)
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="text-muted">Method</span>
                                <strong class="text-dark">{{ $booking->payment_method }}</strong>
                            </div>
                            @endif
                            
                            @if($booking->payment_transaction_id)
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="text-muted flex-shrink-0 me-3">Txn ID</span>
                                <strong class="text-dark text-end" style="word-break: break-all;">{{ $booking->payment_transaction_id }}</strong>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($booking->notes)
                <div class="mt-4 p-3 bg-warning-subtle rounded border border-warning-subtle text-dark">
                    <strong><i class="bi bi-journal-text me-2"></i>Notes</strong><br>
                    {!! nl2br(e($booking->notes)) !!}
                </div>
                @endif
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header">Customer</div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width:48px;height:48px;font-size:1.5rem;">
                        <i class="bi bi-person"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold fs-5">{{ $booking->customer_name }}</h6>
                        <div class="text-muted small"><i class="bi bi-envelope me-1"></i>{{ $booking->customer_email }}</div>
                    </div>
                </div>
                <div class="p-3 bg-light rounded mb-3 border">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block mb-1">WhatsApp / Phone</small>
                            <strong class="fs-6">{{ $booking->customer_phone ?: '—' }}</strong>
                        </div>
                        <i class="bi bi-whatsapp text-success fs-3"></i>
                    </div>
                </div>
                @if($booking->customer_phone)
                <form action="{{ route('admin.transfer-bookings.resend-whatsapp', $booking) }}" method="POST" onsubmit="return confirm('Resend WhatsApp booking bill to {{ $booking->customer_phone }}?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-success w-100">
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

        @php
            $baseCode = $booking->currencyCode();
            $totalAmt  = (float) ($booking->quoted_price ?? 0);
            $subAmt    = (float) ($booking->subtotal_amount ?? 0);
            $taxAmt    = (float) ($booking->tax_amount ?? 0);
            $allCurrencies = [
                'THB' => ['name' => 'Thai Baht',           'flag' => '🇹🇭'],
                'INR' => ['name' => 'Indian Rupee',       'flag' => '🇮🇳'],
                'USD' => ['name' => 'US Dollar',           'flag' => '🇺🇸'],
                'EUR' => ['name' => 'Euro',                'flag' => '🇪🇺'],
                'GBP' => ['name' => 'British Pound',       'flag' => '🇬🇧'],
                'AUD' => ['name' => 'Australian Dollar',   'flag' => '🇦🇺'],
                'SGD' => ['name' => 'Singapore Dollar',    'flag' => '🇸🇬'],
                'AED' => ['name' => 'UAE Dirham',          'flag' => '🇦🇪'],
                'MYR' => ['name' => 'Malaysian Ringgit',   'flag' => '🇲🇾'],
                'JPY' => ['name' => 'Japanese Yen',        'flag' => '🇯🇵'],
            ];
            $conversions = [];
            foreach ($allCurrencies as $code => $meta) {
                $sym = \App\Support\ExchangeRateService::symbol($code);
                $conversions[$code] = [
                    'name' => $meta['name'],
                    'flag' => $meta['flag'],
                    'symbol' => $sym,
                    'subtotal' => $subAmt > 0 ? \App\Support\ExchangeRateService::convert($subAmt, $baseCode, $code) : 0,
                    'tax' => $taxAmt > 0 ? \App\Support\ExchangeRateService::convert($taxAmt, $baseCode, $code) : 0,
                    'total' => \App\Support\ExchangeRateService::convert($totalAmt, $baseCode, $code),
                ];
            }
        @endphp
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-currency-exchange me-1"></i>Payment in other currencies</span>
                <span class="badge bg-secondary-subtle text-secondary small">Base: {{ $baseCode }}</span>
            </div>
            <div class="card-body pb-2">
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">View in Currency</label>
                    <select class="form-select form-select-sm" id="transfer-currency-selector">
                        @foreach($conversions as $code => $data)
                            <option value="{{ $code }}" {{ $code === 'INR' ? 'selected' : '' }}>
                                {{ $data['flag'] }} {{ $code }} — {{ $data['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="transfer-currency-display">
                    @foreach($conversions as $code => $data)
                    <div class="transfer-currency-block" data-code="{{ $code }}" style="{{ $code !== 'INR' ? 'display:none;' : '' }}">
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted small">Total Amount</span>
                            <span class="fw-bold text-success fs-6">
                                {{ $data['symbol'] }} {{ number_format($data['total'], 0) }}
                            </span>
                        </div>
                        @if($subAmt > 0)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted small">Subtotal (before tax)</span>
                            <span class="fw-semibold">
                                {{ $data['symbol'] }} {{ number_format($data['subtotal'], 0) }}
                            </span>
                        </div>
                        @endif
                        @if($taxAmt > 0)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted small">Tax</span>
                            <span class="fw-semibold">
                                {{ $data['symbol'] }} {{ number_format($data['tax'], 0) }}
                            </span>
                        </div>
                        @endif
                        @if($code !== $baseCode)
                        <div class="pt-2 text-center">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Converted from {{ $baseCode }} {{ number_format($totalAmt, 0) }} at live rates
                            </small>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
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

@section('scripts')
<script>
(function () {
    var sel = document.getElementById('transfer-currency-selector');
    if (!sel) return;
    sel.addEventListener('change', function () {
        document.querySelectorAll('.transfer-currency-block').forEach(function (el) {
            el.style.display = (el.dataset.code === sel.value) ? '' : 'none';
        });
    });
})();
</script>
@endsection
