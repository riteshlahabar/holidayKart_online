@extends('layouts.admin')

@section('title', 'Customer #' . $customer->id)
@section('page-title', $customer->name)

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-custom">
            <div class="card-body">
                <h5 class="mb-3">Profile</h5>
                <p class="mb-1"><strong>Email:</strong> {{ $customer->email }}</p>
                <p class="mb-1"><strong>Customer number:</strong> {{ $customer->phone ?: '—' }}</p>
                <p class="mb-1"><strong>Loyalty points:</strong> {{ $customer->points ?? 0 }}</p>
                <p class="mb-0"><strong>Registered:</strong> {{ $customer->created_at?->format('d M Y, H:i') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-custom mb-4">
            <div class="card-header bg-white">
                <h6 class="mb-0">Recent package bookings ({{ $customer->package_bookings_count }})</h6>
            </div>
            <div class="card-body p-0">
                @if($packageBookings->isEmpty())
                <p class="text-muted p-3 mb-0">No package bookings.</p>
                @else
                <ul class="list-group list-group-flush">
                    @foreach($packageBookings as $booking)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $booking->package?->title ?? 'Package' }} · {{ $booking->booking_id }}</span>
                        <a href="{{ route('admin.bookings.show', $booking->id) }}" class="btn btn-sm btn-outline-secondary">View</a>
                    </li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header bg-white">
                <h6 class="mb-0">Recent transfer bookings ({{ $customer->transfer_bookings_count }})</h6>
            </div>
            <div class="card-body p-0">
                @if($transferBookings->isEmpty())
                <p class="text-muted p-3 mb-0">No transfer bookings.</p>
                @else
                <ul class="list-group list-group-flush">
                    @foreach($transferBookings as $booking)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $booking->transferRoute?->title ?? 'Transfer' }} · {{ $booking->booking_ref }}</span>
                        <a href="{{ route('admin.transfer-bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">View</a>
                    </li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="mt-3">
    <a href="{{ route('admin.customers.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Back to customers</a>
</div>
@endsection
