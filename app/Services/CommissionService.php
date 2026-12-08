<?php

namespace App\Services;

use App\Models\CommissionRule;
use App\Models\CommissionSettlement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\StaffCommission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CommissionService
{
    public function __construct(
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    /**
     * Calculate and persist staff commissions for a finalized invoice idempotently.
     * Re-running on invoice updates will not create duplicate commission rows.
     */
    public function calculateForInvoice(Invoice $invoice): Collection
    {
        return DB::transaction(function () use ($invoice) {
            $invoice->loadMissing('items');
            $createdOrUpdated = collect();

            foreach ($invoice->items as $item) {
                if (!$item->staff_id) {
                    continue;
                }

                $rule = $this->resolveRule($invoice, $item);
                if (!$rule) {
                    continue;
                }

                $baseAmount = $rule->apply_on_discounted_amount
                    ? (float) $item->taxable_amount
                    : round((float) $item->unit_price * (float) $item->quantity, 2);

                $totalCommission = $this->computeAmount($rule, $baseAmount, (float) $item->quantity);

                // Retail product sales: 100% commission allocated to one assigned staff member
                if ($item->item_type === 'product' || !$item->assistant_staff_id || (float) $rule->assistant_share_percentage <= 0) {
                    $createdOrUpdated->push($this->upsertCommission(
                        $invoice,
                        $item,
                        (int) $item->staff_id,
                        $rule->id,
                        'primary',
                        $baseAmount,
                        $totalCommission
                    ));
                    continue;
                }

                $assistantShare = round($totalCommission * ((float) $rule->assistant_share_percentage / 100), 2);
                $primaryShare = round($totalCommission - $assistantShare, 2);

                $createdOrUpdated->push($this->upsertCommission(
                    $invoice,
                    $item,
                    (int) $item->staff_id,
                    $rule->id,
                    'primary',
                    $baseAmount,
                    $primaryShare
                ));

                $createdOrUpdated->push($this->upsertCommission(
                    $invoice,
                    $item,
                    (int) $item->assistant_staff_id,
                    $rule->id,
                    'assistant',
                    $baseAmount,
                    $assistantShare
                ));
            }

            return $createdOrUpdated;
        });
    }

    public function approveCommissions(array $commissionIds): int
    {
        return StaffCommission::whereIn('id', $commissionIds)
            ->where('status', 'pending')
            ->update(['status' => 'approved']);
    }

    public function settleCommissions(
        int $companyId,
        int $branchId,
        int $staffId,
        string $periodStart,
        string $periodEnd,
        ?int $settledBy = null
    ): CommissionSettlement {
        return DB::transaction(function () use ($companyId, $branchId, $staffId, $periodStart, $periodEnd, $settledBy) {
            $commissions = StaffCommission::where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->where('staff_id', $staffId)
                ->where('status', 'approved')
                ->whereBetween('created_at', [$periodStart . ' 00:00:00', $periodEnd . ' 23:59:59'])
                ->lockForUpdate()
                ->get();

            $total = round((float) $commissions->sum('commission_amount'), 2);
            $settlementNo = $this->invoiceNumberService->generateNextNumber(
                $companyId,
                $branchId,
                'commission_settlement',
                null,
                'COM'
            );

            $settlement = CommissionSettlement::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'staff_id' => $staffId,
                'settlement_number' => $settlementNo,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'total_amount' => $total,
                'status' => 'settled',
                'settled_at' => now(),
                'settled_by' => $settledBy,
            ]);

            if ($commissions->isNotEmpty()) {
                StaffCommission::whereIn('id', $commissions->pluck('id'))
                    ->update([
                        'status' => 'settled',
                        'settlement_id' => $settlement->id,
                    ]);
            }

            return $settlement;
        });
    }

    private function upsertCommission(
        Invoice $invoice,
        InvoiceItem $item,
        int $staffId,
        int $ruleId,
        string $roleType,
        float $baseAmount,
        float $commissionAmount
    ): StaffCommission {
        $existing = StaffCommission::where('invoice_item_id', $item->id)
            ->where('staff_id', $staffId)
            ->where('role_type', $roleType)
            ->lockForUpdate()
            ->first();

        if ($existing && $existing->status === 'settled') {
            return $existing; // Immutable once settled
        }

        return StaffCommission::updateOrCreate(
            [
                'invoice_item_id' => $item->id,
                'staff_id' => $staffId,
                'role_type' => $roleType,
            ],
            [
                'company_id' => $invoice->company_id,
                'branch_id' => $invoice->branch_id,
                'invoice_id' => $invoice->id,
                'commission_rule_id' => $ruleId,
                'base_amount' => round($baseAmount, 2),
                'commission_amount' => round($commissionAmount, 2),
                'status' => $existing->status ?? 'pending',
            ]
        );
    }

    private function resolveRule(Invoice $invoice, InvoiceItem $item): ?CommissionRule
    {
        $rules = CommissionRule::with('slabs')
            ->where('company_id', $invoice->company_id)
            ->where('is_active', true)
            ->where(function ($q) use ($invoice) {
                $q->whereNull('branch_id')->orWhere('branch_id', $invoice->branch_id);
            })
            ->get();

        // Priority: item+staff -> item -> staff -> global
        if ($item->item_type === 'product' && $item->item_id) {
            return $rules->first(fn ($r) => $r->product_id == $item->item_id && $r->staff_id == $item->staff_id)
                ?? $rules->first(fn ($r) => $r->product_id == $item->item_id && $r->staff_id === null)
                ?? $rules->first(fn ($r) => $r->rule_scope === 'staff' && $r->staff_id == $item->staff_id)
                ?? $rules->first(fn ($r) => $r->rule_scope === 'global');
        }

        if ($item->item_type === 'service' && $item->item_id) {
            return $rules->first(fn ($r) => $r->service_id == $item->item_id && $r->staff_id == $item->staff_id)
                ?? $rules->first(fn ($r) => $r->service_id == $item->item_id && $r->staff_id === null)
                ?? $rules->first(fn ($r) => $r->rule_scope === 'staff' && $r->staff_id == $item->staff_id)
                ?? $rules->first(fn ($r) => $r->rule_scope === 'global');
        }

        return $rules->first(fn ($r) => $r->rule_scope === 'staff' && $r->staff_id == $item->staff_id)
            ?? $rules->first(fn ($r) => $r->rule_scope === 'global');
    }

    private function computeAmount(CommissionRule $rule, float $baseAmount, float $quantity): float
    {
        if ($rule->calculation_type === 'fixed') {
            return round((float) $rule->value * $quantity, 2);
        }

        if ($rule->calculation_type === 'slab') {
            $slab = $rule->slabs
                ->first(fn ($s) => $baseAmount >= (float) $s->min_amount && ($s->max_amount === null || $baseAmount <= (float) $s->max_amount));

            $pct = $slab ? (float) $slab->percentage : (float) $rule->value;
            return round($baseAmount * ($pct / 100), 2);
        }

        return round($baseAmount * ((float) $rule->value / 100), 2);
    }
}
