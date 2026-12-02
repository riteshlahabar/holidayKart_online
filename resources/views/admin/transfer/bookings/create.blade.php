@extends('layouts.admin')
@section('page-title', 'Add Transfer Booking')
@section('content')
@include('admin.transfer._nav')

<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Create booking (manual)</span>
        <a href="{{ route('admin.transfer-bookings.index') }}" class="btn btn-sm btn-light">← All bookings</a>
    </div>
    <div class="card-body">
        <p class="small text-muted">Add bookings on behalf of customers. Date restrictions from site settings do not apply here.</p>

        @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
        @endif

        <form action="{{ route('admin.transfer-bookings.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Route (optional)</label>
                    <select class="form-select" name="transfer_route_id" id="admin_booking_route">
                        <option value="">— Custom trip —</option>
                        @foreach($routes as $route)
                        <option value="{{ $route->id }}" data-price="{{ $route->price }}"
                            data-code="{{ $route->currencyCode() }}" data-symbol="{{ $route->currencySymbol() }}"
                            data-pickup="{{ $route->pickup_spot_id }}" data-dropoff="{{ $route->dropoff_spot_id }}"
                            {{ (int) old('transfer_route_id') === $route->id ? 'selected' : '' }}>
                            {{ $route->title }} ({{ $route->formattedPrice() }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold" id="admin_booking_price_label">Quoted price</label>
                    <input type="number" class="form-control" name="quoted_price" min="0" step="1" value="{{ old('quoted_price') }}" placeholder="Auto from route">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select" name="status">
                        @foreach(['pending','confirmed','completed','cancelled'] as $s)
                        <option value="{{ $s }}" {{ old('status', 'confirmed') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Pickup spot</label>
                    <select class="form-select" name="pickup_spot_id" id="admin_pickup_spot">
                        <option value="">— Custom below —</option>
                        @foreach($spots as $spot)
                        <option value="{{ $spot->id }}" {{ (int) old('pickup_spot_id') === $spot->id ? 'selected' : '' }}>{{ $spot->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" class="form-control mt-2" name="pickup_custom" value="{{ old('pickup_custom') }}" placeholder="Custom pickup">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Drop-off spot</label>
                    <select class="form-select" name="dropoff_spot_id" id="admin_dropoff_spot">
                        <option value="">— Custom below —</option>
                        @foreach($spots as $spot)
                        <option value="{{ $spot->id }}" {{ (int) old('dropoff_spot_id') === $spot->id ? 'selected' : '' }}>{{ $spot->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" class="form-control mt-2" name="dropoff_custom" value="{{ old('dropoff_custom') }}" placeholder="Custom drop-off">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Travel date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="travel_date" required value="{{ old('travel_date') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Pickup time</label>
                    <input type="time" class="form-control" name="pickup_time" value="{{ old('pickup_time') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Flight number</label>
                    <input type="text" class="form-control" name="flight_number" value="{{ old('flight_number') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Passengers <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="passengers" min="1" max="99" required value="{{ old('passengers', 1) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold d-flex justify-content-between align-items-center gap-2">
                        <span>Vehicle</span>
                        <a href="{{ route('admin.transfer-vehicles.create') }}" class="small fw-normal" target="_blank" rel="noopener">
                            <i class="bi bi-plus-circle"></i> Add vehicle
                        </a>
                    </label>
                    <select class="form-select" name="vehicle_id">
                        <option value="">— None —</option>
                        @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" {{ (int) old('vehicle_id') === $v->id ? 'selected' : '' }}>
                            {{ $v->name }} ({{ $v->typeLabel() }}, cap {{ $v->capacity }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Air ticket (optional)</label>
                    <input type="file" class="form-control" name="air_ticket" accept=".pdf,.jpg,.jpeg,.png">
                </div>

                <div class="col-12"><hr class="my-1"></div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Customer name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="customer_name" required value="{{ old('customer_name') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" name="customer_email" required value="{{ old('customer_email') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Phone / WhatsApp <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="customer_phone" required value="{{ old('customer_phone') }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea class="form-control" name="notes" rows="3">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Create booking</button>
                <a href="{{ route('admin.transfer-bookings.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var routeSelect = document.getElementById('admin_booking_route');
    var priceInput = document.querySelector('input[name="quoted_price"]');
    var priceLabel = document.getElementById('admin_booking_price_label');
    var pickupSelect = document.getElementById('admin_pickup_spot');
    var dropoffSelect = document.getElementById('admin_dropoff_spot');
    if (!routeSelect) return;

    routeSelect.addEventListener('change', function() {
        var opt = routeSelect.options[routeSelect.selectedIndex];
        if (!opt || !opt.value) {
            if (priceLabel) priceLabel.textContent = 'Quoted price';
            return;
        }
        if (priceInput && opt.dataset.price) priceInput.value = opt.dataset.price;
        if (priceLabel) priceLabel.textContent = 'Quoted price (' + (opt.dataset.symbol || opt.dataset.code || '฿') + ')';
        if (pickupSelect && opt.dataset.pickup) pickupSelect.value = opt.dataset.pickup;
        if (dropoffSelect && opt.dataset.dropoff) dropoffSelect.value = opt.dataset.dropoff;
    });
    routeSelect.dispatchEvent(new Event('change'));
});
</script>
@endsection
