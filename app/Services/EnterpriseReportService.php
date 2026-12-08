<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SalesReturn;
use App\Models\StockBatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EnterpriseReportService
{
    public function salesSummary(int $companyId, string $fromDate, string $toDate, ?int $branchId = null): array
    {
        $invBase = Invoice::where('company_id', $companyId)
            ->whereBetween('invoice_date', [$fromDate, $toDate])
            ->where('status', '!=', 'draft')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $paymentModes = Payment::where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereBetween(DB::raw('DATE(paid_at)'), [$fromDate, $toDate])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->select('payment_mode', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_mode')
            ->pluck('total', 'payment_mode')
            ->toArray();

        $refunds = (float) SalesReturn::where('company_id', $companyId)
            ->whereBetween('return_date', [$fromDate, $toDate])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('total_amount');

        return [
            'invoice_count' => (clone $invBase)->count(),
            'gross_sales' => round((float) (clone $invBase)->sum('subtotal'), 2),
            'total_discount' => round((float) (clone $invBase)->sum(DB::raw('discount_amount + coupon_discount')), 2),
            'total_tax' => round((float) (clone $invBase)->sum('total_tax'), 2),
            'net_sales' => round((float) (clone $invBase)->sum('grand_total'), 2),
            'total_refunds' => round($refunds, 2),
            'payment_modes' => $paymentModes,
        ];
    }

    public function gstr3bSummary(int $companyId, string $fromDate, string $toDate, ?int $branchId = null): array
    {
        $row = Invoice::where('company_id', $companyId)
            ->whereBetween('invoice_date', [$fromDate, $toDate])
            ->where('status', '!=', 'draft')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->select(
                DB::raw('COALESCE(SUM(taxable_amount), 0) as taxable_value'),
                DB::raw('COALESCE(SUM(cgst_amount), 0) as cgst'),
                DB::raw('COALESCE(SUM(sgst_amount), 0) as sgst'),
                DB::raw('COALESCE(SUM(igst_amount), 0) as igst'),
                DB::raw('COALESCE(SUM(total_tax), 0) as total_tax')
            )
            ->first();

        return [
            'taxable_value' => round((float) $row->taxable_value, 2),
            'cgst' => round((float) $row->cgst, 2),
            'sgst' => round((float) $row->sgst, 2),
            'igst' => round((float) $row->igst, 2),
            'total_tax' => round((float) $row->total_tax, 2),
        ];
    }

    public function fifoStockValuation(int $companyId, ?int $branchId = null): array
    {
        $rows = StockBatch::query()
            ->join('products', 'stock_batches.product_id', '=', 'products.id')
            ->where('stock_batches.company_id', $companyId)
            ->where('stock_batches.remaining_qty', '>', 0)
            ->when($branchId, fn ($q) => $q->where('stock_batches.branch_id', $branchId))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                DB::raw('SUM(stock_batches.remaining_qty) as total_qty'),
                DB::raw('SUM(stock_batches.remaining_qty * stock_batches.unit_cost) as fifo_value')
            )
            ->groupBy('products.id', 'products.name')
            ->get();

        return [
            'items' => $rows,
            'total_valuation' => round((float) $rows->sum('fifo_value'), 2),
        ];
    }

    public function customerLifetimeValue(int $companyId, ?int $branchId = null): Collection
    {
        return Invoice::query()
            ->join('customers', 'invoices.customer_id', '=', 'customers.id')
            ->where('invoices.company_id', $companyId)
            ->where('invoices.status', '!=', 'draft')
            ->when($branchId, fn ($q) => $q->where('invoices.branch_id', $branchId))
            ->select(
                'customers.id as customer_id',
                'customers.name',
                'customers.mobile',
                DB::raw('COUNT(invoices.id) as visits'),
                DB::raw('SUM(invoices.grand_total) as lifetime_value')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.mobile')
            ->orderByDesc('lifetime_value')
            ->get();
    }
}
