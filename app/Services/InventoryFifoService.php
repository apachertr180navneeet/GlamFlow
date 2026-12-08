<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\BranchStock;
use App\Models\ServiceConsumable;
use App\Models\StockBatch;
use App\Models\StockLedger;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryFifoService
{
    public function __construct(
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    /**
     * Add stock into a branch as a new FIFO batch and record an immutable StockLedger entry.
     */
    public function stockIn(array $data): StockBatch
    {
        $qty = (float) $data['quantity'];
        if ($qty <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Stock-in quantity must be positive.']);
        }

        return DB::transaction(function () use ($data, $qty) {
            $companyId = (int) $data['company_id'];
            $branchId = (int) $data['branch_id'];
            $productId = (int) $data['product_id'];
            $variantId = $data['variant_id'] ?? null;
            $unitCost = (float) ($data['unit_cost'] ?? 0);

            $branchStock = $this->lockOrCreateBranchStock($companyId, $branchId, $productId, $variantId);
            $newBalance = round((float) $branchStock->quantity_on_hand + $qty, 3);
            $branchStock->update(['quantity_on_hand' => $newBalance]);

            $batch = StockBatch::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'batch_number' => $data['batch_number'] ?? ('BATCH-' . strtoupper(uniqid())),
                'expiry_date' => $data['expiry_date'] ?? null,
                'unit_cost' => $unitCost,
                'initial_qty' => $qty,
                'remaining_qty' => $qty,
                'received_at' => $data['received_at'] ?? now(),
            ]);

            StockLedger::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'batch_id' => $batch->id,
                'transaction_type' => $data['transaction_type'] ?? 'stock_in',
                'qty_change' => $qty,
                'balance_after' => $newBalance,
                'unit_cost' => $unitCost,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            return $batch;
        });
    }

    /**
     * Consume stock in strict FIFO order. Prevents negative stock with row-level locks.
     *
     * @return array{total_cost: float, batches: array<int, array{batch_id: int, qty: float, unit_cost: float}>}
     */
    public function consumeFifo(array $data): array
    {
        $qtyNeeded = (float) $data['quantity'];
        if ($qtyNeeded <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Consumption quantity must be positive.']);
        }

        return DB::transaction(function () use ($data, $qtyNeeded) {
            $companyId = (int) $data['company_id'];
            $branchId = (int) $data['branch_id'];
            $productId = (int) $data['product_id'];
            $variantId = $data['variant_id'] ?? null;

            $branchStock = $this->lockOrCreateBranchStock($companyId, $branchId, $productId, $variantId);
            $available = (float) $branchStock->quantity_on_hand;

            if ($available < $qtyNeeded) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient stock. Available: {$available}, Requested: {$qtyNeeded}.",
                ]);
            }

            $batches = StockBatch::where('branch_id', $branchId)
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->where('remaining_qty', '>', 0)
                ->orderBy('received_at', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $remainingToDeduct = $qtyNeeded;
            $runningBalance = $available;
            $totalCost = 0.0;
            $consumedBatches = [];

            foreach ($batches as $batch) {
                if ($remainingToDeduct <= 0) {
                    break;
                }

                $take = min((float) $batch->remaining_qty, $remainingToDeduct);
                $batch->update([
                    'remaining_qty' => round((float) $batch->remaining_qty - $take, 3),
                ]);

                $runningBalance = round($runningBalance - $take, 3);
                $totalCost += ($take * (float) $batch->unit_cost);
                $remainingToDeduct = round($remainingToDeduct - $take, 3);

                StockLedger::create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'batch_id' => $batch->id,
                    'transaction_type' => $data['transaction_type'] ?? 'stock_out',
                    'qty_change' => -$take,
                    'balance_after' => $runningBalance,
                    'unit_cost' => (float) $batch->unit_cost,
                    'reference_type' => $data['reference_type'] ?? null,
                    'reference_id' => $data['reference_id'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $data['created_by'] ?? null,
                ]);

                $consumedBatches[] = [
                    'batch_id' => $batch->id,
                    'qty' => $take,
                    'unit_cost' => (float) $batch->unit_cost,
                ];
            }

            if ($remainingToDeduct > 0.0001) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient FIFO batch stock to fulfill request.',
                ]);
            }

            $branchStock->update(['quantity_on_hand' => $runningBalance]);

            return [
                'total_cost' => round($totalCost, 2),
                'batches' => $consumedBatches,
            ];
        });
    }

    /**
     * Dispatch an inter-branch stock transfer (deducts FIFO from source branch).
     */
    public function dispatchTransfer(int $companyId, int $fromBranchId, int $toBranchId, array $items, ?int $userId = null): StockTransfer
    {
        return DB::transaction(function () use ($companyId, $fromBranchId, $toBranchId, $items, $userId) {
            $transferNumber = $this->invoiceNumberService->generateNextNumber(
                $companyId,
                $fromBranchId,
                'stock_transfer',
                null,
                'TRF'
            );

            $transfer = StockTransfer::create([
                'company_id' => $companyId,
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'transfer_number' => $transferNumber,
                'status' => 'dispatched',
                'dispatched_at' => now(),
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $qty = (float) $item['quantity'];
                $fifo = $this->consumeFifo([
                    'company_id' => $companyId,
                    'branch_id' => $fromBranchId,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity' => $qty,
                    'transaction_type' => 'transfer_out',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'created_by' => $userId,
                ]);

                $avgCost = $qty > 0 ? round($fifo['total_cost'] / $qty, 2) : 0;

                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'dispatched_qty' => $qty,
                    'received_qty' => 0,
                    'unit_cost' => $avgCost,
                ]);
            }

            return $transfer->fresh('items');
        });
    }

    /**
     * Receive a dispatched inter-branch stock transfer at the destination branch.
     */
    public function receiveTransfer(StockTransfer $transfer, ?int $userId = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $locked = StockTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'received') {
                throw ValidationException::withMessages(['transfer_id' => 'Transfer already received.']);
            }

            foreach ($locked->items as $item) {
                $qty = (float) $item->dispatched_qty;
                $this->stockIn([
                    'company_id' => $locked->company_id,
                    'branch_id' => $locked->to_branch_id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'quantity' => $qty,
                    'unit_cost' => (float) $item->unit_cost,
                    'transaction_type' => 'transfer_in',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $locked->id,
                    'created_by' => $userId,
                ]);

                $item->update(['received_qty' => $qty]);
            }

            $locked->update([
                'status' => 'received',
                'received_at' => now(),
            ]);

            return $locked->fresh('items');
        });
    }

    /**
     * Automatically consume mapped service consumables when an appointment is completed.
     * Cancelled appointments never consume stock.
     */
    public function consumeForAppointment(Appointment $appointment, array $manualQtyOverrides = [], ?int $userId = null): array
    {
        if ($appointment->status !== 'completed') {
            return [];
        }

        if (!$appointment->service_id || !$appointment->branch_id || !$appointment->company_id) {
            return [];
        }

        $consumables = ServiceConsumable::where('service_id', $appointment->service_id)
            ->where('is_active', true)
            ->get();

        $results = [];
        foreach ($consumables as $consumable) {
            $qty = isset($manualQtyOverrides[$consumable->product_id])
                ? (float) $manualQtyOverrides[$consumable->product_id]
                : (float) $consumable->default_qty;

            if ($qty <= 0) {
                continue;
            }

            $results[$consumable->product_id] = $this->consumeFifo([
                'company_id' => $appointment->company_id,
                'branch_id' => $appointment->branch_id,
                'product_id' => $consumable->product_id,
                'variant_id' => $consumable->variant_id,
                'quantity' => $qty,
                'transaction_type' => 'service_consumption',
                'reference_type' => Appointment::class,
                'reference_id' => $appointment->id,
                'created_by' => $userId,
            ]);
        }

        return $results;
    }

    private function lockOrCreateBranchStock(int $companyId, int $branchId, int $productId, ?int $variantId): BranchStock
    {
        $stock = BranchStock::where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            $stock = BranchStock::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity_on_hand' => 0,
            ]);
            $stock = BranchStock::whereKey($stock->id)->lockForUpdate()->first();
        }

        return $stock;
    }
}
