@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    @php
        $dashUser = auth()->user();
        $dashCompany = (!$dashUser->hasRole('Admin') && $dashUser->company_id)
            ? \App\Models\Company::with('subscriptionPlan')->find($dashUser->company_id)
            : null;
    @endphp
    @if($dashCompany && $dashUser->hasRole('Company Admin'))
        @php
            $dDays = $dashCompany->daysRemaining();
            $dPayStatus = $dashCompany->subscription_payment_status ?? 'trial';
            $dSubStatus = $dashCompany->subscription_status ?? 'active';
            $dPayBadge = match($dPayStatus) {
                'paid' => ['bg-success', 'Paid'],
                'pending' => ['bg-warning text-dark', 'Payment Pending'],
                'unpaid' => ['bg-danger', 'Unpaid'],
                default => ['bg-info text-dark', 'Free Trial'],
            };
        @endphp
        <div class="card border-0 shadow-sm mb-3" style="border-left:4px solid {{ $dSubStatus === 'trial' ? '#0dcaf0' : ($dPayStatus === 'paid' ? '#39866A' : '#D69B43') }} !important; background:#FFFDFC;">
            <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:rgba(183,110,121,0.14);color:#9F5964;">
                        <i class="bx bx-crown fs-4"></i>
                    </span>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold">{{ $dashCompany->subscriptionPlan->name ?? 'Custom Plan' }}</span>
                            <span class="badge {{ $dSubStatus === 'trial' ? 'bg-info text-dark' : 'bg-label-primary' }} text-uppercase">{{ $dSubStatus }}</span>
                            <span class="badge {{ $dPayBadge[0] }}">{{ $dPayBadge[1] }}</span>
                        </div>
                        <small class="text-muted">
                            @if($dashCompany->subscription_ends_at)
                                @php $dTotal = $dashCompany->totalPeriodDays(); @endphp
                                @if($dashCompany->subscription_starts_at)
                                    Period: <strong>{{ $dashCompany->subscription_starts_at->format('d M Y') }}</strong> &rarr;
                                @endif
                                <strong>{{ $dashCompany->subscription_ends_at->format('d M Y') }}</strong>
                                @if($dDays !== null)
                                    &bull; <span class="{{ $dDays <= 5 ? 'text-danger fw-semibold' : 'text-success fw-semibold' }}">{{ $dDays < 0 ? 'Expired' : $dDays . ($dTotal ? ' / ' . $dTotal : '') . ' day(s) left' }}</span>
                                @endif
                            @else
                                Contact Admin to activate a renewal schedule.
                            @endif
                        </small>
                    </div>
                </div>
                <div class="text-end">
                    @if($dDays !== null)
                        <span class="badge px-3 py-2 fs-6 {{ $dDays <= 5 ? 'bg-danger' : 'bg-success' }}">
                            <i class="bx bx-time-five me-1"></i>{{ $dDays < 0 ? 'Expired' : $dDays . ' ' . \Illuminate\Support\Str::plural('Day', $dDays) . ' Left' }}
                        </span>
                    @endif
                    <div class="small text-muted mt-1"><i class="bx bx-shield-quarter me-1"></i>Managed by Admin</div>
                </div>
            </div>
        </div>
    @endif

    <!-- Hero Welcome Banner -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-spa"></i> Glamora Executive Overview
                </span>
                <h3 class="gf-dash-hero-title">
                    Good {{ now()->hour < 12 ? 'Morning' : (now()->hour < 17 ? 'Afternoon' : 'Evening') }}, {{ auth()->user()->first_name ?? 'Admin' }}
                </h3>
                <p class="gf-dash-hero-sub">
                    Here is your real-time salon performance for {{ now()->format('l, d M Y') }}.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('view appointments')
                <a href="{{ route('admin.appointments.calendar') }}" class="btn gf-dash-hero-btn-light">
                    <i class="bx bx-calendar me-1"></i> Calendar
                </a>
                @endcan
                @can('create appointments')
                <a href="{{ route('admin.appointments.create') }}" class="btn btn-primary rounded-3 px-3">
                    <i class="bx bx-plus me-1"></i> New Appointment
                </a>
                @endcan
            </div>
        </div>
    </div>

    <!-- Store & Branch Filter Bar -->
    <div class="card border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.dashboard') }}" id="dashboardFilterForm" class="no-validate">
                <div class="row align-items-end g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-1" for="dashboardStoreSelect">Store</label>
                        <select name="store_id" id="dashboardStoreSelect" class="form-select" {{ (auth()->user()->store_id && !($canViewAllStores ?? (auth()->user()->hasRole('Admin') || auth()->user()->can('view stores')))) ? 'disabled' : '' }}>
                            <option value="">All Stores</option>
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}" {{ (string)($selectedStoreId ?? request('store_id')) === (string)$store->id ? 'selected' : '' }}>{{ $store->store_name ?? $store->name }}</option>
                            @endforeach
                        </select>
                        @if(auth()->user()->store_id && !($canViewAllStores ?? (auth()->user()->hasRole('Admin') || auth()->user()->can('view stores'))))
                            <input type="hidden" name="store_id" value="{{ auth()->user()->store_id }}">
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-1" for="dashboardBranchSelect">Branch</label>
                        <select name="branch_id" id="dashboardBranchSelect" class="form-select" {{ (auth()->user()->branch_id && !($canViewAllBranches ?? (auth()->user()->hasRole('Admin') || auth()->user()->can('view branches')))) ? 'disabled' : '' }}>
                            <option value="">All Branches</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" data-store-id="{{ $branch->store_id }}" {{ (string)($selectedBranchId ?? request('branch_id')) === (string)$branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        @if(auth()->user()->branch_id && !($canViewAllBranches ?? (auth()->user()->hasRole('Admin') || auth()->user()->can('view branches'))))
                            <input type="hidden" name="branch_id" value="{{ auth()->user()->branch_id }}">
                        @endif
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bx bx-filter-alt me-1"></i> Apply Filter
                        </button>
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary flex-grow-1">
                            <i class="bx bx-reset me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Primary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card gf-kpi-card h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Today Revenue</span>
                        <h4 class="gf-kpi-value">₹{{ number_format($todayRevenue, 2) }}</h4>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-rose">
                        <i class="bx bx-wallet"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card gf-kpi-card h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Monthly Revenue</span>
                        <h4 class="gf-kpi-value">₹{{ number_format($monthlyRevenue, 2) }}</h4>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-plum">
                        <i class="bx bx-line-chart"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card gf-kpi-card h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Total Customers</span>
                        <h4 class="gf-kpi-value">{{ $totalCustomers }}</h4>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-success">
                        <i class="bx bx-group"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card gf-kpi-card h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">New Customers</span>
                        <h4 class="gf-kpi-value">{{ $newCustomers }}</h4>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-warning">
                        <i class="bx bx-user-plus"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Operations Mini-Metrics Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-sm-4 col-xl">
            <div class="card gf-mini-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="gf-kpi-label">Today Appts</span>
                        <h5 class="mb-0 fw-bold">{{ $todayAppointments }}</h5>
                    </div>
                    <span class="gf-mini-icon gf-kpi-icon-plum"><i class="bx bx-calendar-event"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-xl">
            <div class="card gf-mini-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="gf-kpi-label">Completed</span>
                        <h5 class="mb-0 fw-bold text-success">{{ $completedAppointments }}</h5>
                    </div>
                    <span class="gf-mini-icon gf-kpi-icon-success"><i class="bx bx-check-circle"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-xl">
            <div class="card gf-mini-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="gf-kpi-label">Pending</span>
                        <h5 class="mb-0 fw-bold text-warning">{{ $pendingAppointments }}</h5>
                    </div>
                    <span class="gf-mini-icon gf-kpi-icon-warning"><i class="bx bx-time-five"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-sm-6 col-xl">
            <div class="card gf-mini-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="gf-kpi-label">Staff Count</span>
                        <h5 class="mb-0 fw-bold">{{ $staffCount }}</h5>
                    </div>
                    <span class="gf-mini-icon gf-kpi-icon-rose"><i class="bx bx-id-card"></i></span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl">
            <div class="card gf-mini-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="gf-kpi-label">Total Expense</span>
                        <h5 class="mb-0 fw-bold text-primary">₹{{ number_format($totalExpense, 2) }}</h5>
                    </div>
                    <span class="gf-mini-icon gf-kpi-icon-rose"><i class="bx bx-receipt"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row 1 -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 h-100">
                <div class="card-header bg-transparent border-0 pt-3 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0 fw-bold">Daily Revenue</h6>
                        <small class="text-muted">7-day revenue performance</small>
                    </div>
                    <span class="badge rounded-pill bg-label-primary">Last 7 Days</span>
                </div>
                <div class="card-body p-3">
                    <div class="gf-chart-box" id="dailyRevenueChart"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 h-100">
                <div class="card-header bg-transparent border-0 pt-3 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0 fw-bold">Monthly Revenue</h6>
                        <small class="text-muted">Month-over-month totals</small>
                    </div>
                    <span class="badge rounded-pill bg-label-secondary">Monthly Overview</span>
                </div>
                <div class="card-body p-3">
                    <div class="gf-chart-box" id="monthlyRevenueChart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row 2 -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 h-100">
                <div class="card-header bg-transparent border-0 pt-3 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0 fw-bold">Appointment Trend</h6>
                        <small class="text-muted">Booking volume over time</small>
                    </div>
                    <span class="badge rounded-pill bg-label-warning">Volume Trend</span>
                </div>
                <div class="card-body p-3">
                    <div class="gf-chart-box" id="appointmentTrendChart"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 h-100">
                <div class="card-header bg-transparent border-0 pt-3 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0 fw-bold">Customer Growth</h6>
                        <small class="text-muted">New client acquisition</small>
                    </div>
                    <span class="badge rounded-pill bg-label-success">New Acquisition</span>
                </div>
                <div class="card-body p-3">
                    <div class="gf-chart-box" id="customerGrowthChart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Appointments Table -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0">
                <div class="card-header bg-transparent border-0 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 px-4 pb-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="gf-section-icon">
                            <i class="bx bx-calendar-check"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-0 fw-bold">Recent Appointments</h6>
                            <small class="text-muted">Latest scheduled &amp; completed visits</small>
                        </div>
                    </div>
                    <a href="{{ route('admin.appointments.index') }}" class="btn btn-sm btn-primary rounded-pill px-3">
                        View All <i class="bx bx-right-arrow-alt ms-1"></i>
                    </a>
                </div>
                <div class="table-responsive text-nowrap px-3 pb-3 mt-1">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Staff</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentAppointments as $appt)
                            @php
                                $custName = $appt->customer->full_name ?? $appt->customer->name ?? 'N/A';
                                $initials = collect(explode(' ', trim($custName)))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'C';
                                $statusClass = match($appt->status) {
                                    'completed' => 'bg-label-success',
                                    'confirmed' => 'bg-label-info',
                                    'checked_in' => 'bg-label-primary',
                                    'in_progress' => 'bg-label-secondary',
                                    'pending' => 'bg-label-warning',
                                    'cancelled' => 'bg-label-danger',
                                    'no_show' => 'bg-label-dark',
                                    default => 'bg-label-secondary'
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="gf-dash-avatar">{{ $initials }}</span>
                                        <span class="fw-semibold">{{ $custName }}</span>
                                    </div>
                                </td>
                                <td>{{ $appt->service->service_name ?? 'N/A' }}</td>
                                <td>{{ $appt->staff->full_name ?? $appt->staff->name ?? 'N/A' }}</td>
                                <td>{{ $appt->appointment_date ? \Carbon\Carbon::parse($appt->appointment_date)->format('d M Y') : 'N/A' }}</td>
                                <td>{{ $appt->appointment_date ? \Carbon\Carbon::parse($appt->appointment_date)->format('h:i A') : 'N/A' }}</td>
                                <td>
                                    <span class="badge {{ $statusClass }} rounded-pill">{{ ucfirst(str_replace('_', ' ', $appt->status)) }}</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No recent appointments</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener("DOMContentLoaded", function() {
    const axisLabelStyle = { colors: '#6B5B60', fontWeight: 600, fontFamily: 'Outfit, Inter, sans-serif' };
    const gridColor = 'rgba(183, 110, 121, 0.14)';

    new ApexCharts(document.querySelector("#dailyRevenueChart"), {
        series: [{ name: 'Revenue', data: @json($dailyRevenueTotals ?? []) }],
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'Outfit, Inter, sans-serif' },
        colors: ['#B76E79'],
        plotOptions: { bar: { borderRadius: 8, columnWidth: '45%' } },
        xaxis: { categories: @json($dailyRevenueDates ?? []), labels: { style: axisLabelStyle } },
        yaxis: { labels: { style: axisLabelStyle } },
        grid: { borderColor: gridColor },
        tooltip: { theme: 'light' }
    }).render();

    new ApexCharts(document.querySelector("#monthlyRevenueChart"), {
        series: [{ name: 'Revenue', data: @json($monthlyRevenueTotals ?? []) }],
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'Outfit, Inter, sans-serif' },
        colors: ['#44343A'],
        plotOptions: { bar: { borderRadius: 8, columnWidth: '45%' } },
        xaxis: { categories: @json($monthlyRevenueLabels ?? []), labels: { style: axisLabelStyle } },
        yaxis: { labels: { style: axisLabelStyle } },
        grid: { borderColor: gridColor },
        tooltip: { theme: 'light' }
    }).render();

    new ApexCharts(document.querySelector("#appointmentTrendChart"), {
        series: [{ name: 'Appointments', data: @json($appointmentTrendTotals ?? []) }],
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Outfit, Inter, sans-serif' },
        stroke: { curve: 'smooth', width: 3 },
        colors: ['#D69B43'],
        fill: { type: 'gradient', gradient: { opacityFrom: 0.38, opacityTo: 0.04 } },
        xaxis: { categories: @json($appointmentTrendDates ?? []), labels: { style: axisLabelStyle } },
        yaxis: { labels: { style: axisLabelStyle } },
        grid: { borderColor: gridColor },
        tooltip: { theme: 'light' }
    }).render();

    new ApexCharts(document.querySelector("#customerGrowthChart"), {
        series: [{ name: 'Customers', data: @json($customerGrowthTotals ?? []) }],
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Outfit, Inter, sans-serif' },
        colors: ['#39866A'],
        fill: { type: 'gradient', gradient: { opacityFrom: 0.38, opacityTo: 0.04 } },
        stroke: { curve: 'smooth', width: 3 },
        xaxis: { categories: @json($customerGrowthDates ?? []), labels: { style: axisLabelStyle } },
        yaxis: { labels: { style: axisLabelStyle } },
        grid: { borderColor: gridColor },
        tooltip: { theme: 'light' }
    }).render();

    if (window.setupDependentBranchSelect) {
        window.setupDependentBranchSelect('#dashboardStoreSelect', '#dashboardBranchSelect');
    }
});
</script>
@endsection
