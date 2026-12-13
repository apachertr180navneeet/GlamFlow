@extends('admin.layouts.app')

@section('content')
@php
    $isEdit = !is_null($invoice);
    $existingItems = $isEdit
        ? $invoice->items->map(fn ($it) => [
            'item_type' => $it->item_type,
            'item_id' => $it->item_id,
            'item_name' => $it->item_name,
            'hsn_sac_code' => $it->hsn_sac_code,
            'staff_id' => $it->staff_id,
            'quantity' => (float) $it->quantity,
            'unit_price' => (float) $it->unit_price,
            'discount_amount' => (float) $it->discount_amount,
            'tax_rate' => (float) $it->tax_rate,
        ])->values()->toArray()
        : [['item_type' => 'service', 'item_id' => '', 'item_name' => '', 'hsn_sac_code' => '999721', 'staff_id' => '', 'quantity' => 1, 'unit_price' => 0, 'discount_amount' => 0, 'tax_rate' => 18]];

    $existingPayments = $isEdit && $invoice->payments->isNotEmpty()
        ? $invoice->payments->map(fn ($p) => [
            'payment_mode' => $p->payment_mode,
            'amount' => (float) $p->amount,
            'reference_no' => $p->reference_no,
        ])->values()->toArray()
        : [['payment_mode' => 'cash', 'amount' => '', 'reference_no' => '']];
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-0">{{ $isEdit ? 'Edit POS Bill — ' . $invoice->invoice_number : 'Create New POS Bill' }}</h4>
            <small class="text-muted">Add services or products, assign staff, apply GST &amp; split payments</small>
        </div>
        <a href="{{ route('admin.erp.pos.index') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to POS Invoices
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('admin.erp.pos.update', $invoice->id) : route('admin.erp.pos.store') }}" method="POST" id="posBillForm">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="row g-4">
            <!-- Left Column: Bill Info, Items & Payments -->
            <div class="col-lg-8">
                <!-- Bill Details -->
                <div class="card mb-4">
                    <div class="card-header"><h6 class="fw-bold mb-0">Bill Details</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Branch <span class="text-danger">*</span></label>
                                <select name="branch_id" class="form-select" required>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}" {{ old('branch_id', $invoice->branch_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Invoice Date <span class="text-danger">*</span></label>
                                <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $isEdit ? optional($invoice->invoice_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Billing Type</label>
                                <select name="billing_type" class="form-select">
                                    @foreach(['service' => 'Service', 'product' => 'Product', 'mixed' => 'Mixed'] as $bt => $label)
                                        <option value="{{ $bt }}" {{ old('billing_type', $invoice->billing_type ?? 'service') === $bt ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Customer</label>
                                <select name="customer_id" class="form-select">
                                    <option value="">Walk-in Customer</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ old('customer_id', $invoice->customer_id ?? '') == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}{{ $c->mobile ? ' (' . $c->mobile . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end gap-4 pb-1">
                                <div class="form-check form-switch">
                                    <input class="form-check-input calc-trigger" type="checkbox" id="tax_inclusive" name="tax_inclusive" value="1" {{ old('tax_inclusive', $invoice->tax_inclusive ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="tax_inclusive">Tax Inclusive</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input calc-trigger" type="checkbox" id="is_interstate" name="is_interstate" value="1" {{ old('is_interstate', $invoice->is_interstate ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_interstate">Interstate (IGST)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Line Items -->
                <div class="card mb-4">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h6 class="fw-bold mb-0">Bill Items</h6>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItemRow('service')">
                                <i class="bx bx-plus"></i> Add Service
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItemRow('product')">
                                <i class="bx bx-plus"></i> Add Product
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="itemsTable">
                            <thead class="table-light small">
                                <tr>
                                    <th style="min-width:210px;">Item / Service</th>
                                    <th style="min-width:130px;">Staff</th>
                                    <th style="width:75px;">Qty</th>
                                    <th style="width:105px;">Price</th>
                                    <th style="width:90px;">Disc</th>
                                    <th style="width:80px;">GST%</th>
                                    <th class="text-end" style="width:100px;">Total</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Split Payments -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">Payments (Split Supported)</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addPaymentRow()">
                            <i class="bx bx-plus"></i> Add Payment
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="paymentsBody"></div>
                        <div class="mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillFullAmount()">
                                <i class="bx bx-wallet me-1"></i> Auto-Fill Grand Total
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="card">
                    <div class="card-body">
                        <label class="form-label fw-semibold">Invoice Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional remarks printed on the bill">{{ old('notes', $invoice->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Column: Live Summary -->
            <div class="col-lg-4">
                <div class="card position-sticky" style="top: 85px;">
                    <div class="card-header"><h6 class="fw-bold mb-0">Bill Summary</h6></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Subtotal</span>
                            <span id="sumSubtotal">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Discount</span>
                            <span class="text-danger" id="sumDiscount">-₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Taxable Amount</span>
                            <span id="sumTaxable">₹0.00</span>
                        </div>
                        <div id="cgstSgstRows">
                            <div class="d-flex justify-content-between mb-1 small">
                                <span class="text-muted">CGST</span>
                                <span id="sumCgst">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">SGST</span>
                                <span id="sumSgst">₹0.00</span>
                            </div>
                        </div>
                        <div id="igstRow" class="d-flex justify-content-between mb-2 small d-none">
                            <span class="text-muted">IGST</span>
                            <span id="sumIgst">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Round Off</span>
                            <span id="sumRound">₹0.00</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold fs-5">Grand Total</span>
                            <span class="fw-bold fs-5 text-primary" id="sumGrand">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Paid Amount</span>
                            <span class="text-success fw-semibold" id="sumPaid">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-4 small">
                            <span class="text-muted">Due Amount</span>
                            <span class="text-danger fw-semibold" id="sumDue">₹0.00</span>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bx bx-save me-1"></i> {{ $isEdit ? 'Update POS Bill' : 'Save & Finalize Bill' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('script')
<script>
const SERVICES = @json($services);
const PRODUCTS = @json($products);
const STAFFS = @json($staffs);
const INITIAL_ITEMS = @json($existingItems);
const INITIAL_PAYMENTS = @json($existingPayments);

let itemIdx = 0;
let payIdx = 0;
let currentGrandTotal = 0;

function esc(v) {
    return String(v ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function buildCatalogOptions(type, selectedId) {
    const list = type === 'product' ? PRODUCTS : SERVICES;
    let html = `<option value="">-- Select ${type === 'product' ? 'Product' : 'Service'} --</option>`;
    list.forEach(item => {
        const name = type === 'product' ? item.name : item.service_name;
        const price = type === 'product' ? item.selling_price : item.price;
        const hsn = type === 'product' ? (item.hsn_code || '3305') : '999721';
        const sel = String(item.id) === String(selectedId) ? 'selected' : '';
        html += `<option value="${item.id}" data-name="${esc(name)}" data-price="${price}" data-tax="${item.tax_rate ?? 18}" data-hsn="${esc(hsn)}" ${sel}>${esc(name)} (₹${price})</option>`;
    });
    return html;
}

function buildStaffOptions(selectedId) {
    let html = `<option value="">- None -</option>`;
    STAFFS.forEach(s => {
        const name = `${s.first_name} ${s.last_name || ''}`.trim();
        const sel = String(s.id) === String(selectedId) ? 'selected' : '';
        html += `<option value="${s.id}" ${sel}>${esc(name)}</option>`;
    });
    return html;
}

function addItemRow(type, data = null) {
    const i = itemIdx++;
    const itemType = data?.item_type || type || 'service';
    const tr = document.createElement('tr');
    tr.dataset.row = i;
    tr.innerHTML = `
        <td>
            <input type="hidden" name="items[${i}][item_type]" value="${esc(itemType)}">
            <input type="hidden" name="items[${i}][hsn_sac_code]" class="hsn-input" value="${esc(data?.hsn_sac_code || (itemType === 'product' ? '3305' : '999721'))}">
            <select name="items[${i}][item_id]" class="form-select form-select-sm mb-1 catalog-select" onchange="onCatalogPick(this)">
                ${buildCatalogOptions(itemType, data?.item_id)}
            </select>
            <input type="text" name="items[${i}][item_name]" class="form-control form-control-sm name-input" value="${esc(data?.item_name || '')}" placeholder="Item name" required>
        </td>
        <td>
            <select name="items[${i}][staff_id]" class="form-select form-select-sm">
                ${buildStaffOptions(data?.staff_id)}
            </select>
        </td>
        <td><input type="number" step="0.01" min="0.01" name="items[${i}][quantity]" class="form-control form-control-sm qty-input calc-trigger" value="${data?.quantity ?? 1}" required></td>
        <td><input type="number" step="0.01" min="0" name="items[${i}][unit_price]" class="form-control form-control-sm price-input calc-trigger" value="${data?.unit_price ?? 0}" required></td>
        <td><input type="number" step="0.01" min="0" name="items[${i}][discount_amount]" class="form-control form-control-sm disc-input calc-trigger" value="${data?.discount_amount ?? 0}"></td>
        <td>
            <select name="items[${i}][tax_rate]" class="form-select form-select-sm tax-input calc-trigger">
                ${[0,5,12,18,28].map(r => `<option value="${r}" ${Number(data?.tax_rate ?? 18) === r ? 'selected' : ''}>${r}%</option>`).join('')}
            </select>
        </td>
        <td class="text-end fw-semibold small line-total">₹0.00</td>
        <td><button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('tr').remove(); recalc();"><i class="bx bx-x fs-5"></i></button></td>
    `;
    document.getElementById('itemsBody').appendChild(tr);
    recalc();
}

function onCatalogPick(sel) {
    const opt = sel.options[sel.selectedIndex];
    const tr = sel.closest('tr');
    if (opt && opt.value) {
        tr.querySelector('.name-input').value = opt.dataset.name || '';
        tr.querySelector('.price-input').value = opt.dataset.price || 0;
        tr.querySelector('.tax-input').value = Number(opt.dataset.tax ?? 18);
        tr.querySelector('.hsn-input').value = opt.dataset.hsn || '999721';
    }
    recalc();
}

function addPaymentRow(data = null) {
    const i = payIdx++;
    const div = document.createElement('div');
    div.className = 'row g-2 align-items-center mb-2 pay-row';
    div.innerHTML = `
        <div class="col-md-4">
            <select name="payments[${i}][payment_mode]" class="form-select form-select-sm">
                ${['cash','upi','card','bank_transfer','wallet'].map(m => `<option value="${m}" ${(data?.payment_mode || 'cash') === m ? 'selected' : ''}>${m.replace('_',' ').toUpperCase()}</option>`).join('')}
            </select>
        </div>
        <div class="col-md-3">
            <input type="number" step="0.01" min="0" name="payments[${i}][amount]" class="form-control form-control-sm pay-amt calc-trigger" value="${data?.amount ?? ''}" placeholder="Amount">
        </div>
        <div class="col-md-4">
            <input type="text" name="payments[${i}][reference_no]" class="form-control form-control-sm" value="${esc(data?.reference_no || '')}" placeholder="Ref / UTR (optional)">
        </div>
        <div class="col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.pay-row').remove(); recalc();"><i class="bx bx-x fs-5"></i></button>
        </div>
    `;
    document.getElementById('paymentsBody').appendChild(div);
    recalc();
}

function fillFullAmount() {
    const inputs = document.querySelectorAll('.pay-amt');
    if (inputs.length === 0) addPaymentRow();
    const first = document.querySelector('.pay-amt');
    if (first) {
        first.value = currentGrandTotal.toFixed(2);
        recalc();
    }
}

function recalc() {
    const isInterstate = document.getElementById('is_interstate').checked;
    const taxInclusive = document.getElementById('tax_inclusive').checked;

    let subtotal = 0, totalDisc = 0, taxableSum = 0, taxSum = 0;

    document.querySelectorAll('#itemsBody tr').forEach(tr => {
        const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
        const price = parseFloat(tr.querySelector('.price-input').value) || 0;
        const disc = parseFloat(tr.querySelector('.disc-input').value) || 0;
        const rate = parseFloat(tr.querySelector('.tax-input').value) || 0;

        const gross = qty * price;
        const net = Math.max(0, gross - disc);
        let taxable = net, taxAmt = 0, lineTotal = net;

        if (taxInclusive && rate > 0) {
            taxable = net / (1 + rate / 100);
            taxAmt = net - taxable;
            lineTotal = net;
        } else {
            taxable = net;
            taxAmt = taxable * (rate / 100);
            lineTotal = taxable + taxAmt;
        }

        subtotal += gross;
        totalDisc += disc;
        taxableSum += taxable;
        taxSum += taxAmt;
        tr.querySelector('.line-total').textContent = '₹' + lineTotal.toFixed(2);
    });

    const rawGrand = taxableSum + taxSum;
    const grand = Math.round(rawGrand);
    const roundOff = grand - rawGrand;
    currentGrandTotal = grand;

    let paid = 0;
    document.querySelectorAll('.pay-amt').forEach(inp => paid += parseFloat(inp.value) || 0);
    const due = Math.max(0, grand - paid);

    document.getElementById('sumSubtotal').textContent = '₹' + subtotal.toFixed(2);
    document.getElementById('sumDiscount').textContent = '-₹' + totalDisc.toFixed(2);
    document.getElementById('sumTaxable').textContent = '₹' + taxableSum.toFixed(2);
    document.getElementById('cgstSgstRows').classList.toggle('d-none', isInterstate);
    document.getElementById('igstRow').classList.toggle('d-none', !isInterstate);
    document.getElementById('sumCgst').textContent = '₹' + (taxSum / 2).toFixed(2);
    document.getElementById('sumSgst').textContent = '₹' + (taxSum / 2).toFixed(2);
    document.getElementById('sumIgst').textContent = '₹' + taxSum.toFixed(2);
    document.getElementById('sumRound').textContent = '₹' + roundOff.toFixed(2);
    document.getElementById('sumGrand').textContent = '₹' + grand.toFixed(2);
    document.getElementById('sumPaid').textContent = '₹' + paid.toFixed(2);
    document.getElementById('sumDue').textContent = '₹' + due.toFixed(2);
}

document.addEventListener('input', e => {
    if (e.target.classList.contains('calc-trigger')) recalc();
});
document.addEventListener('change', e => {
    if (e.target.classList.contains('calc-trigger')) recalc();
});

INITIAL_ITEMS.forEach(item => addItemRow(item.item_type, item));
INITIAL_PAYMENTS.forEach(pay => addPaymentRow(pay));
recalc();
</script>
@endsection
