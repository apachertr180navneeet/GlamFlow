@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Page Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-0">My Profile</h4>
            <small class="text-muted">Manage your personal details and profile photo</small>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to Dashboard
        </a>
    </div>

    <div class="row g-4">
        <!-- Left Profile Summary Card -->
        <div class="col-xl-4 col-lg-5">
            <div class="card border-0 h-100">
                <div class="gf-profile-banner"></div>
                <div class="card-body text-center pt-0 pb-4 px-4">
                    <div class="gf-profile-avatar-wrap">
                        <img
                            src="{{ $user->avatar ? asset($user->avatar) : asset('assets/admin/img/avatars/1.png') }}"
                            alt="Profile Avatar"
                            class="gf-profile-avatar"
                            id="user-image"
                        >
                        <label for="avatar" class="gf-avatar-upload-btn" title="Change Profile Photo">
                            <i class="bx bx-camera"></i>
                        </label>
                    </div>

                    <h5 class="fw-bold mb-1">
                        {{ trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: 'Administrator' }}
                    </h5>
                    <p class="text-muted small mb-2">{{ $user->email }}</p>

                    <span class="gf-profile-role-pill">
                        <i class="bx bx-shield-quarter"></i>
                        {{ $user->roles->pluck('name')->implode(', ') ?: 'Admin' }}
                    </span>

                    <ul class="gf-profile-meta-list text-start">
                        <li class="gf-profile-meta-item">
                            <span class="gf-profile-meta-label"><i class="bx bx-phone"></i> Phone</span>
                            <span class="gf-profile-meta-value">{{ $user->phone ?: 'Not set' }}</span>
                        </li>
                        <li class="gf-profile-meta-item">
                            <span class="gf-profile-meta-label"><i class="bx bx-calendar"></i> Member Since</span>
                            <span class="gf-profile-meta-value">{{ optional($user->created_at)->format('M d, Y') ?: '-' }}</span>
                        </li>
                        <li class="gf-profile-meta-item">
                            <span class="gf-profile-meta-label"><i class="bx bx-check-circle"></i> Status</span>
                            <span class="badge bg-label-success">Active</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right Edit Profile Form Card -->
        <div class="col-xl-8 col-lg-7">
            <div class="card border-0 h-100">
                <div class="card-header d-flex align-items-center gap-3 border-bottom">
                    <span class="gf-section-icon">
                        <i class="bx bx-user-circle"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-0">Personal Information</h5>
                        <small class="text-muted">Update your contact details and account avatar</small>
                    </div>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('admin.update.profile') }}" method="POST" enctype="multipart/form-data" id="profileForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="first_name">First Name <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                                    <input
                                        type="text"
                                        id="first_name"
                                        name="first_name"
                                        class="form-control @error('first_name') is-invalid @enderror"
                                        placeholder="Enter First Name"
                                        value="{{ old('first_name', $user->first_name) }}"
                                        required
                                    >
                                </div>
                                @error('first_name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="last_name">Last Name <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                                    <input
                                        type="text"
                                        id="last_name"
                                        name="last_name"
                                        class="form-control @error('last_name') is-invalid @enderror"
                                        placeholder="Enter Last Name"
                                        value="{{ old('last_name', $user->last_name) }}"
                                        required
                                    >
                                </div>
                                @error('last_name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="phone">Phone Number <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                    <input
                                        type="tel"
                                        id="phone"
                                        name="phone"
                                        class="form-control @error('phone') is-invalid @enderror"
                                        placeholder="Enter Phone Number"
                                        value="{{ old('phone', $user->phone) }}"
                                        required
                                    >
                                </div>
                                @error('phone')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="Enter Email Address"
                                        value="{{ old('email', $user->email) }}"
                                        required
                                    >
                                </div>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label">Profile Picture</label>
                                <div class="gf-upload-box">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="gf-section-icon">
                                            <i class="bx bx-image-add"></i>
                                        </span>
                                        <div>
                                            <div class="fw-semibold" id="avatarFileName">Choose a new profile image</div>
                                            <small class="text-muted">PNG, JPG or WEBP. Click the button or camera icon to preview.</small>
                                        </div>
                                    </div>
                                    <label for="avatar" class="btn btn-outline-primary btn-sm mb-0">
                                        <i class="bx bx-upload me-1"></i> Browse
                                    </label>
                                    <input
                                        type="file"
                                        name="avatar"
                                        accept="image/*"
                                        class="gf-hidden"
                                        id="avatar"
                                    >
                                </div>
                                @error('avatar')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end align-items-center gap-2 pt-4 mt-4 border-top">
                            <button type="reset" class="btn btn-outline-secondary" id="resetProfileBtn">
                                <i class="bx bx-reset me-1"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i> Save Changes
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
    const avatarInput = document.getElementById('avatar');
    const avatarPreview = document.getElementById('user-image');
    const avatarFileName = document.getElementById('avatarFileName');
    const originalSrc = avatarPreview ? avatarPreview.src : '';

    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                avatarPreview.src = window.URL.createObjectURL(this.files[0]);
                if (avatarFileName) {
                    avatarFileName.textContent = this.files[0].name;
                }
            }
        });
    }

    const resetBtn = document.getElementById('resetProfileBtn');
    if (resetBtn && avatarPreview) {
        resetBtn.addEventListener('click', function () {
            avatarPreview.src = originalSrc;
            if (avatarFileName) {
                avatarFileName.textContent = 'Choose a new profile image';
            }
        });
    }
});
</script>
@endsection
