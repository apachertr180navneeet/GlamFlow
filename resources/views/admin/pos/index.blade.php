@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-layer"></i> Enterprise ERP Module
                </span>
                <h3 class="gf-dash-hero-title">POS &amp; Billing — Invoices</h3>
                <p class="gf-dash-hero-sub">Create, edit, and manage GST invoices, split payments &amp; PDF downloads</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge px-3 py-2 text-white" style="background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(232, 199, 184, 0.4); font-size: 0.82rem; font-weight: 600;">
                    <i class="bx bx-list-ul me-1"></i> {{ $stats['count'] }} Records
                </span>
                <a href="{{ route('admin.erp.pos.create') }}" class="btn btn-light fw-semibold" style="color: #44343A;">
                    <i class="bx bx-plus-circle me-1"></i> Create POS Bill
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Total Invoices</small>
                        <h4 class="mb-0 fw-bold mt-1">{{ $stats['count'] }}</h4>
                    </div>
                    <div class="avatar avatar-md">
                        <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-receipt fs-4"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Total Billed</small>
                        <h4 class="mb-0 fw-bold mt-1">₹{{ number_format($stats['billed'], 2) }}</h4>
                    </div>
                    <div class="avatar avatar-md">
                        <span class="avatar-initial rounded bg-label-success"><i class="bx bx-rupee fs-4"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Total Collected</small>
                        <h4 class="mb-0 fw-bold mt-1 text-success">₹{{ number_format($stats['paid'], 2) }}</h4>
                    </div>
                    <div class="avatar avatar-md">
                        <span class="avatar-initial rounded bg-label-info"><i class="bx bx-check-circle fs-4"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Due Amount</small>
                        <h4 class="mb-0 fw-bold mt-1 text-danger">₹{{ number_format($stats['due'], 2) }}</h4>
                    </div>
                    <div class="avatar avatar-md">
                        <span class="avatar-initial rounded bg-label-warning"><i class="bx bx-time-five fs-4"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Invoices Table -->
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0">POS Invoices</h5>
            <form method="GET" class="d-flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width: 220px;" placeholder="Invoice # or Customer...">
                <select name="payment_status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ $status === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-search"></i> Filter</button>
                @if($search || $status)
                    <a href="{{ route('admin.erp.pos.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Branch</th>
                        <th class="text-end">Grand Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Due</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr>
                            <td class="fw-semibold">{{ $inv->invoice_number }}</td>
                            <td>{{ optional($inv->invoice_date)->format('d-m-Y') }}</td>
                            <td>{{ $inv->customer->name ?? 'Walk-in' }}</td>
                            <td>{{ $inv->branch->name ?? '-' }}</td>
                            <td class="text-end fw-semibold">₹{{ number_format((float) $inv->grand_total, 2) }}</td>
                            <td class="text-end text-success">₹{{ number_format((float) $inv->paid_amount, 2) }}</td>
                            <td class="text-end {{ $inv->due_amount > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">₹{{ number_format((float) $inv->due_amount, 2) }}</td>
                            <td>
                                @php
                                    $pBadge = match($inv->payment_status) {
                                        'paid' => 'bg-label-success',
                                        'partial' => 'bg-label-warning',
                                        default => 'bg-label-danger',
                                    };
                                @endphp
                                <span class="badge {{ $pBadge }} text-uppercase">{{ $inv->payment_status }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.erp.pos.edit', $inv->id) }}" class="btn btn-sm btn-outline-primary me-1" title="Edit Bill">
                                    <i class="bx bx-edit-alt"></i> Edit
                                </a>
                                <a href="{{ route('admin.pos.invoices.pdf', $inv->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary me-1" title="Download PDF">
                                    <i class="bx bxs-file-pdf"></i>
                                </a>
                                <form action="{{ route('admin.erp.pos.destroy', $inv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete POS bill {{ $inv->invoice_number }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Bill">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                No POS bills found. <a href="{{ route('admin.erp.pos.create') }}" class="fw-semibold">Create your first POS bill</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($invoices->hasPages())
            <div class="card-footer">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
