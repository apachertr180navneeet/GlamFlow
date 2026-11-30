@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Page Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-0">Change Password</h4>
            <small class="text-muted">Keep your Glamora account secure with a strong password</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.profile') }}" class="btn btn-outline-secondary">
                <i class="bx bx-user me-1"></i> My Profile
            </a>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Security Guidelines Card -->
        <div class="col-xl-4 col-lg-5">
            <div class="card border-0 h-100">
                <div class="gf-profile-banner"></div>
                <div class="card-body text-center pt-0 pb-4 px-4">
                    <div class="gf-security-shield-wrap">
                        <div class="gf-security-shield-inner">
                            <i class="bx bx-lock-alt"></i>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-1">Password Security</h5>
                    <p class="text-muted small mb-2">Protect your workspace credentials</p>

                    <span class="gf-profile-role-pill">
                        <i class="bx bx-shield-quarter"></i> Account Protection
                    </span>

                    <ul class="gf-security-tips text-start">
                        <li class="gf-security-tip-item">
                            <i class="bx bx-check-circle"></i>
                            <span>Use at least 6 characters (8+ recommended).</span>
                        </li>
                        <li class="gf-security-tip-item">
                            <i class="bx bx-check-circle"></i>
                            <span>Combine uppercase, lowercase, numbers, and symbols.</span>
                        </li>
                        <li class="gf-security-tip-item">
                            <i class="bx bx-check-circle"></i>
                            <span>Avoid reusing your previous passwords.</span>
                        </li>
                        <li class="gf-security-tip-item">
                            <i class="bx bx-check-circle"></i>
                            <span>Never share your admin login credentials.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right Update Password Form Card -->
        <div class="col-xl-8 col-lg-7">
            <div class="card border-0 h-100">
                <div class="card-header d-flex align-items-center gap-3 border-bottom">
                    <span class="gf-section-icon">
                        <i class="bx bx-key"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-0">Update Password</h5>
                        <small class="text-muted">Enter your current password and choose a new one</small>
                    </div>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('admin.update.password') }}" method="POST" id="changePasswordForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="oldPasswordInput" class="form-label">Current Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-lock-open-alt"></i></span>
                                    <input
                                        name="old_password"
                                        type="password"
                                        class="form-control @error('old_password') is-invalid @enderror"
                                        id="oldPasswordInput"
                                        placeholder="Enter your current password"
                                        required
                                    >
                                    <span class="input-group-text gf-cursor-pointer toggle-pwd" data-target="#oldPasswordInput" title="Show/Hide Password">
                                        <i class="bx bx-hide"></i>
                                    </span>
                                </div>
                                @error('old_password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="newPasswordInput" class="form-label">New Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                                    <input
                                        name="new_password"
                                        type="password"
                                        class="form-control @error('new_password') is-invalid @enderror"
                                        id="newPasswordInput"
                                        placeholder="Min. 6 characters"
                                        minlength="6"
                                        required
                                    >
                                    <span class="input-group-text gf-cursor-pointer toggle-pwd" data-target="#newPasswordInput" title="Show/Hide Password">
                                        <i class="bx bx-hide"></i>
                                    </span>
                                </div>
                                @error('new_password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="confirmNewPasswordInput" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                                    <input
                                        name="new_password_confirmation"
                                        type="password"
                                        class="form-control"
                                        id="confirmNewPasswordInput"
                                        placeholder="Re-enter new password"
                                        data-rule-equalTo="#newPasswordInput"
                                        data-msg-equalTo="Passwords do not match."
                                        required
                                    >
                                    <span class="input-group-text gf-cursor-pointer toggle-pwd" data-target="#confirmNewPasswordInput" title="Show/Hide Password">
                                        <i class="bx bx-hide"></i>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end align-items-center gap-2 pt-4 mt-4 border-top">
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="bx bx-reset me-1"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-check-shield me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-pwd').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetSelector = this.getAttribute('data-target');
            const input = document.querySelector(targetSelector);
            if (!input) return;

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('bx-hide', !isPassword);
                icon.classList.toggle('bx-show', isPassword);
            }
        });
    });
});
</script>
@endsection
