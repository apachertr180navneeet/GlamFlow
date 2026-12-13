@extends('staff.layouts.app')

@section('title', 'Profile & Password')
@section('page_title', 'Profile & Password')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="sf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">Staff Profile</h6>
            <form action="{{ route('staff.profile.update') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small text-muted">Full Name</label>
                    <input type="text" class="form-control bg-light" value="{{ $staff->full_name }}" readonly>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small text-muted">Designation</label>
                        <input type="text" class="form-control bg-light" value="{{ $staff->position ?? '-' }}" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small text-muted">Branch</label>
                        <input type="text" class="form-control bg-light" value="{{ $staff->branch->name ?? '-' }}" readonly>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-muted">Email</label>
                    <input type="email" class="form-control bg-light" value="{{ $staff->email }}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $staff->phone) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Address</label>
                    <textarea name="address" class="form-control" rows="2">{{ old('address', $staff->address) }}</textarea>
                </div>
                <button type="submit" class="btn btn-gold">Save Changes</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="sf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">Change Password</h6>
            <form action="{{ route('staff.password.update') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                    @error('current_password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label small">New Password</label>
                    <input type="password" name="password" class="form-control" required>
                    @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label small">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-dark">Update Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
