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
                    <div class="glam-brand-icon">
                        <i class="bx bx-spa"></i>
                    </div>
                    <span class="glam-brand-name">Glam<span>Flow</span></span>
                </a>
                <span class="glam-suite-pill">Salon &amp; Spa ERP</span>
            </div>

            <div class="glam-brand-center">
                <h1>
                    Craft effortless <br />
                    <span class="gold-text">salon &amp; spa luxury.</span>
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
                        <span class="glam-mobile-brand-text">Glam<span class="glam-mobile-brand-accent">Flow</span></span>
                    </a>
                </div>

                <div class="glam-form-header">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> Admin Portal</span>
                    <h2>Welcome back</h2>
                    <p>Sign in with your credentials to access your dashboard.</p>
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
                                placeholder="name@glamflow.com"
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

                    <button class="glam-submit-btn" type="submit" id="loginSubmitBtn">
                        <span>Sign In to Dashboard</span>
                        <i class="bx bx-right-arrow-alt fs-5"></i>
                    </button>
                </form>

                <div class="glam-login-footer">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'GlamFlow') }}</span>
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
