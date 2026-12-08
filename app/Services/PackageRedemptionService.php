<?php

namespace App\Services;

use App\Models\CustomerPackage;
use App\Models\PackageRedemption;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackageRedemptionService
{
    /**
     * Redeem sessions or prepaid balance from a CustomerPackage without exceeding available limits.
     */
    public function redeem(
        CustomerPackage $package,
        int $sessionsToUse = 0,
        float $amountToUse = 0.0,
        ?int $appointmentId = null,
        ?int $invoiceId = null
    ): PackageRedemption {
        if ($sessionsToUse <= 0 && $amountToUse <= 0) {
            throw ValidationException::withMessages(['sessions_used' => 'Specify sessions or amount to redeem.']);
        }

        return DB::transaction(function () use ($package, $sessionsToUse, $amountToUse, $appointmentId, $invoiceId) {
            $locked = CustomerPackage::whereKey($package->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'active') {
                throw ValidationException::withMessages(['package_id' => 'Package is not active.']);
            }

            if ($locked->expiry_date && $locked->expiry_date->toDateString() < now()->toDateString()) {
                throw ValidationException::withMessages(['package_id' => 'Package has expired.']);
            }

            $availableSessions = max(0, (int) $locked->total_sessions - (int) $locked->used_sessions);
            if ($sessionsToUse > $availableSessions) {
                throw ValidationException::withMessages([
                    'sessions_used' => "Requested {$sessionsToUse} sessions exceeds available {$availableSessions} sessions.",
                ]);
            }

            if ($amountToUse > (float) $locked->remaining_balance) {
                throw ValidationException::withMessages([
                    'amount_used' => "Requested {$amountToUse} exceeds remaining balance {$locked->remaining_balance}.",
                ]);
            }

            $newUsedSessions = (int) $locked->used_sessions + $sessionsToUse;
            $newRemainingBalance = round((float) $locked->remaining_balance - $amountToUse, 2);

            $isExhausted = ($locked->total_sessions > 0 && $newUsedSessions >= $locked->total_sessions)
                || ($locked->total_balance > 0 && $newRemainingBalance <= 0 && $locked->total_sessions === 0);

            $locked->update([
                'used_sessions' => $newUsedSessions,
                'remaining_balance' => $newRemainingBalance,
                'status' => $isExhausted ? 'exhausted' : 'active',
            ]);

            return PackageRedemption::create([
                'customer_package_id' => $locked->id,
                'appointment_id' => $appointmentId,
                'invoice_id' => $invoiceId,
                'sessions_used' => $sessionsToUse,
                'amount_used' => $amountToUse,
                'redeemed_at' => now(),
            ]);
        });
    }
}
