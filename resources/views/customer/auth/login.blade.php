@extends('admin.layouts.login_layout')

@section('body_class', 'glam-login-body')

@section('content')
<div class="glam-login-wrapper">
    <div class="glam-login-card">
        <div class="glam-login-brand">
            <div class="glam-orb"></div>
            <div class="glam-brand-top">
                <a href="{{ route('customer.login') }}" class="glam-brand-badge">
                    <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Glamora Logo" class="glam-logo-img">
                    <span class="glam-brand-name">Glam<span>ora</span></span>
                </a>
                <span class="glam-suite-pill">Client Loyalty &amp; Booking Portal</span>
            </div>

            <div class="glam-brand-center">
                <h1>Your Glow, <br /><span class="gold-text">Always With You.</span></h1>
                <p>View upcoming appointments, download GST invoices, track memberships, packages, wallet balance, and loyalty rewards anytime.</p>
                <div class="glam-showcase-card">
                    <div class="glam-showcase-header">
                        <span class="glam-showcase-title"><span class="glam-live-dot"></span> Member Self-Service</span>
                        <span class="glam-showcase-sync">24/7 Access</span>
                    </div>
                    <div class="glam-kpi-grid">
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-calendar-heart"></i> Bookings</div>
                            <div class="glam-kpi-value">History</div>
                        </div>
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-wallet"></i> Rewards</div>
                            <div class="glam-kpi-value">Wallet</div>
                        </div>
                        <div class="glam-kpi-box">
                            <div class="glam-kpi-label"><i class="bx bx-receipt"></i> Bills</div>
                            <div class="glam-kpi-value">Invoices</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="glam-brand-bottom">
                <span class="glam-pill-tag"><i class="bx bx-gift"></i> Loyalty Points</span>
                <span class="glam-pill-tag"><i class="bx bx-id-card"></i> Memberships</span>
                <span class="glam-pill-tag"><i class="bx bx-download"></i> PDF Invoices</span>
            </div>
        </div>

        <div class="glam-login-form-panel">
            <div class="glam-form-inner">
                <div class="glam-mobile-brand">
                    <a href="{{ route('customer.login') }}" class="text-decoration-none d-inline-flex align-items-center gap-2">
                        <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Glamora Logo" class="glam-logo-img-sm">
                        <span class="glam-mobile-brand-text">Glam<span class="glam-mobile-brand-accent">ora</span></span>
                    </a>
                </div>

                <div class="glam-form-header">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> Customer Portal</span>
                    <h2>Client Sign In<span class="glam-dot-accent">.</span></h2>
                    <p>Sign in with your registered mobile number and password to access your account.</p>
                </div>

                @if(session('error'))
                    <div class="alert alert-danger py-2 px-3 small mb-3">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success py-2 px-3 small mb-3">{{ session('success') }}</div>
                @endif

                <form action="{{ route('customer.login.post') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="phone" class="form-label glam-field-label">Mobile Number</label>
                        <div class="input-group glam-input-group">
                            <span class="input-group-text"><i class="bx bx-phone"></i></span>
                            <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="Enter 10-digit mobile number" inputmode="numeric" autocomplete="tel" required autofocus />
                        </div>
                        @error('phone')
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
                        <span class="glam-security-badge"><i class="bx bx-shield-quarter"></i> Client Access</span>
                    </div>

                    <button class="glam-submit-btn" type="submit">
                        <span>Sign In to My Account</span>
                        <i class="bx bx-right-arrow-alt fs-5 glam-btn-arrow"></i>
                    </button>
                </form>

                <div class="glam-login-footer">
                    <a href="{{ route('book.catalog') }}"><i class="bx bx-calendar-plus"></i> Book Online</a>
                    <a href="{{ url('/') }}"><i class="bx bx-arrow-back"></i> Back to Home</a>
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
