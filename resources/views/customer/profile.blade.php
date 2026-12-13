@extends('customer.layouts.app')
@section('title', 'Profile & Password')
@section('page_title', 'Profile & Password')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="cf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">My Profile</h6>
            <form action="{{ route('customer.profile.update') }}" method="POST">
                @csrf
                <div class="mb-3"><label class="form-label small">Full Name</label><input type="text" name="name" class="form-control" value="{{ old('name', $customer->name) }}" required></div>
                <div class="mb-3"><label class="form-label small text-muted">Mobile Number (Login ID)</label><input type="text" class="form-control bg-light" value="{{ $customer->mobile }}" readonly></div>
                <div class="mb-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}"></div>
                <div class="mb-3"><label class="form-label small">Address</label><textarea name="address" class="form-control" rows="2">{{ old('address', $customer->address) }}</textarea></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small">Date of Birth</label><input type="date" name="dob" class="form-control" value="{{ optional($customer->dob)->format('Y-m-d') }}"></div>
                    <div class="col-6"><label class="form-label small">Anniversary</label><input type="date" name="anniversary_date" class="form-control" value="{{ optional($customer->anniversary_date)->format('Y-m-d') }}"></div>
                </div>
                <div class="mb-3"><label class="form-label small">Allergies / Notes</label><input type="text" name="allergies" class="form-control" value="{{ old('allergies', $customer->allergies) }}"></div>
                <div class="mb-3"><label class="form-label small">Preferences</label><input type="text" name="preferences" class="form-control" value="{{ old('preferences', $customer->preferences) }}"></div>
                <button type="submit" class="btn btn-rose">Save Profile</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="cf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">Change Password</h6>
            <form action="{{ route('customer.password.update') }}" method="POST">
                @csrf
                <div class="mb-3"><label class="form-label small">Current Password</label><input type="password" name="current_password" class="form-control" required>@error('current_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label small">New Password</label><input type="password" name="password" class="form-control" required>@error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label small">Confirm New Password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <button type="submit" class="btn btn-dark">Update Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
