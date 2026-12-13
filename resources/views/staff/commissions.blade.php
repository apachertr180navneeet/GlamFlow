@extends('staff.layouts.app')

@section('title', 'My Commissions')
@section('page_title', 'My Commissions')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="sf-card p-3">
            <div class="small text-muted">Total Earned</div>
            <div class="fs-3 fw-bold">₹{{ number_format($totals->total ?? 0, 2) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="sf-card p-3">
            <div class="small text-muted">Settled</div>
            <div class="fs-3 fw-bold text-success">₹{{ number_format($totals->settled ?? 0, 2) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="sf-card p-3">
            <div class="small text-muted">Pending</div>
            <div class="fs-3 fw-bold text-warning">₹{{ number_format($totals->pending ?? 0, 2) }}</div>
        </div>
    </div>
</div>

<div class="sf-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Service / Item</th>
                    <th>Base Amount</th>
                    <th>Commission</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse($commissions as $com)
                    <tr>
                        <td class="fw-semibold">{{ $com->invoice_number ?? '-' }}</td>
                        <td>{{ $com->invoice_date ? \Carbon\Carbon::parse($com->invoice_date)->format('d M Y') : '-' }}</td>
                        <td>{{ $com->item_name ?? '-' }}</td>
                        <td>₹{{ number_format($com->base_amount, 2) }}</td>
                        <td class="fw-bold">₹{{ number_format($com->commission_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $com->status === 'settled' ? 'success' : 'warning' }}-subtle text-dark text-uppercase">{{ $com->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No commissions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $commissions->links() }}</div>
</div>
@endsection
