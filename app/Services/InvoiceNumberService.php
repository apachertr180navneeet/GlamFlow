<?php

namespace App\Services;

use App\Models\InvoiceNumberSeries;
use Illuminate\Support\Facades\DB;

class InvoiceNumberService
{
    /**
     * Generate the next unique document number for a company/branch/document type/financial year.
     */
    public function generateNextNumber(
        int $companyId,
        ?int $branchId = null,
        string $documentType = 'invoice',
        ?string $financialYear = null,
        string $defaultPrefix = 'INV'
    ): string {
        $fy = $financialYear ?? $this->currentFinancialYear();

        return DB::transaction(function () use ($companyId, $branchId, $documentType, $fy, $defaultPrefix) {
            $series = InvoiceNumberSeries::where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->where('document_type', $documentType)
                ->where('financial_year', $fy)
                ->lockForUpdate()
                ->first();

            if (!$series) {
                $series = InvoiceNumberSeries::create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'document_type' => $documentType,
                    'prefix' => $defaultPrefix,
                    'financial_year' => $fy,
                    'next_number' => 1,
                    'padding' => 5,
                    'is_active' => true,
                ]);
                $series = InvoiceNumberSeries::whereKey($series->id)->lockForUpdate()->first();
            }

            $number = $series->next_number;
            $series->increment('next_number');

            $padded = str_pad((string) $number, $series->padding, '0', STR_PAD_LEFT);
            $branchSegment = $branchId ? "B{$branchId}-" : '';

            return "{$series->prefix}-{$branchSegment}{$fy}-{$padded}";
        });
    }

    public function currentFinancialYear(): string
    {
        $year = (int) now()->format('Y');
        $month = (int) now()->format('n');

        if ($month >= 4) {
            return $year . '-' . substr((string) ($year + 1), -2);
        }

        return ($year - 1) . '-' . substr((string) $year, -2);
    }
}
