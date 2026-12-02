@extends('layouts.admin')

@section('title', 'Financial Reports')
@section('page-title', 'Financial Reports')

@section('content')
<!-- Filter Section -->
<div class="card card-custom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Booking Status</label>
                <select name="status" class="form-select">
                    <option value="">-- All Statuses --</option>
                    <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Confirmed" {{ request('status') === 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="Completed" {{ request('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
                    <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Start Date</label>
                <input type="date" name="start_date" class="form-select" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">End Date</label>
                <input type="date" name="end_date" class="form-select" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Financial Statistics Grid -->
<div class="row">
    <!-- Stat: Total Bookings -->
    <div class="col-md-3 col-lg-3">
        <div class="stats-card bg-primary mb-4">
            <div class="stats-icon"><i class="bi bi-calendar-check"></i></div>
            <span class="small uppercase opacity-75">Combined Bookings</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $totalBookingsCount }}</h3>
            <span class="small opacity-75">{{ $confirmedBookingsCount }} Confirmed</span>
        </div>
    </div>
    
    <!-- Stat: Revenue -->
    <div class="col-md-3 col-lg-3">
        <div class="stats-card bg-success mb-4">
            <div class="stats-icon"><i class="bi bi-currency-rupee"></i></div>
            <span class="small uppercase opacity-75">Gross Revenue</span>
            <h3 class="mb-0 mt-1 fw-bold">₹{{ number_format($totalRevenue, 2) }}</h3>
            <span class="small opacity-75">Excluding Cancelled Bookings</span>
        </div>
    </div>

    <!-- Stat: Vendor Payout -->
    <div class="col-md-3 col-lg-3">
        <div class="stats-card bg-secondary mb-4">
            <div class="stats-icon"><i class="bi bi-wallet2"></i></div>
            <span class="small uppercase opacity-75">Vendor Cost (Base)</span>
            <h3 class="mb-0 mt-1 fw-bold">₹{{ number_format($totalVendorPayout, 2) }}</h3>
            <span class="small opacity-75">Combined Payout / Cost</span>
        </div>
    </div>

    <!-- Stat: Profit -->
    <div class="col-md-3 col-lg-3">
        <div class="stats-card bg-danger mb-4" style="background: linear-gradient(135deg, #2b8a3e, #1e5c29) !important;">
            <div class="stats-icon"><i class="bi bi-cash-coin"></i></div>
            <span class="small uppercase opacity-75">Net Admin Profit</span>
            <h3 class="mb-0 mt-1 fw-bold">₹{{ number_format($totalNetProfit, 2) }}</h3>
            <span class="small opacity-75">Commissions after Discounts</span>
        </div>
    </div>
</div>

<!-- Breakdown Details Grid -->
<div class="row">
    <div class="col-md-6">
        <div class="card card-custom mb-4">
            <div class="card-header bg-transparent py-3">
                <span class="fw-semibold">Admin Earnings Details</span>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Total Admin Commission (Original):</span>
                    <span class="fw-bold">₹{{ number_format($totalAdminCommission, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom text-danger">
                    <span>(-) Total Discounts Deducted:</span>
                    <span class="fw-bold">₹{{ number_format($totalDiscounts, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 mt-2 text-success" style="font-size: 1.1rem;">
                    <span class="fw-bold">Net Profit / Margin:</span>
                    <span class="fw-bold">₹{{ number_format($totalNetProfit, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card card-custom mb-4">
            <div class="card-header bg-transparent py-3">
                <span class="fw-semibold">Business Summary Summary</span>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Paid to Vendors (Costs):</span>
                    <span class="fw-bold text-dark">₹{{ number_format($totalVendorPayout, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Retained Margin (% of Revenue):</span>
                    <span class="fw-bold text-dark">
                        @if($totalRevenue > 0)
                            {{ number_format(($totalNetProfit / $totalRevenue) * 100, 1) }}%
                        @else
                            0.0%
                        @endif
                    </span>
                </div>
                <div class="d-flex justify-content-between py-2 mt-2" style="font-size: 1.1rem;">
                    <span class="fw-bold">Total Sales (Gross):</span>
                    <span class="fw-bold text-dark">₹{{ number_format($totalRevenue, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs Section for Package and Transfer lists -->
<div class="card card-custom">
    <div class="card-header bg-transparent pb-0">
        <ul class="nav nav-tabs border-bottom-0" id="reportsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold text-dark py-3" id="packages-tab" data-bs-toggle="tab" data-bs-target="#packages" type="button" role="tab" aria-controls="packages" aria-selected="true">
                    <i class="bi bi-journal-bookmark me-1"></i> Package Bookings ({{ count($bookings) }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold text-dark py-3" id="transfers-tab" data-bs-toggle="tab" data-bs-target="#transfers" type="button" role="tab" aria-controls="transfers" aria-selected="false">
                    <i class="bi bi-bus-front me-1"></i> Transfer Bookings ({{ count($transferBookings) }})
                </button>
            </li>
        </ul>
    </div>
    
    <div class="tab-content" id="reportsTabContent">
        <!-- Packages Tab -->
        <div class="tab-pane fade show active" id="packages" role="tabpanel" aria-labelledby="packages-tab">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Booking ID</th>
                            <th>Customer / Date</th>
                            <th>Package</th>
                            <th class="text-center">Pax</th>
                            <th class="text-end">Base (Cost)</th>
                            <th class="text-end">Commission</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Total Price</th>
                            <th class="text-end text-success">Net Profit</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bookings as $b)
                            @php
                                $p = intval($b->persons ?: 1);
                                $fin = $b->financialBreakdown();
                                $base = $fin['base'];
                                $comm = $fin['commission'];
                                $disc = $fin['discount'];

                                $totalBase = $base * $p;
                                $totalComm = $comm * $p;
                                $totalDisc = $disc * $p;
                                $profit = $totalComm - $totalDisc;
                            @endphp
                            <tr class="{{ $b->booking_status === 'Cancelled' ? 'table-danger opacity-50' : '' }}">
                                <td class="ps-4 fw-semibold">
                                    <a href="{{ route('admin.bookings.show', $b->id) }}">{{ $b->booking_id }}</a>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold">{{ $b->customer_name }}</span>
                                        <span class="text-muted small">Travel: {{ $b->travel_date ? $b->travel_date->format('d M Y') : 'N/A' }}</span>
                                    </div>
                                </td>
                                <td>{{ $b->package->title ?? 'N/A' }}</td>
                                <td class="text-center">{{ $p }}</td>
                                <td class="text-end text-nowrap">
                                    <div>₹{{ number_format($totalBase, 2) }}</div>
                                    <small class="text-muted" style="font-size: 11px;">(₹{{ number_format($base, 2) }}/p)</small>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div>₹{{ number_format($totalComm, 2) }}</div>
                                    <small class="text-muted" style="font-size: 11px;">(₹{{ number_format($comm, 2) }}/p)</small>
                                </td>
                                <td class="text-end text-nowrap text-danger">
                                    <div>₹{{ number_format($totalDisc, 2) }}</div>
                                    <small class="text-muted" style="font-size: 11px;">(₹{{ number_format($disc, 2) }}/p)</small>
                                </td>
                                <td class="text-end text-nowrap fw-bold">
                                    ₹{{ number_format($b->total_amount, 2) }}
                                </td>
                                <td class="text-end text-nowrap text-success fw-bold">
                                    @if($b->booking_status === 'Cancelled')
                                        ₹0.00
                                    @else
                                        ₹{{ number_format($profit, 2) }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge py-1.5 px-3 rounded-pill badge-{{ strtolower($b->booking_status) }}">
                                        {{ $b->booking_status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">No package bookings found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Transfers Tab -->
        <div class="tab-pane fade" id="transfers" role="tabpanel" aria-labelledby="transfers-tab">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Reference</th>
                            <th>Customer / Date</th>
                            <th>Route</th>
                            <th class="text-center">Pax</th>
                            <th class="text-end">Base (Cost)</th>
                            <th class="text-end">Commission</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Total Price</th>
                            <th class="text-end text-success">Net Profit</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transferBookings as $tb)
                            @php
                                $base = floatval($tb->base_price ?: ($tb->transferRoute->base_price ?? 0));
                                $comm = floatval($tb->admin_commission ?: ($tb->transferRoute->admin_commission ?? 0));
                                $disc = floatval($tb->discount ?: ($tb->transferRoute->discount ?? 0));
                                $profit = $comm - $disc;
                            @endphp
                            <tr class="{{ strtolower($tb->status) === 'cancelled' ? 'table-danger opacity-50' : '' }}">
                                <td class="ps-4 fw-semibold">
                                    <a href="{{ route('admin.transfer-bookings.show', $tb) }}">{{ $tb->booking_ref }}</a>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold">{{ $tb->customer_name }}</span>
                                        <span class="text-muted small">Travel: {{ $tb->travel_date ? $tb->travel_date->format('d M Y') : 'N/A' }}</span>
                                    </div>
                                </td>
                                <td>{{ $tb->transferRoute->title ?? 'Custom Route' }}</td>
                                <td class="text-center">{{ $tb->passengers }}</td>
                                <td class="text-end text-nowrap">
                                    {{ $tb->currencySymbol() }}{{ number_format($base, 2) }}
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $tb->currencySymbol() }}{{ number_format($comm, 2) }}
                                </td>
                                <td class="text-end text-nowrap text-danger">
                                    {{ $tb->currencySymbol() }}{{ number_format($disc, 2) }}
                                </td>
                                <td class="text-end text-nowrap fw-bold">
                                    {{ $tb->currencySymbol() }}{{ number_format($tb->quoted_price, 2) }}
                                </td>
                                <td class="text-end text-nowrap text-success fw-bold">
                                    @if(strtolower($tb->status) === 'cancelled')
                                        {{ $tb->currencySymbol() }}0.00
                                    @else
                                        {{ $tb->currencySymbol() }}{{ number_format($profit, 2) }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge py-1.5 px-3 rounded-pill bg-light text-dark border">
                                        {{ ucfirst($tb->status ?? 'pending') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">No transfer bookings found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
