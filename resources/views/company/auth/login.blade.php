@extends('admin.layouts.login_layout')

@section('body_class', 'glam-login-body')

@php
    $companyInitials = collect(explode(' ', trim($company->name ?? 'C')))
        ->filter()
        ->map(fn($p) => strtoupper(substr($p, 0, 1)))
        ->take(2)
        ->implode('') ?: 'C';
    $logoUrl = null;
    if (!empty($company->logo)) {
        $logoUrl = str_starts_with($company->logo, 'http') ? $company->logo : asset($company->logo);
    }
    $businessLabel = ucwords(str_replace('_', ' & ', $company->business_type ?: 'salon_spa'));
    $location = collect([$company->city, $company->state, $company->country])->filter()->implode(', ');
@endphp

@section('content')
<div class="glam-login-wrapper">
    <div class="glam-login-card {{ $company->theme_mode === 'dark' ? 'border border-secondary' : '' }}">
        <!-- Left Company Branded Panel -->
        <div class="glam-login-brand">
            <div class="glam-orb"></div>

            <div class="glam-brand-top">
                <a href="{{ route('company.login', ['companySlug' => $company->login_slug]) }}" class="glam-brand-badge">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $company->name }}" class="glam-logo-img rounded" style="object-fit:contain;max-height:38px;">
                    @else
                        <span class="d-inline-flex align-items-center justify-content-center rounded fw-bold" style="width:38px;height:38px;background:rgba(232,199,184,0.22);color:#fff;font-size:0.95rem;">
                            {{ $companyInitials }}
                        </span>
                    @endif
                    <span class="glam-brand-name">{{ $company->name }}</span>
                </a>
                <span class="glam-suite-pill">{{ $businessLabel }}</span>
            </div>

            <div class="glam-brand-center">
                <h1>
                    Welcome to <br />
                    <span class="gold-text">{{ $company->name }}.</span>
                </h1>
                <p>
                    {{ $company->legal_name ?: $company->name }}
                    @if($location) &bull; {{ $location }} @endif
                </p>

                <div class="glam-showcase-card">
                    <div class="glam-showcase-header">
                        <span class="glam-showcase-title">
                            <span class="glam-live-dot"></span>
                            Branded Company Portal
                        </span>
                        <span class="glam-showcase-sync">{{ $company->code }}</span>
                    </div>
                    <div class="glam-kpi-grid">
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-shield-alt-2"></i> Admin</div>
                            <div class="glam-kpi-value">Manage</div>
                        </div>
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-user-check"></i> Staff</div>
                            <div class="glam-kpi-value">Portal</div>
                        </div>
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-heart"></i> Clients</div>
                            <div class="glam-kpi-value">Loyalty</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="glam-brand-bottom">
                @if($company->phone)
                    <span class="glam-pill-tag"><i class="bx bx-phone"></i> {{ $company->phone }}</span>
                @endif
                @if($company->email)
                    <span class="glam-pill-tag"><i class="bx bx-envelope"></i> {{ $company->email }}</span>
                @endif
                <span class="glam-pill-tag"><i class="bx bx-lock-alt"></i> Secure Workspace</span>
            </div>
        </div>

        <!-- Right Sign-In Form -->
        <div class="glam-login-form-panel">
            <div class="glam-form-inner">
                <div class="glam-mobile-brand">
                    <div class="d-inline-flex align-items-center gap-2">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $company->name }}" style="height:32px;" class="rounded">
                        @endif
                        <span class="glam-mobile-brand-text">{{ $company->name }}</span>
                    </div>
                </div>

                <div class="glam-form-header">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> {{ $company->name }} Login</span>
                    <h2>Sign In<span class="glam-dot-accent">.</span></h2>
                    <p>Sign in with your registered email or mobile number and password.</p>
                </div>

                @if(session('error'))
                    <div class="alert alert-danger py-2 px-3 small mb-3">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success py-2 px-3 small mb-3">{{ session('success') }}</div>
                @endif

                <form action="{{ url()->current() }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="login" class="form-label glam-field-label">Email or Mobile Number</label>
                        <div class="input-group glam-input-group">
                            <span class="input-group-text"><i class="bx bx-user"></i></span>
                            <input type="text" class="form-control" id="login" name="login" value="{{ old('login') }}" placeholder="Enter email or mobile number" required autofocus />
                        </div>
                        @error('login')
                            <div class="text-danger mt-1 auth-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label glam-field-label mb-1" for="password">Password</label>
                        <div class="input-group glam-input-group">
                            <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                            <input type="password" id="password" class="form-control" name="password" placeholder="Enter your password" required />
                            <span class="input-group-text toggle-password" title="Show/Hide Password" style="cursor:pointer;"><i class="bx bx-hide"></i></span>
                        </div>
                        @error('password')
                            <div class="text-danger mt-1 auth-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="glam-form-meta mb-4">
                        <label class="glam-remember-label" for="rememberMe">
                            <input type="checkbox" class="form-check-input glam-checkbox" id="rememberMe" name="remember">
                            <span>Keep me signed in</span>
                        </label>
                        <span class="glam-security-badge"><i class="bx bx-shield-quarter"></i> {{ $company->code }}</span>
                    </div>

                    <button class="glam-submit-btn" type="submit">
                        <span>Sign In to {{ $company->name }}</span>
                        <i class="bx bx-right-arrow-alt fs-5 glam-btn-arrow"></i>
                    </button>
                </form>

                <div class="glam-login-footer">
                    <span>&copy; {{ date('Y') }} {{ $company->name }}</span>
                    @if($company->website)
                        <a href="{{ $company->website }}" target="_blank"><i class="bx bx-globe"></i> Website</a>
                    @else
                        <a href="{{ url('/') }}"><i class="bx bx-arrow-back"></i> Home</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener("DOMContentLoaded", function() {
    const toggleBtn = document.querySelector(".toggle-password");
    const passwordInput = document.querySelector("#password");
    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener("click", function() {
            const isPassword = passwordInput.getAttribute("type") === "password";
            passwordInput.setAttribute("type", isPassword ? "text" : "password");
            const icon = toggleBtn.querySelector("i");
            if (icon) {
                icon.classList.toggle("bx-hide", !isPassword);
                icon.classList.toggle("bx-show", isPassword);
            }
        });
    }
});
</script>
@endsection
