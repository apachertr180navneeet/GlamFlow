<?php

namespace App\Services;

class GstTaxService
{
    /**
     * Calculate line-level GST breakdown (CGST+SGST for intra-state, IGST for inter-state).
     */
    public function calculateLine(
        float $unitPrice,
        float $quantity,
        float $discountAmount,
        float $taxRate,
        bool $isInterstate = false,
        bool $taxInclusive = false
    ): array {
        $gross = round($unitPrice * $quantity, 2);
        $netAfterDiscount = max(0.0, round($gross - $discountAmount, 2));

        if ($taxRate <= 0 || $netAfterDiscount <= 0) {
            return [
                'gross_amount' => $gross,
                'taxable_amount' => $netAfterDiscount,
                'cgst_amount' => 0.0,
                'sgst_amount' => 0.0,
                'igst_amount' => 0.0,
                'total_tax' => 0.0,
                'line_total' => $netAfterDiscount,
            ];
        }

        if ($taxInclusive) {
            $taxable = round($netAfterDiscount / (1 + ($taxRate / 100)), 2);
            $totalTax = round($netAfterDiscount - $taxable, 2);
            $lineTotal = $netAfterDiscount;
        } else {
            $taxable = $netAfterDiscount;
            $totalTax = round($taxable * ($taxRate / 100), 2);
            $lineTotal = round($taxable + $totalTax, 2);
        }

        if ($isInterstate) {
            $cgst = 0.0;
            $sgst = 0.0;
            $igst = $totalTax;
        } else {
            $cgst = round($totalTax / 2, 2);
            $sgst = round($totalTax - $cgst, 2);
            $igst = 0.0;
        }

        return [
            'gross_amount' => $gross,
            'taxable_amount' => $taxable,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'total_tax' => $totalTax,
            'line_total' => $lineTotal,
        ];
    }
}
