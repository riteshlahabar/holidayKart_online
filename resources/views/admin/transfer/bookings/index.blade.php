@extends('layouts.admin')
@section('page-title', 'Transfer Bookings')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Transfer requests</span>
        <a href="{{ route('admin.transfer-bookings.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Add booking
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th class="ps-4">Ref</th><th>Route</th><th>Date</th><th>Pax</th><th>Vehicle</th><th>Customer</th><th>Status</th><th class="pe-4">Actions</th></tr></thead>
            <tbody>
                @forelse($bookings as $b)
                <tr>
                    <td class="ps-4"><code>{{ $b->booking_ref }}</code></td>
                    <td><small>{{ $b->pickupLabel() }} → {{ $b->dropoffLabel() }}</small></td>
                    <td>{{ $b->travel_date->format('d M Y') }}</td>
                    <td>{{ $b->passengers }}</td>
                    <td>{{ $b->vehicle?->name ?? '—' }}</td>
                    <td>{{ $b->customer_name }}<br><small class="text-muted">{{ $b->customer_phone }}</small></td>
                    <td><span class="badge badge-{{ $b->status }}">{{ ucfirst($b->status) }}</span></td>
                    <td class="pe-4"><a href="{{ route('admin.transfer-bookings.show', $b) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No transfer bookings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($bookings->hasPages())<div class="card-footer">{{ $bookings->links() }}</div>@endif
</div>
@endsection
