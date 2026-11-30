@extends('admin.layouts.login_layout')
@section('content')

<div class="d-flex align-items-center justify-content-center min-vh-100 auth-page-wrapper">
    <div class="auth-blob-top"></div>
    <div class="auth-blob-bottom"></div>

    <div class="card p-4 auth-card">
        <div class="card-body p-2">
            <!-- Brand Logo Header -->
            <div class="text-center mb-4">
                <a href="{{ route('admin.login') }}" class="d-inline-flex align-items-center mb-3 text-decoration-none">
                    <span class="auth-brand-title">Glam<span class="auth-brand-title-accent">Flow</span></span>
                </a>
                <h4 class="mb-1 auth-heading">Reset Password 🔒</h4>
                <p class="text-muted mb-0 auth-subtitle">Please enter and confirm your new password below</p>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('admin.reset.password.post') }}" class="mb-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <div class="mb-3">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                        <input id="password" type="password" class="form-control" name="password" placeholder="Min. 6 characters" required autofocus>
                    </div>
                    @if ($errors->has('password'))
                        <div class="text-danger mt-1 auth-error-text">{{ $errors->first('password') }}</div>
                    @endif
                </div>

                <div class="mb-4">
                    <label for="password-confirm" class="form-label">Confirm Password</label>
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                        <input id="password-confirm" type="password" class="form-control" name="password_confirmation" placeholder="Confirm your new password" required>
                    </div>
                    @if ($errors->has('password_confirmation'))
                        <div class="text-danger mt-1 auth-error-text">{{ $errors->first('password_confirmation') }}</div>
                    @endif
                </div>

                <div class="mb-0 text-center">
                    <button type="submit" class="btn btn-primary d-grid w-100 py-3">Reset Password</button>
                </div>
            </form>

            <div class="text-center">
                <a href="{{ route('admin.login') }}" class="d-flex align-items-center justify-content-center text-primary text-decoration-none gap-1">
                    <i class="bx bx-chevron-left bx-sm"></i>
                    Back to login
                </a>
            </div>
        </div>
    </div>
</div>

@endsection
