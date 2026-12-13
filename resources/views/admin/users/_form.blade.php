@php
    $isEdit = isset($user) && $user;
    $action = $isEdit ? route('admin.users.update', $user->id) : route('admin.users.store');
@endphp

<style>
.uf-card {
    border: 1px solid rgba(183, 110, 121, 0.2);
    border-radius: 16px;
    background: #FFFFFF;
    box-shadow: 0 4px 18px rgba(68, 52, 58, 0.04);
    overflow: hidden;
    margin-bottom: 1.25rem;
}
.uf-card-head {
    padding: 0.9rem 1.25rem;
    background: #FBF7F5;
    border-bottom: 1px solid rgba(183, 110, 121, 0.14);
    display: flex;
    align-items: center;
    gap: 0.6rem;
    font-weight: 700;
    color: #332A2D;
    font-size: 0.95rem;
}
.uf-card-head i {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    background: rgba(183, 110, 121, 0.14);
    color: #9F5964;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
}
.uf-card-body { padding: 1.25rem; }
</style>

<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-user-plus"></i> {{ $isEdit ? 'Update Account' : 'New Account' }}
                </span>
                <h3 class="gf-dash-hero-title mb-1">
                    {{ $isEdit ? 'Edit User — ' . $user->full_name : 'Create New User' }}
                </h3>
                <p class="gf-dash-hero-sub mb-0">Configure profile details, role permissions, and company/store/branch access.</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn btn-light fw-semibold" style="color: #44343A;">
                <i class="bx bx-arrow-back me-1"></i> Back to Users
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $action }}" method="POST">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- 1. Account Information -->
                <div class="uf-card">
                    <div class="uf-card-head"><i class="bx bx-user"></i> Account Information</div>
                    <div class="uf-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                                    <input type="text" id="first_name" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $isEdit ? $user->first_name : '') }}" placeholder="First name" required>
                                </div>
                                @error('first_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label fw-semibold">Last Name <span class="text-danger">*</span></label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                                    <input type="text" id="last_name" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $isEdit ? $user->last_name : '') }}" placeholder="Last name" required>
                                </div>
                                @error('last_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $isEdit ? $user->email : '') }}" placeholder="name@example.com" required>
                                </div>
                                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                <div class="input-group gf-luxury-input-group">
                                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                    <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $isEdit ? $user->phone : '') }}" placeholder="10-digit mobile number" required>
                                </div>
                                @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Role & Organization Access -->
                <div class="uf-card mb-0">
                    <div class="uf-card-head"><i class="bx bx-buildings"></i> Role &amp; Organization Access</div>
                    <div class="uf-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                    <option value="">Select Role</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->name }}" {{ old('role', $isEdit ? ($user->roles->first()->name ?? '') : '') == $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                @error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="company_id" class="form-label fw-semibold">Company <span class="text-danger company-req-star">*</span> <small class="text-muted fw-normal company-opt-note d-none">(Optional)</small></label>
                                <select id="company_id" name="company_id" class="form-select @error('company_id') is-invalid @enderror">
                                    <option value="">Select Company</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ old('company_id', $isEdit ? $user->company_id : '') == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                                @error('company_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="store_id" class="form-label fw-semibold">Store <span class="text-danger sb-req-star">*</span> <small class="text-muted fw-normal sb-opt-note d-none">(Optional)</small></label>
                                <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror">
                                    <option value="">Select Company First</option>
                                </select>
                                @error('store_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="branch_id" class="form-label fw-semibold">Branch <span class="text-danger sb-req-star">*</span> <small class="text-muted fw-normal sb-opt-note d-none">(Optional)</small></label>
                                <select id="branch_id" name="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
                                    <option value="">Select Store First</option>
                                </select>
                                @error('branch_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 3. Custom Module Access (Optional Override) -->
                <div class="uf-card mt-3 mb-0">
                    <div class="uf-card-head justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bx bx-grid-alt"></i> Module Access Control
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="customize_permissions" name="customize_permissions" value="1" {{ old('customize_permissions', !empty($userDirectPermissions) ? 1 : 0) ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="customize_permissions">Custom Modules</label>
                        </div>
                    </div>
                    <div class="uf-card-body">
                        <div id="defaultRolePermsHint" class="small text-muted {{ !empty($userDirectPermissions) ? 'd-none' : '' }}">
                            <i class="bx bx-info-circle me-1 text-primary"></i>
                            Currently inheriting default modules from the selected <strong>Role</strong>. Toggle <strong>Custom Modules</strong> above to pick exact modules for this user.
                        </div>
                        <div id="customPermsPanel" class="{{ !empty($userDirectPermissions) ? '' : 'd-none' }}">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <small class="text-muted">Tick the modules &amp; permissions this user should have access to:</small>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAllPerms">Select All</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearAllPerms">Clear All</button>
                                </div>
                            </div>
                            <div class="row g-3">
                                @foreach($groupedPermissions as $module => $perms)
                                @php $modSlug = \Illuminate\Support\Str::slug($module); @endphp
                                <div class="col-md-6 col-xl-4">
                                    <div class="border rounded p-2 h-100" style="background:#FCFAF9;border-color:rgba(183,110,121,0.22)!important;">
                                        <div class="form-check border-bottom pb-1 mb-2">
                                            <input class="form-check-input module-master-cb" type="checkbox" id="mod_{{ $modSlug }}" data-module="{{ $modSlug }}">
                                            <label class="form-check-label fw-bold small" for="mod_{{ $modSlug }}">{{ $module }}</label>
                                        </div>
                                        @foreach($perms as $perm)
                                            <div class="form-check mb-1">
                                                <input class="form-check-input perm-cb perm-mod-{{ $modSlug }}" type="checkbox"
                                                    name="permissions[]" value="{{ $perm->name }}"
                                                    id="perm_{{ $perm->id }}"
                                                    data-module="{{ $modSlug }}"
                                                    {{ in_array($perm->name, old('permissions', $userDirectPermissions), true) ? 'checked' : '' }}>
                                                <label class="form-check-label" style="font-size:0.78rem;" for="perm_{{ $perm->id }}">
                                                    {{ ucfirst($perm->name) }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Security & Status -->
            <div class="col-lg-4">
                <div class="uf-card">
                    <div class="uf-card-head"><i class="bx bx-lock-alt"></i> Security &amp; Status</div>
                    <div class="uf-card-body">
                        <div class="mb-3">
                            <label for="status" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active" {{ old('status', $isEdit ? $user->status : 'active') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $isEdit ? $user->status : 'active') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="suspended" {{ old('status', $isEdit ? $user->status : 'active') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                            @error('status')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">
                                Password
                                @if($isEdit)
                                    <small class="text-muted fw-normal d-block">Leave blank to keep current</small>
                                @else
                                    <span class="text-danger">*</span>
                                @endif
                            </label>
                            <div class="input-group gf-luxury-input-group">
                                <span class="input-group-text"><i class="bx bx-lock"></i></span>
                                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $isEdit ? '••••••••' : 'Min. 6 characters' }}" {{ $isEdit ? '' : 'required' }}>
                            </div>
                            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-semibold">
                                Confirm Password @if(!$isEdit)<span class="text-danger">*</span>@endif
                            </label>
                            <div class="input-group gf-luxury-input-group">
                                <span class="input-group-text"><i class="bx bx-lock"></i></span>
                                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="{{ $isEdit ? '••••••••' : 'Re-enter password' }}" {{ $isEdit ? '' : 'required' }}>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-2">
                            <i class="bx bx-save me-1"></i> {{ $isEdit ? 'Update User' : 'Create User' }}
                        </button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
