@extends('admin.layouts.app')

@section('style')
<style>
.sub-plan-card {
    border: 1px solid rgba(183, 110, 121, 0.22);
    border-radius: 20px;
    background: #FFFFFF;
    overflow: hidden;
    box-shadow: 0 8px 26px rgba(68, 52, 58, 0.06);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    position: relative;
}
.sub-plan-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 36px rgba(183, 110, 121, 0.16);
    border-color: rgba(183, 110, 121, 0.45);
}
.sub-plan-card.is-featured {
    border: 2px solid #B76E79;
    box-shadow: 0 14px 36px rgba(183, 110, 121, 0.18);
}
.sub-plan-head {
    padding: 1.5rem 1.5rem 1.3rem;
    background: linear-gradient(135deg, #44343A 0%, #59414A 100%);
    color: #FFFFFF;
    position: relative;
}
.sub-plan-card.is-featured .sub-plan-head {
    background: linear-gradient(135deg, #B76E79 0%, #8E4B56 100%);
}
.sub-popular-ribbon {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #FFFFFF;
    padding: 0.22rem 0.65rem;
    border-radius: 999px;
}
.sub-price {
    font-size: 2.15rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.1;
}
.sub-validity-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.74rem;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.14);
    color: #F6EBE8;
    padding: 0.22rem 0.65rem;
    border-radius: 999px;
    margin-top: 0.65rem;
}
.sub-limit-tile {
    background: #FCFAF9;
    border: 1px solid rgba(183, 110, 121, 0.16);
    border-radius: 12px;
    padding: 0.65rem 0.8rem;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}
.sub-limit-tile i {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(183, 110, 121, 0.13);
    color: #9F5964;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    flex-shrink: 0;
}
.sub-mod-chip {
    display: inline-block;
    font-size: 0.72rem;
    font-weight: 600;
    padding: 0.2rem 0.58rem;
    border-radius: 999px;
    background: rgba(183, 110, 121, 0.1);
    color: #7E434D;
    border: 1px solid rgba(183, 110, 121, 0.18);
}
.sub-mod-chip-more {
    background: #EFEAE7;
    color: #5A4B50;
    border-color: transparent;
}
.sub-mod-grid-box {
    max-height: 290px;
    overflow-y: auto;
    background: #FCFAF9;
    border: 1px solid rgba(183, 110, 121, 0.22);
    border-radius: 12px;
    padding: 0.9rem;
}
</style>
@endsection

@section('content')
@php
    $totalPlans = $plans->count();
    $activePlans = $plans->where('is_active', true)->count();
    $totalSubscribers = $plans->sum('companies_count');
    $totalModulesCount = count($availableModules);
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow"><i class="bx bx-crown"></i> SaaS Billing &amp; Licensing</span>
                <h3 class="gf-dash-hero-title mb-1">Subscription Plans</h3>
                <p class="gf-dash-hero-sub mb-0">Design yearly or monthly SaaS tiers, set branch &amp; staff limits, and assign exact modules per plan.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($pendingRequestsCount > 0)
                    <a href="#renewalRequestsSection" class="btn btn-warning text-dark fw-semibold btn-sm px-3 py-2">
                        <i class="bx bx-bell me-1"></i> {{ $pendingRequestsCount }} Pending Renewal{{ $pendingRequestsCount === 1 ? '' : 's' }}
                    </a>
                @endif
                <span class="badge px-3 py-2 text-white" style="background:rgba(255,255,255,0.14);border:1px solid rgba(232,199,184,0.4);font-size:0.8rem;">
                    <i class="bx bx-layer me-1"></i> {{ $activePlans }} Active Plans
                </span>
                <button type="button" class="btn btn-light fw-semibold" style="color:#44343A;" id="btnAddPlan">
                    <i class="bx bx-plus-circle me-1"></i> Create Plan
                </button>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4">
            <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- KPI Strip -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-rose h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Total Plans</span>
                        <h4 class="gf-kpi-value mb-0">{{ $totalPlans }}</h4>
                        <span class="gf-kpi-sub">{{ $activePlans }} currently active</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-rose"><i class="bx bx-package"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-success h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Subscribed Companies</span>
                        <h4 class="gf-kpi-value text-success mb-0">{{ $totalSubscribers }}</h4>
                        <span class="gf-kpi-sub">Active tenant assignments</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-success"><i class="bx bx-buildings"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-warning h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Available Modules</span>
                        <h4 class="gf-kpi-value mb-0">{{ $totalModulesCount }}</h4>
                        <span class="gf-kpi-sub">Assignable per plan</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-warning"><i class="bx bx-grid-alt"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pricing Cards Grid -->
    <div class="row g-4">
        @forelse($plans as $plan)
        @php
            $planMods = is_array($plan->modules) ? $plan->modules : [];
            $modCount = count($planMods);
            $isFeatured = strtolower($plan->slug) === 'growth' || strtolower($plan->name) === 'growth';
            $previewMods = array_slice($planMods, 0, 5);
            $remainingMods = max(0, $modCount - count($previewMods));
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="sub-plan-card h-100 d-flex flex-column {{ $isFeatured ? 'is-featured' : '' }}">
                <div class="sub-plan-head">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <h4 class="fw-bold text-white mb-0">{{ $plan->name }}</h4>
                            @if($isFeatured)
                                <span class="sub-popular-ribbon"><i class="bx bxs-star"></i> Popular</span>
                            @endif
                        </div>
                        <span class="badge rounded-pill {{ $plan->is_active ? 'bg-white text-success' : 'bg-secondary text-white' }}" style="font-size:0.7rem;">
                            {{ $plan->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <div class="d-flex align-items-baseline gap-2">
                        <span class="sub-price">₹{{ number_format((float)$plan->price, 0) }}</span>
                        <span class="text-white-50 fw-medium">/ {{ ucfirst($plan->billing_cycle) }}</span>
                    </div>
                    <div class="sub-validity-pill">
                        <i class="bx bx-calendar-check"></i> {{ $plan->duration_days }} days validity
                    </div>
                </div>

                <div class="p-4 d-flex flex-column flex-grow-1">
                    <p class="small text-muted mb-3">{{ $plan->description ?: 'Tailored salon & spa ERP subscription plan.' }}</p>

                    <!-- 2x2 Limits Grid -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="sub-limit-tile">
                                <i class="bx bx-git-branch"></i>
                                <div>
                                    <div class="text-muted" style="font-size:0.68rem;">BRANCHES</div>
                                    <div class="fw-bold small">{{ $plan->max_branches ?? 'Unlimited' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="sub-limit-tile">
                                <i class="bx bx-group"></i>
                                <div>
                                    <div class="text-muted" style="font-size:0.68rem;">STAFF</div>
                                    <div class="fw-bold small">{{ $plan->max_staff ?? 'Unlimited' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="sub-limit-tile">
                                <i class="bx bx-grid-alt"></i>
                                <div>
                                    <div class="text-muted" style="font-size:0.68rem;">MODULES</div>
                                    <div class="fw-bold small">{{ $modCount }} / {{ $totalModulesCount }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="sub-limit-tile">
                                <i class="bx bx-buildings"></i>
                                <div>
                                    <div class="text-muted" style="font-size:0.68rem;">CLIENTS</div>
                                    <div class="fw-bold small">{{ $plan->companies_count }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Module Preview Chips -->
                    <div class="mb-4">
                        <div class="text-muted text-uppercase fw-bold mb-2" style="font-size:0.68rem;letter-spacing:0.04em;">Included Modules</div>
                        <div class="d-flex flex-wrap gap-1">
                            @forelse($previewMods as $mk)
                                <span class="sub-mod-chip">{{ $availableModules[$mk]['label'] ?? ucfirst(str_replace('_', ' ', $mk)) }}</span>
                            @empty
                                <span class="small text-muted">No modules selected</span>
                            @endforelse
                            @if($remainingMods > 0)
                                <span class="sub-mod-chip sub-mod-chip-more">+{{ $remainingMods }} more</span>
                            @endif
                        </div>
                    </div>

                    <!-- Card Footer Actions -->
                    <div class="mt-auto pt-3 border-top d-flex gap-2">
                        <button type="button" class="btn {{ $isFeatured ? 'btn-primary' : 'btn-outline-primary' }} flex-grow-1 fw-semibold btn-edit-plan"
                            data-plan='@json($plan)'
                            data-url="{{ route('admin.subscriptions.update', $plan->id) }}">
                            <i class="bx bx-edit-alt me-1"></i> Edit Plan
                        </button>
                        <form action="{{ route('admin.subscriptions.destroy', $plan->id) }}" method="POST" onsubmit="return confirm('Delete plan {{ $plan->name }}?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger px-3" title="Delete Plan">
                                <i class="bx bx-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card text-center py-5">
                <i class="bx bx-crown fs-1 text-muted opacity-50 mb-2"></i>
                <h5 class="fw-bold">No subscription plans yet</h5>
                <p class="text-muted small mb-3">Create your first SaaS plan to start onboarding companies.</p>
                <div>
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('btnAddPlan').click();">
                        <i class="bx bx-plus me-1"></i> Create First Plan
                    </button>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    <!-- Renewal Requests & Payment History from Companies -->
    <div class="card mt-4" id="renewalRequestsSection">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="card-title mb-0 fw-bold">
                    <i class="bx bx-bell text-primary me-1"></i> Company Renewal Requests &amp; Payment History
                    @if($pendingRequestsCount > 0)
                        <span class="badge bg-warning text-dark ms-1">{{ $pendingRequestsCount }} Pending</span>
                    @endif
                </h5>
                <small class="text-muted">Review company renewal requests, verify payment, and activate subscriptions in one click.</small>
            </div>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Plan</th>
                        <th>Action</th>
                        <th>Amount</th>
                        <th>Period</th>
                        <th>Note / Ref</th>
                        <th>Payment</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($renewalRequests as $rr)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $rr->company_name ?? ('Company #' . $rr->company_id) }}</div>
                            <small class="text-muted">{{ $rr->requested_by_name ?? '' }}</small>
                        </td>
                        <td class="fw-semibold">{{ $rr->plan_name ?? '-' }}</td>
                        <td><span class="badge bg-label-primary text-uppercase">{{ $rr->action_type }}</span></td>
                        <td class="fw-bold">₹{{ number_format((float)$rr->amount, 0) }}</td>
                        <td>
                            @if($rr->period_start && $rr->period_end)
                                {{ \Carbon\Carbon::parse($rr->period_start)->format('d M Y') }} &rarr; {{ \Carbon\Carbon::parse($rr->period_end)->format('d M Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-muted" style="max-width:200px;white-space:normal;">{{ $rr->notes ?: ($rr->reference_no ?: '-') }}</td>
                        <td>
                            @php
                                $rrBadge = match($rr->payment_status) {
                                    'paid' => 'bg-label-success',
                                    'pending' => 'bg-label-warning',
                                    'trial' => 'bg-label-info',
                                    default => 'bg-label-danger',
                                };
                            @endphp
                            <span class="badge {{ $rrBadge }} text-uppercase">{{ $rr->payment_status }}</span>
                        </td>
                        <td class="text-end">
                            @if($rr->payment_status === 'pending')
                                <form action="{{ route('admin.subscriptions.requests.approve', $rr->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success fw-semibold me-1" onclick="return confirm('Approve & activate {{ $rr->plan_name }} for {{ $rr->company_name }}?');">
                                        <i class="bx bx-check me-1"></i> Approve &amp; Renew
                                    </button>
                                </form>
                                <form action="{{ route('admin.subscriptions.requests.reject', $rr->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this renewal request?');">
                                        <i class="bx bx-x"></i>
                                    </button>
                                </form>
                            @else
                                <span class="text-muted">{{ \Carbon\Carbon::parse($rr->updated_at)->format('d M Y') }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">No renewal requests or payment records yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Plan Modal -->
<div class="modal fade" id="planModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content overflow-hidden">
            <form id="planForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="planMethod" value="POST">
                <div class="modal-header gf-modal-header-luxury">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bx bx-crown fs-4"></i>
                        <div>
                            <h5 class="modal-title mb-0" id="planModalTitle">Create Subscription Plan</h5>
                            <small>Set pricing, validity, limits &amp; included modules</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Plan Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="p_name" class="form-control" placeholder="e.g. Growth" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="price" id="p_price" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Billing Cycle <span class="text-danger">*</span></label>
                            <select name="billing_cycle" id="p_cycle" class="form-select no-select2" required>
                                <option value="yearly">Yearly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Validity (Days) <span class="text-danger">*</span></label>
                            <input type="number" min="1" name="duration_days" id="p_days" class="form-control" value="365" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Max Branches</label>
                            <input type="number" min="1" name="max_branches" id="p_branches" class="form-control" placeholder="Blank = Unlimited">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Max Staff</label>
                            <input type="number" min="1" name="max_staff" id="p_staff" class="form-control" placeholder="Blank = Unlimited">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Short Description</label>
                            <textarea name="description" id="p_desc" class="form-control" rows="2" placeholder="Who is this plan best suited for?"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label class="form-label fw-bold mb-0">
                                    <i class="bx bx-grid-alt text-primary me-1"></i> Included Modules
                                    <span class="badge bg-label-primary ms-1" id="planModCountBadge">0 / {{ $totalModulesCount }}</span>
                                </label>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btnAllPlanMods">Select All</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnNonePlanMods">Clear All</button>
                                </div>
                            </div>
                            <div class="sub-mod-grid-box">
                                <div class="row g-2">
                                    @foreach($availableModules as $mKey => $mMeta)
                                    <div class="col-sm-6 col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input plan-mod-cb" type="checkbox" name="modules[]" value="{{ $mKey }}" id="pm_{{ $mKey }}">
                                            <label class="form-check-label small" for="pm_{{ $mKey }}">{{ $mMeta['label'] }}</label>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="p_active" value="1" checked>
                                <label class="form-check-label fw-semibold" for="p_active">Active Plan</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer gf-modal-footer-luxury">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="bx bx-save me-1"></i> Save Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('planModal'));
    const form = document.getElementById('planForm');
    const method = document.getElementById('planMethod');
    const title = document.getElementById('planModalTitle');
    const totalMods = {{ $totalModulesCount }};

    function updateModCount() {
        const checked = document.querySelectorAll('.plan-mod-cb:checked').length;
        document.getElementById('planModCountBadge').textContent = checked + ' / ' + totalMods;
    }

    document.getElementById('p_cycle').addEventListener('change', function() {
        const daysMap = { yearly: 365, quarterly: 90, monthly: 30 };
        document.getElementById('p_days').value = daysMap[this.value] || 30;
    });

    document.getElementById('btnAllPlanMods').addEventListener('click', () => {
        document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = true);
        updateModCount();
    });
    document.getElementById('btnNonePlanMods').addEventListener('click', () => {
        document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = false);
        updateModCount();
    });
    document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.addEventListener('change', updateModCount));

    document.getElementById('btnAddPlan').addEventListener('click', () => {
        form.action = "{{ route('admin.subscriptions.store') }}";
        method.value = 'POST';
        title.textContent = 'Create Subscription Plan';
        form.reset();
        document.getElementById('p_cycle').value = 'yearly';
        document.getElementById('p_days').value = 365;
        document.getElementById('p_active').checked = true;
        document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = false);
        updateModCount();
        modal.show();
    });

    document.querySelectorAll('.btn-edit-plan').forEach(btn => {
        btn.addEventListener('click', function() {
            const p = JSON.parse(this.dataset.plan);
            form.action = this.dataset.url;
            method.value = 'PUT';
            title.textContent = 'Edit Plan — ' + p.name;
            document.getElementById('p_name').value = p.name || '';
            document.getElementById('p_price').value = p.price || 0;
            document.getElementById('p_cycle').value = p.billing_cycle || 'yearly';
            document.getElementById('p_days').value = p.duration_days || 365;
            document.getElementById('p_branches').value = p.max_branches || '';
            document.getElementById('p_staff').value = p.max_staff || '';
            document.getElementById('p_desc').value = p.description || '';
            document.getElementById('p_active').checked = !!p.is_active;
            const mods = Array.isArray(p.modules) ? p.modules : [];
            document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = mods.includes(cb.value));
            updateModCount();
            modal.show();
        });
    });
});
</script>
@endsection
