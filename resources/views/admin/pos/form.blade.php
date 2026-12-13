@extends('admin.layouts.app')

@section('style')
<style>
.pos-form-shell .pos-section-card {
    border: 1px solid rgba(183, 110, 121, 0.22);
    border-radius: 16px;
    box-shadow: 0 6px 22px rgba(68, 52, 58, 0.05);
    overflow: hidden;
    background: #ffffff;
}
.pos-form-shell .pos-section-header {
    padding: 0.95rem 1.25rem;
    background: #fbf7f5;
    border-bottom: 1px solid rgba(183, 110, 121, 0.16);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.pos-form-shell .pos-section-title {
    margin: 0;
    font-weight: 700;
    font-size: 0.95rem;
    color: #332A2D;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}
.pos-form-shell .pos-section-title i {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: rgba(183, 110, 121, 0.14);
    color: #9F5964;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
}
.pos-form-shell .pos-item-card {
    background: #fcfaf9;
    border: 1px solid rgba(183, 110, 121, 0.2);
    border-radius: 12px;
    padding: 0.9rem 1rem;
    margin-bottom: 0.75rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.pos-form-shell .pos-item-card:hover {
    border-color: rgba(183, 110, 121, 0.45);
    box-shadow: 0 4px 12px rgba(183, 110, 121, 0.08);
}
.pos-form-shell .pos-type-pill {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.22rem 0.6rem;
    border-radius: 999px;
}
.pos-form-shell .pos-type-service {
    background: rgba(183, 110, 121, 0.15);
    color: #9F5964;
}
.pos-form-shell .pos-type-product {
    background: rgba(57, 134, 106, 0.14);
    color: #2B6D55;
}
.pos-form-shell .pos-type-item {
    background: rgba(214, 155, 67, 0.16);
    color: #9A6B1C;
}
.pos-form-shell .pos-line-total-box {
    background: #ffffff;
    border: 1px dashed rgba(183, 110, 121, 0.4);
    border-radius: 8px;
    padding: 0.38rem 0.6rem;
    font-weight: 700;
    color: #332A2D;
    text-align: right;
    font-size: 0.92rem;
}
.pos-form-shell .pos-pay-row {
    background: #fcfaf9;
    border: 1px solid rgba(183, 110, 121, 0.18);
    border-radius: 10px;
    padding: 0.7rem 0.85rem;
    margin-bottom: 0.65rem;
}
.pos-form-shell .pos-summary-card {
    border: 1px solid rgba(183, 110, 121, 0.28);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 10px 28px rgba(68, 52, 58, 0.1);
    background: #ffffff;
}
.pos-form-shell .pos-summary-head {
    background: linear-gradient(135deg, #44343A 0%, #5B434C 100%);
    color: #FFFFFF;
    padding: 1.05rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.pos-form-shell .pos-grand-box {
    background: linear-gradient(135deg, rgba(183, 110, 121, 0.11) 0%, rgba(232, 199, 184, 0.22) 100%);
    border: 1px solid rgba(183, 110, 121, 0.26);
    border-radius: 12px;
    padding: 0.85rem 1rem;
}
.pos-form-shell .pos-save-btn {
    background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%) !important;
    border: none !important;
    color: #ffffff !important;
    font-weight: 700;
    letter-spacing: 0.01em;
    border-radius: 10px;
    padding: 0.78rem 1rem;
    box-shadow: 0 6px 18px rgba(183, 110, 121, 0.32) !important;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.pos-form-shell .pos-save-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 22px rgba(183, 110, 121, 0.4) !important;
}
.pos-form-shell .form-label-sm {
    font-size: 0.74rem;
    font-weight: 600;
    color: #6B5B60;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 0.28rem;
}
.pos-form-shell .pos-remove-btn {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid rgba(239, 68, 68, 0.22);
    background: rgba(239, 68, 68, 0.06);
    color: #dc2626;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    transition: all 0.15s ease;
}
.pos-form-shell .pos-remove-btn:hover {
    background: #dc2626;
    color: #ffffff;
}
</style>
@endsection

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

<div class="container-fluid flex-grow-1 container-p-y pos-form-shell">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-receipt"></i> {{ $isEdit ? 'Edit Invoice' : 'New Invoice' }}
                </span>
                <h3 class="gf-dash-hero-title mb-1">
                    {{ $isEdit ? 'Edit POS Bill — ' . $invoice->invoice_number : 'Create New POS Bill' }}
                </h3>
                <p class="gf-dash-hero-sub mb-0">Add services or products, assign stylists, apply GST &amp; record split payments.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($isEdit)
                    <a href="{{ route('admin.pos.invoices.pdf', $invoice->id) }}" target="_blank" class="btn btn-sm px-3 py-2 text-white" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(232,199,184,0.4);">
                        <i class="bx bxs-file-pdf me-1"></i> Download PDF
                    </a>
                @endif
                <a href="{{ route('admin.erp.pos.index') }}" class="btn btn-light fw-semibold" style="color: #44343A;">
                    <i class="bx bx-arrow-back me-1"></i> Back to Invoices
                </a>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <div class="fw-semibold mb-1"><i class="bx bx-error-circle me-1"></i> Please fix the following errors:</div>
            <ul class="mb-0 small ps-3">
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
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- 1. Bill Details -->
                <div class="pos-section-card mb-4">
                    <div class="pos-section-header">
                        <h6 class="pos-section-title"><i class="bx bx-user-pin"></i> Customer &amp; Bill Details</h6>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input calc-trigger" type="checkbox" id="tax_inclusive" name="tax_inclusive" value="1" {{ old('tax_inclusive', $invoice->tax_inclusive ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="tax_inclusive">Tax Inclusive</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input calc-trigger" type="checkbox" id="is_interstate" name="is_interstate" value="1" {{ old('is_interstate', $invoice->is_interstate ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="is_interstate">Interstate (IGST)</label>
                            </div>
                        </div>
                    </div>
                    <div class="p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label-sm">Customer</label>
                                <select name="customer_id" id="customerSelect" class="form-select">
                                    <option value="">Walk-in Customer</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ old('customer_id', $invoice->customer_id ?? '') == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}{{ $c->mobile ? ' — ' . $c->mobile : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label-sm">Branch <span class="text-danger">*</span></label>
                                <select name="branch_id" class="form-select" required>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}" {{ old('branch_id', $invoice->branch_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-sm">Invoice Date <span class="text-danger">*</span></label>
                                <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $isEdit ? optional($invoice->invoice_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-sm">Bill Type</label>
                                <select name="billing_type" class="form-select">
                                    @foreach(['service' => 'Service', 'product' => 'Product', 'mixed' => 'Mixed'] as $bt => $label)
                                        <option value="{{ $bt }}" {{ old('billing_type', $invoice->billing_type ?? 'service') === $bt ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Line Items -->
                <div class="pos-section-card mb-4">
                    <div class="pos-section-header">
                        <h6 class="pos-section-title">
                            <i class="bx bx-cart-alt"></i> Bill Items
                            <span class="badge bg-label-primary rounded-pill ms-1" id="itemCountBadge">0</span>
                        </h6>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-primary" onclick="addItemRow('service')">
                                <i class="bx bx-plus me-1"></i> Add Service
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItemRow('product')">
                                <i class="bx bx-plus me-1"></i> Add Product
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItemRow('item')">
                                <i class="bx bx-plus me-1"></i> Add Item
                            </button>
                        </div>
                    </div>
                    <div class="p-3 p-md-4">
                        <div id="itemsBody"></div>
                        <div id="itemsEmpty" class="text-center py-4 text-muted d-none">
                            <i class="bx bx-receipt fs-1 opacity-50 d-block mb-2"></i>
                            <div class="small">No items added yet. Click <strong>Add Service</strong> or <strong>Add Product</strong> above.</div>
                        </div>
                    </div>
                </div>

                <!-- 3. Split Payments -->
                <div class="pos-section-card mb-4">
                    <div class="pos-section-header">
                        <h6 class="pos-section-title"><i class="bx bx-wallet"></i> Payments (Split Supported)</h6>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillBalanceDue()">
                                <i class="bx bx-check-double me-1"></i> Fill Balance Due
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addPaymentRow()">
                                <i class="bx bx-plus me-1"></i> Add Payment
                            </button>
                        </div>
                    </div>
                    <div class="p-3 p-md-4">
                        <div id="paymentsBody"></div>
                    </div>
                </div>

                <!-- 4. Notes -->
                <div class="pos-section-card">
                    <div class="pos-section-header">
                        <h6 class="pos-section-title"><i class="bx bx-note"></i> Invoice Notes</h6>
                    </div>
                    <div class="p-3 p-md-4">
                        <textarea name="notes" class="form-control" rows="2" placeholder="Thank you for visiting Glamora! (Optional remarks printed on the invoice)">{{ old('notes', $invoice->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sticky Summary -->
            <div class="col-lg-4">
                <div class="pos-summary-card position-sticky" style="top: 86px;">
                    <div class="pos-summary-head">
                        <div>
                            <div class="small text-white-50 text-uppercase" style="font-size:0.7rem;letter-spacing:0.06em;">Live GST Calculation</div>
                            <h6 class="mb-0 fw-bold text-white">Bill Summary</h6>
                        </div>
                        <span id="statusPill" class="badge bg-danger text-uppercase px-3 py-2">Unpaid</span>
                    </div>
                    <div class="p-3 p-md-4">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold" id="sumSubtotal">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Discount</span>
                            <span class="fw-semibold text-danger" id="sumDiscount">-₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Taxable Amount</span>
                            <span class="fw-semibold" id="sumTaxable">₹0.00</span>
                        </div>

                        <div class="border-top border-bottom py-2 my-2">
                            <div id="cgstSgstRows">
                                <div class="d-flex justify-content-between mb-1 small">
                                    <span class="text-muted">CGST</span>
                                    <span id="sumCgst">₹0.00</span>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span class="text-muted">SGST</span>
                                    <span id="sumSgst">₹0.00</span>
                                </div>
                            </div>
                            <div id="igstRow" class="d-flex justify-content-between small d-none">
                                <span class="text-muted">IGST</span>
                                <span id="sumIgst">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mt-1 small">
                                <span class="text-muted">Round Off</span>
                                <span id="sumRound">₹0.00</span>
                            </div>
                        </div>

                        <div class="pos-grand-box d-flex justify-content-between align-items-center my-3">
                            <span class="fw-bold" style="color:#332A2D;">Grand Total</span>
                            <span class="fw-bold fs-4 text-primary" id="sumGrand">₹0.00</span>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="p-2 rounded text-center" style="background: rgba(57,134,106,0.1); border:1px solid rgba(57,134,106,0.2);">
                                    <div class="text-muted" style="font-size:0.7rem;">PAID</div>
                                    <div class="fw-bold text-success" id="sumPaid">₹0.00</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded text-center" style="background: rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.18);">
                                    <div class="text-muted" style="font-size:0.7rem;">DUE</div>
                                    <div class="fw-bold text-danger" id="sumDue">₹0.00</div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn pos-save-btn w-100 mb-2">
                            <i class="bx bx-save me-1"></i> {{ $isEdit ? 'Update POS Bill' : 'Save & Finalize Bill' }}
                        </button>
                        <a href="{{ route('admin.erp.pos.index') }}" class="btn btn-outline-secondary w-100 btn-sm">
                            Cancel
                        </a>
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
const MASTER_ITEMS = @json($masterItems);
const STAFFS = @json($staffs);
const INITIAL_ITEMS = @json($existingItems);
const INITIAL_PAYMENTS = @json($existingPayments);

let itemIdx = 0;
let payIdx = 0;
let currentGrandTotal = 0;
let currentPaidTotal = 0;

function esc(v) {
    return String(v ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function buildCatalogOptions(type, selectedId) {
    if (type === 'item') {
        let html = `<option value="">-- Choose Item --</option>`;
        MASTER_ITEMS.forEach(item => {
            const sel = String(item.id) === String(selectedId) ? 'selected' : '';
            html += `<option value="${item.id}" data-name="${esc(item.name)}" data-price="0" data-tax="18" data-hsn="9997" ${sel}>${esc(item.name)}</option>`;
        });
        return html;
    }
    const list = type === 'product' ? PRODUCTS : SERVICES;
    let html = `<option value="">-- Choose ${type === 'product' ? 'Product' : 'Service'} --</option>`;
    list.forEach(item => {
        const name = type === 'product' ? item.name : item.service_name;
        const price = type === 'product' ? item.selling_price : item.price;
        const hsn = type === 'product' ? (item.hsn_code || '3305') : '999721';
        const sel = String(item.id) === String(selectedId) ? 'selected' : '';
        html += `<option value="${item.id}" data-name="${esc(name)}" data-price="${price}" data-tax="${item.tax_rate ?? 18}" data-hsn="${esc(hsn)}" ${sel}>${esc(name)} — ₹${price}</option>`;
    });
    return html;
}

function buildStaffOptions(selectedId) {
    let html = `<option value="">No Staff</option>`;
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
    const pillClass = itemType === 'product' ? 'pos-type-product' : (itemType === 'item' ? 'pos-type-item' : 'pos-type-service');
    const pillIcon = itemType === 'product' ? 'bx-box' : (itemType === 'item' ? 'bx-purchase-tag' : 'bx-spa');
    const typeLabel = itemType === 'product' ? 'Product' : (itemType === 'item' ? 'Item' : 'Service');

    const card = document.createElement('div');
    card.className = 'pos-item-card';
    card.dataset.row = i;
    card.innerHTML = `
        <input type="hidden" name="items[${i}][item_type]" value="${esc(itemType)}">
        <input type="hidden" name="items[${i}][hsn_sac_code]" class="hsn-input" value="${esc(data?.hsn_sac_code || (itemType === 'product' ? '3305' : (itemType === 'item' ? '9997' : '999721')))}">

        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="pos-type-pill ${pillClass}"><i class="bx ${pillIcon} me-1"></i>${esc(typeLabel)}</span>
            <button type="button" class="pos-remove-btn" title="Remove Item" onclick="this.closest('.pos-item-card').remove(); recalc();">
                <i class="bx bx-trash"></i>
            </button>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-md-5">
                <label class="form-label-sm">Select ${esc(typeLabel)}</label>
                <select name="items[${i}][item_id]" class="form-select form-select-sm catalog-select">
                    ${buildCatalogOptions(itemType, data?.item_id)}
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label-sm">Item Name <span class="text-danger">*</span></label>
                <input type="text" name="items[${i}][item_name]" class="form-control form-control-sm name-input" value="${esc(data?.item_name || '')}" placeholder="Auto-filled on select" required>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">Staff / Stylist</label>
                <select name="items[${i}][staff_id]" class="form-select form-select-sm staff-select">
                    ${buildStaffOptions(data?.staff_id)}
                </select>
            </div>
        </div>

        <div class="row g-2 align-items-end">
            <div class="col-4 col-md-2">
                <label class="form-label-sm">Qty</label>
                <input type="number" step="0.01" min="0.01" name="items[${i}][quantity]" class="form-control form-control-sm qty-input calc-trigger" value="${data?.quantity ?? 1}" required>
            </div>
            <div class="col-4 col-md-3">
                <label class="form-label-sm">Unit Price (₹)</label>
                <input type="number" step="0.01" min="0" name="items[${i}][unit_price]" class="form-control form-control-sm price-input calc-trigger" value="${data?.unit_price ?? 0}" required>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label-sm">Discount (₹)</label>
                <input type="number" step="0.01" min="0" name="items[${i}][discount_amount]" class="form-control form-control-sm disc-input calc-trigger" value="${data?.discount_amount ?? 0}">
            </div>
            <div class="col-5 col-md-2">
                <label class="form-label-sm">GST Rate</label>
                <select name="items[${i}][tax_rate]" class="form-select form-select-sm tax-input calc-trigger">
                    ${[0,5,12,18,28].map(r => `<option value="${r}" ${Number(data?.tax_rate ?? 18) === r ? 'selected' : ''}>${r}%</option>`).join('')}
                </select>
            </div>
            <div class="col-7 col-md-3">
                <label class="form-label-sm">Line Total</label>
                <div class="pos-line-total-box line-total">₹0.00</div>
            </div>
        </div>
    `;
    document.getElementById('itemsBody').appendChild(card);

    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        const $cat = jQuery(card).find('.catalog-select');
        $cat.select2({
            width: '100%',
            placeholder: itemType === 'product' ? 'Search & select product...' : (itemType === 'item' ? 'Search & select item...' : 'Search & select service...'),
            allowClear: true
        }).on('change select2:select', function () {
            onCatalogPick(this);
        });

        jQuery(card).find('.staff-select').select2({
            width: '100%',
            placeholder: 'No Staff',
            allowClear: true
        });
    } else {
        card.querySelector('.catalog-select').addEventListener('change', function () {
            onCatalogPick(this);
        });
    }

    recalc();
}

function onCatalogPick(sel) {
    const opt = sel.options[sel.selectedIndex];
    const card = sel.closest('.pos-item-card');
    if (opt && opt.value) {
        card.querySelector('.name-input').value = opt.dataset.name || '';
        card.querySelector('.price-input').value = opt.dataset.price || 0;
        card.querySelector('.tax-input').value = Number(opt.dataset.tax ?? 18);
        card.querySelector('.hsn-input').value = opt.dataset.hsn || '999721';
    }
    recalc();
}

function addPaymentRow(data = null) {
    const i = payIdx++;
    const div = document.createElement('div');
    div.className = 'pos-pay-row pay-row';
    div.innerHTML = `
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label-sm">Payment Mode</label>
                <select name="payments[${i}][payment_mode]" class="form-select form-select-sm">
                    ${['cash','upi','card','bank_transfer','wallet'].map(m => `<option value="${m}" ${(data?.payment_mode || 'cash') === m ? 'selected' : ''}>${m.replace('_',' ').toUpperCase()}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label-sm">Amount (₹)</label>
                <input type="number" step="0.01" min="0" name="payments[${i}][amount]" class="form-control form-control-sm pay-amt calc-trigger" value="${data?.amount ?? ''}" placeholder="0.00">
            </div>
            <div class="col-md-4">
                <label class="form-label-sm">Reference / UTR</label>
                <input type="text" name="payments[${i}][reference_no]" class="form-control form-control-sm" value="${esc(data?.reference_no || '')}" placeholder="Optional ref no.">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="pos-remove-btn" title="Remove Payment" onclick="this.closest('.pay-row').remove(); recalc();">
                    <i class="bx bx-x fs-5"></i>
                </button>
            </div>
        </div>
    `;
    document.getElementById('paymentsBody').appendChild(div);
    recalc();
}

function fillBalanceDue() {
    const emptyInput = Array.from(document.querySelectorAll('.pay-amt')).find(inp => !inp.value || parseFloat(inp.value) === 0);
    const due = Math.max(0, currentGrandTotal - currentPaidTotal);
    if (emptyInput) {
        emptyInput.value = due.toFixed(2);
    } else if (due > 0) {
        addPaymentRow({ payment_mode: 'upi', amount: due.toFixed(2) });
    }
    recalc();
}

function recalc() {
    const isInterstate = document.getElementById('is_interstate').checked;
    const taxInclusive = document.getElementById('tax_inclusive').checked;
    const cards = document.querySelectorAll('#itemsBody .pos-item-card');

    document.getElementById('itemCountBadge').textContent = cards.length;
    document.getElementById('itemsEmpty').classList.toggle('d-none', cards.length > 0);

    let subtotal = 0, totalDisc = 0, taxableSum = 0, taxSum = 0;

    cards.forEach(card => {
        const qty = parseFloat(card.querySelector('.qty-input').value) || 0;
        const price = parseFloat(card.querySelector('.price-input').value) || 0;
        const disc = parseFloat(card.querySelector('.disc-input').value) || 0;
        const rate = parseFloat(card.querySelector('.tax-input').value) || 0;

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
        card.querySelector('.line-total').textContent = '₹' + lineTotal.toFixed(2);
    });

    const rawGrand = taxableSum + taxSum;
    const grand = Math.round(rawGrand);
    const roundOff = grand - rawGrand;
    currentGrandTotal = grand;

    let paid = 0;
    document.querySelectorAll('.pay-amt').forEach(inp => paid += parseFloat(inp.value) || 0);
    currentPaidTotal = paid;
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

    const pill = document.getElementById('statusPill');
    if (grand > 0 && paid >= grand) {
        pill.textContent = 'Paid';
        pill.className = 'badge bg-success text-uppercase px-3 py-2';
    } else if (paid > 0) {
        pill.textContent = 'Partial';
        pill.className = 'badge bg-warning text-dark text-uppercase px-3 py-2';
    } else {
        pill.textContent = 'Unpaid';
        pill.className = 'badge bg-danger text-uppercase px-3 py-2';
    }
}

document.addEventListener('input', e => {
    if (e.target.classList.contains('calc-trigger')) recalc();
});
document.addEventListener('change', e => {
    if (e.target.classList.contains('calc-trigger')) recalc();
});

if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
    jQuery('#customerSelect').select2({ width: '100%', placeholder: 'Walk-in Customer' });
}

INITIAL_ITEMS.forEach(item => addItemRow(item.item_type, item));
INITIAL_PAYMENTS.forEach(pay => addPaymentRow(pay));
recalc();
</script>
@endsection
