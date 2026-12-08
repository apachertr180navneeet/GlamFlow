@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-buildings"></i> Multi-Company Organization
                </span>
                <h3 class="gf-dash-hero-title">Companies</h3>
                <p class="gf-dash-hero-sub">
                    Manage multi-company tenants, GSTINs, business types, and currency settings.
                </p>
            </div>
            <div>
                <button type="button" class="btn btn-primary px-3" id="btnAddCompany">
                    <i class="bx bx-plus me-1"></i> Add Company
                </button>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- KPI Cards -->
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

    <!-- Filter + Table Card -->
    <div class="card">
        <div class="card-header border-bottom">
            <form method="GET" action="{{ route('admin.erp.companies.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name, code, GSTIN, email or phone...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="1" {{ $status === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ $status === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-search me-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.erp.companies.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            @if($companies->isEmpty())
                <div class="text-center py-5 px-3">
                    <div class="mb-3 text-muted">
                        <i class="bx bx-buildings" style="font-size: 3rem;"></i>
                    </div>
                    <h6 class="fw-semibold mb-1">No companies found</h6>
                    <p class="text-muted small mb-0">Click "Add Company" to create your first company.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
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
                                <tr>
                                    <td><span class="badge bg-label-primary">{{ $company->code }}</span></td>
                                    <td>
                                        <div class="fw-semibold">{{ $company->name }}</div>
                                        @if($company->legal_name)
                                            <small class="text-muted">{{ $company->legal_name }}</small>
                                        @endif
                                    </td>
                                    <td>{{ ucwords(str_replace('_', ' ', $company->business_type)) }}</td>
                                    <td>{{ $company->gstin ?? '-' }}</td>
                                    <td>
                                        <div>{{ $company->phone ?? '-' }}</div>
                                        <small class="text-muted">{{ $company->email ?? '' }}</small>
                                    </td>
                                    <td>{{ $company->currency }} ({{ $company->currency_symbol }})</td>
                                    <td>
                                        <button type="button"
                                            class="btn btn-sm {{ $company->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }} btn-toggle-company-status"
                                            data-url="{{ route('admin.companies.toggle-status', $company->id) }}">
                                            {{ $company->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-icon btn-outline-info btn-view-company"
                                            data-company='@json($company)' title="View">
                                            <i class="bx bx-show"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary btn-edit-company"
                                            data-company='@json($company)'
                                            data-update-url="{{ route('admin.companies.update', $company->id) }}" title="Edit">
                                            <i class="bx bx-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.companies.destroy', $company->id) }}" class="d-inline"
                                            onsubmit="return confirm('Delete this company?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($companies->hasPages())
                    <div class="p-3 border-top">
                        {{ $companies->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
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

<!-- View Company Modal -->
<div class="modal fade" id="viewCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="vc_title">Company Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="vc_body"></div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const companyModalEl = document.getElementById('companyModal');
    const companyModal = new bootstrap.Modal(companyModalEl);
    const viewModal = new bootstrap.Modal(document.getElementById('viewCompanyModal'));
    const form = document.getElementById('companyForm');
    const methodInput = document.getElementById('companyFormMethod');
    const titleEl = document.getElementById('companyModalTitle');

    document.getElementById('btnAddCompany').addEventListener('click', function () {
        form.action = "{{ route('admin.companies.store') }}";
        methodInput.value = 'POST';
        titleEl.textContent = 'Add Company';
        form.reset();
        document.getElementById('c_currency').value = 'INR';
        document.getElementById('c_currency_symbol').value = '₹';
        document.getElementById('c_is_active').checked = true;
        companyModal.show();
    });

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
            companyModal.show();
        });
    });

    document.querySelectorAll('.btn-view-company').forEach(btn => {
        btn.addEventListener('click', function () {
            const c = JSON.parse(this.dataset.company);
            document.getElementById('vc_title').textContent = c.name + ' (' + c.code + ')';
            document.getElementById('vc_body').innerHTML = `
                <dl class="row mb-0">
                    <dt class="col-sm-4">Legal Name</dt><dd class="col-sm-8">${c.legal_name || '-'}</dd>
                    <dt class="col-sm-4">Business Type</dt><dd class="col-sm-8">${c.business_type || '-'}</dd>
                    <dt class="col-sm-4">GSTIN / PAN</dt><dd class="col-sm-8">${c.gstin || '-'} / ${c.pan || '-'}</dd>
                    <dt class="col-sm-4">Email / Phone</dt><dd class="col-sm-8">${c.email || '-'} / ${c.phone || '-'}</dd>
                    <dt class="col-sm-4">Address</dt><dd class="col-sm-8">${c.address || '-'} ${c.city || ''} ${c.state || ''} ${c.pincode || ''}</dd>
                    <dt class="col-sm-4">Currency</dt><dd class="col-sm-8">${c.currency} (${c.currency_symbol})</dd>
                </dl>`;
            viewModal.show();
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
                    el.textContent = data.is_active ? 'Active' : 'Inactive';
                    el.className = 'btn btn-sm ' + (data.is_active ? 'btn-outline-success' : 'btn-outline-secondary') + ' btn-toggle-company-status';
                }
            });
        });
    });
});
</script>
@endsection
