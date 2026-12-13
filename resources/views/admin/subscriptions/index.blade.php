@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow"><i class="bx bx-crown"></i> SaaS Billing &amp; Licensing</span>
                <h3 class="gf-dash-hero-title mb-1">Subscription Plans</h3>
                <p class="gf-dash-hero-sub mb-0">Create plans, set pricing &amp; limits, and control which modules each plan unlocks.</p>
            </div>
            <button type="button" class="btn btn-light fw-semibold" style="color:#44343A;" id="btnAddPlan">
                <i class="bx bx-plus-circle me-1"></i> Create Plan
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Plan Cards -->
    <div class="row g-4">
        @forelse($plans as $plan)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 border" style="border-color:rgba(183,110,121,0.25)!important;border-radius:16px;overflow:hidden;">
                <div class="p-4 text-white" style="background:linear-gradient(135deg,#44343A 0%,#5C444D 100%);">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="fw-bold text-white mb-0">{{ $plan->name }}</h5>
                        <span class="badge {{ $plan->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <div class="fs-2 fw-bold text-white">₹{{ number_format((float)$plan->price, 0) }} <small class="fs-6 fw-normal text-white-50">/ {{ $plan->billing_cycle }}</small></div>
                    <small class="text-white-50">{{ $plan->duration_days }} days validity</small>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="small text-muted mb-3">{{ $plan->description ?: 'Salon & spa SaaS subscription plan.' }}</p>
                    <div class="d-flex flex-column gap-2 small mb-4">
                        <div><i class="bx bx-git-branch text-primary me-2"></i><strong>Branches:</strong> {{ $plan->max_branches ?? 'Unlimited' }}</div>
                        <div><i class="bx bx-group text-primary me-2"></i><strong>Staff:</strong> {{ $plan->max_staff ?? 'Unlimited' }}</div>
                        <div><i class="bx bx-grid-alt text-primary me-2"></i><strong>Modules:</strong> {{ count($plan->modules ?? []) }} / {{ count($availableModules) }}</div>
                        <div><i class="bx bx-buildings text-primary me-2"></i><strong>Subscribers:</strong> {{ $plan->companies_count }} compan{{ $plan->companies_count === 1 ? 'y' : 'ies' }}</div>
                    </div>
                    <div class="mt-auto d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1 btn-edit-plan"
                            data-plan='@json($plan)'
                            data-url="{{ route('admin.subscriptions.update', $plan->id) }}">
                            <i class="bx bx-edit-alt me-1"></i> Edit Plan
                        </button>
                        <form action="{{ route('admin.subscriptions.destroy', $plan->id) }}" method="POST" onsubmit="return confirm('Delete plan {{ $plan->name }}?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12 text-center py-5 text-muted">No subscription plans yet.</div>
        @endforelse
    </div>
</div>

<!-- Add / Edit Plan Modal -->
<div class="modal fade" id="planModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="planForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="planMethod" value="POST">
                <div class="modal-header gf-modal-header-luxury">
                    <h5 class="modal-title mb-0" id="planModalTitle">Create Subscription Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Plan Name *</label>
                            <input type="text" name="name" id="p_name" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Price (₹) *</label>
                            <input type="number" step="0.01" min="0" name="price" id="p_price" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Billing Cycle *</label>
                            <select name="billing_cycle" id="p_cycle" class="form-select no-select2" required>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Duration (Days) *</label>
                            <input type="number" min="1" name="duration_days" id="p_days" class="form-control" value="30" required>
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
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" id="p_desc" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="border rounded p-3" style="background:#FCFAF9;border-color:rgba(183,110,121,0.22)!important;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-bold mb-0"><i class="bx bx-grid-alt text-primary me-1"></i> Included Modules</label>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btnAllPlanMods">Select All</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnNonePlanMods">Clear All</button>
                                    </div>
                                </div>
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
                                <label class="form-check-label" for="p_active">Active Plan</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Plan</button>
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

    document.getElementById('btnAllPlanMods').addEventListener('click', () => document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = true));
    document.getElementById('btnNonePlanMods').addEventListener('click', () => document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = false));

    document.getElementById('btnAddPlan').addEventListener('click', () => {
        form.action = "{{ route('admin.subscriptions.store') }}";
        method.value = 'POST';
        title.textContent = 'Create Subscription Plan';
        form.reset();
        document.getElementById('p_days').value = 30;
        document.getElementById('p_active').checked = true;
        document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = false);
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
            document.getElementById('p_cycle').value = p.billing_cycle || 'monthly';
            document.getElementById('p_days').value = p.duration_days || 30;
            document.getElementById('p_branches').value = p.max_branches || '';
            document.getElementById('p_staff').value = p.max_staff || '';
            document.getElementById('p_desc').value = p.description || '';
            document.getElementById('p_active').checked = !!p.is_active;
            const mods = Array.isArray(p.modules) ? p.modules : [];
            document.querySelectorAll('.plan-mod-cb').forEach(cb => cb.checked = mods.includes(cb.value));
            modal.show();
        });
    });
});
</script>
@endsection
