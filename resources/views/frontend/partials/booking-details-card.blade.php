@php
    $booking = $booking ?? null;
    if (!$booking) return;
    $booking->loadMissing('package.tradingCountry');
    $meta = $booking->activity_meta ?? [];
    $isActivity = $booking->package && $booking->package->type === 'activity';
    $pricing = $booking->pricingBreakdown();
    $showPdf = $showPdf ?? true;
@endphp

<div class="booking-details-card text-start">
  <div class="row g-4">
    <div class="col-lg-7">
      <h5 class="fw-bold text-dark mb-3"><i class="bi bi-receipt me-2 text-primary"></i>Booking Summary</h5>
      <table class="table table-sm table-borderless mb-0">
        <tr>
          <td class="text-muted" style="width:38%;">Booking ID</td>
          <td><strong class="text-primary">#{{ $booking->booking_id }}</strong></td>
        </tr>
        <tr>
          <td class="text-muted">Package</td>
          <td><strong>{{ $booking->package->title ?? 'N/A' }}</strong></td>
        </tr>
        @if($booking->package?->location)
        <tr>
          <td class="text-muted">Location</td>
          <td>{{ $booking->package->location }}</td>
        </tr>
        @endif
        <tr>
          <td class="text-muted">Customer</td>
          <td>{{ $booking->customer_name }}</td>
        </tr>
        <tr>
          <td class="text-muted">Email</td>
          <td>{{ $booking->email }}</td>
        </tr>
        <tr>
          <td class="text-muted">Phone</td>
          <td>{{ $booking->phone }}</td>
        </tr>
        <tr>
          <td class="text-muted">Travel Date</td>
          <td>{{ $booking->travel_date->format('d M Y') }}</td>
        </tr>
        <tr>
          <td class="text-muted">Guests</td>
          <td>{{ $booking->persons }} person(s)</td>
        </tr>
        <tr>
          <td class="text-muted">Booking Status</td>
          <td><span class="badge bg-light text-dark border">{{ $booking->booking_status }}</span></td>
        </tr>
        <tr>
          <td class="text-muted">Payment Status</td>
          <td><span class="badge bg-light text-dark border">{{ $booking->payment_status }}</span></td>
        </tr>
      </table>

      @if($isActivity && !empty($meta))
      <div class="border-top mt-3 pt-3">
        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-signpost-split me-1 text-primary"></i>Activity Options</h6>
        <ul class="list-unstyled small mb-0">
          @if(($meta['booking_type'] ?? 'full') === 'ticket_only')
            <li class="mb-1"><span class="badge bg-info-subtle text-info">Entry Ticket Only</span></li>
          @elseif(!empty($meta['selected_service_mode']))
            <li class="mb-1 text-muted">Service: <strong class="text-dark">{{ strtoupper($meta['selected_service_mode']) }}</strong></li>
          @endif
          @if(!empty($meta['route_title']))
            <li class="mb-1 text-muted">Route: <strong class="text-dark">{{ $meta['route_title'] }}</strong></li>
          @endif
          @if(!empty($meta['selected_spots']))
            <li class="mb-1 text-muted">Add-ons: <strong class="text-dark">{{ implode(', ', $meta['selected_spots']) }}</strong></li>
          @endif
          @if(!empty($meta['vehicle_summary']))
            <li class="mb-1 text-muted">Vehicles: <strong class="text-dark">{{ $meta['vehicle_summary'] }}</strong></li>
          @elseif(!empty($meta['vehicle_name']))
            <li class="mb-1 text-muted">Vehicle: <strong class="text-dark">{{ $meta['vehicle_name'] }}</strong>@if(!empty($meta['vehicle_type'])) ({{ $meta['vehicle_type'] }})@endif</li>
          @endif
        </ul>
      </div>
      @endif

      @if($booking->flight_number || $booking->hotel_name)
      <div class="border-top mt-3 pt-3">
        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-airplane me-1 text-primary"></i>Travel Info</h6>
        <ul class="list-unstyled small mb-0">
          @if($booking->flight_number)
            <li class="mb-1">Flight: <strong>{{ $booking->flight_number }}</strong></li>
          @endif
          @if($booking->hotel_name)
            <li class="mb-1">Hotel: <strong>{{ $booking->hotel_name }}</strong></li>
          @endif
        </ul>
      </div>
      @endif

      @if($booking->notes)
      <div class="border-top mt-3 pt-3">
        <h6 class="fw-bold text-dark mb-2">Notes</h6>
        <p class="small text-muted mb-0" style="white-space: pre-line;">{{ $booking->notes }}</p>
      </div>
      @endif
    </div>

    <div class="col-lg-5">
      <div class="booking-price-box border rounded-3 p-3 bg-light">
        <h6 class="fw-bold text-dark mb-3">Price Breakdown</h6>
        @if($pricing['display_currency_code'] !== $pricing['trading_currency_code'])
        <p class="small text-muted mb-2">Shown in {{ $pricing['display_currency_code'] }}. Charged in {{ $pricing['trading_currency_code'] }}.</p>
        @endif
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-muted">{{ $pricing['persons'] }} × {{ $booking->formatAmount($pricing['unit_price']) }}</span>
          <span class="fw-semibold">{{ $booking->formatAmount($pricing['guests_subtotal']) }}</span>
        </div>
        @if($pricing['vehicle_surcharge'] > 0)
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-muted">Vehicle surcharge</span>
          <span class="fw-semibold">{{ $booking->formatAmount($pricing['vehicle_surcharge']) }}</span>
        </div>
        @endif
        <div class="d-flex justify-content-between small mb-2 border-top pt-2">
          <span class="text-muted">Subtotal (excl. tax)</span>
          <span class="fw-semibold">{{ $booking->formatAmount($pricing['subtotal_ex_tax']) }}</span>
        </div>
        @if(!empty($pricing['tax_lines']))
          @foreach($pricing['tax_lines'] as $taxLine)
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">{{ $taxLine['name'] ?? 'Tax' }} ({{ number_format($taxLine['percentage'] ?? 0, 2) }}%)</span>
            <span>{{ $booking->formatAmount($taxLine['amount']) }}</span>
          </div>
          @endforeach
        @elseif($pricing['tax_total'] > 0)
        <div class="d-flex justify-content-between small mb-1">
          <span class="text-muted">Tax</span>
          <span>{{ $booking->formatAmount($pricing['tax_total']) }}</span>
        </div>
        @endif
        @if($pricing['markup_amount'] > 0)
        <div class="d-flex justify-content-between small mb-1">
          <span class="text-muted">Service fee</span>
          <span>{{ $booking->formatAmount($pricing['markup_amount']) }}</span>
        </div>
        @endif
        @if(($pricing['discount_adjustment'] ?? 0) > 0)
        <div class="d-flex justify-content-between small mb-1 text-success">
          <span>Adjustment</span>
          <span>-{{ $booking->formatAmount($pricing['discount_adjustment']) }}</span>
        </div>
        @endif
        @if($pricing['points_discount'] > 0)
        <div class="d-flex justify-content-between small mb-1 text-success">
          <span>Points discount</span>
          <span>-{{ $booking->formatAmount($pricing['points_discount']) }}</span>
        </div>
        @endif
        <div class="d-flex justify-content-between fw-bold text-primary border-top pt-2 mt-2">
          <span>Total</span>
          <span>{{ $booking->formatAmount($pricing['total_amount']) }}</span>
        </div>
      </div>

      @if($showPdf)
      <div class="mt-3 d-grid gap-2">
        <a href="{{ route('booking.pdf', $booking->booking_id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF Ticket
        </a>
      </div>
      @endif
    </div>
  </div>
</div>
