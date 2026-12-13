@extends('customer.layouts.app')
@section('title', 'My Invoices')
@section('page_title', 'My Invoices')

@section('content')
<div class="cf-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr><th>Invoice #</th><th>Date</th><th>Branch</th><th>Grand Total</th><th>Paid</th><th>Status</th><th class="text-end">PDF</th></tr>
            </thead>
            <tbody class="small">
                @forelse($invoices as $inv)
                    <tr>
                        <td class="fw-semibold">{{ $inv->invoice_number }}</td>
                        <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                        <td>{{ $inv->branch->name ?? '-' }}</td>
                        <td class="fw-semibold">₹{{ number_format((float)$inv->grand_total, 2) }}</td>
                        <td class="text-success">₹{{ number_format((float)$inv->paid_amount, 2) }}</td>
                        <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ $inv->payment_status }}</span></td>
                        <td class="text-end"><a href="{{ route('customer.invoices.pdf', $inv->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bx bxs-file-pdf"></i> Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $invoices->links() }}</div>
</div>
@endsection
