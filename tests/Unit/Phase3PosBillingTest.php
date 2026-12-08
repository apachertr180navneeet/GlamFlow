<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Store;
use App\Services\DayClosingService;
use App\Services\GstTaxService;
use App\Services\PosBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3PosBillingTest extends TestCase
{
    use RefreshDatabase;

    private function seedBillingContext(): array
    {
        $company = Company::create([
            'name' => 'GlamFlow Salon Pvt Ltd',
            'code' => 'GFS01',
            'gstin' => '27AABCG1234F1Z5',
            'is_active' => true,
        ]);

        $store = Store::create([
            'company_id' => $company->id,
            'store_name' => 'Mumbai Flagship',
            'status' => 1,
        ]);

        $branch = Branch::create([
            'company_id' => $company->id,
            'store_id' => $store->id,
            'name' => 'Juhu Branch',
            'status' => 1,
        ]);

        $customer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Neha Kapoor',
            'mobile' => '9820012345',
        ]);

        return compact('company', 'store', 'branch', 'customer');
    }

    public function test_gst_tax_service_intra_vs_inter_state_and_inclusive(): void
    {
        $gst = app(GstTaxService::class);

        $intra = $gst->calculateLine(1000, 1, 0, 18, false, false);
        $this->assertSame(1000.0, $intra['taxable_amount']);
        $this->assertSame(90.0, $intra['cgst_amount']);
        $this->assertSame(90.0, $intra['sgst_amount']);
        $this->assertSame(0.0, $intra['igst_amount']);
        $this->assertSame(1180.0, $intra['line_total']);

        $inter = $gst->calculateLine(1000, 1, 0, 18, true, false);
        $this->assertSame(0.0, $inter['cgst_amount']);
        $this->assertSame(0.0, $inter['sgst_amount']);
        $this->assertSame(180.0, $inter['igst_amount']);

        $inclusive = $gst->calculateLine(1180, 1, 0, 18, false, true);
        $this->assertSame(1000.0, $inclusive['taxable_amount']);
        $this->assertSame(180.0, $inclusive['total_tax']);
        $this->assertSame(1180.0, $inclusive['line_total']);
    }

    public function test_pos_invoice_split_payments_coupon_and_sales_return_with_credit_note(): void
    {
        $ctx = $this->seedBillingContext();

        Coupon::create([
            'company_id' => $ctx['company']->id,
            'code' => 'GLAM100',
            'name' => 'Flat 100 Off',
            'discount_type' => 'fixed',
            'discount_value' => 100,
            'min_order_amount' => 500,
            'is_active' => true,
        ]);

        $pos = app(PosBillingService::class);
        $invoice = $pos->createAndFinalizeInvoice([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'coupon_code' => 'GLAM100',
            'is_interstate' => false,
            'tax_inclusive' => false,
            'items' => [
                [
                    'item_type' => 'service',
                    'item_name' => 'Hair Spa',
                    'hsn_sac_code' => '999722',
                    'quantity' => 1,
                    'unit_price' => 1000,
                    'tax_rate' => 18,
                ],
                [
                    'item_type' => 'product',
                    'item_name' => 'Argan Serum',
                    'hsn_sac_code' => '330590',
                    'quantity' => 2,
                    'unit_price' => 500,
                    'tax_rate' => 18,
                ],
            ],
            'payments' => [
                ['payment_mode' => 'cash', 'amount' => 1000],
                ['payment_mode' => 'upi', 'amount' => 1260, 'reference_no' => 'UPI-998877'],
            ],
        ]);

        // Gross: 2000 + 18% GST (360) = 2360 - 100 coupon = 2260
        $this->assertSame('finalized', $invoice->status);
        $this->assertSame(2260.0, (float) $invoice->grand_total);
        $this->assertSame(2260.0, (float) $invoice->paid_amount);
        $this->assertSame(0.0, (float) $invoice->due_amount);
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertCount(2, $invoice->payments);

        // Return 1 unit of Argan Serum (500 + 90 GST = 590) via Credit Note
        $productItem = $invoice->items->firstWhere('item_type', 'product');
        $return = $pos->processSalesReturn($invoice, [
            ['invoice_item_id' => $productItem->id, 'quantity' => 1],
        ], 'credit_note', 'Customer allergic to serum');

        $this->assertSame(590.0, (float) $return->total_amount);
        $this->assertNotNull($return->creditNote);
        $this->assertSame(590.0, (float) $return->creditNote->amount);
        $this->assertSame('partially_returned', $invoice->fresh()->status);

        // Day closing reconciliation
        $closing = app(DayClosingService::class)->closeDay(
            $ctx['company']->id,
            $ctx['branch']->id,
            now()->toDateString(),
            500.0,
            1500.0
        );

        $this->assertSame(1000.0, (float) $closing->cash_sales);
        $this->assertSame(1260.0, (float) $closing->upi_sales);
        $this->assertSame(1500.0, (float) $closing->expected_cash);
        $this->assertSame(0.0, (float) $closing->variance_amount);
    }
}
