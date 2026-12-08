<?php

namespace Tests\Unit;

use App\Models\AccountGroup;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\Store;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase7AccountingFinanceTest extends TestCase
{
    use RefreshDatabase;

    private function seedAccounts(): array
    {
        $company = Company::create(['name' => 'GlamFlow Finance', 'code' => 'GFFIN', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Finance Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'HQ', 'status' => 1]);

        $assetGroup = AccountGroup::create(['company_id' => $company->id, 'name' => 'Current Assets', 'nature' => 'asset']);
        $incomeGroup = AccountGroup::create(['company_id' => $company->id, 'name' => 'Direct Income', 'nature' => 'income']);
        $expenseGroup = AccountGroup::create(['company_id' => $company->id, 'name' => 'Indirect Expenses', 'nature' => 'expense']);

        $cashAcct = ChartOfAccount::create([
            'company_id' => $company->id,
            'account_group_id' => $assetGroup->id,
            'code' => '1001',
            'name' => 'Cash in Hand',
            'account_type' => 'cash',
        ]);

        $salesAcct = ChartOfAccount::create([
            'company_id' => $company->id,
            'account_group_id' => $incomeGroup->id,
            'code' => '4001',
            'name' => 'Salon Service Revenue',
            'account_type' => 'revenue',
        ]);

        $rentAcct = ChartOfAccount::create([
            'company_id' => $company->id,
            'account_group_id' => $expenseGroup->id,
            'code' => '5001',
            'name' => 'Branch Rent',
            'account_type' => 'expense',
        ]);

        return compact('company', 'branch', 'cashAcct', 'salesAcct', 'rentAcct');
    }

    public function test_unbalanced_voucher_is_rejected(): void
    {
        $ctx = $this->seedAccounts();
        $acctService = app(AccountingService::class);

        $this->expectException(ValidationException::class);
        $acctService->postVoucher([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'voucher_type' => 'journal',
            'entries' => [
                ['account_id' => $ctx['cashAcct']->id, 'debit_amount' => 1000, 'credit_amount' => 0],
                ['account_id' => $ctx['salesAcct']->id, 'debit_amount' => 0, 'credit_amount' => 900],
            ],
        ]);
    }

    public function test_double_entry_trial_balance_and_profit_and_loss(): void
    {
        $ctx = $this->seedAccounts();
        $acctService = app(AccountingService::class);

        // Sales receipt: Dr Cash 5000, Cr Sales 5000
        $acctService->postVoucher([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'voucher_type' => 'receipt',
            'voucher_date' => now()->toDateString(),
            'entries' => [
                ['account_id' => $ctx['cashAcct']->id, 'debit_amount' => 5000, 'credit_amount' => 0],
                ['account_id' => $ctx['salesAcct']->id, 'debit_amount' => 0, 'credit_amount' => 5000],
            ],
        ]);

        // Rent payment: Dr Rent 1500, Cr Cash 1500
        $acctService->postVoucher([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'voucher_type' => 'payment',
            'voucher_date' => now()->toDateString(),
            'entries' => [
                ['account_id' => $ctx['rentAcct']->id, 'debit_amount' => 1500, 'credit_amount' => 0],
                ['account_id' => $ctx['cashAcct']->id, 'debit_amount' => 0, 'credit_amount' => 1500],
            ],
        ]);

        $tb = $acctService->getTrialBalance($ctx['company']->id, $ctx['branch']->id);
        $this->assertTrue($tb['is_balanced']);
        $this->assertSame(6500.0, $tb['total_debit']);
        $this->assertSame(6500.0, $tb['total_credit']);

        $pnl = $acctService->getProfitAndLoss(
            $ctx['company']->id,
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
            $ctx['branch']->id
        );
        $this->assertSame(5000.0, $pnl['total_income']);
        $this->assertSame(1500.0, $pnl['total_expense']);
        $this->assertSame(3500.0, $pnl['net_profit']);
    }
}
