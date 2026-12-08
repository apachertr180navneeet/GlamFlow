<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\BranchConfig;
use App\Models\Company;
use App\Models\Store;
use App\Models\User;
use App\Services\BranchAccessService;
use App\Services\CompanyScopeService;
use App\Services\InvoiceNumberService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompany(string $code): Company
    {
        return Company::create([
            'name' => "GlamFlow {$code}",
            'code' => $code,
            'business_type' => 'salon_spa',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'is_active' => true,
        ]);
    }

    private function makeUser(array $overrides = []): User
    {
        static $counter = 1;
        $idx = $counter++;

        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => "User{$idx}",
            'full_name' => "Test User{$idx}",
            'slug' => "test-user-{$idx}",
            'email' => "user{$idx}@glamflow.test",
            'phone' => '99999000' . str_pad((string) $idx, 2, '0', STR_PAD_LEFT),
            'password' => Hash::make('password'),
            'status' => 'active',
            'role' => 'user',
        ], $overrides));
    }

    public function test_company_isolation_prevents_cross_company_access(): void
    {
        $companyA = $this->makeCompany('COMPA');
        $companyB = $this->makeCompany('COMPB');

        $userA = $this->makeUser(['company_id' => $companyA->id, 'role' => 'admin']);
        $centralAdmin = $this->makeUser(['company_id' => null, 'role' => 'admin']);

        $scopeService = app(CompanyScopeService::class);

        $this->assertTrue($scopeService->canAccessCompany($userA, $companyA->id));
        $this->assertFalse($scopeService->canAccessCompany($userA, $companyB->id));
        $this->assertTrue($scopeService->canAccessCompany($centralAdmin, $companyB->id));

        $this->expectException(AuthorizationException::class);
        $scopeService->assertCompanyAccess($userA, $companyB->id);
    }

    public function test_branch_access_isolates_branches_per_user_and_company(): void
    {
        $companyA = $this->makeCompany('COMPA');
        $companyB = $this->makeCompany('COMPB');

        $storeA = Store::create(['company_id' => $companyA->id, 'store_name' => 'Store A', 'status' => 1]);
        $storeB = Store::create(['company_id' => $companyB->id, 'store_name' => 'Store B', 'status' => 1]);

        $branchA1 = Branch::create(['company_id' => $companyA->id, 'store_id' => $storeA->id, 'name' => 'Branch A1', 'status' => 1]);
        $branchA2 = Branch::create(['company_id' => $companyA->id, 'store_id' => $storeA->id, 'name' => 'Branch A2', 'status' => 1]);
        $branchB1 = Branch::create(['company_id' => $companyB->id, 'store_id' => $storeB->id, 'name' => 'Branch B1', 'status' => 1]);

        BranchConfig::create([
            'company_id' => $companyA->id,
            'branch_id' => $branchA1->id,
            'branch_code' => 'BR-A1',
            'default_tax_rate' => 18.00,
        ]);

        $managerA1 = $this->makeUser([
            'company_id' => $companyA->id,
            'branch_id' => $branchA1->id,
            'role' => 'user',
        ]);

        $branchService = app(BranchAccessService::class);

        $this->assertTrue($branchService->canAccessBranch($managerA1, $branchA1->id));
        $this->assertFalse($branchService->canAccessBranch($managerA1, $branchA2->id));
        $this->assertFalse($branchService->canAccessBranch($managerA1, $branchB1->id));

        $this->assertSame('BR-A1', $branchA1->fresh()->config->branch_code);
    }

    public function test_invoice_number_series_generates_unique_sequential_numbers(): void
    {
        $company = $this->makeCompany('INVCO');
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Main Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'HQ Branch', 'status' => 1]);

        $invoiceService = app(InvoiceNumberService::class);

        $first = $invoiceService->generateNextNumber($company->id, $branch->id, 'invoice', '2026-27', 'INV');
        $second = $invoiceService->generateNextNumber($company->id, $branch->id, 'invoice', '2026-27', 'INV');
        $credit = $invoiceService->generateNextNumber($company->id, $branch->id, 'credit_note', '2026-27', 'CN');

        $this->assertSame("INV-B{$branch->id}-2026-27-00001", $first);
        $this->assertSame("INV-B{$branch->id}-2026-27-00002", $second);
        $this->assertSame("CN-B{$branch->id}-2026-27-00001", $credit);
    }
}
