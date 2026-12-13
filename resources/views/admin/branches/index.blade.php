@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Luxury Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-git-branch"></i> Multi-Branch Network
                </span>
                <h3 class="gf-dash-hero-title">Branches</h3>
                <p class="gf-dash-hero-sub">
                    Manage branch locations, parent store assignments, and operational availability.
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
                @can('create branches')
                <button class="btn btn-primary px-3" data-bs-toggle="modal" data-bs-target="#branchModal">
                    <i class="bx bx-plus me-1"></i> Add Branch
                </button>
                @endcan
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    @php
        $totalBranchesCount = method_exists($branches, 'total') ? $branches->total() : $branches->count();
        $activeBranchesCount = $branches->where('status', 1)->count();
        $inactiveBranchesCount = $branches->where('status', 0)->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-rose h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Total Branches</span>
                        <h4 class="gf-kpi-value">{{ $totalBranchesCount }}</h4>
                        <span class="gf-kpi-sub">Registered salon branches</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-rose">
                        <i class="bx bx-git-branch"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-success h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Active Branches</span>
                        <h4 class="gf-kpi-value text-success">{{ $activeBranchesCount }}</h4>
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
                        <span class="gf-kpi-label">Inactive Branches</span>
                        <h4 class="gf-kpi-value text-warning">{{ $inactiveBranchesCount }}</h4>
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
            <div class="gf-filter-pills" id="branchStatusPills">
                <button type="button" class="gf-filter-pill active" data-filter="all">All <span class="gf-pill-count">{{ $totalBranchesCount }}</span></button>
                <button type="button" class="gf-filter-pill" data-filter="1">Active <span class="gf-pill-count">{{ $activeBranchesCount }}</span></button>
                <button type="button" class="gf-filter-pill" data-filter="0">Inactive <span class="gf-pill-count">{{ $inactiveBranchesCount }}</span></button>
            </div>
            <div class="input-group gf-search-group w-auto">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="text" id="branchSearchInput" class="form-control" placeholder="Search by branch, store, phone...">
            </div>
        </div>
    </div>

    <!-- Card Grid View -->
    <div class="row g-3 mb-4" id="branchesCardGrid">
        @forelse($branches as $branch)
        @php
            $initials = collect(explode(' ', trim($branch->name ?? 'B')))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'B';
            $storeName = $branch->store->store_name ?? 'N/A';
        @endphp
        <div class="col-12 col-md-6 col-xl-4 branch-card-col"
             data-id="{{ $branch->id }}"
             data-status="{{ $branch->status ? '1' : '0' }}"
             data-search="{{ strtolower(($branch->name ?? '') . ' ' . $storeName . ' ' . ($branch->phone ?? '') . ' ' . ($branch->email ?? '') . ' ' . ($branch->address ?? '')) }}">
            <div class="card gf-store-card-v2 h-100">
                <div class="gf-store-card-banner">
                    @can('edit branches')
                    <button type="button" class="gf-status-pill-btn gf-store-banner-pill toggle-status {{ $branch->status ? 'is-active' : 'is-inactive' }}" data-status="{{ $branch->status }}">
                        <span class="gf-status-dot"></span>
                        <span class="gf-status-text">{{ $branch->status ? 'Active' : 'Inactive' }}</span>
                    </button>
                    @else
                    <span class="badge rounded-pill {{ $branch->status ? 'bg-label-success' : 'bg-label-warning' }}">
                        {{ $branch->status ? 'Active' : 'Inactive' }}
                    </span>
                    @endcan
                </div>

                <div class="card-body pt-0 px-4 pb-4">
                    <div class="d-flex align-items-end gap-3 mb-3">
                        <span class="gf-store-avatar-overlap">{{ $initials }}</span>
                        <div class="pb-1">
                            <h5 class="fw-bold mb-0">{{ $branch->name }}</h5>
                            <small class="text-muted"><i class="bx bx-store me-1 text-primary"></i>{{ $storeName }}</small>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-phone"></i> Phone</span>
                                <div class="gf-store-detail-value">{{ $branch->phone ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-envelope"></i> Email</span>
                                <div class="gf-store-detail-value">{{ $branch->email ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-map"></i> Address</span>
                                <div class="gf-store-detail-value">{{ $branch->address ?: 'No address added' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(auth()->user()->can('edit branches') || auth()->user()->can('delete branches'))
                <div class="gf-store-card-footer mt-auto">
                    <small class="text-muted"><i class="bx bx-calendar me-1"></i>{{ optional($branch->created_at)->format('M Y') ?: 'Branch' }}</small>
                    <div class="d-flex align-items-center gap-2">
                        @can('edit branches')
                        <button type="button" class="btn btn-sm gf-btn-soft-rose edit-branch">
                            <i class="bx bx-edit-alt me-1"></i> Edit
                        </button>
                        @endcan
                        @can('delete branches')
                        <button type="button" class="btn btn-sm gf-btn-soft-danger delete-branch">
                            <i class="bx bx-trash me-1"></i> Delete
                        </button>
                        @endcan
                    </div>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0">
                <div class="card-body text-center py-5">
                    <span class="gf-section-icon mb-3"><i class="bx bx-git-branch"></i></span>
                    <h5 class="fw-bold mb-1">No Branches Found</h5>
                    <p class="text-muted mb-3">Get started by adding your first salon branch.</p>
                    @can('create branches')
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#branchModal">
                        <i class="bx bx-plus me-1"></i> Add Branch
                    </button>
                    @endcan
                </div>
            </div>
        </div>
        @endforelse
    </div>

    <!-- Card View Pagination Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top mb-4" id="cardPaginationBar">
        <div class="text-muted small fw-medium" id="cardPaginationInfo"></div>
        <nav aria-label="Branches Card Pagination">
            <ul class="pagination pagination-sm mb-0" id="cardPaginationLinks"></ul>
        </nav>
    </div>

    <!-- Table View (Toggleable) -->
    <div class="row gf-hidden" id="branchesTableSection">
        <div class="col-12">
            <div class="card border-0 overflow-hidden gf-table-wrap">
                <div class="card-header gf-table-card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <span class="gf-section-icon">
                            <i class="bx bx-list-ul"></i>
                        </span>
                        <div>
                            <h5 class="card-title mb-0">All Branches</h5>
                            <small class="text-muted">Click status pill to activate or deactivate a branch</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive text-nowrap">
                        <table class="table gf-luxury-table align-middle mb-0 w-100" id="branchesTable">
                            <thead>
                                <tr>
                                    <th class="gf-col-sno">#</th>
                                    <th class="text-start">Branch Name</th>
                                    <th class="text-start">Store</th>
                                    <th class="text-start">Phone</th>
                                    <th class="text-start">Email</th>
                                    <th class="text-start">Status</th>
                                    @if(auth()->user()->can('edit branches') || auth()->user()->can('delete branches'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($branches as $branch)
                                @php
                                    $initials = collect(explode(' ', trim($branch->name ?? 'B')))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'B';
                                @endphp
                                <tr data-id="{{ $branch->id }}" data-status="{{ $branch->status ? '1' : '0' }}">
                                    <td class="gf-col-sno"></td>
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="gf-dash-avatar">{{ $initials }}</span>
                                            <div>
                                                <div class="fw-semibold">{{ $branch->name }}</div>
                                                @if($branch->address)
                                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($branch->address, 40) }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-start">
                                        <span class="badge rounded-pill bg-label-primary">
                                            <i class="bx bx-store me-1"></i>{{ $branch->store->store_name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="text-start">
                                        @if($branch->phone)
                                            <span class="d-inline-flex align-items-center gap-1"><i class="bx bx-phone text-primary"></i>{{ $branch->phone }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-start">
                                        @if($branch->email)
                                            <span class="d-inline-flex align-items-center gap-1"><i class="bx bx-envelope text-primary"></i>{{ $branch->email }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-start">
                                        @can('edit branches')
                                        <button type="button" class="gf-status-pill-btn toggle-status {{ $branch->status ? 'is-active' : 'is-inactive' }}" data-status="{{ $branch->status }}">
                                            <span class="gf-status-dot"></span>
                                            <span class="gf-status-text">{{ $branch->status ? 'Active' : 'Inactive' }}</span>
                                        </button>
                                        @else
                                        <span class="badge rounded-pill {{ $branch->status ? 'bg-label-success' : 'bg-label-warning' }}">
                                            {{ $branch->status ? 'Active' : 'Inactive' }}
                                        </span>
                                        @endcan
                                    </td>
                                    @if(auth()->user()->can('edit branches') || auth()->user()->can('delete branches'))
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            @can('edit branches')
                                            <button type="button" class="btn gf-action-btn gf-action-btn-edit edit-branch" title="Edit Branch">
                                                <i class="bx bx-edit-alt"></i>
                                            </button>
                                            @endcan
                                            @can('delete branches')
                                            <button type="button" class="btn gf-action-btn gf-action-btn-delete delete-branch" title="Delete Branch">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                            @endcan
                                        </div>
                                    </td>
                                    @endif
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3">
        {{ $branches->links() }}
    </div>
</div>

<!-- Add / Edit Branch Modal -->
<div class="modal fade" id="branchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <form id="branchForm" method="POST">
                @csrf
                <input type="hidden" name="id" id="branchId">
                <div class="modal-header gf-modal-header-luxury">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bx bx-git-branch fs-4"></i>
                        <div>
                            <h5 class="modal-title mb-0" id="modalTitle">Add Branch</h5>
                            <small>Enter branch details below</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="company_id">Company <span class="text-danger">*</span></label>
                        <select name="company_id" id="company_id" class="form-select" required>
                            <option value="">Select Company</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}">{{ $company->name }}</option>
                            @endforeach
                        </select>
                        <span class="text-danger small error-company_id"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="store_id">Store <span class="text-danger">*</span></label>
                        <select name="store_id" id="store_id" class="form-select" required>
                            <option value="">Select Store</option>
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}" data-company="{{ $store->company_id }}">{{ $store->store_name }}</option>
                            @endforeach
                        </select>
                        <span class="text-danger small error-store_id"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="name">Branch Name <span class="text-danger">*</span></label>
                        <div class="input-group gf-luxury-input-group">
                            <span class="input-group-text"><i class="bx bx-git-branch"></i></span>
                            <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Downtown Luxury Lounge" required>
                        </div>
                        <span class="text-danger small error-name"></span>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="phone">Phone</label>
                            <div class="input-group gf-luxury-input-group">
                                <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                <input type="text" name="phone" id="phone" class="form-control" placeholder="Enter phone number">
                            </div>
                            <span class="text-danger small error-phone"></span>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="email">Email</label>
                            <div class="input-group gf-luxury-input-group">
                                <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="branch@glamora.com">
                            </div>
                            <span class="text-danger small error-email"></span>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold" for="address">Address</label>
                        <textarea name="address" id="address" class="form-control gf-luxury-textarea" rows="3" placeholder="Enter full branch address"></textarea>
                        <span class="text-danger small error-address"></span>
                    </div>
                </div>
                <div class="modal-footer gf-modal-footer-luxury">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4" id="saveBtn">
                        <i class="bx bx-save me-1"></i> Save Branch
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
$(document).ready(function() {
    var table = $('#branchesTable').DataTable({
        paging: true,
        pageLength: 10,
        info: true,
        lengthChange: false,
        searching: true,
        autoWidth: false,
        dom: "t<'d-flex flex-wrap justify-content-between align-items-center px-4 py-3 border-top'<'text-muted small'i><'mb-0'p>>",
        order: [[1, 'asc']],
        columnDefs: [
            { targets: 0, orderable: false },
            { targets: -1, orderable: false }
        ],
        drawCallback: function() {
            var api = this.api();
            var info = api.page.info();
            api.column(0, { search: 'applied', order: 'applied', page: 'current' }).nodes().each(function(cell, i) {
                cell.innerHTML = info.start + i + 1;
            });
        }
    });

    // View Switcher (Cards vs Table)
    $('#btnCardView').on('click', function() {
        $(this).addClass('active');
        $('#btnTableView').removeClass('active');
        $('#branchesCardGrid').removeClass('gf-hidden');
        $('#cardPaginationBar').removeClass('gf-hidden');
        $('#branchesTableSection').addClass('gf-hidden');
    });

    $('#btnTableView').on('click', function() {
        $(this).addClass('active');
        $('#btnCardView').removeClass('active');
        $('#branchesTableSection').removeClass('gf-hidden');
        $('#branchesCardGrid').addClass('gf-hidden');
        $('#cardPaginationBar').addClass('gf-hidden');
        table.columns.adjust().draw();
    });

    // Filter Pills, Live Search & Card Pagination
    var cardPageSize = 9;
    var currentCardPage = 1;

    function renderCardPagination() {
        var statusFilter = $('#branchStatusPills .gf-filter-pill.active').data('filter');
        var query = ($('#branchSearchInput').val() || '').toLowerCase().trim();

        var $allCards = $('.branch-card-col');
        var $matched = $allCards.filter(function() {
            var $col = $(this);
            var matchesStatus = statusFilter === 'all' || String($col.data('status')) === String(statusFilter);
            var matchesSearch = !query || ($col.data('search') || '').indexOf(query) !== -1;
            return matchesStatus && matchesSearch;
        });

        var total = $matched.length;
        var totalPages = Math.max(1, Math.ceil(total / cardPageSize));
        if (currentCardPage > totalPages) currentCardPage = totalPages;

        var startIdx = (currentCardPage - 1) * cardPageSize;
        var endIdx = Math.min(startIdx + cardPageSize, total);

        $allCards.addClass('gf-hidden');
        $matched.slice(startIdx, endIdx).removeClass('gf-hidden');

        if (total === 0) {
            $('#cardPaginationInfo').text('Showing 0 to 0 of 0 entries');
        } else {
            $('#cardPaginationInfo').text('Showing ' + (startIdx + 1) + ' to ' + endIdx + ' of ' + total + ' entries');
        }

        var $links = $('#cardPaginationLinks').empty();
        var prevDisabled = currentCardPage <= 1 ? ' disabled' : '';
        $links.append('<li class="page-item' + prevDisabled + '"><a class="page-link" href="javascript:void(0);" data-page="' + (currentCardPage - 1) + '">&laquo;</a></li>');
        for (var p = 1; p <= totalPages; p++) {
            var active = p === currentCardPage ? ' active' : '';
            $links.append('<li class="page-item' + active + '"><a class="page-link" href="javascript:void(0);" data-page="' + p + '">' + p + '</a></li>');
        }
        var nextDisabled = currentCardPage >= totalPages ? ' disabled' : '';
        $links.append('<li class="page-item' + nextDisabled + '"><a class="page-link" href="javascript:void(0);" data-page="' + (currentCardPage + 1) + '">&raquo;</a></li>');
    }

    function applyBranchFilters() {
        currentCardPage = 1;
        renderCardPagination();
        var query = ($('#branchSearchInput').val() || '').toLowerCase().trim();
        table.search(query).draw();
    }

    $('#cardPaginationLinks').on('click', 'a.page-link', function() {
        var page = parseInt($(this).data('page'), 10);
        if (!isNaN(page) && !$(this).closest('.page-item').hasClass('disabled')) {
            currentCardPage = page;
            renderCardPagination();
        }
    });

    $('#branchStatusPills').on('click', '.gf-filter-pill', function() {
        $('#branchStatusPills .gf-filter-pill').removeClass('active');
        $(this).addClass('active');
        applyBranchFilters();
    });

    $('#branchSearchInput').on('input', applyBranchFilters);
    renderCardPagination();

    // jQuery Validation + AJAX Submit
    $('#branchForm').validate({
        submitHandler: function(form) {
            var formData = $(form).serialize();
            var id = $('#branchId').val();
            var url = id ? '{{ route('admin.branches.update', ':id') }}'.replace(':id', id) : '{{ route('admin.branches.store') }}';
            var type = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: 'POST',
                data: formData + '&_method=' + type,
                success: function(res) {
                    $('#branchModal').modal('hide');
                    $('#branchForm')[0].reset();
                    setFlesh('success', res.message || 'Branch saved successfully');
                    location.reload();
                },
                error: function(xhr) {
                    $('#branchForm .text-danger.small').empty();
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        var errors = xhr.responseJSON.errors;
                        $.each(errors, function(field, messages) {
                            $('.error-' + field).text(messages[0]);
                        });
                    } else {
                        var err = xhr.responseJSON?.message || 'Something went wrong';
                        setFlesh('error', err);
                    }
                }
            });
        }
    });

    var ALL_STORES = @json($stores);
    function filterStoresByCompany(companyId, selectedStoreId) {
        var $store = $('#store_id');
        $store.empty();

        if (!companyId) {
            $store.append('<option value="">Select Company First</option>').prop('disabled', true);
            $store.trigger('change.select2');
            return;
        }

        var matching = ALL_STORES.filter(function(s) {
            return String(s.company_id) === String(companyId);
        });

        if (matching.length === 0) {
            $store.append('<option value="">No stores found for this company</option>').prop('disabled', true);
        } else {
            $store.prop('disabled', false).append('<option value="">Select Store</option>');
            matching.forEach(function(s) {
                $store.append($('<option>', {
                    value: s.id,
                    text: s.store_name,
                    'data-company': s.company_id
                }));
            });
            if (selectedStoreId) {
                $store.val(String(selectedStoreId));
            }
        }
        $store.trigger('change.select2');
    }

    // Initialize in strict Company -> Store order when modal opens for Add
    $('#branchModal').on('shown.bs.modal', function() {
        if (!$('#branchId').val()) {
            filterStoresByCompany($('#company_id').val(), null);
        }
    });

    // Listen to both native change and Select2 selection
    $(document).on('change select2:select select2:clear', '#company_id', function() {
        filterStoresByCompany($(this).val(), null);
    });

    $(document).on('click', '.edit-branch', function() {
        var id = $(this).closest('[data-id]').attr('data-id');
        var url = '{{ route('admin.branches.edit', ':id') }}'.replace(':id', id);
        $.ajax({
            url: url,
            dataType: 'json',
            success: function(data) {
                $('#modalTitle').text('Edit Branch');
                $('#branchId').val(data.id);
                $('#company_id').val(data.company_id);
                filterStoresByCompany(data.company_id, data.store_id);
                $('#name').val(data.name);
                $('#phone').val(data.phone);
                $('#email').val(data.email);
                $('#address').val(data.address);
                $('#branchModal').modal('show');
            }
        });
    });

    $(document).on('click', '.delete-branch', function() {
        var id = $(this).closest('[data-id]').attr('data-id');
        var url = '{{ route('admin.branches.destroy', ':id') }}'.replace(':id', id);
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                    success: function(res) {
                        $('[data-id="' + id + '"]').remove();
                        renderCardPagination();
                        setFlesh('success', res.message || 'Branch deleted');
                    }
                });
            }
        });
    });

    $(document).on('click', '.toggle-status', function() {
        var btn = $(this);
        var id = btn.closest('[data-id]').attr('data-id');
        var url = '{{ route('admin.branches.toggle-status', ':id') }}'.replace(':id', id);
        var status = btn.attr('data-status');
        Swal.fire({
            title: 'Are you sure?',
            text: "You want to " + (status == 1 ? 'deactivate' : 'activate') + " this branch?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, change it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        if (res.success) {
                            $('[data-id="' + id + '"] .toggle-status').each(function() {
                                var $pill = $(this);
                                if ($pill.hasClass('gf-status-pill-btn')) {
                                    $pill.toggleClass('is-active is-inactive', false)
                                        .addClass(res.status ? 'is-active' : 'is-inactive')
                                        .attr('data-status', res.status);
                                    $pill.find('.gf-status-text').text(res.status ? 'Active' : 'Inactive');
                                } else {
                                    $pill.toggleClass('btn-success btn-secondary')
                                        .text(res.status ? 'Active' : 'Inactive')
                                        .attr('data-status', res.status);
                                }
                            });
                            $('[data-id="' + id + '"]').attr('data-status', res.status ? '1' : '0');
                            setFlesh('success', res.message);
                        }
                    },
                    error: function() {
                        setFlesh('error', 'Something went wrong');
                    }
                });
            }
        });
    });

    $('#branchModal').on('hidden.bs.modal', function() {
        $('#modalTitle').text('Add Branch');
        $('#branchForm')[0].reset();
        $('#branchId').val('');
        $('#store_id').val('').trigger('change');
        $('#branchForm .text-danger.small').empty();
        if ($('#branchForm').data('validator')) {
            $('#branchForm').validate().resetForm();
            $('#branchForm .is-invalid').removeClass('is-invalid');
            $('#branchForm .gf-group-invalid').removeClass('gf-group-invalid');
        }
    });
});
</script>
@endsection
