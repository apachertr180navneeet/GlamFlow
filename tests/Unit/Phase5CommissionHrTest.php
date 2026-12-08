<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\CommissionSlab;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StaffCommission;
use App\Models\StaffTarget;
use App\Models\Store;
use App\Services\CommissionService;
use App\Services\PosBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5CommissionHrTest extends TestCase
{
    use RefreshDatabase;

    private function seedHrContext(): array
    {
        $company = Company::create(['name' => 'GlamFlow HR', 'code' => 'GFHR', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Main Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'Main Branch', 'status' => 1]);

        $dept = Department::create(['company_id' => $company->id, 'name' => 'Hair & Styling']);
        $desig = Designation::create(['company_id' => $company->id, 'department_id' => $dept->id, 'name' => 'Senior Stylist']);
        $shift = Shift::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Morning', 'start_time' => '09:00', 'end_time' => '18:00']);

        $stylist = Staff::create([
            'company_id' => $company->id,
            'store_id' => $store->id,
            'branch_id' => $branch->id,
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'shift_id' => $shift->id,
            'first_name' => 'Karan',
            'last_name' => 'Johar',
            'status' => true,
        ]);

        $assistant = Staff::create([
            'company_id' => $company->id,
            'store_id' => $store->id,
            'branch_id' => $branch->id,
            'first_name' => 'Meera',
            'last_name' => 'Nair',
            'status' => true,
        ]);

        $customer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Sonia Verma',
            'mobile' => '9800011122',
        ]);

        $cat = ServiceCategory::create(['name' => 'Hair', 'status' => true]);
        $service = Service::create([
            'company_id' => $company->id,
            'category_id' => $cat->id,
            'service_name' => 'Global Hair Color',
            'duration' => 120,
            'price' => 4000,
            'status' => true,
        ]);

        $product = Product::create([
            'company_id' => $company->id,
            'name' => 'Color Protect Shampoo',
            'sku' => 'CPS-01',
            'selling_price' => 1000,
        ]);

        return compact('company', 'store', 'branch', 'stylist', 'assistant', 'customer', 'service', 'product');
    }

    public function test_commission_calculation_rules_retail_100_percent_split_and_non_duplication(): void
    {
        $ctx = $this->seedHrContext();

        // Service rule: Slab-based with 20% assistant share
        $serviceRule = CommissionRule::create([
            'company_id' => $ctx['company']->id,
            'name' => 'Hair Color Slab',
            'rule_scope' => 'service',
            'service_id' => $ctx['service']->id,
            'calculation_type' => 'slab',
            'value' => 10,
            'assistant_share_percentage' => 20,
            'apply_on_discounted_amount' => true,
        ]);

        CommissionSlab::create([
            'commission_rule_id' => $serviceRule->id,
            'min_amount' => 2000,
            'max_amount' => 10000,
            'percentage' => 15,
        ]);

        // Product rule: 10% to single assigned staff (100% of commission to primary, even if assistant_staff_id is passed)
        CommissionRule::create([
            'company_id' => $ctx['company']->id,
            'name' => 'Retail Product 10%',
            'rule_scope' => 'product',
            'product_id' => $ctx['product']->id,
            'calculation_type' => 'percentage',
            'value' => 10,
            'assistant_share_percentage' => 50, // must be ignored for retail products
        ]);

        $invoice = app(PosBillingService::class)->createAndFinalizeInvoice([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'items' => [
                [
                    'item_type' => 'service',
                    'item_id' => $ctx['service']->id,
                    'item_name' => 'Global Hair Color',
                    'staff_id' => $ctx['stylist']->id,
                    'assistant_staff_id' => $ctx['assistant']->id,
                    'quantity' => 1,
                    'unit_price' => 4000,
                    'tax_rate' => 18,
                ],
                [
                    'item_type' => 'product',
                    'item_id' => $ctx['product']->id,
                    'item_name' => 'Color Protect Shampoo',
                    'staff_id' => $ctx['stylist']->id,
                    'assistant_staff_id' => $ctx['assistant']->id,
                    'quantity' => 1,
                    'unit_price' => 1000,
                    'tax_rate' => 18,
                ],
            ],
        ]);

        $commService = app(CommissionService::class);
        $commService->calculateForInvoice($invoice);
        // Re-run to verify idempotency (no duplicate rows)
        $commService->calculateForInvoice($invoice);

        $all = StaffCommission::where('invoice_id', $invoice->id)->get();
        $this->assertCount(3, $all); // 2 for service (primary+assistant) + 1 for product (100% primary)

        // Service total = 15% of 4000 = 600 -> Primary 80% = 480, Assistant 20% = 120
        $servicePrimary = $all->first(fn ($c) => $c->staff_id == $ctx['stylist']->id && (float) $c->base_amount === 4000.0);
        $serviceAssistant = $all->first(fn ($c) => $c->staff_id == $ctx['assistant']->id);
        $productPrimary = $all->first(fn ($c) => $c->staff_id == $ctx['stylist']->id && (float) $c->base_amount === 1000.0);

        $this->assertSame(480.0, (float) $servicePrimary->commission_amount);
        $this->assertSame(120.0, (float) $serviceAssistant->commission_amount);
        $this->assertSame(100.0, (float) $productPrimary->commission_amount);

        // Approve & settle stylist commissions
        $commService->approveCommissions([$servicePrimary->id, $productPrimary->id]);
        $settlement = $commService->settleCommissions(
            $ctx['company']->id,
            $ctx['branch']->id,
            $ctx['stylist']->id,
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString()
        );

        $this->assertSame(580.0, (float) $settlement->total_amount);
        $this->assertSame('settled', $servicePrimary->fresh()->status);

        // Staff target record
        $target = StaffTarget::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'staff_id' => $ctx['stylist']->id,
            'target_month' => now()->format('Y-m'),
            'service_target' => 50000,
            'product_target' => 10000,
            'incentive_percentage' => 5,
        ]);
        $this->assertNotNull($target->id);
    }
}
