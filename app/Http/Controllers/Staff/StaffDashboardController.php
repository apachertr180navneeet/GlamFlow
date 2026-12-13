<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\Feedback;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffDashboardController extends Controller
{
    private function currentStaff(Request $request): Staff
    {
        return $request->attributes->get('staff')
            ?? Staff::where('user_id', auth()->id())->firstOrFail();
    }

    public function index(Request $request)
    {
        $staff = $this->currentStaff($request);
        $staff->load(['branch', 'store']);
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();

        $todayAttendance = Attendance::where('staff_id', $staff->id)
            ->whereDate('date', $today)
            ->first();

        $todayAppointments = Appointment::with(['customer', 'service'])
            ->where('staff_id', $staff->id)
            ->whereDate('appointment_date', $today)
            ->orderBy('appointment_date')
            ->get();

        $upcomingAppointments = Appointment::with(['customer', 'service'])
            ->where('staff_id', $staff->id)
            ->whereDate('appointment_date', '>', $today)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('appointment_date')
            ->limit(8)
            ->get();

        $monthAttendances = Attendance::where('staff_id', $staff->id)
            ->whereDate('date', '>=', $monthStart)
            ->get();

        $presentCount = $monthAttendances->whereIn('status', ['present', 'late'])->count();
        $absentCount = $monthAttendances->where('status', 'absent')->count();
        $pendingLeaves = LeaveRequest::where('staff_id', $staff->id)->where('status', 'pending')->count();

        $monthCommission = DB::table('staff_commissions')
            ->where('staff_id', $staff->id)
            ->whereMonth('created_at', $today->month)
            ->whereYear('created_at', $today->year)
            ->sum('commission_amount');

        $target = DB::table('staff_targets')
            ->where('staff_id', $staff->id)
            ->where('target_month', $today->format('Y-m'))
            ->first();

        $avgRating = Feedback::where('staff_id', $staff->id)->avg('rating');
        $recentFeedbacks = Feedback::with(['customer', 'service'])
            ->where('staff_id', $staff->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('staff.dashboard', compact(
            'staff',
            'todayAttendance',
            'todayAppointments',
            'upcomingAppointments',
            'presentCount',
            'absentCount',
            'pendingLeaves',
            'monthCommission',
            'target',
            'avgRating',
            'recentFeedbacks'
        ));
    }

    public function checkIn(Request $request)
    {
        $staff = $this->currentStaff($request);
        $today = Carbon::today();
        $nowTime = Carbon::now()->format('H:i:s');

        $attendance = Attendance::firstOrNew([
            'staff_id' => $staff->id,
            'date' => $today->toDateString(),
        ]);

        if ($attendance->check_in) {
            return back()->with('info', 'You have already checked in today at ' . Carbon::parse($attendance->check_in)->format('h:i A') . '.');
        }

        $attendance->check_in = $nowTime;
        $attendance->status = $nowTime > '10:00:00' ? 'late' : 'present';
        $attendance->save();

        return back()->with('success', 'Checked in at ' . Carbon::parse($nowTime)->format('h:i A') . '.');
    }

    public function checkOut(Request $request)
    {
        $staff = $this->currentStaff($request);
        $today = Carbon::today();
        $nowTime = Carbon::now()->format('H:i:s');

        $attendance = Attendance::where('staff_id', $staff->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance || !$attendance->check_in) {
            return back()->with('error', 'Please check in first before checking out.');
        }

        if ($attendance->check_out) {
            return back()->with('info', 'You have already checked out today at ' . Carbon::parse($attendance->check_out)->format('h:i A') . '.');
        }

        $attendance->check_out = $nowTime;
        $attendance->save();

        return back()->with('success', 'Checked out at ' . Carbon::parse($nowTime)->format('h:i A') . '. Have a great day!');
    }

    public function appointments(Request $request)
    {
        $staff = $this->currentStaff($request);
        $status = $request->input('status');

        $query = Appointment::with(['customer', 'service', 'branch'])
            ->where('staff_id', $staff->id)
            ->orderByDesc('appointment_date');

        if ($status) {
            $query->where('status', $status);
        }

        $appointments = $query->paginate(15)->withQueryString();

        return view('staff.appointments', compact('staff', 'appointments', 'status'));
    }

    public function attendance(Request $request)
    {
        $staff = $this->currentStaff($request);
        $month = $request->input('month', Carbon::today()->format('Y-m'));
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $attendances = Attendance::where('staff_id', $staff->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->get();

        $summary = [
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'half_day' => $attendances->where('status', 'half_day')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'leave' => $attendances->where('status', 'leave')->count(),
        ];

        return view('staff.attendance', compact('staff', 'attendances', 'summary', 'month'));
    }

    public function leaves(Request $request)
    {
        $staff = $this->currentStaff($request);
        $leaves = LeaveRequest::where('staff_id', $staff->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('staff.leaves', compact('staff', 'leaves'));
    }

    public function storeLeave(Request $request)
    {
        $staff = $this->currentStaff($request);
        $data = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:255',
        ]);

        LeaveRequest::create([
            'staff_id' => $staff->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Leave request submitted for approval.');
    }

    public function commissions(Request $request)
    {
        $staff = $this->currentStaff($request);

        $commissions = DB::table('staff_commissions')
            ->leftJoin('invoices', 'invoices.id', '=', 'staff_commissions.invoice_id')
            ->leftJoin('invoice_items', 'invoice_items.id', '=', 'staff_commissions.invoice_item_id')
            ->where('staff_commissions.staff_id', $staff->id)
            ->select(
                'staff_commissions.*',
                'invoices.invoice_number',
                'invoices.invoice_date',
                'invoice_items.item_name'
            )
            ->orderByDesc('staff_commissions.created_at')
            ->paginate(15);

        $totals = DB::table('staff_commissions')
            ->where('staff_id', $staff->id)
            ->selectRaw("SUM(commission_amount) as total, SUM(CASE WHEN status = 'settled' THEN commission_amount ELSE 0 END) as settled, SUM(CASE WHEN status = 'pending' THEN commission_amount ELSE 0 END) as pending")
            ->first();

        return view('staff.commissions', compact('staff', 'commissions', 'totals'));
    }

    public function payrolls(Request $request)
    {
        $staff = $this->currentStaff($request);
        $payrolls = Payroll::where('staff_id', $staff->id)
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->paginate(15);

        return view('staff.payrolls', compact('staff', 'payrolls'));
    }

    public function profile(Request $request)
    {
        $staff = $this->currentStaff($request);
        $staff->load(['branch', 'store', 'user']);

        return view('staff.profile', compact('staff'));
    }

    public function updateProfile(Request $request)
    {
        $staff = $this->currentStaff($request);
        $user = auth()->user();

        $data = $request->validate([
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $staff->update($data);
        $user->update(['phone' => $data['phone'], 'address' => $data['address'] ?? $user->address]);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = auth()->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password changed successfully.');
    }
}
