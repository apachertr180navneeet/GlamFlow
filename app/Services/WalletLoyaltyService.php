<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerWallet;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\LoyaltyConfig;
use App\Models\LoyaltyTransaction;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletLoyaltyService
{
    public function creditWallet(int $companyId, int $customerId, float $amount, ?string $notes = null): WalletTransaction
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Credit amount must be positive.']);
        }

        return DB::transaction(function () use ($companyId, $customerId, $amount, $notes) {
            $wallet = $this->lockOrCreateWallet($companyId, $customerId);
            $newBalance = round((float) $wallet->balance + $amount, 2);
            $wallet->update(['balance' => $newBalance]);

            return WalletTransaction::create([
                'customer_wallet_id' => $wallet->id,
                'transaction_type' => 'credit',
                'amount' => $amount,
                'balance_after' => $newBalance,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Debit customer wallet while guaranteeing balance never becomes negative.
     */
    public function debitWallet(int $companyId, int $customerId, float $amount, ?string $notes = null): WalletTransaction
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Debit amount must be positive.']);
        }

        return DB::transaction(function () use ($companyId, $customerId, $amount, $notes) {
            $wallet = $this->lockOrCreateWallet($companyId, $customerId);

            if ((float) $wallet->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => "Insufficient wallet balance. Available: {$wallet->balance}, Requested: {$amount}.",
                ]);
            }

            $newBalance = round((float) $wallet->balance - $amount, 2);
            $wallet->update(['balance' => $newBalance]);

            return WalletTransaction::create([
                'customer_wallet_id' => $wallet->id,
                'transaction_type' => 'debit',
                'amount' => $amount,
                'balance_after' => $newBalance,
                'notes' => $notes,
            ]);
        });
    }

    public function earnPoints(int $companyId, int $customerId, float $invoiceAmount): int
    {
        return DB::transaction(function () use ($companyId, $customerId, $invoiceAmount) {
            $config = LoyaltyConfig::where('company_id', $companyId)->where('is_active', true)->first();
            if (!$config) {
                return 0;
            }

            $points = (int) floor(($invoiceAmount / 100) * (float) $config->points_per_100);
            if ($points <= 0) {
                return 0;
            }

            $customer = Customer::whereKey($customerId)->lockForUpdate()->firstOrFail();
            $newBalance = (int) $customer->loyalty_points + $points;
            $customer->update(['loyalty_points' => $newBalance]);

            LoyaltyTransaction::create([
                'company_id' => $companyId,
                'customer_id' => $customerId,
                'transaction_type' => 'earn',
                'points' => $points,
                'balance_after' => $newBalance,
                'expires_at' => now()->addDays($config->expiry_days)->toDateString(),
            ]);

            return $points;
        });
    }

    public function redeemGiftCard(GiftCard $card, float $amount, ?int $invoiceId = null): GiftCardTransaction
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Redeem amount must be positive.']);
        }

        return DB::transaction(function () use ($card, $amount, $invoiceId) {
            $locked = GiftCard::whereKey($card->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'active') {
                throw ValidationException::withMessages(['gift_card' => 'Gift card is not active.']);
            }
            if ($locked->expiry_date && $locked->expiry_date->toDateString() < now()->toDateString()) {
                throw ValidationException::withMessages(['gift_card' => 'Gift card has expired.']);
            }
            if ((float) $locked->current_balance < $amount) {
                throw ValidationException::withMessages(['gift_card' => 'Insufficient gift card balance.']);
            }

            $newBalance = round((float) $locked->current_balance - $amount, 2);
            $locked->update([
                'current_balance' => $newBalance,
                'status' => $newBalance <= 0 ? 'redeemed' : 'active',
            ]);

            return GiftCardTransaction::create([
                'gift_card_id' => $locked->id,
                'invoice_id' => $invoiceId,
                'transaction_type' => 'redeem',
                'amount' => $amount,
                'balance_after' => $newBalance,
            ]);
        });
    }

    private function lockOrCreateWallet(int $companyId, int $customerId): CustomerWallet
    {
        $wallet = CustomerWallet::where('company_id', $companyId)
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->first();

        if (!$wallet) {
            $wallet = CustomerWallet::create([
                'company_id' => $companyId,
                'customer_id' => $customerId,
                'balance' => 0,
            ]);
            $wallet = CustomerWallet::whereKey($wallet->id)->lockForUpdate()->first();
        }

        return $wallet;
    }
}
