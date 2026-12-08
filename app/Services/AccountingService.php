<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public function __construct(
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    /**
     * Post a double-entry financial voucher. Enforces SUM(debit) === SUM(credit).
     */
    public function postVoucher(array $payload): Voucher
    {
        $entries = $payload['entries'] ?? [];
        if (count($entries) < 2) {
            throw ValidationException::withMessages([
                'entries' => 'A double-entry voucher requires at least two entries.',
            ]);
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($entries as $idx => $entry) {
            $debit = round((float) ($entry['debit_amount'] ?? 0), 2);
            $credit = round((float) ($entry['credit_amount'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw ValidationException::withMessages([
                    "entries.{$idx}" => 'Debit and credit amounts must be non-negative.',
                ]);
            }

            if (($debit > 0 && $credit > 0) || ($debit === 0.0 && $credit === 0.0)) {
                throw ValidationException::withMessages([
                    "entries.{$idx}" => 'Each entry must have either a positive debit or a positive credit.',
                ]);
            }

            $totalDebit = round($totalDebit + $debit, 2);
            $totalCredit = round($totalCredit + $credit, 2);
        }

        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.001) {
            throw ValidationException::withMessages([
                'entries' => "Voucher is unbalanced. Total Debit ({$totalDebit}) must equal Total Credit ({$totalCredit}).",
            ]);
        }

        return DB::transaction(function () use ($payload, $entries, $totalDebit, $totalCredit) {
            $companyId = (int) $payload['company_id'];
            $branchId = isset($payload['branch_id']) ? (int) $payload['branch_id'] : null;
            $type = $payload['voucher_type'] ?? 'journal';

            $prefixMap = [
                'journal' => 'JV',
                'payment' => 'PV',
                'receipt' => 'RV',
                'contra' => 'CV',
                'sales' => 'SV',
                'purchase' => 'PUV',
            ];

            $voucherNumber = $this->invoiceNumberService->generateNextNumber(
                $companyId,
                $branchId,
                "voucher_{$type}",
                null,
                $prefixMap[$type] ?? 'VCH'
            );

            $voucher = Voucher::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $payload['financial_year_id'] ?? null,
                'voucher_number' => $voucherNumber,
                'voucher_type' => $type,
                'voucher_date' => $payload['voucher_date'] ?? now()->toDateString(),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'narration' => $payload['narration'] ?? null,
                'reference_type' => $payload['reference_type'] ?? null,
                'reference_id' => $payload['reference_id'] ?? null,
                'status' => 'posted',
                'created_by' => $payload['created_by'] ?? null,
            ]);

            foreach ($entries as $entry) {
                VoucherEntry::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $entry['account_id'],
                    'debit_amount' => round((float) ($entry['debit_amount'] ?? 0), 2),
                    'credit_amount' => round((float) ($entry['credit_amount'] ?? 0), 2),
                    'narration' => $entry['narration'] ?? null,
                ]);
            }

            return $voucher->fresh('entries');
        });
    }

    public function getTrialBalance(int $companyId, ?int $branchId = null, ?string $asOfDate = null): array
    {
        $rows = VoucherEntry::query()
            ->join('vouchers', 'voucher_entries.voucher_id', '=', 'vouchers.id')
            ->join('chart_of_accounts', 'voucher_entries.account_id', '=', 'chart_of_accounts.id')
            ->join('account_groups', 'chart_of_accounts.account_group_id', '=', 'account_groups.id')
            ->where('vouchers.company_id', $companyId)
            ->where('vouchers.status', 'posted')
            ->when($branchId, fn ($q) => $q->where('vouchers.branch_id', $branchId))
            ->when($asOfDate, fn ($q) => $q->whereDate('vouchers.voucher_date', '<=', $asOfDate))
            ->select(
                'chart_of_accounts.id as account_id',
                'chart_of_accounts.code',
                'chart_of_accounts.name',
                'account_groups.nature',
                DB::raw('SUM(voucher_entries.debit_amount) as debit'),
                DB::raw('SUM(voucher_entries.credit_amount) as credit')
            )
            ->groupBy('chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name', 'account_groups.nature')
            ->get();

        $totalDebit = round((float) $rows->sum('debit'), 2);
        $totalCredit = round((float) $rows->sum('credit'), 2);

        return [
            'accounts' => $rows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced' => abs($totalDebit - $totalCredit) < 0.001,
        ];
    }

    public function getProfitAndLoss(int $companyId, string $fromDate, string $toDate, ?int $branchId = null): array
    {
        $rows = VoucherEntry::query()
            ->join('vouchers', 'voucher_entries.voucher_id', '=', 'vouchers.id')
            ->join('chart_of_accounts', 'voucher_entries.account_id', '=', 'chart_of_accounts.id')
            ->join('account_groups', 'chart_of_accounts.account_group_id', '=', 'account_groups.id')
            ->where('vouchers.company_id', $companyId)
            ->where('vouchers.status', 'posted')
            ->whereIn('account_groups.nature', ['income', 'expense'])
            ->whereBetween('vouchers.voucher_date', [$fromDate, $toDate])
            ->when($branchId, fn ($q) => $q->where('vouchers.branch_id', $branchId))
            ->select(
                'account_groups.nature',
                DB::raw('SUM(voucher_entries.credit_amount - voucher_entries.debit_amount) as net_credit')
            )
            ->groupBy('account_groups.nature')
            ->pluck('net_credit', 'nature');

        $totalIncome = round((float) ($rows['income'] ?? 0), 2);
        $totalExpense = round(abs((float) ($rows['expense'] ?? 0)), 2);

        return [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_profit' => round($totalIncome - $totalExpense, 2),
        ];
    }
}
