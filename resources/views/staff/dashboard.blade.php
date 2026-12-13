@extends('staff.layouts.app')

@section('title', 'Staff Dashboard')
@section('page_title', 'Welcome, ' . $staff->first_name)

@section('content')
<!-- Quick Clock In/Out Banner -->
<div class="sf-card p-3 p-md-4 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <div class="text-muted small">{{ now()->format('l, d F Y') }} &bull; Shift: {{ $staff->shift_time ?: '09:30 AM - 06:00 PM' }}</div>
        <h5 class="mb-1 fw-bold">
            @if($todayAttendance && $todayAttendance->check_out)
                Shift completed for today
            @elseif($todayAttendance && $todayAttendance->check_in)
                You are clocked in since {{ \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') }}
            @else
                You haven't clocked in today yet
            @endif
        </h5>
        <div class="small text-muted">
            @if($todayAttendance && $todayAttendance->check_in)
                Status: <span class="badge bg-success-subtle text-success text-uppercase">{{ $todayAttendance->status }}</span>
            @endif
            @if($todayAttendance && $todayAttendance->check_out)
                &bull; Checked out at {{ \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') }}
            @endif
        </div>
    </div>
    <div class="d-flex gap-2">
        @if(!$todayAttendance || !$todayAttendance->check_in)
            <form action="{{ route('staff.attendance.check-in') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-gold px-4"><i class="bx bx-log-in-circle me-1"></i> Clock In</button>
            </form>
        @elseif(!$todayAttendance->check_out)
            <form action="{{ route('staff.attendance.check-out') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-dark px-4"><i class="bx bx-log-out-circle me-1"></i> Clock Out</button>
            </form>
        @else
            <span class="badge bg-success py-2 px-3 fs-6"><i class="bx bx-check-circle me-1"></i> Attendance Marked</span>
        @endif
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="sf-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Today's Bookings</div>
                <div class="fs-3 fw-bold">{{ $todayAppointments->count() }}</div>
            </div>
            <div class="sf-kpi-icon"><i class="bx bx-calendar-event"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sf-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Present This Month</div>
                <div class="fs-3 fw-bold">{{ $presentCount }}</div>
                <div class="small text-muted">{{ $absentCount }} absent</div>
            </div>
            <div class="sf-kpi-icon"><i class="bx bx-time-five"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sf-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Month Commission</div>
                <div class="fs-3 fw-bold">₹{{ number_format($monthCommission, 0) }}</div>
                <div class="small text-muted">{{ $pendingLeaves }} pending leave(s)</div>
            </div>
            <div class="sf-kpi-icon"><i class="bx bx-coin-stack"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sf-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small">Avg Client Rating</div>
                <div class="fs-3 fw-bold">{{ $avgRating ? number_format($avgRating, 1) : 'N/A' }}</div>
                <div class="small text-warning"><i class="bx bxs-star"></i> Client score</div>
            </div>
            <div class="sf-kpi-icon"><i class="bx bx-star"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Today's Appointments -->
    <div class="col-lg-7">
        <div class="sf-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Today's Appointments</h6>
                <a href="{{ route('staff.appointments') }}" class="small text-decoration-none">View All &rarr;</a>
            </div>
            @if($todayAppointments->isEmpty())
                <div class="text-center text-muted py-4">No appointments scheduled for today.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Time</th>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($todayAppointments as $appt)
                                <tr>
                                    <td class="fw-semibold">{{ \Carbon\Carbon::parse($appt->appointment_date)->format('h:i A') }}</td>
                                    <td>{{ $appt->customer->name ?? '-' }}</td>
                                    <td>{{ $appt->service->service_name ?? '-' }}</td>
                                    <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ str_replace('_', ' ', $appt->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($upcomingAppointments->isNotEmpty())
                <hr class="my-4">
                <h6 class="fw-bold mb-3">Upcoming Appointments</h6>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <tbody>
                            @foreach($upcomingAppointments as $up)
                                <tr>
                                    <td class="fw-semibold">{{ \Carbon\Carbon::parse($up->appointment_date)->format('d M, h:i A') }}</td>
                                    <td>{{ $up->customer->name ?? '-' }}</td>
                                    <td>{{ $up->service->service_name ?? '-' }}</td>
                                    <td class="text-end"><span class="badge bg-warning-subtle text-dark text-uppercase">{{ $up->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Target & Recent Feedback -->
    <div class="col-lg-5">
        <div class="sf-card p-3 p-md-4 mb-4">
            <h6 class="fw-bold mb-3">Monthly Target ({{ now()->format('F Y') }})</h6>
            @if($target)
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Service Target</span>
                    <span class="fw-semibold">₹{{ number_format($target->service_target, 0) }}</span>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Product Target</span>
                    <span class="fw-semibold">₹{{ number_format($target->product_target, 0) }}</span>
                </div>
                <div class="d-flex justify-content-between small">
                    <span class="text-muted">Incentive Rate</span>
                    <span class="badge bg-success-subtle text-success">{{ $target->incentive_percentage }}%</span>
                </div>
            @else
                <div class="small text-muted">No target assigned for this month yet.</div>
            @endif
        </div>

        <div class="sf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">Recent Client Feedback</h6>
            @forelse($recentFeedbacks as $fb)
                <div class="border-bottom pb-2 mb-2 last-child-no-border">
                    <div class="d-flex justify-content-between small">
                        <strong>{{ $fb->customer->name ?? 'Client' }}</strong>
                        <span class="text-warning">{{ str_repeat('★', (int) $fb->rating) }}</span>
                    </div>
                    <div class="small text-muted">{{ $fb->comments ?: 'Great service!' }}</div>
                </div>
            @empty
                <div class="small text-muted">No feedback received yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
