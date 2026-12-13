@extends('staff.layouts.app')

@section('title', 'My Attendance')
@section('page_title', 'Attendance History')

@section('content')
<div class="row g-3 mb-4">
    @foreach(['present' => 'success', 'late' => 'warning', 'half_day' => 'info', 'absent' => 'danger', 'leave' => 'secondary'] as $k => $color)
        <div class="col-6 col-md">
            <div class="sf-card p-3 text-center">
                <div class="small text-muted text-uppercase">{{ str_replace('_', ' ', $k) }}</div>
                <div class="fs-4 fw-bold text-{{ $color }}">{{ $summary[$k] ?? 0 }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="sf-card p-3 p-md-4">
    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-sm-4 col-md-3">
            <label class="form-label small text-muted mb-1">Month</label>
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" onchange="this.form.submit()">
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Date</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse($attendances as $att)
                    <tr>
                        <td class="fw-semibold">{{ \Carbon\Carbon::parse($att->date)->format('d M Y (D)') }}</td>
                        <td>{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '-' }}</td>
                        <td>{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '-' }}</td>
                        <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ str_replace('_', ' ', $att->status) }}</span></td>
                        <td class="text-muted">{{ $att->remarks ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No attendance records for this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
