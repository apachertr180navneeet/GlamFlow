<?php

namespace App\Http\Controllers\Admin;

use App\Exports\EnterpriseArrayExport;
use App\Http\Controllers\Controller;
use App\Services\CompanyScopeService;
use App\Services\EnterpriseReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class EnterpriseReportController extends Controller
{
    public function __construct(
        private readonly EnterpriseReportService $reportService,
        private readonly CompanyScopeService $companyScopeService
    ) {}

    public function salesSummary(Request $request)
    {
        $companyId = $this->companyScopeService->activeCompanyId($request->user()) ?? (int) $request->query('company_id', 1);
        $from = $request->query('from_date', now()->startOfMonth()->toDateString());
        $to = $request->query('to_date', now()->toDateString());
        $branchId = $request->query('branch_id') ? (int) $request->query('branch_id') : null;

        return response()->json($this->reportService->salesSummary($companyId, $from, $to, $branchId));
    }

    public function gstr3b(Request $request)
    {
        $companyId = $this->companyScopeService->activeCompanyId($request->user()) ?? (int) $request->query('company_id', 1);
        $from = $request->query('from_date', now()->startOfMonth()->toDateString());
        $to = $request->query('to_date', now()->toDateString());
        $branchId = $request->query('branch_id') ? (int) $request->query('branch_id') : null;

        return response()->json($this->reportService->gstr3bSummary($companyId, $from, $to, $branchId));
    }

    public function fifoValuationExport(Request $request)
    {
        $companyId = $this->companyScopeService->activeCompanyId($request->user()) ?? (int) $request->query('company_id', 1);
        $branchId = $request->query('branch_id') ? (int) $request->query('branch_id') : null;
        $data = $this->reportService->fifoStockValuation($companyId, $branchId);

        $rows = $data['items']->map(fn ($r) => [$r->product_id, $r->product_name, $r->total_qty, $r->fifo_value])->all();

        return Excel::download(
            new EnterpriseArrayExport($rows, ['Product ID', 'Product Name', 'Total Qty', 'FIFO Valuation']),
            'fifo-stock-valuation.xlsx'
        );
    }
}
