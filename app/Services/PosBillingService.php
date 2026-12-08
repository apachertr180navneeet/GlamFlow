<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosBillingService
{
    public function __construct(
        private readonly GstTaxService $gstTaxService,
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    /**
     * Create and finalize a POS invoice with line-level GST, optional coupon, and split payments.
     */
    public function createAndFinalizeInvoice(array $payload): Invoice
    {
        if (empty($payload['items']) || !is_array($payload['items'])) {
            throw ValidationException::withMessages(['items' => 'At least one invoice item is required.']);
        }

        return DB::transaction(function () use ($payload) {
            $companyId = (int) $payload['company_id'];
            $branchId = (int) $payload['branch_id'];
            $isInterstate = (bool) ($payload['is_interstate'] ?? false);
            $taxInclusive = (bool) ($payload['tax_inclusive'] ?? false);

            $invoiceNumber = $this->invoiceNumberService->generateNextNumber(
                $companyId,
                $branchId,
                'invoice',
                null,
                'INV'
            );

            $subtotal = 0.0;
            $itemDiscountTotal = 0.0;
            $taxableTotal = 0.0;
            $cgstTotal = 0.0;
            $sgstTotal = 0.0;
            $igstTotal = 0.0;
            $grandTotal = 0.0;
            $preparedItems = [];

            foreach ($payload['items'] as $line) {
                $qty = (float) ($line['quantity'] ?? 1);
                $price = (float) ($line['unit_price'] ?? 0);
                $lineDiscount = (float) ($line['discount_amount'] ?? 0);
                $taxRate = (float) ($line['tax_rate'] ?? 0);

                $calc = $this->gstTaxService->calculateLine(
                    $price,
                    $qty,
                    $lineDiscount,
                    $taxRate,
                    $isInterstate,
                    $taxInclusive
                );

                $subtotal += $calc['gross_amount'];
                $itemDiscountTotal += $lineDiscount;
                $taxableTotal += $calc['taxable_amount'];
                $cgstTotal += $calc['cgst_amount'];
                $sgstTotal += $calc['sgst_amount'];
                $igstTotal += $calc['igst_amount'];
                $grandTotal += $calc['line_total'];

                $preparedItems[] = [
                    'item_type' => $line['item_type'] ?? 'service',
                    'item_id' => $line['item_id'] ?? null,
                    'item_name' => $line['item_name'],
                    'hsn_sac_code' => $line['hsn_sac_code'] ?? null,
                    'staff_id' => $line['staff_id'] ?? null,
                    'assistant_staff_id' => $line['assistant_staff_id'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount_amount' => $lineDiscount,
                    'taxable_amount' => $calc['taxable_amount'],
                    'tax_rate' => $taxRate,
                    'cgst_amount' => $calc['cgst_amount'],
                    'sgst_amount' => $calc['sgst_amount'],
                    'igst_amount' => $calc['igst_amount'],
                    'line_total' => $calc['line_total'],
                ];
            }

            $couponId = null;
            $couponDiscount = 0.0;
            if (!empty($payload['coupon_code'])) {
                [$couponId, $couponDiscount] = $this->applyCoupon($companyId, $payload['coupon_code'], $grandTotal);
                $grandTotal = max(0.0, round($grandTotal - $couponDiscount, 2));
            }

            $totalTax = round($cgstTotal + $sgstTotal + $igstTotal, 2);
            $roundedGrand = round($grandTotal);
            $roundOff = round($roundedGrand - $grandTotal, 2);

            $invoice = Invoice::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'customer_id' => $payload['customer_id'] ?? null,
                'appointment_id' => $payload['appointment_id'] ?? null,
                'coupon_id' => $couponId,
                'invoice_number' => $invoiceNumber,
                'billing_type' => $payload['billing_type'] ?? 'combined',
                'invoice_date' => $payload['invoice_date'] ?? now()->toDateString(),
                'is_interstate' => $isInterstate,
                'tax_inclusive' => $taxInclusive,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => round($itemDiscountTotal, 2),
                'coupon_discount' => round($couponDiscount, 2),
                'taxable_amount' => round($taxableTotal, 2),
                'cgst_amount' => round($cgstTotal, 2),
                'sgst_amount' => round($sgstTotal, 2),
                'igst_amount' => round($igstTotal, 2),
                'total_tax' => $totalTax,
                'round_off' => $roundOff,
                'grand_total' => $roundedGrand,
                'paid_amount' => 0,
                'due_amount' => $roundedGrand,
                'payment_status' => 'unpaid',
                'status' => 'finalized',
                'notes' => $payload['notes'] ?? null,
                'finalized_at' => now(),
                'created_by' => $payload['created_by'] ?? null,
            ]);

            foreach ($preparedItems as $itemData) {
                $invoice->items()->create($itemData);
            }

            $paidTotal = 0.0;
            foreach ($payload['payments'] ?? [] as $paymentData) {
                $amount = (float) ($paymentData['amount'] ?? 0);
                if ($amount <= 0) {
                    continue;
                }

                Payment::create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'invoice_id' => $invoice->id,
                    'customer_id' => $invoice->customer_id,
                    'payment_mode' => $paymentData['payment_mode'],
                    'amount' => $amount,
                    'reference_no' => $paymentData['reference_no'] ?? null,
                    'is_advance' => (bool) ($paymentData['is_advance'] ?? false),
                    'status' => 'completed',
                    'paid_at' => $paymentData['paid_at'] ?? now(),
                    'received_by' => $payload['created_by'] ?? null,
                ]);

                $paidTotal += $amount;
            }

            $due = max(0.0, round($roundedGrand - $paidTotal, 2));
            $paymentStatus = $paidTotal <= 0 ? 'unpaid' : ($due > 0 ? 'partial' : 'paid');

            $invoice->update([
                'paid_amount' => round($paidTotal, 2),
                'due_amount' => $due,
                'payment_status' => $paymentStatus,
            ]);

            return $invoice->fresh(['items', 'payments']);
        });
    }

    /**
     * Process a sales return against a finalized invoice and optionally issue a Credit Note.
     */
    public function processSalesReturn(
        Invoice $invoice,
        array $returnItems,
        string $refundMode = 'credit_note',
        ?string $reason = null,
        ?int $createdBy = null
    ): SalesReturn {
        return DB::transaction(function () use ($invoice, $returnItems, $refundMode, $reason, $createdBy) {
            $lockedInvoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === 'draft') {
                throw ValidationException::withMessages(['invoice_id' => 'Cannot process return on a draft invoice.']);
            }

            $returnNumber = $this->invoiceNumberService->generateNextNumber(
                (int) $lockedInvoice->company_id,
                (int) $lockedInvoice->branch_id,
                'sales_return',
                null,
                'SR'
            );

            $subtotal = 0.0;
            $taxTotal = 0.0;
            $grandTotal = 0.0;
            $preparedLines = [];

            foreach ($returnItems as $line) {
                $invItem = InvoiceItem::where('invoice_id', $lockedInvoice->id)
                    ->whereKey($line['invoice_item_id'])
                    ->firstOrFail();

                $returnQty = (float) $line['quantity'];
                if ($returnQty <= 0 || $returnQty > (float) $invItem->quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => "Invalid return quantity for item {$invItem->item_name}.",
                    ]);
                }

                $ratio = $returnQty / (float) $invItem->quantity;
                $lineTaxable = round((float) $invItem->taxable_amount * $ratio, 2);
                $lineTax = round(((float) $invItem->cgst_amount + (float) $invItem->sgst_amount + (float) $invItem->igst_amount) * $ratio, 2);
                $lineTotal = round((float) $invItem->line_total * $ratio, 2);

                $subtotal += $lineTaxable;
                $taxTotal += $lineTax;
                $grandTotal += $lineTotal;

                $preparedLines[] = [
                    'invoice_item_id' => $invItem->id,
                    'quantity' => $returnQty,
                    'taxable_amount' => $lineTaxable,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            $salesReturn = SalesReturn::create([
                'company_id' => $lockedInvoice->company_id,
                'branch_id' => $lockedInvoice->branch_id,
                'invoice_id' => $lockedInvoice->id,
                'customer_id' => $lockedInvoice->customer_id,
                'return_number' => $returnNumber,
                'return_date' => now()->toDateString(),
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($taxTotal, 2),
                'total_amount' => round($grandTotal, 2),
                'refund_mode' => $refundMode,
                'reason' => $reason,
                'created_by' => $createdBy,
            ]);

            foreach ($preparedLines as $item) {
                SalesReturnItem::create(array_merge($item, ['sales_return_id' => $salesReturn->id]));
            }

            if ($refundMode === 'credit_note') {
                $cnNumber = $this->invoiceNumberService->generateNextNumber(
                    (int) $lockedInvoice->company_id,
                    (int) $lockedInvoice->branch_id,
                    'credit_note',
                    null,
                    'CN'
                );

                CreditNote::create([
                    'company_id' => $lockedInvoice->company_id,
                    'branch_id' => $lockedInvoice->branch_id,
                    'invoice_id' => $lockedInvoice->id,
                    'sales_return_id' => $salesReturn->id,
                    'customer_id' => $lockedInvoice->customer_id,
                    'credit_note_number' => $cnNumber,
                    'issue_date' => now()->toDateString(),
                    'amount' => round($grandTotal, 2),
                    'utilized_amount' => 0,
                    'status' => 'open',
                    'notes' => $reason,
                ]);
            }

            $totalReturned = (float) SalesReturn::where('invoice_id', $lockedInvoice->id)->sum('total_amount');
            $lockedInvoice->update([
                'status' => $totalReturned >= (float) $lockedInvoice->grand_total ? 'returned' : 'partially_returned',
            ]);

            return $salesReturn->fresh(['items', 'creditNote']);
        });
    }

    private function applyCoupon(int $companyId, string $code, float $orderTotal): array
    {
        $coupon = Coupon::where('company_id', $companyId)
            ->where('code', $code)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$coupon) {
            throw ValidationException::withMessages(['coupon_code' => 'Invalid or inactive coupon code.']);
        }

        $today = now()->toDateString();
        if (($coupon->valid_from && $today < $coupon->valid_from->toDateString()) ||
            ($coupon->valid_until && $today > $coupon->valid_until->toDateString())) {
            throw ValidationException::withMessages(['coupon_code' => 'Coupon has expired or is not yet active.']);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'Coupon usage limit reached.']);
        }

        if ($orderTotal < (float) $coupon->min_order_amount) {
            throw ValidationException::withMessages(['coupon_code' => 'Order total does not meet coupon minimum.']);
        }

        $discount = $coupon->discount_type === 'percentage'
            ? round($orderTotal * ((float) $coupon->discount_value / 100), 2)
            : (float) $coupon->discount_value;

        if ($coupon->max_discount_amount !== null) {
            $discount = min($discount, (float) $coupon->max_discount_amount);
        }

        $coupon->increment('used_count');

        return [$coupon->id, min($discount, $orderTotal)];
    }
}
