<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Store;
use App\Services\EnterpriseReportService;
use App\Services\InventoryFifoService;
use App\Services\PosBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase10ReportsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_summary_gstr3b_fifo_valuation_and_clv_reports(): void
    {
        $company = Company::create(['name' => 'GlamFlow Analytics', 'code' => 'GFANA', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Analytics Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'HQ', 'status' => 1]);
        $customer = Customer::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Ritu Sharma', 'mobile' => '9811155566']);
        $product = Product::create(['company_id' => $company->id, 'name' => 'Hair Mask', 'sku' => 'HM-01', 'selling_price' => 800]);

        app(InventoryFifoService::class)->stockIn([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_cost' => 250,
        ]);

        app(PosBillingService::class)->createAndFinalizeInvoice([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'items' => [
                ['item_type' => 'service', 'item_name' => 'Haircut', 'quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 18],
            ],
            'payments' => [
                ['payment_mode' => 'upi', 'amount' => 1180],
            ],
        ]);

        $reports = app(EnterpriseReportService::class);
        $from = now()->startOfMonth()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        $sales = $reports->salesSummary($company->id, $from, $to, $branch->id);
        $this->assertSame(1, $sales['invoice_count']);
        $this->assertSame(1180.0, $sales['net_sales']);
        $this->assertSame(1180.0, (float) ($sales['payment_modes']['upi'] ?? 0));

        $gstr = $reports->gstr3bSummary($company->id, $from, $to, $branch->id);
        $this->assertSame(1000.0, $gstr['taxable_value']);
        $this->assertSame(90.0, $gstr['cgst']);
        $this->assertSame(90.0, $gstr['sgst']);

        $valuation = $reports->fifoStockValuation($company->id, $branch->id);
        $this->assertSame(2500.0, $valuation['total_valuation']);

        $clv = $reports->customerLifetimeValue($company->id, $branch->id);
        $this->assertCount(1, $clv);
        $this->assertSame(1180.0, (float) $clv->first()->lifetime_value);
    }
}
