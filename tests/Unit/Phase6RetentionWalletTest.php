<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\FamilyMembership;
use App\Models\GiftCard;
use App\Models\LoyaltyConfig;
use App\Models\MembershipPlan;
use App\Models\Store;
use App\Services\MembershipService;
use App\Services\PackageRedemptionService;
use App\Services\WalletLoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase6RetentionWalletTest extends TestCase
{
    use RefreshDatabase;

    private function seedRetentionContext(): array
    {
        $company = Company::create(['name' => 'GlamFlow Club', 'code' => 'GFCLB', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Club Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'Club Branch', 'status' => 1]);

        $primaryCustomer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Rohan Kapoor',
            'mobile' => '9810010001',
        ]);

        $familyCustomer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Ananya Kapoor',
            'mobile' => '9810010002',
        ]);

        $strangerCustomer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Stranger',
            'mobile' => '9810010003',
        ]);

        return compact('company', 'store', 'branch', 'primaryCustomer', 'familyCustomer', 'strangerCustomer');
    }

    public function test_membership_validation_and_family_discount(): void
    {
        $ctx = $this->seedRetentionContext();
        $plan = MembershipPlan::create([
            'company_id' => $ctx['company']->id,
            'name' => 'Gold Family Plan',
            'duration_days' => 365,
            'price' => 5000,
            'discount_percentage' => 15,
            'is_family_plan' => true,
            'max_family_members' => 3,
        ]);

        $memService = app(MembershipService::class);
        $membership = $memService->activate($ctx['company']->id, $ctx['branch']->id, $ctx['primaryCustomer']->id, $plan, 5000);

        FamilyMembership::create([
            'membership_id' => $membership->id,
            'customer_id' => $ctx['familyCustomer']->id,
            'relation' => 'Spouse',
        ]);

        // Family member can use benefit
        $discount = $memService->applyDiscount($membership, $ctx['familyCustomer']->id, 2000);
        $this->assertSame(300.0, $discount);

        // Stranger must be rejected
        $this->expectException(ValidationException::class);
        $memService->applyDiscount($membership, $ctx['strangerCustomer']->id, 2000);
    }

    public function test_package_redemption_cannot_exceed_available_sessions(): void
    {
        $ctx = $this->seedRetentionContext();
        $pkg = CustomerPackage::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['primaryCustomer']->id,
            'package_code' => 'PKG-SPA-01',
            'package_name' => '5 Spa Sessions',
            'package_type' => 'spa',
            'total_sessions' => 5,
            'used_sessions' => 0,
            'start_date' => now()->toDateString(),
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'status' => 'active',
        ]);

        $pkgService = app(PackageRedemptionService::class);
        $pkgService->redeem($pkg, 3);
        $this->assertSame(3, $pkg->fresh()->used_sessions);

        // Exceeding remaining 2 sessions must fail
        try {
            $pkgService->redeem($pkg, 3);
            $this->fail('Expected ValidationException when exceeding package sessions.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('sessions_used', $e->errors());
        }

        // Redeeming exact remaining 2 sessions marks package exhausted
        $pkgService->redeem($pkg, 2);
        $this->assertSame('exhausted', $pkg->fresh()->status);
    }

    public function test_wallet_never_negative_loyalty_points_and_gift_card(): void
    {
        $ctx = $this->seedRetentionContext();
        $wl = app(WalletLoyaltyService::class);

        $wl->creditWallet($ctx['company']->id, $ctx['primaryCustomer']->id, 1000, 'Recharge');
        $debit = $wl->debitWallet($ctx['company']->id, $ctx['primaryCustomer']->id, 400, 'Invoice payment');
        $this->assertSame(600.0, (float) $debit->balance_after);

        // Attempting to debit 700 when only 600 left must fail
        try {
            $wl->debitWallet($ctx['company']->id, $ctx['primaryCustomer']->id, 700);
            $this->fail('Expected ValidationException for negative wallet balance.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        LoyaltyConfig::create([
            'company_id' => $ctx['company']->id,
            'points_per_100' => 2,
            'currency_per_point' => 1,
            'min_redeem_points' => 10,
            'expiry_days' => 365,
        ]);

        $earned = $wl->earnPoints($ctx['company']->id, $ctx['primaryCustomer']->id, 1500);
        $this->assertSame(30, $earned);
        $this->assertSame(30, $ctx['primaryCustomer']->fresh()->loyalty_points);

        $card = GiftCard::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['primaryCustomer']->id,
            'card_number' => 'GC-1001',
            'initial_balance' => 1500,
            'current_balance' => 1500,
            'status' => 'active',
        ]);

        $tx = $wl->redeemGiftCard($card, 1500);
        $this->assertSame(0.0, (float) $tx->balance_after);
        $this->assertSame('redeemed', $card->fresh()->status);
    }
}
