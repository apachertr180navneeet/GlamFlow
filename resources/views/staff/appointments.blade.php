@extends('staff.layouts.app')

@section('title', 'My Appointments')
@section('page_title', 'My Appointments')

@section('content')
<div class="sf-card p-3 p-md-4">
    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-sm-4 col-md-3">
            <label class="form-label small text-muted mb-1">Filter by Status</label>
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach(['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'] as $st)
                    <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>#</th>
                    <th>Date &amp; Time</th>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Branch</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse($appointments as $appt)
                    <tr>
                        <td class="fw-semibold">{{ $appt->appointment_number ?? ('#' . $appt->id) }}</td>
                        <td>{{ \Carbon\Carbon::parse($appt->appointment_date)->format('d M Y, h:i A') }}</td>
                        <td>{{ $appt->customer->name ?? '-' }}</td>
                        <td>{{ $appt->service->service_name ?? '-' }}</td>
                        <td>{{ $appt->branch->name ?? '-' }}</td>
                        <td>₹{{ number_format($appt->final_amount ?? $appt->total_amount ?? 0, 2) }}</td>
                        <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ str_replace('_', ' ', $appt->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No appointments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $appointments->links() }}</div>
</div>
@endsection
