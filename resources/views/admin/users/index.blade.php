@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-shield-quarter"></i> Access Control &amp; Team
                </span>
                <h3 class="gf-dash-hero-title mb-1">Manage Users</h3>
                <p class="gf-dash-hero-sub mb-0">Manage Admins, Company Admins, Branch Managers, Staff &amp; Customer login accounts.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge px-3 py-2 text-white" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(232,199,184,0.4); font-size:0.82rem; font-weight:600;">
                    <i class="bx bx-group me-1"></i> {{ $stats['total'] }} Users
                </span>
                @can('create users')
                <a href="{{ route('admin.users.create') }}" class="btn btn-light fw-semibold" style="color: #44343A;">
                    <i class="bx bx-plus-circle me-1"></i> Create User
                </a>
                @endcan
            </div>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card gf-kpi-card gf-kpi-accent-rose h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Total Users</span>
                        <h4 class="gf-kpi-value mb-0">{{ $stats['total'] }}</h4>
                        <span class="gf-kpi-sub">All accounts</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-rose"><i class="bx bx-group"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card gf-kpi-card gf-kpi-accent-success h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Active</span>
                        <h4 class="gf-kpi-value text-success mb-0">{{ $stats['active'] }}</h4>
                        <span class="gf-kpi-sub">Can sign in</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-success"><i class="bx bx-check-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card gf-kpi-card gf-kpi-accent-warning h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Admins &amp; Managers</span>
                        <h4 class="gf-kpi-value mb-0">{{ $stats['admins'] }}</h4>
                        <span class="gf-kpi-sub">Panel access</span>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-warning"><i class="bx bx-shield-alt-2"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card gf-kpi-card h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">Staff &amp; Customers</span>
                        <h4 class="gf-kpi-value mb-0">{{ $stats['portal'] }}</h4>
                        <span class="gf-kpi-sub">Portal logins</span>
                    </div>
                    <div class="gf-kpi-icon" style="background:rgba(183,110,121,0.14);color:#9F5964;"><i class="bx bx-id-card"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="card border-0 mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="gf-filter-pills" id="userRolePills">
                <button type="button" class="gf-filter-pill active" data-role="all">All</button>
                <button type="button" class="gf-filter-pill" data-role="admin">Admin</button>
                <button type="button" class="gf-filter-pill" data-role="company admin">Company Admin</button>
                <button type="button" class="gf-filter-pill" data-role="branch manager">Branch Manager</button>
                <button type="button" class="gf-filter-pill" data-role="staff">Staff</button>
                <button type="button" class="gf-filter-pill" data-role="customer">Customer</button>
            </div>
            <div class="input-group gf-search-group w-auto">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="text" id="userSearchInput" class="form-control" placeholder="Search name, email, phone...">
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0" id="usersTable">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Organization</th>
                        <th>Status</th>
                        @if(auth()->user()->can('edit users') || auth()->user()->can('delete users'))
                        <th class="text-end">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php
                        $roleNames = $user->roles->pluck('name')->map(fn($r) => strtolower($r))->implode(',');
                        $initials = strtoupper(substr($user->first_name ?? 'U', 0, 1) . substr($user->last_name ?? '', 0, 1));
                        $searchBlob = strtolower(trim(($user->full_name ?? '') . ' ' . ($user->email ?? '') . ' ' . ($user->phone ?? '') . ' ' . ($user->company->name ?? '') . ' ' . ($user->store->store_name ?? '') . ' ' . ($user->branch->name ?? '')));
                    @endphp
                    <tr class="user-row" data-roles="{{ $roleNames }}" data-search="{{ $searchBlob }}">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar avatar-sm">
                                    <span class="avatar-initial rounded-circle fw-bold" style="background:rgba(183,110,121,0.16);color:#9F5964;">
                                        {{ $initials }}
                                    </span>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $user->first_name }} {{ $user->last_name }}</div>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($user->phone)
                                <span class="small fw-medium"><i class="bx bx-phone text-muted me-1"></i>{{ $user->phone }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @forelse($user->roles as $role)
                                @php
                                    $roleBadge = match(strtolower($role->name)) {
                                        'admin' => 'bg-label-danger',
                                        'company admin' => 'bg-label-primary',
                                        'branch manager' => 'bg-label-warning',
                                        'staff' => 'bg-label-info',
                                        'customer' => 'bg-label-success',
                                        default => 'bg-label-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $roleBadge }} me-1">{{ $role->name }}</span>
                            @empty
                                <span class="badge bg-label-secondary">No Role</span>
                            @endforelse
                        </td>
                        <td>
                            @if($user->roles->contains(fn($r) => strtolower($r->name) === 'admin') && !$user->company_id)
                                <span class="small text-muted"><i class="bx bx-globe me-1"></i>All Companies / Global</span>
                            @else
                                <div class="small fw-semibold">{{ $user->company->name ?? '—' }}</div>
                                <small class="text-muted">
                                    @if($user->store)<i class="bx bx-store me-1"></i>{{ $user->store->store_name }}@endif
                                    @if($user->branch)<span class="ms-1"><i class="bx bx-git-branch me-1"></i>{{ $user->branch->name }}</span>@endif
                                </small>
                            @endif
                        </td>
                        <td>
                            @if($user->status === 'active')
                                <span class="badge rounded-pill bg-label-success">Active</span>
                            @elseif($user->status === 'inactive')
                                <span class="badge rounded-pill bg-label-secondary">Inactive</span>
                            @else
                                <span class="badge rounded-pill bg-label-danger">Suspended</span>
                            @endif
                        </td>
                        @if(auth()->user()->can('edit users') || auth()->user()->can('delete users'))
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @can('edit users')
                                <a href="{{ route('admin.users.edit', $user->id) }}" class="btn gf-action-btn gf-action-btn-edit" title="Edit User">
                                    <i class="bx bx-edit-alt"></i>
                                </a>
                                @endcan
                                @can('delete users')
                                <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn gf-action-btn gf-action-btn-delete" title="Delete User" onclick="return confirm('Delete user {{ $user->first_name }}?')">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No users found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="card-footer">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection

@section('script')
<script>
$(document).ready(function() {
    var activeRole = 'all';

    function filterUsers() {
        var q = String($('#userSearchInput').val() || '').trim().toLowerCase();
        $('.user-row').each(function() {
            var roles = String($(this).data('roles') || '').split(',');
            var blob = String($(this).data('search') || '');
            var matchRole = activeRole === 'all' || roles.includes(activeRole);
            var matchSearch = !q || blob.includes(q);
            $(this).toggle(matchRole && matchSearch);
        });
    }

    $('#userRolePills .gf-filter-pill').on('click', function() {
        $('#userRolePills .gf-filter-pill').removeClass('active');
        $(this).addClass('active');
        activeRole = $(this).data('role');
        filterUsers();
    });

    $('#userSearchInput').on('input', filterUsers);
});
</script>
@endsection
