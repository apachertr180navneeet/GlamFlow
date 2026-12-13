@extends('customer.layouts.app')
@section('title', 'My Appointments')
@section('page_title', 'My Appointments')

@section('content')
<div class="cf-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr><th>#</th><th>Date &amp; Time</th><th>Service</th><th>Stylist</th><th>Branch</th><th>Amount</th><th>Status</th></tr>
            </thead>
            <tbody class="small">
                @forelse($appointments as $appt)
                    <tr>
                        <td class="fw-semibold">{{ $appt->appointment_number ?? ('#' . $appt->id) }}</td>
                        <td>{{ \Carbon\Carbon::parse($appt->appointment_date)->format('d M Y, h:i A') }}</td>
                        <td>{{ $appt->service->service_name ?? '-' }}</td>
                        <td>{{ $appt->staff->full_name ?? '-' }}</td>
                        <td>{{ $appt->branch->name ?? '-' }}</td>
                        <td>₹{{ number_format((float)($appt->final_amount ?? $appt->total_amount ?? 0), 2) }}</td>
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
