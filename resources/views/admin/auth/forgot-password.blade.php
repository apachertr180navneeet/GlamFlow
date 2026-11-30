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
                <h4 class="mb-1 auth-heading">Forgot Password? 🔒</h4>
                <p class="text-muted mb-0 auth-subtitle">Enter your email to receive recovery instructions</p>
            </div>

            @if(session('status'))
            <div class="alert alert-success bg-label-success border-0 mb-3 auth-alert" role="alert">
                {{ session('status') }}
            </div>
            @endif

            <!-- Form -->
            <form action="{{ route('admin.forget.password.post') }}" method="POST" class="mb-4">
                @csrf
                <div class="mb-4">
                    <label for="email" class="form-label">E-Mail Address</label>
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                        <input class="form-control" id="email" type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" autofocus required>
                    </div>
                    @if ($errors->has('email'))
                        <div class="text-danger mt-1 auth-error-text">{{ $errors->first('email') }}</div>
                    @endif
                </div>

                <div class="mb-0 text-center">
                    <button type="submit" class="btn btn-primary d-grid w-100 py-3">Send Password Reset Link</button>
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
