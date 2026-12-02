@extends('layouts.admin')

@section('title', 'Taxes')
@section('page-title', 'Taxes')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Tax Rates</span>
            <p class="text-muted small mb-0 mt-1">Create tax rates here, then assign them to packages and activities.</p>
        </div>
        <a href="{{ route('admin.taxes.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Tax
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Tax Name</th>
                        <th>Rate</th>
                        <th>Linked Items</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($taxes as $tax)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $tax->name }}</td>
                            <td><span class="badge bg-primary-subtle text-primary fs-6 px-3 py-2">{{ number_format($tax->percentage, 2) }}%</span></td>
                            <td>
                                <span class="text-muted small">{{ $tax->packages_count }} package(s) / activity(ies)</span>
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $tax->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ $tax->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.taxes.edit', $tax) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.taxes.destroy', $tax) }}" method="POST" onsubmit="return confirm('Delete this tax? It will be removed from all packages and activities.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-percent fs-1 d-block mb-2"></i>
                                No taxes yet. Add your first tax rate (e.g. GST, VAT).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
