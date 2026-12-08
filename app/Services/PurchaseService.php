<?php

namespace App\Services;

use App\Models\GoodsReceiptNote;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\SupplierLedger;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private readonly InventoryFifoService $inventoryService,
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    /**
     * Receive goods from a supplier (GRN), create FIFO stock batches, purchase invoice, and supplier ledger entry.
     */
    public function receiveGoods(array $payload): GoodsReceiptNote
    {
        return DB::transaction(function () use ($payload) {
            $companyId = (int) $payload['company_id'];
            $branchId = (int) $payload['branch_id'];
            $supplierId = (int) $payload['supplier_id'];

            $grnNumber = $this->invoiceNumberService->generateNextNumber(
                $companyId,
                $branchId,
                'grn',
                null,
                'GRN'
            );

            $totalAmount = 0.0;
            foreach ($payload['items'] as $item) {
                $totalAmount += ((float) $item['quantity'] * (float) $item['unit_cost']);
            }

            $grn = GoodsReceiptNote::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'purchase_order_id' => $payload['purchase_order_id'] ?? null,
                'grn_number' => $grnNumber,
                'received_date' => $payload['received_date'] ?? now()->toDateString(),
                'total_amount' => round($totalAmount, 2),
                'notes' => $payload['notes'] ?? null,
                'received_by' => $payload['received_by'] ?? null,
            ]);

            foreach ($payload['items'] as $item) {
                $this->inventoryService->stockIn([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'batch_number' => $item['batch_number'] ?? ($grnNumber . '-' . $item['product_id']),
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'transaction_type' => 'stock_in',
                    'reference_type' => GoodsReceiptNote::class,
                    'reference_id' => $grn->id,
                    'created_by' => $payload['received_by'] ?? null,
                ]);
            }

            if (!empty($payload['purchase_order_id'])) {
                PurchaseOrder::whereKey($payload['purchase_order_id'])->update(['status' => 'received']);
            }

            $invoice = PurchaseInvoice::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'goods_receipt_note_id' => $grn->id,
                'invoice_number' => $payload['supplier_invoice_number'] ?? $grnNumber,
                'invoice_date' => $payload['received_date'] ?? now()->toDateString(),
                'total_amount' => round($totalAmount, 2),
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
            ]);

            SupplierLedger::create([
                'company_id' => $companyId,
                'supplier_id' => $supplierId,
                'entry_type' => 'purchase_invoice',
                'debit_amount' => 0,
                'credit_amount' => round($totalAmount, 2),
                'reference_type' => PurchaseInvoice::class,
                'reference_id' => $invoice->id,
                'entry_date' => $invoice->invoice_date,
                'notes' => "GRN {$grnNumber}",
            ]);

            return $grn;
        });
    }
}
