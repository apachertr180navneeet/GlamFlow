<?php

namespace App\Services;

use App\Models\DayClosing;
use App\Models\Payment;
use App\Models\SalesReturn;
use Illuminate\Support\Facades\DB;

class DayClosingService
{
    /**
     * Reconcile branch cash & non-cash payments for a given date.
     */
    public function closeDay(
        int $companyId,
        int $branchId,
        string $closingDate,
        float $openingCash,
        float $actualCash,
        ?int $closedBy = null,
        ?string $notes = null
    ): DayClosing {
        return DB::transaction(function () use ($companyId, $branchId, $closingDate, $openingCash, $actualCash, $closedBy, $notes) {
            $payments = Payment::where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->whereDate('paid_at', $closingDate)
                ->where('status', 'completed')
                ->select('payment_mode', DB::raw('SUM(amount) as total'))
                ->groupBy('payment_mode')
                ->pluck('total', 'payment_mode');

            $cashSales = (float) ($payments['cash'] ?? 0);
            $upiSales = (float) ($payments['upi'] ?? 0);
            $cardSales = (float) ($payments['card'] ?? 0);
            $bankSales = (float) ($payments['bank_transfer'] ?? 0);

            $cashRefunds = (float) SalesReturn::where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->whereDate('return_date', $closingDate)
                ->where('refund_mode', 'cash')
                ->sum('total_amount');

            $expectedCash = round($openingCash + $cashSales - $cashRefunds, 2);
            $variance = round($actualCash - $expectedCash, 2);

            return DayClosing::updateOrCreate(
                [
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'closing_date' => $closingDate,
                ],
                [
                    'opening_cash' => round($openingCash, 2),
                    'cash_sales' => round($cashSales, 2),
                    'upi_sales' => round($upiSales, 2),
                    'card_sales' => round($cardSales, 2),
                    'bank_sales' => round($bankSales, 2),
                    'cash_refunds' => round($cashRefunds, 2),
                    'expected_cash' => $expectedCash,
                    'actual_cash' => round($actualCash, 2),
                    'variance_amount' => $variance,
                    'status' => 'closed',
                    'notes' => $notes,
                    'closed_by' => $closedBy,
                    'closed_at' => now(),
                ]
            );
        });
    }
}
