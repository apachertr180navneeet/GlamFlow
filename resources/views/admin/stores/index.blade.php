@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Luxury Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-store-alt"></i> Multi-Branch Network
                </span>
                <h3 class="gf-dash-hero-title">Store Locations</h3>
                <p class="gf-dash-hero-sub">
                    Manage your salon studios, contact channels, and operational availability.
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
                @can('create stores')
                <button class="btn btn-primary px-3" data-bs-toggle="modal" data-bs-target="#storeModal">
                    <i class="bx bx-plus me-1"></i> Add Store
                </button>
                @endcan
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    @php
        $totalStoresCount = method_exists($stores, 'total') ? $stores->total() : $stores->count();
        $activeStoresCount = $stores->where('status', 1)->count();
        $inactiveStoresCount = $stores->where('status', 0)->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-rose h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Total Stores</span>
                        <h4 class="gf-kpi-value">{{ $totalStoresCount }}</h4>
                        <span class="gf-kpi-sub">Registered salon studios</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-rose">
                        <i class="bx bx-store"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-success h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Active Stores</span>
                        <h4 class="gf-kpi-value text-success">{{ $activeStoresCount }}</h4>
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
                        <span class="gf-kpi-label">Inactive Stores</span>
                        <h4 class="gf-kpi-value text-warning">{{ $inactiveStoresCount }}</h4>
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
            <div class="gf-filter-pills" id="storeStatusPills">
                <button type="button" class="gf-filter-pill active" data-filter="all">All <span class="gf-pill-count">{{ $totalStoresCount }}</span></button>
                <button type="button" class="gf-filter-pill" data-filter="1">Active <span class="gf-pill-count">{{ $activeStoresCount }}</span></button>
                <button type="button" class="gf-filter-pill" data-filter="0">Inactive <span class="gf-pill-count">{{ $inactiveStoresCount }}</span></button>
            </div>
            <div class="input-group gf-search-group w-auto">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="text" id="storeSearchInput" class="form-control" placeholder="Search by name, phone, email...">
            </div>
        </div>
    </div>

    <!-- Card Grid View -->
    <div class="row g-3 mb-4" id="storesCardGrid">
        @forelse($stores as $store)
        @php
            $initials = collect(explode(' ', trim($store->store_name ?? 'S')))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'S';
        @endphp
        <div class="col-12 col-md-6 col-xl-4 store-card-col"
             data-id="{{ $store->id }}"
             data-status="{{ $store->status ? '1' : '0' }}"
             data-search="{{ strtolower(($store->store_name ?? '') . ' ' . ($store->phone ?? '') . ' ' . ($store->email ?? '') . ' ' . ($store->address ?? '')) }}">
            <div class="card gf-store-card-v2 h-100">
                <div class="gf-store-card-banner">
                    @can('edit stores')
                    <button type="button" class="gf-status-pill-btn gf-store-banner-pill toggle-status {{ $store->status ? 'is-active' : 'is-inactive' }}" data-status="{{ $store->status }}">
                        <span class="gf-status-dot"></span>
                        <span class="gf-status-text">{{ $store->status ? 'Active' : 'Inactive' }}</span>
                    </button>
                    @else
                    <span class="badge rounded-pill {{ $store->status ? 'bg-label-success' : 'bg-label-warning' }}">
                        {{ $store->status ? 'Active' : 'Inactive' }}
                    </span>
                    @endcan
                </div>

                <div class="card-body pt-0 px-4 pb-4">
                    <div class="d-flex align-items-end gap-3 mb-3">
                        <span class="gf-store-avatar-overlap">{{ $initials }}</span>
                        <div class="pb-1">
                            <h5 class="fw-bold mb-0">{{ $store->store_name }}</h5>
                            <small class="text-muted">Studio #{{ $store->id }}</small>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-phone"></i> Phone</span>
                                <div class="gf-store-detail-value">{{ $store->phone ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-envelope"></i> Email</span>
                                <div class="gf-store-detail-value">{{ $store->email ?: 'Not set' }}</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="gf-store-detail-box">
                                <span class="gf-store-detail-label"><i class="bx bx-map"></i> Address</span>
                                <div class="gf-store-detail-value">{{ $store->address ?: 'No address added' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(auth()->user()->can('edit stores') || auth()->user()->can('delete stores'))
                <div class="gf-store-card-footer mt-auto">
                    <small class="text-muted"><i class="bx bx-calendar me-1"></i>{{ optional($store->created_at)->format('M Y') ?: 'Studio' }}</small>
                    <div class="d-flex align-items-center gap-2">
                        @can('edit stores')
                        <button type="button" class="btn btn-sm gf-btn-soft-rose edit-store">
                            <i class="bx bx-edit-alt me-1"></i> Edit
                        </button>
                        @endcan
                        @can('delete stores')
                        <button type="button" class="btn btn-sm gf-btn-soft-danger delete-store">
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
                    <span class="gf-section-icon mb-3"><i class="bx bx-store"></i></span>
                    <h5 class="fw-bold mb-1">No Stores Found</h5>
                    <p class="text-muted mb-3">Get started by adding your first salon store.</p>
                    @can('create stores')
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#storeModal">
                        <i class="bx bx-plus me-1"></i> Add Store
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
        <nav aria-label="Stores Card Pagination">
            <ul class="pagination pagination-sm mb-0" id="cardPaginationLinks"></ul>
        </nav>
    </div>

    <!-- Table View (Toggleable) -->
    <div class="row gf-hidden" id="storesTableSection">
        <div class="col-12">
            <div class="card border-0 overflow-hidden gf-table-wrap">
                <div class="card-header gf-table-card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <span class="gf-section-icon">
                            <i class="bx bx-list-ul"></i>
                        </span>
                        <div>
                            <h5 class="card-title mb-0">All Stores</h5>
                            <small class="text-muted">Click status pill to activate or deactivate a store</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive text-nowrap">
                        <table class="table gf-luxury-table align-middle mb-0 w-100" id="storesTable">
                            <thead>
                                <tr>
                                    <th class="gf-col-sno">#</th>
                                    <th class="text-start">Store Name</th>
                                    <th class="text-start">Phone</th>
                                    <th class="text-start">Email</th>
                                    <th class="text-start">Status</th>
                                    @if(auth()->user()->can('edit stores') || auth()->user()->can('delete stores'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stores as $store)
                                @php
                                    $initials = collect(explode(' ', trim($store->store_name ?? 'S')))->filter()->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'S';
                                @endphp
                                <tr data-id="{{ $store->id }}" data-status="{{ $store->status ? '1' : '0' }}">
                                    <td class="gf-col-sno"></td>
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="gf-dash-avatar">{{ $initials }}</span>
                                            <div>
                                                <div class="fw-semibold">{{ $store->store_name }}</div>
                                                @if($store->address)
                                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($store->address, 40) }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-start">
                                        @if($store->phone)
                                            <span class="d-inline-flex align-items-center gap-1"><i class="bx bx-phone text-primary"></i>{{ $store->phone }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-start">
                                        @if($store->email)
                                            <span class="d-inline-flex align-items-center gap-1"><i class="bx bx-envelope text-primary"></i>{{ $store->email }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-start">
                                        @can('edit stores')
                                        <button type="button" class="gf-status-pill-btn toggle-status {{ $store->status ? 'is-active' : 'is-inactive' }}" data-status="{{ $store->status }}">
                                            <span class="gf-status-dot"></span>
                                            <span class="gf-status-text">{{ $store->status ? 'Active' : 'Inactive' }}</span>
                                        </button>
                                        @else
                                        <span class="badge rounded-pill {{ $store->status ? 'bg-label-success' : 'bg-label-warning' }}">
                                            {{ $store->status ? 'Active' : 'Inactive' }}
                                        </span>
                                        @endcan
                                    </td>
                                    @if(auth()->user()->can('edit stores') || auth()->user()->can('delete stores'))
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            @can('edit stores')
                                            <button type="button" class="btn gf-action-btn gf-action-btn-edit edit-store" title="Edit Store">
                                                <i class="bx bx-edit-alt"></i>
                                            </button>
                                            @endcan
                                            @can('delete stores')
                                            <button type="button" class="btn gf-action-btn gf-action-btn-delete delete-store" title="Delete Store">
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
        {{ $stores->links() }}
    </div>
</div>

<!-- Add / Edit Store Modal -->
<div class="modal fade" id="storeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <form id="storeForm" method="POST">
                @csrf
                <input type="hidden" name="id" id="storeId">
                <div class="modal-header gf-modal-header-luxury">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bx bx-store-alt fs-4"></i>
                        <div>
                            <h5 class="modal-title mb-0" id="modalTitle">Add Store</h5>
                            <small>Enter store details below</small>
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
                        <label class="form-label fw-semibold" for="store_name">Store Name <span class="text-danger">*</span></label>
                        <div class="input-group gf-luxury-input-group">
                            <span class="input-group-text"><i class="bx bx-store"></i></span>
                            <input type="text" name="store_name" id="store_name" class="form-control" placeholder="e.g. Glamora Flagship Studio" required>
                        </div>
                        <span class="text-danger small error-store_name"></span>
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
                                <input type="email" name="email" id="email" class="form-control" placeholder="store@glamora.com">
                            </div>
                            <span class="text-danger small error-email"></span>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold" for="address">Address</label>
                        <textarea name="address" id="address" class="form-control gf-luxury-textarea" rows="3" placeholder="Enter full studio address"></textarea>
                        <span class="text-danger small error-address"></span>
                    </div>
                </div>
                <div class="modal-footer gf-modal-footer-luxury">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4" id="saveBtn">
                        <i class="bx bx-save me-1"></i> Save Store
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
    var table = $('#storesTable').DataTable({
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
        $('#storesCardGrid').removeClass('gf-hidden');
        $('#cardPaginationBar').removeClass('gf-hidden');
        $('#storesTableSection').addClass('gf-hidden');
    });

    $('#btnTableView').on('click', function() {
        $(this).addClass('active');
        $('#btnCardView').removeClass('active');
        $('#storesTableSection').removeClass('gf-hidden');
        $('#storesCardGrid').addClass('gf-hidden');
        $('#cardPaginationBar').addClass('gf-hidden');
        table.columns.adjust().draw();
    });

    // Filter Pills, Live Search & Card Pagination
    var cardPageSize = 9;
    var currentCardPage = 1;

    function renderCardPagination() {
        var statusFilter = $('#storeStatusPills .gf-filter-pill.active').data('filter');
        var query = ($('#storeSearchInput').val() || '').toLowerCase().trim();

        var $allCards = $('.store-card-col');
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

    function applyStoreFilters() {
        currentCardPage = 1;
        renderCardPagination();
        var query = ($('#storeSearchInput').val() || '').toLowerCase().trim();
        table.search(query).draw();
    }

    $('#cardPaginationLinks').on('click', 'a.page-link', function() {
        var page = parseInt($(this).data('page'), 10);
        if (!isNaN(page) && !$(this).closest('.page-item').hasClass('disabled')) {
            currentCardPage = page;
            renderCardPagination();
        }
    });

    $('#storeStatusPills').on('click', '.gf-filter-pill', function() {
        $('#storeStatusPills .gf-filter-pill').removeClass('active');
        $(this).addClass('active');
        applyStoreFilters();
    });

    $('#storeSearchInput').on('input', applyStoreFilters);
    renderCardPagination();

    // jQuery Validation + AJAX Submit
    $('#storeForm').validate({
        submitHandler: function(form) {
            var formData = $(form).serialize();
            var id = $('#storeId').val();
            var url = id ? '{{ route('admin.stores.update', ':id') }}'.replace(':id', id) : '{{ route('admin.stores.store') }}';
            var type = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: 'POST',
                data: formData + '&_method=' + type,
                success: function(res) {
                    $('#storeModal').modal('hide');
                    $('#storeForm')[0].reset();
                    setFlesh('success', res.message || 'Store saved successfully');
                    location.reload();
                },
                error: function(xhr) {
                    $('#storeForm .text-danger.small').empty();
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

    $(document).on('click', '.edit-store', function() {
        var id = $(this).closest('[data-id]').attr('data-id');
        var url = '{{ route('admin.stores.edit', ':id') }}'.replace(':id', id);
        $.ajax({
            url: url,
            dataType: 'json',
            success: function(data) {
                $('#modalTitle').text('Edit Store');
                $('#storeId').val(data.id);
                $('#company_id').val(data.company_id).trigger('change');
                $('#store_name').val(data.store_name);
                $('#phone').val(data.phone);
                $('#email').val(data.email);
                $('#address').val(data.address);
                $('#storeModal').modal('show');
            }
        });
    });

    $(document).on('click', '.delete-store', function() {
        var id = $(this).closest('[data-id]').attr('data-id');
        var url = '{{ route('admin.stores.destroy', ':id') }}'.replace(':id', id);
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
                        setFlesh('success', res.message || 'Store deleted');
                    }
                });
            }
        });
    });

    $(document).on('click', '.toggle-status', function() {
        var btn = $(this);
        var id = btn.closest('[data-id]').attr('data-id');
        var url = '{{ route('admin.stores.toggle-status', ':id') }}'.replace(':id', id);
        var status = btn.attr('data-status');
        Swal.fire({
            title: 'Are you sure?',
            text: "You want to " + (status == 1 ? 'deactivate' : 'activate') + " this store?",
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

    $('#storeModal').on('hidden.bs.modal', function() {
        $('#modalTitle').text('Add Store');
        $('#storeForm')[0].reset();
        $('#storeId').val('');
        $('#storeForm .text-danger.small').empty();
        if ($('#storeForm').data('validator')) {
            $('#storeForm').validate().resetForm();
            $('#storeForm .is-invalid').removeClass('is-invalid');
            $('#storeForm .gf-group-invalid').removeClass('gf-group-invalid');
        }
    });
});
</script>
@endsection
