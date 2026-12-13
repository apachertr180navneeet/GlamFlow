@extends('customer.layouts.app')
@section('title', 'My Dashboard')
@section('page_title', 'Welcome, ' . $customer->name)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cf-card p-3 d-flex align-items-center justify-content-between h-100">
            <div><div class="text-muted small">Completed Visits</div><div class="fs-3 fw-bold">{{ $totalVisits }}</div></div>
            <div class="cf-kpi-icon"><i class="bx bx-calendar-check"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cf-card p-3 d-flex align-items-center justify-content-between h-100">
            <div><div class="text-muted small">Wallet Balance</div><div class="fs-3 fw-bold">₹{{ number_format($walletBalance, 2) }}</div></div>
            <div class="cf-kpi-icon"><i class="bx bx-wallet"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cf-card p-3 d-flex align-items-center justify-content-between h-100">
            <div><div class="text-muted small">Loyalty Points</div><div class="fs-3 fw-bold">{{ number_format($customer->loyalty_points ?? 0) }}</div></div>
            <div class="cf-kpi-icon"><i class="bx bx-gift"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cf-card p-3 d-flex align-items-center justify-content-between h-100">
            <div><div class="text-muted small">Active Plans</div><div class="fs-3 fw-bold">{{ $activeMemberships->count() + $activePackages->count() }}</div></div>
            <div class="cf-kpi-icon"><i class="bx bx-id-card"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="cf-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Upcoming Appointments</h6>
                <a href="{{ route('customer.appointments') }}" class="small text-decoration-none">View All &rarr;</a>
            </div>
            @forelse($upcomingAppointments as $appt)
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                    <div>
                        <div class="fw-semibold small">{{ $appt->service->service_name ?? 'Salon Service' }}</div>
                        <div class="text-muted" style="font-size:0.76rem;">{{ \Carbon\Carbon::parse($appt->appointment_date)->format('d M Y, h:i A') }} &bull; {{ $appt->branch->name ?? '' }}</div>
                    </div>
                    <span class="badge bg-secondary-subtle text-dark text-uppercase">{{ str_replace('_', ' ', $appt->status) }}</span>
                </div>
            @empty
                <div class="text-center text-muted py-4 small">No upcoming appointments. <a href="{{ route('book.catalog') }}">Book one now</a>.</div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        <div class="cf-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Recent Invoices</h6>
                <a href="{{ route('customer.invoices') }}" class="small text-decoration-none">View All &rarr;</a>
            </div>
            @forelse($recentInvoices as $inv)
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                    <div>
                        <div class="fw-semibold small">{{ $inv->invoice_number }}</div>
                        <div class="text-muted" style="font-size:0.75rem;">{{ optional($inv->invoice_date)->format('d M Y') }}</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold small">₹{{ number_format((float)$inv->grand_total, 2) }}</div>
                        <a href="{{ route('customer.invoices.pdf', $inv->id) }}" class="small text-decoration-none"><i class="bx bxs-file-pdf"></i> PDF</a>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4 small">No invoices yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
