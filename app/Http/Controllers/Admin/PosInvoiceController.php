<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\BranchAccessService;
use App\Services\CompanyScopeService;
use App\Services\DayClosingService;
use App\Services\PosBillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PosInvoiceController extends Controller
{
    public function __construct(
        private readonly PosBillingService $posBillingService,
        private readonly DayClosingService $dayClosingService,
        private readonly CompanyScopeService $companyScopeService,
        private readonly BranchAccessService $branchAccessService
    ) {}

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
}
