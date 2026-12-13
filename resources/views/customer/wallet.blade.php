@extends('customer.layouts.app')
@section('title', 'Wallet & Loyalty')
@section('page_title', 'Wallet & Loyalty')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="cf-card p-3">
            <div class="small text-muted">Wallet Balance</div>
            <div class="fs-2 fw-bold">₹{{ number_format((float)($wallet->balance ?? 0), 2) }}</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="cf-card p-3">
            <div class="small text-muted">Loyalty Points</div>
            <div class="fs-2 fw-bold">{{ number_format($customer->loyalty_points ?? 0) }} pts</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="cf-card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3">Wallet Transactions</h6>
            <div class="table-responsive">
                <table class="table small align-middle mb-0">
                    <thead><tr><th>Type</th><th>Amount</th><th>Balance</th><th>Notes</th></tr></thead>
                    <tbody>
                        @forelse($walletTransactions as $wt)
                            <tr>
                                <td class="text-uppercase fw-semibold">{{ $wt->transaction_type }}</td>
                                <td>₹{{ number_format((float)$wt->amount, 2) }}</td>
                                <td>₹{{ number_format((float)$wt->balance_after, 2) }}</td>
                                <td class="text-muted">{{ $wt->notes ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No wallet transactions.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="cf-card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3">Loyalty History</h6>
            <div class="table-responsive">
                <table class="table small align-middle mb-0">
                    <thead><tr><th>Type</th><th>Points</th><th>Balance</th><th>Expiry</th></tr></thead>
                    <tbody>
                        @forelse($loyaltyTransactions as $lt)
                            <tr>
                                <td class="text-uppercase fw-semibold">{{ $lt->transaction_type }}</td>
                                <td>{{ $lt->points }}</td>
                                <td>{{ $lt->balance_after }}</td>
                                <td class="text-muted">{{ $lt->expires_at ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No loyalty history.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
