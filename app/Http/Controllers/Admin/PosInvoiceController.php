<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use App\Services\BranchAccessService;
use App\Services\CompanyScopeService;
use App\Services\DayClosingService;
use App\Services\PosBillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosInvoiceController extends Controller
{
    public function __construct(
        private readonly PosBillingService $posBillingService,
        private readonly DayClosingService $dayClosingService,
        private readonly CompanyScopeService $companyScopeService,
        private readonly BranchAccessService $branchAccessService
    ) {
        $this->middleware('permission:view pos')->only(['index', 'webIndex', 'show', 'pdf']);
        $this->middleware('permission:create pos')->only(['create', 'store', 'webStore', 'dayClosing']);
        $this->middleware('permission:edit pos')->only(['edit', 'webUpdate', 'salesReturn']);
        $this->middleware('permission:delete pos')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $companyId = $this->companyScopeService->activeCompanyId($user);
        $branchIds = $this->branchAccessService->getAuthorizedBranchIds($user);

        $invoices = Invoice::with(['customer', 'branch'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when(is_array($branchIds), fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->latest('id')
            ->paginate(20);

        return response()->json($invoices);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'branch_id' => 'required|integer|exists:branches,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'appointment_id' => 'nullable|integer|exists:appointments,id',
            'coupon_code' => 'nullable|string|max:40',
            'is_interstate' => 'boolean',
            'tax_inclusive' => 'boolean',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.item_type' => 'nullable|in:service,product,package,gift_card',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'payments' => 'nullable|array',
            'payments.*.payment_mode' => 'required_with:payments|in:cash,upi,card,bank_transfer,wallet,advance',
            'payments.*.amount' => 'required_with:payments|numeric|min:0.01',
        ]);

        $this->branchAccessService->assertBranchAccess($request->user(), (int) $validated['branch_id']);
        $validated['created_by'] = $request->user()->id;

        $invoice = $this->posBillingService->createAndFinalizeInvoice($validated);

        return response()->json($invoice, 201);
    }

    public function show(Request $request, Invoice $invoice)
    {
        $this->branchAccessService->assertBranchAccess($request->user(), (int) $invoice->branch_id);
        return response()->json($invoice->load(['items', 'payments', 'customer', 'branch', 'company']));
    }

    public function pdf(Request $request, Invoice $invoice)
    {
        $this->branchAccessService->assertBranchAccess($request->user(), (int) $invoice->branch_id);
        $invoice->load(['items', 'payments', 'customer', 'branch', 'company']);

        $pdf = Pdf::loadView('admin.pos.invoice-pdf', compact('invoice'));
        return $pdf->download($invoice->invoice_number . '.pdf');
    }

    public function salesReturn(Request $request, Invoice $invoice)
    {
        $this->branchAccessService->assertBranchAccess($request->user(), (int) $invoice->branch_id);

        $validated = $request->validate([
            'refund_mode' => 'required|in:cash,upi,card,bank_transfer,credit_note,wallet',
            'reason' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.invoice_item_id' => 'required|integer|exists:invoice_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        $return = $this->posBillingService->processSalesReturn(
            $invoice,
            $validated['items'],
            $validated['refund_mode'],
            $validated['reason'] ?? null,
            $request->user()->id
        );

        return response()->json($return, 201);
    }

    public function dayClosing(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'branch_id' => 'required|integer|exists:branches,id',
            'closing_date' => 'required|date',
            'opening_cash' => 'required|numeric|min:0',
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->branchAccessService->assertBranchAccess($request->user(), (int) $validated['branch_id']);

        $closing = $this->dayClosingService->closeDay(
            (int) $validated['company_id'],
            (int) $validated['branch_id'],
            $validated['closing_date'],
            (float) $validated['opening_cash'],
            (float) $validated['actual_cash'],
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return response()->json($closing, 201);
    }

    // -------------------------------------------------------------------------
    // Web UI: /admin/erp/pos (List, Create, Store, Edit, Update, Delete)
    // -------------------------------------------------------------------------

    public function webIndex(Request $request)
    {
        $scopedCompanyId = $this->scopedCompanyId();
        $search = trim((string) $request->input('search'));
        $status = $request->input('payment_status');

        $query = Invoice::with(['customer', 'branch'])
            ->when($scopedCompanyId !== null, fn ($q) => $q->where('company_id', $scopedCompanyId))
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%"));
            });
        }
        if ($status) {
            $query->where('payment_status', $status);
        }

        $invoices = $query->paginate(20)->withQueryString();

        $statBase = Invoice::query()->when($scopedCompanyId !== null, fn ($q) => $q->where('company_id', $scopedCompanyId));
        $stats = [
            'count' => (clone $statBase)->count(),
            'billed' => (float) (clone $statBase)->sum('grand_total'),
            'paid' => (float) (clone $statBase)->sum('paid_amount'),
            'due' => (float) (clone $statBase)->sum('due_amount'),
        ];

        return view('admin.pos.index', compact('invoices', 'stats', 'search', 'status'));
    }

    public function create()
    {
        $invoice = null;
        return view('admin.pos.form', $this->formData($invoice));
    }

    public function webStore(Request $request)
    {
        $validated = $this->validateWebInvoice($request);

        $invoice = DB::transaction(function () use ($validated, $request) {
            $companyId = Company::value('id') ?? 1;
            $branch = Branch::findOrFail($validated['branch_id']);
            $companyId = $branch->company_id ?: $companyId;

            $calc = $this->calculateTotals($validated);

            $nextSeq = (Invoice::max('id') ?? 0) + 1;
            $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $invoice = Invoice::create([
                'company_id' => $companyId,
                'branch_id' => $branch->id,
                'customer_id' => $validated['customer_id'] ?? null,
                'invoice_number' => $invoiceNumber,
                'billing_type' => $validated['billing_type'] ?? 'service',
                'invoice_date' => $validated['invoice_date'],
                'is_interstate' => $calc['is_interstate'] ? 1 : 0,
                'tax_inclusive' => $calc['tax_inclusive'] ? 1 : 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'coupon_discount' => 0,
                'taxable_amount' => $calc['taxable_amount'],
                'cgst_amount' => $calc['cgst_amount'],
                'sgst_amount' => $calc['sgst_amount'],
                'igst_amount' => $calc['igst_amount'],
                'total_tax' => $calc['total_tax'],
                'round_off' => $calc['round_off'],
                'grand_total' => $calc['grand_total'],
                'paid_amount' => $calc['paid_amount'],
                'due_amount' => $calc['due_amount'],
                'payment_status' => $calc['payment_status'],
                'status' => 'finalized',
                'notes' => $validated['notes'] ?? null,
                'finalized_at' => now(),
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $this->syncItemsAndPayments($invoice, $calc['items'], $calc['payments'], $request->user()->id);

            return $invoice;
        });

        return redirect()->route('admin.erp.pos.index')
            ->with('success', "POS Bill {$invoice->invoice_number} created successfully.");
    }

    public function edit(Invoice $invoice)
    {
        $this->assertCompanyAccess($invoice->company_id);
        $invoice->load(['items', 'payments']);
        return view('admin.pos.form', $this->formData($invoice));
    }

    public function webUpdate(Request $request, Invoice $invoice)
    {
        $this->assertCompanyAccess($invoice->company_id);
        $validated = $this->validateWebInvoice($request);

        DB::transaction(function () use ($invoice, $validated, $request) {
            $branch = Branch::findOrFail($validated['branch_id']);
            $calc = $this->calculateTotals($validated);

            $invoice->update([
                'company_id' => $branch->company_id ?: $invoice->company_id,
                'branch_id' => $branch->id,
                'customer_id' => $validated['customer_id'] ?? null,
                'billing_type' => $validated['billing_type'] ?? 'service',
                'invoice_date' => $validated['invoice_date'],
                'is_interstate' => $calc['is_interstate'] ? 1 : 0,
                'tax_inclusive' => $calc['tax_inclusive'] ? 1 : 0,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'taxable_amount' => $calc['taxable_amount'],
                'cgst_amount' => $calc['cgst_amount'],
                'sgst_amount' => $calc['sgst_amount'],
                'igst_amount' => $calc['igst_amount'],
                'total_tax' => $calc['total_tax'],
                'round_off' => $calc['round_off'],
                'grand_total' => $calc['grand_total'],
                'paid_amount' => $calc['paid_amount'],
                'due_amount' => $calc['due_amount'],
                'payment_status' => $calc['payment_status'],
                'notes' => $validated['notes'] ?? null,
                'updated_by' => $request->user()->id,
            ]);

            $invoice->items()->delete();
            $invoice->payments()->delete();
            $this->syncItemsAndPayments($invoice, $calc['items'], $calc['payments'], $request->user()->id);
        });

        return redirect()->route('admin.erp.pos.index')
            ->with('success', "POS Bill {$invoice->invoice_number} updated successfully.");
    }

    public function destroy(Invoice $invoice)
    {
        $this->assertCompanyAccess($invoice->company_id);
        $number = $invoice->invoice_number;
        DB::transaction(function () use ($invoice) {
            DB::table('staff_commissions')->where('invoice_id', $invoice->id)->where('status', '!=', 'settled')->delete();
            $invoice->items()->delete();
            $invoice->payments()->delete();
            $invoice->delete();
        });

        return redirect()->route('admin.erp.pos.index')
            ->with('success', "POS Bill {$number} deleted successfully.");
    }

    private function formData(?Invoice $invoice): array
    {
        $commissionRules = DB::table('commission_rules')
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->get(['id', 'name', 'rule_scope', 'product_id', 'service_id', 'staff_id', 'calculation_type', 'value', 'apply_on_discounted_amount']);

        return [
            'invoice' => $invoice,
            'branches' => Branch::where('status', 1)->orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'mobile']),
            'productCategories' => DB::table('product_categories')->where('is_active', 1)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', 1)
                ->withSum('stockBatches as stock_qty', 'remaining_qty')
                ->orderBy('name')
                ->get(['id', 'category_id', 'name', 'sku', 'barcode', 'selling_price', 'tax_rate', 'hsn_code', 'reorder_level']),
            'staffs' => Staff::where('status', 1)->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'commissionRules' => $commissionRules,
        ];
    }

    private function validateWebInvoice(Request $request): array
    {
        return $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'invoice_date' => 'required|date',
            'billing_type' => 'nullable|in:service,product,mixed',
            'is_interstate' => 'nullable|boolean',
            'tax_inclusive' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.item_type' => 'required|in:service,product,item,package,gift_card',
            'items.*.item_id' => 'nullable|integer',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.hsn_sac_code' => 'nullable|string|max:20',
            'items.*.staff_id' => 'nullable|integer|exists:staffs,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'payments' => 'nullable|array',
            'payments.*.payment_mode' => 'nullable|in:cash,upi,card,bank_transfer,wallet,advance',
            'payments.*.amount' => 'nullable|numeric|min:0',
            'payments.*.reference_no' => 'nullable|string|max:100',
        ]);
    }

    private function calculateTotals(array $validated): array
    {
        $isInterstate = !empty($validated['is_interstate']);
        $taxInclusive = !empty($validated['tax_inclusive']);

        $subtotal = 0;
        $totalDiscount = 0;
        $taxableSum = 0;
        $cgstSum = 0;
        $sgstSum = 0;
        $igstSum = 0;
        $processedItems = [];

        foreach ($validated['items'] as $row) {
            $qty = (float) $row['quantity'];
            $price = (float) $row['unit_price'];
            $disc = (float) ($row['discount_amount'] ?? 0);
            $rate = (float) ($row['tax_rate'] ?? 18);

            $gross = round($qty * $price, 2);
            $net = max(0, $gross - $disc);

            if ($taxInclusive && $rate > 0) {
                $taxable = round($net / (1 + ($rate / 100)), 2);
                $taxAmt = round($net - $taxable, 2);
                $lineTotal = $net;
            } else {
                $taxable = $net;
                $taxAmt = round($taxable * ($rate / 100), 2);
                $lineTotal = round($taxable + $taxAmt, 2);
            }

            if ($isInterstate) {
                $cgst = 0;
                $sgst = 0;
                $igst = $taxAmt;
            } else {
                $cgst = round($taxAmt / 2, 2);
                $sgst = round($taxAmt - $cgst, 2);
                $igst = 0;
            }

            $subtotal += $gross;
            $totalDiscount += $disc;
            $taxableSum += $taxable;
            $cgstSum += $cgst;
            $sgstSum += $sgst;
            $igstSum += $igst;

            $processedItems[] = [
                'item_type' => $row['item_type'],
                'item_id' => $row['item_id'] ?: null,
                'item_name' => $row['item_name'],
                'hsn_sac_code' => $row['hsn_sac_code'] ?: ($row['item_type'] === 'service' ? '999721' : '3305'),
                'staff_id' => $row['staff_id'] ?: null,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_amount' => $disc,
                'taxable_amount' => $taxable,
                'tax_rate' => $rate,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => $igst,
                'line_total' => $lineTotal,
            ];
        }

        $totalTax = round($cgstSum + $sgstSum + $igstSum, 2);
        $rawGrand = round($taxableSum + $totalTax, 2);
        $grandTotal = round($rawGrand);
        $roundOff = round($grandTotal - $rawGrand, 2);

        $payments = [];
        $paidAmount = 0;
        foreach (($validated['payments'] ?? []) as $pay) {
            $amt = (float) ($pay['amount'] ?? 0);
            if ($amt <= 0 || empty($pay['payment_mode'])) {
                continue;
            }
            $payments[] = [
                'payment_mode' => $pay['payment_mode'],
                'amount' => $amt,
                'reference_no' => $pay['reference_no'] ?? null,
            ];
            $paidAmount += $amt;
        }
        $paidAmount = round($paidAmount, 2);
        $dueAmount = max(0, round($grandTotal - $paidAmount, 2));

        $paymentStatus = 'unpaid';
        if ($paidAmount >= $grandTotal && $grandTotal > 0) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partial';
        }

        return [
            'is_interstate' => $isInterstate,
            'tax_inclusive' => $taxInclusive,
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($totalDiscount, 2),
            'taxable_amount' => round($taxableSum, 2),
            'cgst_amount' => round($cgstSum, 2),
            'sgst_amount' => round($sgstSum, 2),
            'igst_amount' => round($igstSum, 2),
            'total_tax' => $totalTax,
            'round_off' => $roundOff,
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'payment_status' => $paymentStatus,
            'items' => $processedItems,
            'payments' => $payments,
        ];
    }

    private function syncItemsAndPayments(Invoice $invoice, array $items, array $payments, int $userId): void
    {
        // Rebuild unsettled commissions whenever invoice items are saved/updated
        DB::table('staff_commissions')
            ->where('invoice_id', $invoice->id)
            ->where('status', '!=', 'settled')
            ->delete();

        $activeRules = DB::table('commission_rules')
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->where('company_id', $invoice->company_id)
            ->get();

        foreach ($items as $item) {
            $createdItem = $invoice->items()->create($item);

            if (!empty($item['staff_id'])) {
                $rule = $this->resolveCommissionRule($activeRules, $item['item_type'], $item['item_id'] ?? null, (int) $item['staff_id']);
                if ($rule) {
                    $baseAmount = $rule->apply_on_discounted_amount
                        ? (float) $item['taxable_amount']
                        : round((float) $item['quantity'] * (float) $item['unit_price'], 2);

                    $commAmount = $rule->calculation_type === 'flat'
                        ? round((float) $rule->value * (float) $item['quantity'], 2)
                        : round($baseAmount * ((float) $rule->value / 100), 2);

                    if ($commAmount > 0) {
                        DB::table('staff_commissions')->insert([
                            'company_id' => $invoice->company_id,
                            'branch_id' => $invoice->branch_id,
                            'invoice_id' => $invoice->id,
                            'invoice_item_id' => $createdItem->id,
                            'staff_id' => (int) $item['staff_id'],
                            'commission_rule_id' => $rule->id,
                            'settlement_id' => null,
                            'role_type' => 'primary',
                            'base_amount' => $baseAmount,
                            'commission_amount' => $commAmount,
                            'status' => 'pending',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
        foreach ($payments as $pay) {
            $invoice->payments()->create([
                'company_id' => $invoice->company_id,
                'branch_id' => $invoice->branch_id,
                'customer_id' => $invoice->customer_id,
                'payment_mode' => $pay['payment_mode'],
                'amount' => $pay['amount'],
                'reference_no' => $pay['reference_no'],
                'is_advance' => 0,
                'status' => 'completed',
                'paid_at' => now(),
                'received_by' => $userId,
            ]);
        }
    }

    private function resolveCommissionRule($rules, string $itemType, $itemId, int $staffId)
    {
        $scope = $itemType === 'service' ? 'service' : 'product';
        $idCol = $scope === 'service' ? 'service_id' : 'product_id';

        return $rules->first(fn ($r) => $r->rule_scope === $scope && $r->$idCol == $itemId && $r->staff_id == $staffId)
            ?? $rules->first(fn ($r) => $r->rule_scope === $scope && $r->$idCol == $itemId && !$r->staff_id)
            ?? $rules->first(fn ($r) => $r->rule_scope === $scope && !$r->$idCol && $r->staff_id == $staffId)
            ?? $rules->first(fn ($r) => $r->rule_scope === $scope && !$r->$idCol && !$r->staff_id);
    }
}
