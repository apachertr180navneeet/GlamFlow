@extends('staff.layouts.app')

@section('title', 'Leave Requests')
@section('page_title', 'Leave Requests')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="sf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">Apply for Leave</h6>
            <form action="{{ route('staff.leaves.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small">Start Date</label>
                    <input type="date" name="start_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">End Date</label>
                    <input type="date" name="end_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Reason</label>
                    <textarea name="reason" class="form-control" rows="3" maxlength="255" placeholder="Briefly describe the reason" required></textarea>
                </div>
                <button type="submit" class="btn btn-gold w-100">Submit Leave Request</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sf-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">My Leave History</h6>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>From</th>
                            <th>To</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($leaves as $lv)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($lv->start_date)->format('d M Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($lv->end_date)->format('d M Y') }}</td>
                                <td>{{ $lv->reason }}</td>
                                <td>
                                    @php
                                        $badge = match($lv->status) {
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            default => 'warning'
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $badge }}-subtle text-{{ $badge }} text-uppercase">{{ $lv->status }}</span>
                                </td>
                                <td class="text-muted">{{ $lv->admin_remarks ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No leave requests yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $leaves->links() }}</div>
        </div>
    </div>
</div>
@endsection
