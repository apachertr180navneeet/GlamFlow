<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0F172A; }
        .header { border-bottom: 2px solid #1E40AF; padding-bottom: 10px; margin-bottom: 15px; }
        .brand { font-size: 18px; font-weight: bold; color: #1E40AF; }
        .meta-table, .items-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items-table th { background: #1E40AF; color: #fff; padding: 6px; text-align: left; font-size: 11px; }
        .items-table td { border-bottom: 1px solid #E2E8F0; padding: 6px; }
        .text-right { text-align: right; }
        .totals { width: 45%; margin-left: auto; border-collapse: collapse; }
        .totals td { padding: 4px 6px; }
        .grand-total { font-weight: bold; font-size: 14px; border-top: 2px solid #1E40AF; color: #1E40AF; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ $invoice->company->name ?? config('app.name') }}</div>
        <div>Branch: {{ $invoice->branch->name ?? '-' }} | GSTIN: {{ $invoice->company->gstin ?? 'N/A' }}</div>
        <div><strong>Tax Invoice:</strong> {{ $invoice->invoice_number }} | <strong>Date:</strong> {{ $invoice->invoice_date->format('d-m-Y') }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <strong>Billed To:</strong><br>
                {{ $invoice->customer->name ?? 'Walk-in Customer' }}<br>
                {{ $invoice->customer->mobile ?? '' }}
            </td>
            <td class="text-right">
                <strong>Status:</strong> {{ strtoupper($invoice->payment_status) }}<br>
                <strong>Supply:</strong> {{ $invoice->is_interstate ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Item / Service</th>
                <th>HSN/SAC</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Rate</th>
                <th class="text-right">Taxable</th>
                <th class="text-right">GST</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->hsn_sac_code ?? '-' }}</td>
                    <td class="text-right">{{ number_format($item->quantity, 2) }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right">{{ number_format($item->taxable_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->cgst_amount + $item->sgst_amount + $item->igst_amount, 2) }} ({{ $item->tax_rate }}%)</td>
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal:</td><td class="text-right">{{ number_format($invoice->subtotal, 2) }}</td></tr>
        <tr><td>Discount:</td><td class="text-right">-{{ number_format($invoice->discount_amount + $invoice->coupon_discount, 2) }}</td></tr>
        <tr><td>CGST:</td><td class="text-right">{{ number_format($invoice->cgst_amount, 2) }}</td></tr>
        <tr><td>SGST:</td><td class="text-right">{{ number_format($invoice->sgst_amount, 2) }}</td></tr>
        <tr><td>IGST:</td><td class="text-right">{{ number_format($invoice->igst_amount, 2) }}</td></tr>
        <tr class="grand-total"><td>Grand Total:</td><td class="text-right">{{ number_format($invoice->grand_total, 2) }}</td></tr>
        <tr><td>Paid:</td><td class="text-right">{{ number_format($invoice->paid_amount, 2) }}</td></tr>
        <tr><td>Balance Due:</td><td class="text-right">{{ number_format($invoice->due_amount, 2) }}</td></tr>
    </table>
</body>
</html>
