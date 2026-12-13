@extends('staff.layouts.app')

@section('title', 'My Payroll')
@section('page_title', 'Salary & Payroll')

@section('content')
<div class="sf-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Period</th>
                    <th>Basic Salary</th>
                    <th>Deductions</th>
                    <th>Advance</th>
                    <th>Net Salary</th>
                    <th>Payment Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse($payrolls as $pr)
                    <tr>
                        <td class="fw-semibold">{{ $pr->month }} {{ $pr->year }}</td>
                        <td>₹{{ number_format($pr->basic_salary, 2) }}</td>
                        <td class="text-danger">₹{{ number_format($pr->deductions, 2) }}</td>
                        <td class="text-warning">₹{{ number_format($pr->advance_amount, 2) }}</td>
                        <td class="fw-bold">₹{{ number_format($pr->net_amount, 2) }}</td>
                        <td>{{ $pr->payment_date ? \Carbon\Carbon::parse($pr->payment_date)->format('d M Y') : '-' }}</td>
                        <td><span class="badge bg-{{ $pr->status === 'paid' ? 'success' : 'warning' }}-subtle text-dark text-uppercase">{{ $pr->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No payroll records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $payrolls->links() }}</div>
</div>
@endsection
