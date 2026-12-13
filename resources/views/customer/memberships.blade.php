@extends('customer.layouts.app')
@section('title', 'Memberships & Packages')
@section('page_title', 'Memberships & Packages')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="cf-card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3">My Memberships</h6>
            @forelse($memberships as $m)
                <div class="border rounded p-3 mb-2">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $m->plan_name ?? 'Membership' }}</strong>
                        <span class="badge bg-success-subtle text-success text-uppercase">{{ $m->status }}</span>
                    </div>
                    <div class="small text-muted mt-1">{{ $m->membership_number }} &bull; {{ $m->discount_percentage }}% Discount</div>
                    <div class="small text-muted">Valid: {{ $m->start_date }} to {{ $m->end_date }}</div>
                </div>
            @empty
                <div class="text-muted small py-3">No memberships yet.</div>
            @endforelse
        </div>
    </div>
    <div class="col-lg-6">
        <div class="cf-card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3">My Packages</h6>
            @forelse($packages as $p)
                <div class="border rounded p-3 mb-2">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $p->package_name }}</strong>
                        <span class="badge bg-success-subtle text-success text-uppercase">{{ $p->status }}</span>
                    </div>
                    <div class="small text-muted mt-1">Sessions: {{ $p->used_sessions }} / {{ $p->total_sessions }} &bull; Remaining: ₹{{ number_format((float)$p->remaining_balance, 2) }}</div>
                    <div class="small text-muted">Expiry: {{ $p->expiry_date ?? '-' }}</div>
                </div>
            @empty
                <div class="text-muted small py-3">No packages yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
