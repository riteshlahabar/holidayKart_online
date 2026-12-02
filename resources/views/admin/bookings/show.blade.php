@extends('layouts.admin')

@section('title', 'Booking Details')
@section('page-title', 'Booking #' . $booking->booking_id)

@section('styles')
<style>
    /* Scoped design system — reuses the admin's navy accent (#012f63); no second accent. */
    .booking-page {
        --hk-navy: #012f63;
        --hk-navy-soft: #eaf1fa;
        --hk-line: #edf2f9;
        --hk-ink: #2b303a;
        --hk-muted: #7c8ba1;
    }
    .booking-page .num { font-variant-numeric: tabular-nums; }

    /* Glanceable summary strip */
    .booking-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 1px;
        background: var(--hk-line);
        border: 1px solid var(--hk-line);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 1.25rem;
        box-shadow: 0 6px 18px rgba(1, 47, 99, .04);
    }
    .booking-summary__item { background: #fff; padding: .85rem 1.1rem; }
    .booking-summary__label {
        font-size: .66rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        font-weight: 600;
        color: var(--hk-muted);
        margin-bottom: .2rem;
    }
    .booking-summary__value {
        font-weight: 700;
        color: var(--hk-ink);
        font-size: .95rem;
        line-height: 1.25;
    }
    .booking-summary__value.total { color: var(--hk-navy); }

    /* Grouped form sections */
    .booking-section {
        position: relative;
        border: 1px solid #eef0f4;
        border-radius: 12px;
        padding: 1.15rem 1.25rem 1.25rem;
        margin-bottom: 1.1rem;
        background: #fff;
        transition: box-shadow .2s ease, border-color .2s ease;
    }
    .booking-section:hover {
        border-color: #dbe4f0;
        box-shadow: 0 8px 22px rgba(1, 47, 99, .05);
    }
    .booking-section-title {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        font-weight: 700;
        color: var(--hk-navy);
        margin-bottom: .9rem;
        display: flex;
        align-items: center;
        gap: .45rem;
    }
    .booking-section-title i { font-size: 1rem; }

    .driver-status-pill {
        font-size: .72rem;
        font-weight: 600;
        padding: .3rem .7rem;
        border-radius: 999px;
    }

    /* Tactile buttons */
    .booking-page .btn { transition: transform .12s ease, box-shadow .2s ease, background-color .15s ease, border-color .15s ease; }
    .booking-page .btn:hover { box-shadow: 0 6px 14px rgba(1, 47, 99, .12); }
    .booking-page .btn:active { transform: translateY(1px); box-shadow: none; }
    .booking-page .btn-success {
        --bs-btn-bg: #1a7f47; --bs-btn-border-color: #1a7f47;
        --bs-btn-hover-bg: #166a3b; --bs-btn-hover-border-color: #166a3b;
        --bs-btn-active-bg: #135c33; --bs-btn-active-border-color: #135c33;
    }

    /* Sticky insight column on wide screens */
    @media (min-width: 992px) {
        .booking-sidebar {
            position: sticky;
            top: 20px;
            max-height: calc(100vh - 40px);
            overflow-y: auto;
            padding-bottom: 12px;
        }
    }

    .booking-sidebar {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .booking-doc-preview {
        background: #f8f9fb;
        border: 1px solid #e9ecef;
        border-radius: 10px;
        padding: 10px;
        text-align: center;
    }
    .booking-doc-preview__img {
        width: 100%;
        max-height: 220px;
        object-fit: contain;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #dee2e6;
        display: block;
        margin: 0 auto;
    }
    .booking-doc-preview__pdf {
        width: 100%;
        height: 220px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        background: #fff;
    }
</style>
@endsection

@section('content')
<div class="row g-4 booking-page">
    <div class="col-lg-8">
        {{-- Glanceable booking summary --}}
        @php
            $summaryCurrency = $booking->package ? $booking->package->currencySymbol() : '₹';
        @endphp
        <div class="booking-summary">
            <div class="booking-summary__item">
                <div class="booking-summary__label">Customer</div>
                <div class="booking-summary__value">{{ $booking->customer_name }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Travel Date</div>
                <div class="booking-summary__value num">{{ $booking->travel_date->format('d M Y') }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Guests</div>
                <div class="booking-summary__value num">{{ $booking->persons }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Total</div>
                <div class="booking-summary__value total num">{{ $summaryCurrency }}{{ number_format((float) $booking->total_amount, 0) }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Payment</div>
                <div class="booking-summary__value">{{ $booking->payment_status }}</div>
            </div>
        </div>

        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-pencil-square me-1"></i> Edit Booking</span>
                <span class="badge py-1.5 px-3 rounded-pill badge-{{ strtolower($booking->booking_status) }}">
                    {{ $booking->booking_status }}
                </span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.bookings.update', $booking->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="booking-section">
                        <div class="booking-section-title"><i class="bi bi-person-vcard"></i> Customer Details</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="customer_name" value="{{ old('customer_name', $booking->customer_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Booking Reference</label>
                            <input type="text" class="form-control bg-light" value="{{ $booking->booking_id }}" readonly>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" class="form-control" name="email" value="{{ old('email', $booking->email) }}" placeholder="customer@email.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="phone" value="{{ old('phone', $booking->phone) }}" required>
                        </div>
                    </div>
                    </div>

                    <div class="booking-section">
                        <div class="booking-section-title"><i class="bi bi-box-seam"></i> Package &amp; Schedule</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Travel Package <span class="text-danger">*</span></label>
                            <select class="form-select" name="package_id" required>
                                @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" {{ (int) old('package_id', $booking->package_id) === $pkg->id ? 'selected' : '' }}>
                                    {{ $pkg->title }} — {{ $pkg->currencySymbol() }}{{ number_format($pkg->discount_price ?? $pkg->price) }}/person
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Travel Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="travel_date" value="{{ old('travel_date', $booking->travel_date->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                    </div>

                    <div class="booking-section">
                        <div class="booking-section-title"><i class="bi bi-cash-coin"></i> Pricing</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Number of Guests <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="persons" min="1" value="{{ old('persons', $booking->persons) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Unit Price / Guest (actual)</label>
                            @php
                                use App\Support\ExchangeRateService;
                                // Use the stored unit price from activity_meta (already has 4% markup baked in),
                                // fall back to the raw package price only if not available.
                                $unitPrice = !empty($booking->activity_meta['unit_price'])
                                    ? (float) $booking->activity_meta['unit_price']
                                    : ($booking->package ? (float)($booking->package->discount_price ?? $booking->package->price) : 0);
                                $currSym  = $booking->package ? $booking->package->currencySymbol() : '₹';
                                $currCode = $booking->package ? $booking->package->currencyCode() : 'INR';
                                $showInr  = $currCode !== 'INR';
                                $storedRate = !empty($booking->activity_meta['exchange_rate']) ? (float) $booking->activity_meta['exchange_rate'] : null;
                                if (!$storedRate && in_array($booking->booking_id, ['HK-E4FD96', 'HK-51B104', 'HK-E88BF7', 'HK-BE7553'])) {
                                    $storedRate = 2.866293;
                                }
                                $unitInr  = $showInr ? ($storedRate ? $unitPrice * $storedRate : ExchangeRateService::convert($unitPrice, $currCode, 'INR')) : null;
                            @endphp
                            <input type="text" class="form-control bg-light num" value="{{ $currSym }}{{ number_format($unitPrice, 0) }}" readonly>
                            <div class="form-text small text-muted num">
                                {{ $currSym }}{{ number_format($unitPrice, 0) }} × {{ $booking->persons }} = {{ $currSym }}{{ number_format($unitPrice * $booking->persons, 0) }}
                            </div>
                            @if($showInr && $unitInr)
                            <div class="mt-1">
                                <span class="badge bg-success-subtle text-success fw-normal" style="font-size:0.78rem;">
                                    ≈ ₹{{ number_format($unitInr, 0) }} / guest (INR)
                                </span>
                            </div>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Total Amount ({{ $currCode }}) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control num" name="total_amount" min="0" step="0.01" value="{{ old('total_amount', $booking->total_amount) }}" required>
                            @if($booking->tax_amount > 0)
                            <div class="form-text small text-muted">
                                Subtotal: {{ $currSym }}{{ number_format($booking->subtotal_amount, 0) }} + Tax: {{ $currSym }}{{ number_format($booking->tax_amount, 0) }}
                                @if($booking->tax_breakdown)
                                    @foreach($booking->tax_breakdown as $line)
                                        <br>{{ $line['name'] ?? 'Tax' }} ({{ number_format($line['percentage'] ?? 0, 2) }}%): {{ $currSym }}{{ number_format($line['amount'] ?? 0, 0) }}
                                    @endforeach
                                @endif
                            </div>
                            @elseif($booking->subtotal_amount > 0)
                            <div class="form-text small text-muted">
                                Subtotal: {{ $currSym }}{{ number_format($booking->subtotal_amount, 0) }} (no tax)
                            </div>
                            @endif
                            @if($showInr)
                            @php
                                $totalInr    = $storedRate ? (float)$booking->total_amount * $storedRate : ExchangeRateService::convert((float)$booking->total_amount,   $currCode, 'INR');
                                $subtotalInr = $storedRate ? (float)$booking->subtotal_amount * $storedRate : ExchangeRateService::convert((float)$booking->subtotal_amount, $currCode, 'INR');
                                $taxInr      = $storedRate ? (float)$booking->tax_amount * $storedRate : ExchangeRateService::convert((float)$booking->tax_amount,     $currCode, 'INR');
                            @endphp
                            <div class="mt-2 p-2 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small fw-semibold text-success">₹ INR Equivalent</span>
                                    <span class="fw-bold text-success num">₹{{ number_format($totalInr, 0) }}</span>
                                </div>
                                @if($booking->subtotal_amount > 0)
                                <div class="d-flex justify-content-between small text-muted mt-1">
                                    <span>Subtotal</span>
                                    <span>₹{{ number_format($subtotalInr, 0) }}</span>
                                </div>
                                @endif
                                @if($booking->tax_amount > 0)
                                <div class="d-flex justify-content-between small text-muted">
                                    <span>Tax</span>
                                    <span>₹{{ number_format($taxInr, 0) }}</span>
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                    </div>

                    <div class="booking-section">
                        <div class="booking-section-title"><i class="bi bi-chat-left-text"></i> Notes &amp; Vendor</div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Customer Notes / Special Request</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Optional remarks from customer">{{ old('notes', $booking->notes) }}</textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Assign Package Vendor</label>
                        <select class="form-select" name="vendor_id">
                            <option value="">-- Unassigned --</option>
                            @foreach($booking->eligibleVendors() as $vendor)
                            <option value="{{ $vendor->id }}" {{ (int) old('vendor_id', $booking->vendor_id) === $vendor->id ? 'selected' : '' }}>
                                {{ $vendor->name }} ({{ $vendor->phone ?: $vendor->email }})
                            </option>
                            @endforeach
                        </select>
                        @if($booking->vendor)
                            <div class="text-success small mt-1"><i class="bi bi-check-circle me-1"></i>Assigned to: <strong>{{ $booking->vendor->name }}</strong></div>
                        @endif
                    </div>
                    </div>

                    <div class="booking-section">
                        <div class="booking-section-title"><i class="bi bi-flag"></i> Status</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Booking Status</label>
                            <select class="form-select" name="booking_status" required>
                                @foreach(['Pending', 'Confirmed', 'Cancelled', 'Completed'] as $status)
                                <option value="{{ $status }}" {{ old('booking_status', $booking->booking_status) === $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Status</label>
                            <select class="form-select" name="payment_status" required>
                                @foreach(['Pending', 'Paid', 'Refunded'] as $status)
                                <option value="{{ $status }}" {{ old('payment_status', $booking->payment_status) === $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Save Changes
                        </button>
                        <a href="{{ route('admin.bookings.index') }}" class="btn btn-light">Back to List</a>
                    </div>
                </form>
            </div>
        </div>

        {{-- ========= Driver & Vehicle Details ========= --}}
        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-car-front me-1"></i> Driver &amp; Vehicle Details</span>
                @if($booking->driver_details_sent)
                    <span class="driver-status-pill bg-success-subtle text-success"><i class="bi bi-send-check me-1"></i>Sent to customer</span>
                @else
                    <span class="driver-status-pill bg-warning-subtle text-warning"><i class="bi bi-clock-history me-1"></i>Not sent yet</span>
                @endif
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Fill in the assigned driver &amp; vehicle, then send them to the customer on WhatsApp (usually a few hours before pickup).</p>
                <form action="{{ route('admin.bookings.send-driver-details', $booking->id) }}" method="POST"
                      onsubmit="return confirm('Save driver details and send them to {{ $booking->customer_name }} on WhatsApp?');">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Driver Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="driver_name" value="{{ old('driver_name', $booking->driver_name) }}" placeholder="e.g. John Doe" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Driver Phone</label>
                            <input type="text" class="form-control" name="driver_phone" value="{{ old('driver_phone', $booking->driver_phone) }}" placeholder="e.g. +66 81 234 5678">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Vehicle Number</label>
                            <input type="text" class="form-control" name="vehicle_number" value="{{ old('vehicle_number', $booking->vehicle_number) }}" placeholder="e.g. 3กข 1234">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Vehicle Details</label>
                            <input type="text" class="form-control" name="vehicle_details" value="{{ old('vehicle_details', $booking->vehicle_details) }}" placeholder="e.g. Toyota Commuter (White)">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Pickup Point / Address</label>
                            <input type="text" class="form-control" name="pickup_address" value="{{ old('pickup_address', $booking->pickup_address) }}" placeholder="e.g. Hotel Main Lobby, Gate 3">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-whatsapp me-1"></i> Save &amp; Send Driver Details
                        </button>
                    </div>
                </form>
            </div>
        </div>
        {{-- ========= /Driver & Vehicle Details ========= --}}

        {{-- ========= Send Message to Customer ========= --}}
        <div class="card card-custom mb-4">
            <div class="card-header">
                <span><i class="bi bi-chat-dots me-1"></i> Send Message to Customer</span>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Send a custom WhatsApp message to <strong>{{ $booking->customer_name }}</strong> ({{ $booking->phone ?: 'no phone on file' }}).</p>
                <form action="{{ route('admin.bookings.send-message', $booking->id) }}" method="POST"
                      onsubmit="return confirm('Send this message to {{ $booking->customer_name }} on WhatsApp?');">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="message" rows="4" maxlength="2000" placeholder="Type an additional message for the customer..." required>{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" {{ $booking->phone ? '' : 'disabled' }}>
                        <i class="bi bi-whatsapp me-1"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
        {{-- ========= /Send Message to Customer ========= --}}
    </div>

    <div class="col-lg-4 booking-sidebar">
        @if($booking->package)
        <div class="card card-custom mb-4">
            <div class="card-header">
                <span>Package Preview</span>
            </div>
            <div class="card-body">
                <h6 class="fw-semibold mb-2">{{ $booking->package->title }}</h6>
                <p class="small text-muted mb-2">{{ $booking->package->location }}</p>
                @if($booking->activity_meta)
                    <ul class="list-unstyled small mb-3">
                        @if(($booking->activity_meta['booking_type'] ?? 'full') === 'ticket_only')
                            <li><span class="badge bg-info-subtle text-info">Entry Ticket Only</span></li>
                        @elseif(!empty($booking->activity_meta['selected_service_mode']))
                            <li class="text-muted">Service: <strong>{{ strtoupper($booking->activity_meta['selected_service_mode']) }}</strong></li>
                        @endif
                        @if(!empty($booking->activity_meta['route_title']))
                            <li class="text-muted">Route: <strong>{{ $booking->activity_meta['route_title'] }}</strong></li>
                        @endif
                        @if(!empty($booking->activity_meta['selected_spots']))
                            <li class="text-muted">Add-ons: <strong>{{ implode(', ', $booking->activity_meta['selected_spots']) }}</strong></li>
                        @endif
                        @if(!empty($booking->activity_meta['vehicle_name']))
                            <li class="text-muted">Vehicle: <strong>{{ $booking->activity_meta['vehicle_name'] }}</strong> ({{ $booking->activity_meta['vehicle_type'] ?? '' }})</li>
                        @endif
                    </ul>
                @endif
                <a href="{{ route('packages.details', $booking->package->slug) }}" target="_blank" class="btn btn-sm btn-outline-primary">View on Website</a>
            </div>
        </div>
        @endif

        {{-- ========= Price Converter Card ========= --}}
        @php
            $baseCode = $booking->package ? $booking->package->currencyCode() : 'INR';
            $totalAmt  = (float) $booking->total_amount;
            $subAmt    = (float) $booking->subtotal_amount;
            $unitAmt   = !empty($booking->activity_meta['unit_price'])
                            ? (float) $booking->activity_meta['unit_price']
                            : 0.0;

            $allCurrencies = [
                'INR' => ['name' => 'Indian Rupee',       'flag' => '🇮🇳'],
                'THB' => ['name' => 'Thai Baht',           'flag' => '🇹🇭'],
                'USD' => ['name' => 'US Dollar',           'flag' => '🇺🇸'],
                'EUR' => ['name' => 'Euro',                'flag' => '🇪🇺'],
                'GBP' => ['name' => 'British Pound',       'flag' => '🇬🇧'],
                'AUD' => ['name' => 'Australian Dollar',   'flag' => '🇦🇺'],
                'SGD' => ['name' => 'Singapore Dollar',    'flag' => '🇸🇬'],
                'AED' => ['name' => 'UAE Dirham',          'flag' => '🇦🇪'],
                'MYR' => ['name' => 'Malaysian Ringgit',   'flag' => '🇲🇾'],
                'JPY' => ['name' => 'Japanese Yen',        'flag' => '🇯🇵'],
            ];

            // Pre-compute all conversions on server side
            $conversions = [];
            foreach ($allCurrencies as $code => $meta) {
                $sym = ExchangeRateService::symbol($code);
                $conversions[$code] = [
                    'name'     => $meta['name'],
                    'flag'     => $meta['flag'],
                    'symbol'   => $sym,
                    'unit'     => $unitAmt > 0 ? ExchangeRateService::convert($unitAmt, $baseCode, $code) : null,
                    'subtotal' => ExchangeRateService::convert($subAmt,   $baseCode, $code),
                    'total'    => ExchangeRateService::convert($totalAmt, $baseCode, $code),
                ];
            }
        @endphp
        <div class="card card-custom mt-3" id="price-converter-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-currency-exchange me-1"></i> Price in Other Currencies</span>
                <span class="badge bg-secondary-subtle text-secondary small">Base: {{ $baseCode }}</span>
            </div>
            <div class="card-body pb-2">
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">View in Currency</label>
                    <select class="form-select form-select-sm" id="currency-selector">
                        @foreach($conversions as $code => $data)
                            <option value="{{ $code }}" {{ $code === $baseCode ? 'selected' : '' }}>
                                {{ $data['flag'] }} {{ $code }} — {{ $data['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="currency-display">
                    @foreach($conversions as $code => $data)
                    <div class="currency-block" data-code="{{ $code }}" style="{{ $code !== $baseCode ? 'display:none;' : '' }}">
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted small">Total Amount</span>
                            <span class="fw-bold text-success fs-6 num">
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
                        @if($data['unit'] !== null)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted small">Unit Price / Guest</span>
                            <span class="fw-semibold">
                                {{ $data['symbol'] }} {{ number_format($data['unit'], 0) }}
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
        <script>
        (function () {
            const sel = document.getElementById('currency-selector');
            if (!sel) return;
            sel.addEventListener('change', function () {
                document.querySelectorAll('.currency-block').forEach(function (el) {
                    el.style.display = el.dataset.code === sel.value ? '' : 'none';
                });
            });
        })();
        </script>
        {{-- ========= /Price Converter Card ========= --}}
        @php
            $documents = [
                ['label' => 'Air ticket', 'type' => 'air_ticket', 'path' => $booking->air_ticket],
                ['label' => 'Hotel booking', 'type' => 'hotel_booking', 'path' => $booking->hotel_booking],
                ['label' => 'Passport Front', 'type' => 'passport_front', 'path' => $booking->passport_front],
                ['label' => 'Passport Back', 'type' => 'passport_back', 'path' => $booking->passport_back],
                ['label' => 'PAN Card Registration', 'type' => 'pan_card_registration', 'path' => $booking->pan_card_registration],
            ];
            $hasDocuments = collect($documents)->filter(fn($d) => !empty($d['path']))->isNotEmpty();
        @endphp
        @if($booking->flight_number || $booking->hotel_name || $hasDocuments)
        <div class="card card-custom mt-3">
            <div class="card-header">Documents</div>
            <div class="card-body">
                @if($booking->flight_number || $booking->hotel_name)
                <div class="small mb-3">
                    @if($booking->flight_number)
                        <div class="text-muted mb-1">Flight: <strong>{{ $booking->flight_number }}</strong></div>
                    @endif
                    @if($booking->hotel_name)
                        <div class="text-muted">Hotel: <strong>{{ $booking->hotel_name }}</strong></div>
                    @endif
                </div>
                @endif

                @foreach($documents as $doc)
                    @php
                        $path = $doc['path'] ?? null;
                        $label = $doc['label'];
                        $docUrl = $path ? route('admin.bookings.document', [$booking->id, $doc['type']]) : null;
                    @endphp
                    @if($path && $docUrl)
                    <div class="mb-3 {{ !$loop->last ? 'pb-3 border-bottom' : '' }}">
                        <div class="small fw-semibold mb-2 text-dark">{{ $label }}</div>
                        <div class="booking-doc-preview">
                            @if($booking->documentIsImage($path))
                                <a href="{{ $docUrl }}" target="_blank" rel="noopener">
                                    <img src="{{ $docUrl }}" alt="{{ $label }} for {{ $booking->booking_id }}" class="booking-doc-preview__img">
                                </a>
                            @elseif($booking->documentIsPdf($path))
                                <embed src="{{ $docUrl }}#toolbar=0" type="application/pdf" class="booking-doc-preview__pdf">
                            @else
                                <p class="text-muted small mb-0">Uploaded file attached to this booking.</p>
                            @endif
                        </div>
                        <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary w-100 mt-2">
                            @if($booking->documentIsPdf($path))
                                Open PDF
                            @else
                                Open full size
                            @endif
                        </a>
                    </div>
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        <div class="card card-custom mt-3">
            <div class="card-header">
                <span>Action Log</span>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0 small">
                    <li class="mb-2">
                        <i class="bi bi-clock-history text-muted me-1"></i>
                        Created: <strong>{{ $booking->created_at->format('d M Y, h:i A') }}</strong>
                    </li>
                    <li>
                        <i class="bi bi-pencil-square text-muted me-1"></i>
                        Last Updated: <strong>{{ $booking->updated_at->format('d M Y, h:i A') }}</strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
