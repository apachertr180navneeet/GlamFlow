@extends('admin.layouts.login_layout')

@section('body_class', 'glam-login-body')

@section('content')
<div class="glam-login-wrapper">
    <div class="glam-login-card">
        <!-- Left Brand Panel (60%) -->
        <div class="glam-login-brand">
            <div class="glam-orb"></div>

            <div class="glam-brand-top">
                <a href="{{ route('admin.login') }}" class="glam-brand-badge">
                    <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Glamora Logo" class="glam-logo-img">
                    <span class="glam-brand-name">Glam<span>ora</span></span>
                </a>
                <span class="glam-suite-pill">Luxury Beauty Management</span>
            </div>

            <div class="glam-brand-center">
                <h1>
                    Manage Beauty <br />
                    <span class="gold-text">Beautifully.</span>
                </h1>
                <p>
                    Run every branch with precision—from seamless client bookings and POS billing to stylist commissions, payroll, and real-time store analytics.
                </p>

                <div class="glam-showcase-card">
                    <div class="glam-showcase-header">
                        <span class="glam-showcase-title">
                            <span class="glam-live-dot"></span>
                            Unified Operations Overview
                        </span>
                        <span class="glam-showcase-sync">Real-time Sync</span>
                    </div>
                    <div class="glam-kpi-grid">
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-calendar-check"></i> Bookings</div>
                            <div class="glam-kpi-value">Smart POS</div>
                        </div>
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-user-check"></i> Stylists</div>
                            <div class="glam-kpi-value">Payroll</div>
                        </div>
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-trending-up"></i> Insights</div>
                            <div class="glam-kpi-value">Analytics</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="glam-brand-bottom">
                <span class="glam-pill-tag"><i class="bx bx-store-alt"></i> Multi-Branch Ready</span>
                <span class="glam-pill-tag"><i class="bx bx-gift"></i> Client Loyalty &amp; Wishes</span>
                <span class="glam-pill-tag"><i class="bx bx-shield-quarter"></i> Role-Based Security</span>
            </div>
        </div>

        <!-- Right Form Panel (40%) -->
        <div class="glam-login-form-panel">
            <div class="glam-form-inner">
                <div class="glam-mobile-brand">
                    <a href="{{ route('admin.login') }}" class="text-decoration-none d-inline-flex align-items-center gap-2">
                        <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Glamora Logo" class="glam-logo-img-sm">
                        <span class="glam-mobile-brand-text">Glam<span class="glam-mobile-brand-accent">ora</span></span>
                    </a>
                </div>

                <div class="glam-form-header">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> Admin Portal</span>
                    <h2>Welcome back<span class="glam-dot-accent">.</span></h2>
                    <p>Sign in with your credentials to access your Glamora workspace.</p>
                </div>

                <form action="{{ route('admin.login.post') }}" method="POST" id="loginForm">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label glam-field-label">Email Address</label>
                        <div class="input-group glam-input-group">
                            <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="name@glamora.com"
                                required
                                autofocus
                            />
                        </div>
                        @error('email')
                            <div class="text-danger mt-1 auth-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label glam-field-label mb-0" for="password">Password</label>
                            <a href="{{ route('admin.forget.password.get') }}" class="glam-forgot-link">Forgot Password?</a>
                        </div>
                        <div class="input-group glam-input-group">
                            <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                            <input
                                type="password"
                                id="password"
                                class="form-control"
                                name="password"
                                placeholder="Enter your password"
                                aria-describedby="password"
                                required
                            />
                            <span class="input-group-text toggle-password" title="Show/Hide Password">
                                <i class="bx bx-hide"></i>
                            </span>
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
                        <span class="glam-security-badge">
                            <i class="bx bx-shield-quarter"></i> Secure Access
                        </span>
                    </div>

                    <button class="glam-submit-btn" type="submit" id="loginSubmitBtn">
                        <span>Sign In to Dashboard</span>
                        <i class="bx bx-right-arrow-alt fs-5 glam-btn-arrow"></i>
                    </button>
                </form>

                <div class="glam-login-footer">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Glamora') }}</span>
                    <a href="{{ url('/') }}">
                        <i class="bx bx-arrow-back"></i> Back to Home
                    </a>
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

    const loginForm = document.getElementById("loginForm");
    const submitBtn = document.getElementById("loginSubmitBtn");
    if (loginForm && submitBtn) {
        loginForm.addEventListener("submit", function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Signing In...';
        });
    }
});
</script>
@endsection
