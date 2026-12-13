@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Luxury Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-buildings"></i> Multi-Company Organization
                </span>
                <h3 class="gf-dash-hero-title">Companies</h3>
                <p class="gf-dash-hero-sub">
                    Manage multi-company tenants, GSTINs, business types, and operational availability.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="d-inline-flex align-items-center gap-2" role="group" aria-label="View Switcher">
                    <button type="button" class="btn gf-dash-hero-btn-light active" id="btnCardView">
                        <i class="bx bx-grid-alt me-1"></i> Cards
                    </button>
                    <button type="button" class="btn gf-dash-hero-btn-light" id="btnTableView">
                        <i class="bx bx-list-ul me-1"></i> Table
                    </button>
                </div>
                <button type="button" class="btn btn-primary px-3" id="btnAddCompany">
                    <i class="bx bx-plus me-1"></i> Add Company
                </button>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-rose h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Total Companies</span>
                        <h4 class="gf-kpi-value">{{ $totalCount }}</h4>
                        <span class="gf-kpi-sub">Registered tenants</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-rose">
                        <i class="bx bx-buildings"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-success h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Active Companies</span>
                        <h4 class="gf-kpi-value text-success">{{ $activeCount }}</h4>
                        <span class="gf-kpi-sub">Currently operational</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-success">
                        <i class="bx bx-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-warning h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Inactive Companies</span>
                        <h4 class="gf-kpi-value text-warning">{{ $inactiveCount }}</h4>
                        <span class="gf-kpi-sub">Paused or archived</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-warning">
                        <i class="bx bx-pause-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="card border-0 mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="gf-filter-pills" id="companyStatusPills">
                <button type="button" class="gf-filter-pill active" data-filter="all">All <span class="gf-pill-count">{{ $totalCount }}</span></button>
                <button type="button" class="gf-filter-pill" data-filter="1">Active <span class="gf-pill-count">{{ $activeCount }}</span></button>
                <button type="button" class="gf-filter-pill" data-filter="0">Inactive <span class="gf-pill-count">{{ $inactiveCount }}</span></button>
            </div>
            <div class="input-group gf-search-group w-auto">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="text" id="companySearchInput" class="form-control" value="{{ $search }}" placeholder="Search by name, code, GSTIN...">
            </div>
        </div>
    </div>

    <!-- Card Grid View -->
    <div class="row g-3 mb-4" id="companiesCardGrid">
        @forelse($companies as $company)
        @php
            $initials = collect(explode(' ', trim($company->name ?? 'C')))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'C';
        @endphp
        <div class="col-12 col-md-6 col-xl-4 company-card-col"
             data-id="{{ $company->id }}"
             data-status="{{ $company->is_active ? '1' : '0' }}"
             data-search="{{ strtolower(($company->name ?? '') . ' ' . ($company->code ?? '') . ' ' . ($company->gstin ?? '') . ' ' . ($company->phone ?? '') . ' ' . ($company->email ?? '')) }}">
            <div class="card gf-store-card-v2 h-100">
                <div class="gf-store-card-banner">
                    <button type="button"
                        class="gf-status-pill-btn gf-store-banner-pill btn-toggle-company-status {{ $company->is_active ? 'is-active' : 'is-inactive' }}"
                        data-url="{{ route('admin.companies.toggle-status', $company->id) }}">
                        <span class="gf-status-dot"></span>
                        <span class="gf-status-text">{{ $company->is_active ? 'Active' : 'Inactive' }}</span>
                    </button>
                </div>

                <div class="card-body pt-0 px-4 pb-4">
                    <div class="d-flex align-items-end gap-3 mb-3">
                        <span class="gf-store-avatar-overlap">{{ $initials }}</span>
                        <div class="pb-1">
                            <h5 class="fw-bold mb-0">{{ $company->name }}</h5>
                            <small class="text-muted">{{ $company->code }} &bull; {{ ucwords(str_replace('_', ' ', $company->business_type)) }}</small>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-phone"></i> Phone</span>
                                <div class="gf-store-detail-value">{{ $company->phone ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-envelope"></i> Email</span>
                                <div class="gf-store-detail-value">{{ $company->email ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-file"></i> GSTIN</span>
                                <div class="gf-store-detail-value">{{ $company->gstin ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-money"></i> Currency</span>
                                <div class="gf-store-detail-value">{{ $company->currency }} ({{ $company->currency_symbol }})</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="gf-store-detail-box d-flex align-items-center justify-content-between gap-2">
                                <div class="text-truncate">
                                    <span class="gf-store-detail-label"><i class="bx bx-crown"></i> Subscription Plan</span>
                                    <div class="gf-store-detail-value">
                                        {{ $company->subscriptionPlan->name ?? 'No Plan Assigned' }}
                                        @if($company->subscription_ends_at)
                                            @php
                                                $daysLeft = $company->daysRemaining();
                                                $totalDays = $company->totalPeriodDays();
                                            @endphp
                                            <small class="{{ $daysLeft < 0 ? 'text-danger' : ($daysLeft <= 7 ? 'text-warning' : 'text-success') }} ms-1">
                                                ({{ $daysLeft < 0 ? 'Expired' : $daysLeft . ($totalDays ? ' / ' . $totalDays : '') . ' days left' }})
                                            </small>
                                            <div class="text-muted fw-normal" style="font-size:0.72rem;">
                                                {{ $company->subscription_starts_at ? $company->subscription_starts_at->format('d M Y') . ' → ' : '' }}{{ $company->subscription_ends_at->format('d M Y') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-1">
                                    <span class="badge {{ $company->isSubscriptionActive() ? 'bg-label-success' : 'bg-label-danger' }} text-uppercase">
                                        {{ $company->subscription_status ?: 'active' }}
                                    </span>
                                    @php
                                        $cps = $company->subscription_payment_status ?? 'trial';
                                        $cpsBadge = match($cps) { 'paid' => 'bg-success', 'pending' => 'bg-warning text-dark', 'unpaid' => 'bg-danger', default => 'bg-info text-dark' };
                                    @endphp
                                    <span class="badge {{ $cpsBadge }}" style="font-size:0.65rem;">{{ strtoupper($cps) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="gf-store-detail-box d-flex align-items-center justify-content-between gap-2">
                                <div class="text-truncate">
                                    <span class="gf-store-detail-label"><i class="bx bx-link"></i> Branded Login URL</span>
                                    <a href="{{ $company->login_url }}" target="_blank" class="gf-store-detail-value text-primary text-decoration-none d-block text-truncate">
                                        {{ $company->login_url }}
                                    </a>
                                </div>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" title="Copy Login URL" onclick="navigator.clipboard.writeText('{{ $company->login_url }}'); this.innerHTML='<i class=\'bx bx-check\'></i>'; setTimeout(() => this.innerHTML='<i class=\'bx bx-copy\'></i>', 1500);">
                                        <i class="bx bx-copy"></i>
                                    </button>
                                    <a href="{{ $company->login_url }}" target="_blank" class="btn btn-sm btn-primary py-1 px-2" title="Open Branded Login">
                                        <i class="bx bx-link-external"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="gf-store-card-footer mt-auto d-block p-3" style="background:#FCFAF9;border-top:1px solid rgba(183,110,121,0.16);">
                    @php
                        $modCount = is_array($company->enabled_modules) ? count($company->enabled_modules) : count($availableModules);
                        $cReqs = auth()->user()->hasRole('Admin') ? $companyRequests->get($company->id, collect()) : collect();
                        $cPending = $cReqs->where('payment_status', 'pending')->count();
                    @endphp
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-1">
                        <span class="d-inline-flex align-items-center gap-1 fw-semibold text-nowrap" style="font-size:12px;color:#5C4950;background:#F3ECEA;padding:4px 10px;border-radius:999px;">
                            <i class="bx bx-grid-alt" style="color:#9F5964;"></i>
                            <span>{{ $modCount }} / {{ count($availableModules) }} Modules</span>
                        </span>
                        @if(auth()->user()->hasRole('Admin'))
                            @if($cPending > 0)
                                <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-nowrap fw-bold d-inline-flex align-items-center gap-1 btn-view-requests"
                                    style="font-size:11.5px;color:#B47412;"
                                    data-company-name="{{ $company->name }}"
                                    data-requests='@json($cReqs->values())'
                                    title="View Pending Renewal Requests">
                                    <span class="d-inline-block rounded-circle" style="width:7px;height:7px;background:#E09F3E;"></span>
                                    {{ $cPending }} Pending {{ \Illuminate\Support\Str::plural('Request', $cPending) }}
                                </button>
                            @else
                                <span class="text-muted text-nowrap" style="font-size:11.5px;">
                                    <i class="bx bx-check-shield me-1" style="color:#39866A;"></i>{{ $cReqs->count() }} {{ \Illuminate\Support\Str::plural('Record', $cReqs->count()) }}
                                </span>
                            @endif
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        @if(auth()->user()->hasRole('Admin'))
                        <button type="button" class="btn btn-sm btn-primary btn-manage-sub flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1 text-nowrap"
                            style="height:36px;border-radius:10px;font-weight:600;"
                            data-company='@json($company)'
                            data-url="{{ route('admin.companies.subscription', $company->id) }}">
                            <i class="bx bx-crown"></i>
                            <span>Renew</span>
                        </button>
                        <button type="button" class="btn btn-sm bg-white position-relative btn-view-requests d-inline-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:36px;height:36px;border-radius:10px;border:1px solid rgba(183,110,121,0.32);color:#5C4950;"
                            data-company-name="{{ $company->name }}"
                            data-requests='@json($cReqs->values())'
                            title="Renewal Requests & History">
                            <i class="bx bx-history fs-5"></i>
                            @if($cPending > 0)
                                <span class="position-absolute badge rounded-pill bg-danger" style="top:-6px;right:-6px;font-size:0.62rem;min-width:18px;height:18px;display:inline-flex;align-items:center;justify-content:center;padding:0 5px;border:2px solid #FCFAF9;z-index:2;">{{ $cPending }}</span>
                            @endif
                        </button>
                        @endif
                        <button type="button" class="btn btn-sm gf-btn-soft-rose btn-edit-company d-inline-flex align-items-center justify-content-center gap-1 text-nowrap flex-shrink-0 {{ auth()->user()->hasRole('Admin') ? '' : 'flex-grow-1' }}"
                            style="height:36px;padding:0 13px;border-radius:10px;font-weight:600;"
                            data-company='@json($company)'
                            data-update-url="{{ route('admin.companies.update', $company->id) }}"
                            title="Edit Company">
                            <i class="bx bx-edit-alt"></i>
                            <span>Edit</span>
                        </button>
                        <form method="POST" action="{{ route('admin.companies.destroy', $company->id) }}" class="m-0 flex-shrink-0"
                            onsubmit="return confirm('Delete this company?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm gf-btn-soft-danger d-inline-flex align-items-center justify-content-center"
                                style="width:36px;height:36px;border-radius:10px;"
                                title="Delete Company">
                                <i class="bx bx-trash fs-6"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0">
                <div class="card-body text-center py-5">
                    <span class="gf-section-icon mb-3"><i class="bx bx-buildings"></i></span>
                    <h5 class="fw-bold mb-1">No Companies Found</h5>
                    <p class="text-muted mb-3">Get started by adding your first company.</p>
                    <button type="button" class="btn btn-primary" id="btnAddCompanyEmpty">
                        <i class="bx bx-plus me-1"></i> Add Company
                    </button>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    <!-- Table View (Toggleable) -->
    <div class="row gf-hidden" id="companiesTableSection">
        <div class="col-12">
            <div class="card border-0 overflow-hidden gf-table-wrap">
                <div class="card-header gf-table-card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <span class="gf-section-icon">
                            <i class="bx bx-list-ul"></i>
                        </span>
                        <div>
                            <h5 class="card-title mb-0">All Companies</h5>
                            <small class="text-muted">Click status pill to activate or deactivate a company</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive text-nowrap">
                        <table class="table gf-luxury-table align-middle mb-0 w-100" id="companiesTable">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Company Name</th>
                                    <th>Business Type</th>
                                    <th>GSTIN</th>
                                    <th>Contact</th>
                                    <th>Currency</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($companies as $company)
                                <tr class="company-table-row"
                                    data-status="{{ $company->is_active ? '1' : '0' }}"
                                    data-search="{{ strtolower(($company->name ?? '') . ' ' . ($company->code ?? '') . ' ' . ($company->gstin ?? '') . ' ' . ($company->phone ?? '') . ' ' . ($company->email ?? '')) }}">
                                    <td><span class="badge bg-label-primary">{{ $company->code }}</span></td>
                                    <td class="fw-semibold">{{ $company->name }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $company->business_type)) }}</td>
                                    <td>{{ $company->gstin ?? '-' }}</td>
                                    <td>{{ $company->phone ?? $company->email ?? '-' }}</td>
                                    <td>{{ $company->currency }} ({{ $company->currency_symbol }})</td>
                                    <td>
                                        <button type="button"
                                            class="gf-status-pill-btn btn-toggle-company-status {{ $company->is_active ? 'is-active' : 'is-inactive' }}"
                                            data-url="{{ route('admin.companies.toggle-status', $company->id) }}">
                                            <span class="gf-status-dot"></span>
                                            <span class="gf-status-text">{{ $company->is_active ? 'Active' : 'Inactive' }}</span>
                                        </button>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm gf-btn-soft-rose btn-edit-company"
                                            data-company='@json($company)'
                                            data-update-url="{{ route('admin.companies.update', $company->id) }}">
                                            <i class="bx bx-edit-alt me-1"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.companies.destroy', $company->id) }}" class="d-inline"
                                            onsubmit="return confirm('Delete this company?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm gf-btn-soft-danger">
                                                <i class="bx bx-trash me-1"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($companies->hasPages())
    <div class="mt-3">
        {{ $companies->links() }}
    </div>
    @endif
</div>

<!-- Add / Edit Company Modal -->
<div class="modal fade" id="companyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="companyForm" method="POST" action="{{ route('admin.companies.store') }}">
                @csrf
                <input type="hidden" name="_method" id="companyFormMethod" value="POST">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="companyModalTitle">Add Company</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Company Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="c_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Company Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="c_code" class="form-control text-uppercase" required placeholder="e.g. GF01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Legal Name</label>
                            <input type="text" name="legal_name" id="c_legal_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Business Type <span class="text-danger">*</span></label>
                            <select name="business_type" id="c_business_type" class="form-select" required>
                                <option value="salon_spa">Salon &amp; Spa</option>
                                <option value="hair_salon">Hair Salon</option>
                                <option value="beauty_salon">Beauty Salon</option>
                                <option value="barber_shop">Barber Shop</option>
                                <option value="nail_studio">Nail Studio</option>
                                <option value="spa_wellness">Spa &amp; Wellness Center</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="c_email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" id="c_phone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">GSTIN</label>
                            <input type="text" name="gstin" id="c_gstin" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">PAN</label>
                            <input type="text" name="pan" id="c_pan" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Currency</label>
                            <input type="text" name="currency" id="c_currency" class="form-control" value="INR">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Symbol</label>
                            <input type="text" name="currency_symbol" id="c_currency_symbol" class="form-control" value="₹">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" id="c_city" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <input type="text" name="state" id="c_state" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pincode</label>
                            <input type="text" name="pincode" id="c_pincode" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="c_address" rows="2" class="form-control"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="border rounded p-3 mb-1" style="background:#FBF7F5;border-color:rgba(183,110,121,0.22)!important;">
                                <label class="form-label fw-bold mb-2"><i class="bx bx-crown text-primary me-1"></i> Subscription Details</label>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Plan</label>
                                        <select name="subscription_plan_id" id="c_plan_id" class="form-select form-select-sm no-select2">
                                            <option value="">-- Custom / No Plan --</option>
                                            @foreach($subscriptionPlans as $plan)
                                                <option value="{{ $plan->id }}" data-days="{{ $plan->duration_days }}" data-modules='@json($plan->modules ?? [])'>
                                                    {{ $plan->name }} (₹{{ number_format((float)$plan->price, 0) }}/{{ $plan->billing_cycle }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Start Date</label>
                                        <input type="date" name="subscription_starts_at" id="c_sub_start" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Expiry Date</label>
                                        <input type="date" name="subscription_ends_at" id="c_sub_end" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small mb-1">Status</label>
                                        <select name="subscription_status" id="c_sub_status" class="form-select form-select-sm no-select2">
                                            <option value="active">Active</option>
                                            <option value="trial">Trial</option>
                                            <option value="expired">Expired</option>
                                            <option value="suspended">Suspended</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="border rounded p-3" style="background:#FCFAF9;border-color:rgba(183,110,121,0.22)!important;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <label class="form-label fw-bold mb-0"><i class="bx bx-grid-alt text-primary me-1"></i> Assigned Modules</label>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btnAllCompanyMods">Select All</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnNoneCompanyMods">Clear All</button>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    @foreach($availableModules as $mKey => $mMeta)
                                    <div class="col-sm-6 col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input company-mod-cb" type="checkbox" name="enabled_modules[]" value="{{ $mKey }}" id="c_mod_{{ $mKey }}" checked>
                                            <label class="form-check-label small" for="c_mod_{{ $mKey }}">{{ $mMeta['label'] }}</label>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="c_is_active" value="1" checked>
                                <label class="form-check-label" for="c_is_active">Active Company</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Company</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Company Renewal Requests & History Modal -->
@if(auth()->user()->hasRole('Admin'))
<style>
    #companyRequestsModal .req-modal-body {
        background: #FBF8F6;
    }
    #companyRequestsModal .req-summary-card {
        background: #fff;
        border: 1px solid rgba(183, 110, 121, 0.18);
        border-radius: 12px;
        padding: 12px 14px;
    }
    #companyRequestsModal .req-summary-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #8C767E;
    }
    #companyRequestsModal .req-summary-value {
        font-size: 1.15rem;
        font-weight: 800;
        color: #44343A;
        line-height: 1.2;
        margin-top: 2px;
    }
    #companyRequestsModal .req-item-card {
        background: #fff;
        border: 1px solid rgba(68, 52, 58, 0.10);
        border-left: 4px solid #B76E79;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 10px rgba(68, 52, 58, 0.04);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    #companyRequestsModal .req-item-card:hover {
        box-shadow: 0 6px 18px rgba(68, 52, 58, 0.08);
        transform: translateY(-1px);
    }
    #companyRequestsModal .req-item-card.is-pending { border-left-color: #E09F3E; }
    #companyRequestsModal .req-item-card.is-paid { border-left-color: #39866A; }
    #companyRequestsModal .req-item-card.is-trial { border-left-color: #2B9EB3; }
    #companyRequestsModal .req-item-card.is-unpaid { border-left-color: #C84B4B; }
    #companyRequestsModal .req-plan-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(183, 110, 121, 0.12);
        color: #9F5964;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    #companyRequestsModal .req-note-box {
        background: #F8F3EF;
        border: 1px solid rgba(183, 110, 121, 0.18);
        border-radius: 10px;
        padding: 8px 12px;
        font-size: 12.5px;
        color: #5C4950;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    #companyRequestsModal .req-action-pill {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .04em;
        padding: 3px 9px;
        border-radius: 999px;
        text-transform: uppercase;
        background: rgba(183, 110, 121, 0.14);
        color: #9F5964;
    }
    #companyRequestsModal .req-status-pill {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .03em;
        padding: 4px 10px;
        border-radius: 999px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    #companyRequestsModal .req-status-pending { background: #FFF4E1; color: #B47412; border: 1px solid #F4D396; }
    #companyRequestsModal .req-status-paid { background: #E9F6F0; color: #2D6F57; border: 1px solid #B7DEC9; }
    #companyRequestsModal .req-status-trial { background: #E7F6F9; color: #1C7283; border: 1px solid #B1DFE8; }
    #companyRequestsModal .req-status-unpaid { background: #FCEEEE; color: #B43C3C; border: 1px solid #ECC0C0; }
    #companyRequestsModal .btn-req-approve {
        background: #39866A;
        border-color: #39866A;
        color: #fff;
        font-weight: 600;
        border-radius: 9px;
        padding: 6px 14px;
        white-space: nowrap;
    }
    #companyRequestsModal .btn-req-approve:hover {
        background: #2F7159;
        border-color: #2F7159;
        color: #fff;
    }
    #companyRequestsModal .btn-req-reject {
        background: #FFF7F7;
        border: 1px solid rgba(200, 75, 75, 0.35);
        color: #B43C3C;
        font-weight: 600;
        border-radius: 9px;
        padding: 6px 12px;
        white-space: nowrap;
    }
    #companyRequestsModal .btn-req-reject:hover {
        background: #FCE8E8;
        border-color: #C84B4B;
        color: #962E2E;
    }
    #companyRequestsModal .req-meta-chip {
        font-size: 12px;
        color: #6B575E;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    #companyRequestsModal .req-empty-icon {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: rgba(183, 110, 121, 0.12);
        color: #9F5964;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        margin-bottom: 12px;
    }
</style>
<div class="modal fade" id="companyRequestsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius:16px;">
            <div class="modal-header gf-modal-header-luxury py-3 px-4">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:42px;height:42px;background:rgba(255,255,255,0.14);color:#fff;font-size:1.3rem;">
                        <i class="bx bx-history"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 text-white fw-bold">Renewal Requests &amp; History</h5>
                        <small id="reqModalCompanyName" style="color:rgba(255,255,255,0.78);"></small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body req-modal-body p-4">
                <!-- Live Summary Strip -->
                <div class="row g-2 mb-3" id="reqModalSummary">
                    <div class="col-4">
                        <div class="req-summary-card">
                            <div class="req-summary-label">Total Entries</div>
                            <div class="req-summary-value" id="reqSumTotal">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="req-summary-card">
                            <div class="req-summary-label">Pending</div>
                            <div class="req-summary-value" style="color:#B47412;" id="reqSumPending">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="req-summary-card">
                            <div class="req-summary-label">Total Paid</div>
                            <div class="req-summary-value" style="color:#2D6F57;" id="reqSumPaid">₹0</div>
                        </div>
                    </div>
                </div>

                <!-- Request Cards List -->
                <div id="reqModalBody" class="d-flex flex-column gap-3"></div>
            </div>
            <div class="modal-footer bg-white border-top px-4 py-3">
                <span class="text-muted small me-auto"><i class="bx bx-shield-quarter me-1"></i>Admin approval activates the renewal immediately</span>
                <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif
<!-- Admin-Only Start / Trial / Renew Subscription Modal -->
@if(auth()->user()->hasRole('Admin'))
<div class="modal fade" id="subModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="subForm" method="POST">
                @csrf
                <div class="modal-header gf-modal-header-luxury">
                    <div>
                        <h5 class="modal-title mb-0"><i class="bx bx-crown me-1"></i> Manage Subscription</h5>
                        <small id="subCompanyName"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Action *</label>
                            <select name="action_type" id="sub_action" class="form-select no-select2" required>
                                <option value="renew">Renew Subscription</option>
                                <option value="start">Start Paid Plan</option>
                                <option value="trial">Start Free Trial</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Plan *</label>
                            <select name="subscription_plan_id" id="sub_plan" class="form-select no-select2" required>
                                @foreach($subscriptionPlans as $plan)
                                    <option value="{{ $plan->id }}" data-price="{{ $plan->price }}" data-days="{{ $plan->duration_days }}">{{ $plan->name }} (₹{{ number_format((float)$plan->price, 0) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6" id="subTrialDaysWrap" style="display:none;">
                            <label class="form-label fw-semibold">Trial Days <small class="text-muted fw-normal">(default 5)</small></label>
                            <input type="number" min="1" max="365" name="trial_days" id="sub_trial_days" class="form-control" value="5">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Start Date *</label>
                            <input type="date" name="subscription_starts_at" id="sub_start" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Expiry / Renew Date *</label>
                            <input type="date" name="subscription_ends_at" id="sub_end" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Payment Status *</label>
                            <select name="subscription_payment_status" id="sub_pay_status" class="form-select no-select2" required>
                                <option value="paid">Paid (Payment Received)</option>
                                <option value="pending">Pending</option>
                                <option value="unpaid">Unpaid</option>
                                <option value="trial">Free Trial</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Amount (₹)</label>
                            <input type="number" step="0.01" min="0" name="amount" id="sub_amount" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Payment Mode</label>
                            <select name="payment_mode" class="form-select no-select2">
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ref / UTR No.</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="Optional">
                        </div>
                        <div class="col-12">
                            <input type="text" name="notes" class="form-control" placeholder="Admin notes (optional)">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="sync_modules" id="sub_sync_mods" value="1" checked>
                                <label class="form-check-label small" for="sub_sync_mods">Auto-sync company modules to selected plan</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Save Subscription</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const companyModal = new bootstrap.Modal(document.getElementById('companyModal'));
    const form = document.getElementById('companyForm');
    const methodInput = document.getElementById('companyFormMethod');
    const titleEl = document.getElementById('companyModalTitle');

    const btnCardView = document.getElementById('btnCardView');
    const btnTableView = document.getElementById('btnTableView');
    const cardGrid = document.getElementById('companiesCardGrid');
    const tableSection = document.getElementById('companiesTableSection');

    btnCardView.addEventListener('click', function () {
        btnCardView.classList.add('active');
        btnTableView.classList.remove('active');
        cardGrid.classList.remove('gf-hidden');
        tableSection.classList.add('gf-hidden');
    });

    btnTableView.addEventListener('click', function () {
        btnTableView.classList.add('active');
        btnCardView.classList.remove('active');
        tableSection.classList.remove('gf-hidden');
        cardGrid.classList.add('gf-hidden');
    });

    let activeFilter = 'all';
    const searchInput = document.getElementById('companySearchInput');

    function applyFilters() {
        const q = (searchInput.value || '').toLowerCase().trim();
        document.querySelectorAll('.company-card-col, .company-table-row').forEach(el => {
            const matchesStatus = activeFilter === 'all' || el.dataset.status === activeFilter;
            const matchesSearch = !q || (el.dataset.search || '').includes(q);
            el.style.display = (matchesStatus && matchesSearch) ? '' : 'none';
        });
    }

    document.querySelectorAll('#companyStatusPills .gf-filter-pill').forEach(pill => {
        pill.addEventListener('click', function () {
            document.querySelectorAll('#companyStatusPills .gf-filter-pill').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            activeFilter = this.dataset.filter;
            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);

        document.getElementById('btnAllCompanyMods')?.addEventListener('click', () => {
        document.querySelectorAll('.company-mod-cb').forEach(cb => cb.checked = true);
    });
    document.getElementById('btnNoneCompanyMods')?.addEventListener('click', () => {
        document.querySelectorAll('.company-mod-cb').forEach(cb => cb.checked = false);
    });

    document.getElementById('c_plan_id')?.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) return;
        const mods = JSON.parse(opt.dataset.modules || '[]');
        document.querySelectorAll('.company-mod-cb').forEach(cb => cb.checked = mods.includes(cb.value));

        const days = parseInt(opt.dataset.days || '30', 10);
        const startEl = document.getElementById('c_sub_start');
        const endEl = document.getElementById('c_sub_end');
        if (!startEl.value) {
            startEl.value = new Date().toISOString().slice(0, 10);
        }
        const d = new Date(startEl.value);
        d.setDate(d.getDate() + days);
        endEl.value = d.toISOString().slice(0, 10);
    });

    function openAddModal() {
        form.action = "{{ route('admin.companies.store') }}";
        methodInput.value = 'POST';
        titleEl.textContent = 'Add Company';
        form.reset();
        document.getElementById('c_currency').value = 'INR';
        document.getElementById('c_currency_symbol').value = '₹';
        document.getElementById('c_is_active').checked = true;
        document.getElementById('c_plan_id').value = '';
        document.getElementById('c_sub_start').value = new Date().toISOString().slice(0, 10);
        document.getElementById('c_sub_end').value = '';
        document.getElementById('c_sub_status').value = 'active';
        document.querySelectorAll('.company-mod-cb').forEach(cb => cb.checked = true);
        companyModal.show();
    }

    document.getElementById('btnAddCompany').addEventListener('click', openAddModal);
    const btnEmpty = document.getElementById('btnAddCompanyEmpty');
    if (btnEmpty) btnEmpty.addEventListener('click', openAddModal);

    document.querySelectorAll('.btn-edit-company').forEach(btn => {
        btn.addEventListener('click', function () {
            const c = JSON.parse(this.dataset.company);
            form.action = this.dataset.updateUrl;
            methodInput.value = 'PUT';
            titleEl.textContent = 'Edit Company';
            document.getElementById('c_name').value = c.name || '';
            document.getElementById('c_code').value = c.code || '';
            document.getElementById('c_legal_name').value = c.legal_name || '';
            document.getElementById('c_business_type').value = c.business_type || 'salon_spa';
            document.getElementById('c_email').value = c.email || '';
            document.getElementById('c_phone').value = c.phone || '';
            document.getElementById('c_gstin').value = c.gstin || '';
            document.getElementById('c_pan').value = c.pan || '';
            document.getElementById('c_currency').value = c.currency || 'INR';
            document.getElementById('c_currency_symbol').value = c.currency_symbol || '₹';
            document.getElementById('c_city').value = c.city || '';
            document.getElementById('c_state').value = c.state || '';
            document.getElementById('c_pincode').value = c.pincode || '';
            document.getElementById('c_address').value = c.address || '';
            document.getElementById('c_is_active').checked = !!c.is_active;
            document.getElementById('c_plan_id').value = c.subscription_plan_id || '';
            document.getElementById('c_sub_start').value = c.subscription_starts_at ? String(c.subscription_starts_at).slice(0, 10) : '';
            document.getElementById('c_sub_end').value = c.subscription_ends_at ? String(c.subscription_ends_at).slice(0, 10) : '';
            document.getElementById('c_sub_status').value = c.subscription_status || 'active';
            const mods = Array.isArray(c.enabled_modules) ? c.enabled_modules : null;
            document.querySelectorAll('.company-mod-cb').forEach(cb => {
                cb.checked = mods === null ? true : mods.includes(cb.value);
            });
            companyModal.show();
        });
    });

    document.querySelectorAll('.btn-toggle-company-status').forEach(btn => {
        btn.addEventListener('click', function () {
            const el = this;
            fetch(el.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    el.classList.toggle('is-active', data.is_active);
                    el.classList.toggle('is-inactive', !data.is_active);
                    const txt = el.querySelector('.gf-status-text');
                    if (txt) txt.textContent = data.is_active ? 'Active' : 'Inactive';
                }
            });
        });
    });
    // Company Requests History Modal
    const reqModalEl = document.getElementById('companyRequestsModal');
    if (reqModalEl) {
        const reqModal = new bootstrap.Modal(reqModalEl);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const approveBase = "{{ url('/admin/subscriptions/requests') }}";

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));

        const fmtDate = (iso) => {
            if (!iso) return '-';
            const d = new Date(String(iso).slice(0, 10) + 'T00:00:00');
            if (isNaN(d.getTime())) return String(iso).slice(0, 10);
            return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
        };

        document.querySelectorAll('.btn-view-requests').forEach(btn => {
            btn.addEventListener('click', function() {
                const name = this.dataset.companyName;
                const rows = JSON.parse(this.dataset.requests || '[]');
                document.getElementById('reqModalCompanyName').textContent = name;

                const pendingCount = rows.filter(r => r.payment_status === 'pending').length;
                const totalPaid = rows
                    .filter(r => r.payment_status === 'paid')
                    .reduce((sum, r) => sum + Number(r.amount || 0), 0);

                document.getElementById('reqSumTotal').textContent = rows.length;
                document.getElementById('reqSumPending').textContent = pendingCount;
                document.getElementById('reqSumPaid').textContent = '₹' + totalPaid.toLocaleString('en-IN');

                const container = document.getElementById('reqModalBody');

                if (!rows.length) {
                    container.innerHTML = `
                        <div class="text-center py-5 bg-white rounded-4 border" style="border-color:rgba(183,110,121,0.18)!important;">
                            <div class="req-empty-icon"><i class="bx bx-receipt"></i></div>
                            <h6 class="fw-bold mb-1" style="color:#44343A;">No Requests or History Yet</h6>
                            <p class="text-muted small mb-0">Renewal requests and payment records for this company will appear here.</p>
                        </div>`;
                } else {
                    container.innerHTML = rows.map(r => {
                        const status = String(r.payment_status || 'unpaid').toLowerCase();
                        const statusMap = {
                            paid: { cls: 'req-status-paid', card: 'is-paid', icon: 'bx-check-circle', label: 'Paid' },
                            pending: { cls: 'req-status-pending', card: 'is-pending', icon: 'bx-time-five', label: 'Pending' },
                            trial: { cls: 'req-status-trial', card: 'is-trial', icon: 'bx-gift', label: 'Trial' },
                            unpaid: { cls: 'req-status-unpaid', card: 'is-unpaid', icon: 'bx-x-circle', label: 'Unpaid' },
                            rejected: { cls: 'req-status-unpaid', card: 'is-unpaid', icon: 'bx-x-circle', label: 'Rejected' }
                        };
                        const st = statusMap[status] || statusMap.unpaid;

                        const period = (r.period_start && r.period_end)
                            ? `${fmtDate(r.period_start)} &rarr; ${fmtDate(r.period_end)}`
                            : 'Period not specified';

                        const noteParts = [];
                        if (r.notes) noteParts.push(esc(r.notes));
                        if (r.reference_no && r.reference_no !== r.notes) noteParts.push(`<span class="fw-semibold">Ref:</span> ${esc(r.reference_no)}`);
                        const noteHtml = noteParts.length
                            ? `<div class="req-note-box flex-grow-1"><i class="bx bx-note me-1 text-muted"></i>${noteParts.join(' &nbsp;&bull;&nbsp; ')}</div>`
                            : `<div class="text-muted small fst-italic">No note or reference provided.</div>`;

                        const stamp = r.updated_at || r.created_at;
                        const actionsHtml = status === 'pending'
                            ? `<div class="d-inline-flex align-items-center gap-2 flex-nowrap flex-shrink-0">
                                    <form method="POST" action="${approveBase}/${Number(r.id)}/approve" class="m-0">
                                        <input type="hidden" name="_token" value="${csrfToken}">
                                        <button type="submit" class="btn btn-sm btn-req-approve d-inline-flex align-items-center gap-1">
                                            <i class="bx bx-check fs-6"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" action="${approveBase}/${Number(r.id)}/reject" class="m-0">
                                        <input type="hidden" name="_token" value="${csrfToken}">
                                        <button type="submit" class="btn btn-sm btn-req-reject d-inline-flex align-items-center gap-1" title="Reject Request">
                                            <i class="bx bx-x fs-6"></i> Reject
                                        </button>
                                    </form>
                               </div>`
                            : `<span class="req-meta-chip flex-shrink-0"><i class="bx bx-calendar-check"></i> ${fmtDate(stamp)}</span>`;

                        return `
                            <div class="req-item-card ${st.card}">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="req-plan-icon"><i class="bx bx-crown"></i></span>
                                        <div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-bold" style="font-size:15px;color:#44343A;">${esc(r.plan_name || 'Custom Plan')}</span>
                                                <span class="req-action-pill">${esc(r.action_type || 'renew')}</span>
                                            </div>
                                            <div class="req-meta-chip mt-1">
                                                <i class="bx bx-calendar"></i>
                                                <span>${period}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold" style="font-size:16px;color:#44343A;">₹${Number(r.amount || 0).toLocaleString('en-IN')}</div>
                                        <span class="req-status-pill ${st.cls} mt-1">
                                            <i class="bx ${st.icon}"></i> ${esc(st.label)}
                                        </span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-2 mt-2 border-top" style="border-color:rgba(68,52,58,0.08)!important;">
                                    ${noteHtml}
                                    ${actionsHtml}
                                </div>
                            </div>`;
                    }).join('');
                }
                reqModal.show();
            });
        });
    }

    // Admin-Only Subscription Modal Logic
    const subModalEl = document.getElementById('subModal');
    if (subModalEl) {
        const subModal = new bootstrap.Modal(subModalEl);
        const subForm = document.getElementById('subForm');
        const subPlan = document.getElementById('sub_plan');
        const subAction = document.getElementById('sub_action');
        const subStart = document.getElementById('sub_start');
        const subEnd = document.getElementById('sub_end');
        const subAmount = document.getElementById('sub_amount');
        const subPayStatus = document.getElementById('sub_pay_status');
        const subTrialWrap = document.getElementById('subTrialDaysWrap');
        const subTrialDays = document.getElementById('sub_trial_days');

        function recalcSubDates() {
            const opt = subPlan.options[subPlan.selectedIndex];
            const isTrial = subAction.value === 'trial';
            subTrialWrap.style.display = isTrial ? '' : 'none';
            const customTrialDays = Math.max(1, parseInt(subTrialDays.value || '5', 10));
            const days = isTrial ? customTrialDays : parseInt(opt?.dataset.days || '365', 10);
            if (!subStart.value) subStart.value = new Date().toISOString().slice(0, 10);
            const d = new Date(subStart.value);
            d.setDate(d.getDate() + days);
            subEnd.value = d.toISOString().slice(0, 10);
            subAmount.value = isTrial ? 0 : (opt?.dataset.price || 0);
            if (isTrial) subPayStatus.value = 'trial';
        }

        subPlan.addEventListener('change', recalcSubDates);
        subAction.addEventListener('change', recalcSubDates);
        subStart.addEventListener('change', recalcSubDates);
        subTrialDays.addEventListener('input', recalcSubDates);

        document.querySelectorAll('.btn-manage-sub').forEach(btn => {
            btn.addEventListener('click', function() {
                const c = JSON.parse(this.dataset.company);
                subForm.action = this.dataset.url;
                document.getElementById('subCompanyName').textContent = c.name + ' (' + c.code + ')';
                if (c.subscription_plan_id) subPlan.value = c.subscription_plan_id;
                subStart.value = new Date().toISOString().slice(0, 10);
                subAction.value = c.subscription_plan_id ? 'renew' : 'start';
                subPayStatus.value = 'paid';
                recalcSubDates();
                subModal.show();
            });
        });
    }
});
</script>
@endsection
