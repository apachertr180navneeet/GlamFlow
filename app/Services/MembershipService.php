<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\MembershipUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipService
{
    public function __construct(
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    public function activate(int $companyId, int $branchId, int $customerId, MembershipPlan $plan, float $amountPaid): Membership
    {
        $number = $this->invoiceNumberService->generateNextNumber($companyId, $branchId, 'membership', null, 'MEM');
        $start = now()->toDateString();
        $end = now()->addDays($plan->duration_days)->toDateString();

        return Membership::create([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'customer_id' => $customerId,
            'membership_plan_id' => $plan->id,
            'membership_number' => $number,
            'start_date' => $start,
            'end_date' => $end,
            'discount_percentage' => $plan->discount_percentage,
            'amount_paid' => $amountPaid,
            'status' => 'active',
        ]);
    }

    /**
     * Validate membership status, expiry, and customer/family eligibility before applying benefits.
     */
    public function validateEligibility(Membership $membership, int $customerId): void
    {
        if ($membership->status !== 'active') {
            throw ValidationException::withMessages(['membership_id' => 'Membership is not active.']);
        }

        if ($membership->end_date->toDateString() < now()->toDateString()) {
            throw ValidationException::withMessages(['membership_id' => 'Membership has expired.']);
        }

        $isOwner = (int) $membership->customer_id === $customerId;
        $isFamily = $membership->familyMembers()->where('customer_id', $customerId)->exists();

        if (!$isOwner && !$isFamily) {
            throw ValidationException::withMessages(['membership_id' => 'Customer is not covered under this membership.']);
        }
    }

    public function applyDiscount(Membership $membership, int $customerId, float $orderAmount, ?int $invoiceId = null): float
    {
        return DB::transaction(function () use ($membership, $customerId, $orderAmount, $invoiceId) {
            $locked = Membership::whereKey($membership->id)->lockForUpdate()->firstOrFail();
            $this->validateEligibility($locked, $customerId);

            $discount = round($orderAmount * ((float) $locked->discount_percentage / 100), 2);

            MembershipUsage::create([
                'membership_id' => $locked->id,
                'customer_id' => $customerId,
                'invoice_id' => $invoiceId,
                'discount_applied' => $discount,
                'used_at' => now(),
            ]);

            return $discount;
        });
    }
}
