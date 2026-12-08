<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Compute real-time ERP dashboard metrics scoped by optional company_id and branch_id.
     */
    public function getSummary(?int $companyId = null, ?int $branchId = null): array
    {
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $apptBase = Appointment::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $todaySales = (float) (clone $apptBase)
            ->whereDate('appointment_date', $today)
            ->where('status', '!=', 'cancelled')
            ->sum('final_amount');

        $monthlyRevenue = (float) (clone $apptBase)
            ->whereBetween('appointment_date', [$monthStart, $monthEnd])
            ->where('status', '!=', 'cancelled')
            ->sum('final_amount');

        $statusCounts = (clone $apptBase)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $customerBase = Customer::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $totalCustomers = (clone $customerBase)->count();
        $newCustomersThisMonth = (clone $customerBase)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();
        $vipCustomers = (clone $customerBase)->where('is_vip', true)->count();

        $monthlyExpenses = (float) Expense::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');

        $staffPerformance = (clone $apptBase)
            ->whereBetween('appointment_date', [$monthStart, $monthEnd])
            ->where('status', 'completed')
            ->whereNotNull('staff_id')
            ->select('staff_id', DB::raw('COUNT(*) as appointments_count'), DB::raw('SUM(final_amount) as revenue'))
            ->groupBy('staff_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $servicePerformance = (clone $apptBase)
            ->whereBetween('appointment_date', [$monthStart, $monthEnd])
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('service_id')
            ->select('service_id', DB::raw('COUNT(*) as bookings_count'), DB::raw('SUM(final_amount) as revenue'))
            ->groupBy('service_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        return [
            'today_sales' => round($todaySales, 2),
            'monthly_revenue' => round($monthlyRevenue, 2),
            'monthly_expenses' => round($monthlyExpenses, 2),
            'monthly_profit_loss' => round($monthlyRevenue - $monthlyExpenses, 2),
            'appointments_overview' => $statusCounts,
            'customers' => [
                'total' => $totalCustomers,
                'new_this_month' => $newCustomersThisMonth,
                'vip' => $vipCustomers,
            ],
            'staff_performance' => $staffPerformance,
            'service_performance' => $servicePerformance,
        ];
    }
}
