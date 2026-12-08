<?php

namespace Tests\Unit;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceConsumable;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Services\InventoryFifoService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase4InventoryPurchaseTest extends TestCase
{
    use RefreshDatabase;

    private function seedInventoryContext(): array
    {
        $company = Company::create(['name' => 'GlamFlow Inv', 'code' => 'GFINV', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Central Store', 'status' => 1]);
        $branchA = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'Branch A', 'status' => 1]);
        $branchB = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'Branch B', 'status' => 1]);

        $product = Product::create([
            'company_id' => $company->id,
            'name' => 'Keratin Cream 500ml',
            'sku' => 'KER-500',
            'product_type' => 'both',
            'cost_price' => 400,
            'selling_price' => 900,
        ]);

        $supplier = Supplier::create([
            'company_id' => $company->id,
            'name' => 'Loreal Pro Distributors',
            'phone' => '9811122233',
        ]);

        $customer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branchA->id,
            'name' => 'Priya Singh',
            'mobile' => '9811100000',
        ]);

        $cat = ServiceCategory::create(['name' => 'Hair', 'status' => true]);
        $service = Service::create([
            'company_id' => $company->id,
            'category_id' => $cat->id,
            'service_name' => 'Keratin Smooth',
            'duration' => 90,
            'price' => 4500,
            'status' => true,
        ]);

        ServiceConsumable::create([
            'company_id' => $company->id,
            'service_id' => $service->id,
            'product_id' => $product->id,
            'default_qty' => 2,
        ]);

        return compact('company', 'store', 'branchA', 'branchB', 'product', 'supplier', 'customer', 'service');
    }

    public function test_fifo_consumption_and_negative_stock_prevention(): void
    {
        $ctx = $this->seedInventoryContext();
        $inv = app(InventoryFifoService::class);

        // Batch 1: 5 units @ 100
        $inv->stockIn([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'product_id' => $ctx['product']->id,
            'quantity' => 5,
            'unit_cost' => 100,
            'batch_number' => 'B1',
            'received_at' => now()->subDays(2),
        ]);

        // Batch 2: 5 units @ 150
        $inv->stockIn([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'product_id' => $ctx['product']->id,
            'quantity' => 5,
            'unit_cost' => 150,
            'batch_number' => 'B2',
            'received_at' => now()->subDay(),
        ]);

        // Consume 7 units -> 5*100 + 2*150 = 800
        $result = $inv->consumeFifo([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'product_id' => $ctx['product']->id,
            'quantity' => 7,
        ]);

        $this->assertSame(800.0, $result['total_cost']);

        $remaining = BranchStock::where('branch_id', $ctx['branchA']->id)
            ->where('product_id', $ctx['product']->id)
            ->value('quantity_on_hand');
        $this->assertSame(3.0, (float) $remaining);

        // Attempting to consume 5 more (when only 3 left) must throw ValidationException
        $this->expectException(ValidationException::class);
        $inv->consumeFifo([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'product_id' => $ctx['product']->id,
            'quantity' => 5,
        ]);
    }

    public function test_purchase_grn_interbranch_transfer_and_appointment_consumable_rules(): void
    {
        $ctx = $this->seedInventoryContext();
        $purchase = app(PurchaseService::class);
        $inv = app(InventoryFifoService::class);

        // 1. Purchase GRN adds 10 units @ 200 to Branch A and credits SupplierLedger (2000)
        $purchase->receiveGoods([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'supplier_id' => $ctx['supplier']->id,
            'items' => [
                ['product_id' => $ctx['product']->id, 'quantity' => 10, 'unit_cost' => 200],
            ],
        ]);

        $ledgerCredit = SupplierLedger::where('supplier_id', $ctx['supplier']->id)->sum('credit_amount');
        $this->assertSame(2000.0, (float) $ledgerCredit);

        // 2. Inter-branch transfer: 4 units from Branch A -> Branch B
        $transfer = $inv->dispatchTransfer($ctx['company']->id, $ctx['branchA']->id, $ctx['branchB']->id, [
            ['product_id' => $ctx['product']->id, 'quantity' => 4],
        ]);
        $inv->receiveTransfer($transfer);

        $stockA = (float) BranchStock::where('branch_id', $ctx['branchA']->id)->value('quantity_on_hand');
        $stockB = (float) BranchStock::where('branch_id', $ctx['branchB']->id)->value('quantity_on_hand');
        $this->assertSame(6.0, $stockA);
        $this->assertSame(4.0, $stockB);

        // 3. Cancelled appointment must NOT consume stock
        $cancelledAppt = Appointment::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'customer_id' => $ctx['customer']->id,
            'service_id' => $ctx['service']->id,
            'appointment_date' => now(),
            'status' => 'cancelled',
        ]);
        $this->assertSame([], $inv->consumeForAppointment($cancelledAppt));

        // 4. Completed appointment auto-consumes 2 units from Branch A
        $completedAppt = Appointment::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branchA']->id,
            'customer_id' => $ctx['customer']->id,
            'service_id' => $ctx['service']->id,
            'appointment_date' => now(),
            'status' => 'completed',
        ]);
        $inv->consumeForAppointment($completedAppt);

        $stockAAfter = (float) BranchStock::where('branch_id', $ctx['branchA']->id)->value('quantity_on_hand');
        $this->assertSame(4.0, $stockAAfter);
    }
}
