@extends('admin.layouts.app')

@section('style')
<style>
.npos-wrap {
    padding: 0.75rem 1rem 1.25rem;
}
.npos-shell {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(350px, 1fr);
    gap: 1rem;
    align-items: start;
}
@media (max-width: 1199.98px) {
    .npos-shell { grid-template-columns: 1fr; }
}

/* Top Terminal Bar */
.npos-topbar {
    background: #FFFFFF;
    border: 1px solid rgba(183, 110, 121, 0.22);
    border-radius: 14px;
    padding: 0.65rem 1rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.9rem;
    box-shadow: 0 3px 14px rgba(68, 52, 58, 0.04);
}
.npos-brand-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}
.npos-status-pill {
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.32rem 0.7rem;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.npos-status-open {
    background: rgba(57, 134, 106, 0.13);
    color: #2B6D55;
}

/* Left Panel */
.npos-left {
    background: #FBF9F8;
    border: 1px solid rgba(183, 110, 121, 0.2);
    border-radius: 16px;
    padding: 1rem;
    box-shadow: 0 4px 18px rgba(68, 52, 58, 0.04);
}
.npos-search-row {
    display: flex;
    gap: 0.6rem;
    align-items: center;
    margin-bottom: 0.85rem;
}
.npos-search-box {
    flex: 1;
    position: relative;
}
.npos-search-box input {
    padding-left: 2.5rem;
    padding-right: 2.2rem;
    height: 44px;
    border-radius: 10px;
    border: 1px solid rgba(183, 110, 121, 0.28);
    background: #FFFFFF;
    font-size: 0.9rem;
}
.npos-search-box .bx-barcode-reader {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: #9F5964;
    font-size: 1.2rem;
}
.npos-kbd {
    position: absolute;
    right: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    background: #F2ECE9;
    color: #6B5B60;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    border: 1px solid rgba(183, 110, 121, 0.2);
}
.npos-custom-btn {
    height: 44px;
    white-space: nowrap;
    border-radius: 10px;
    background: #2C2327;
    color: #fff;
    border: none;
    font-weight: 600;
    font-size: 0.84rem;
    padding: 0 1rem;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    transition: background 0.15s ease;
}
.npos-custom-btn:hover { background: #44343A; color: #fff; }

/* Category Pills */
.npos-cats {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin-bottom: 0.9rem;
}
.npos-cat-pill {
    border: 1px solid rgba(183, 110, 121, 0.24);
    background: #FFFFFF;
    color: #5A4B50;
    font-size: 0.8rem;
    font-weight: 600;
    padding: 0.38rem 0.9rem;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.npos-cat-pill:hover {
    border-color: #B76E79;
    color: #9F5964;
}
.npos-cat-pill.active {
    background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%);
    color: #FFFFFF;
    border-color: transparent;
    box-shadow: 0 4px 12px rgba(183, 110, 121, 0.3);
}

/* Product Grid */
.npos-meta-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.78rem;
    color: #6B5B60;
    margin-bottom: 0.7rem;
}
.npos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
    gap: 0.75rem;
    max-height: 60vh;
    overflow-y: auto;
    padding: 0.2rem 0.15rem 0.4rem;
}
.npos-pcard {
    position: relative;
    background: #FFFFFF;
    border: 1px solid rgba(183, 110, 121, 0.18);
    border-radius: 13px;
    padding: 0.8rem;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 148px;
    transition: all 0.15s ease;
    user-select: none;
}
.npos-pcard:hover {
    border-color: #B76E79;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(183, 110, 121, 0.14);
}
.npos-pcard.in-cart {
    border-color: #B76E79;
    box-shadow: 0 0 0 2px rgba(183, 110, 121, 0.2);
}
.npos-pcard.out-stock {
    opacity: 0.68;
}
.npos-qty-badge {
    position: absolute;
    top: -7px;
    right: -7px;
    min-width: 24px;
    height: 24px;
    border-radius: 999px;
    background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 6px;
    box-shadow: 0 3px 8px rgba(183, 110, 121, 0.4);
}
.npos-pcard-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
}
.npos-picon {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
}
.npos-psku {
    font-size: 0.66rem;
    color: #8E7F84;
    font-weight: 600;
    text-transform: uppercase;
}
.npos-pname {
    font-size: 0.85rem;
    font-weight: 700;
    color: #2E2529;
    line-height: 1.28;
    margin-bottom: 0.65rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.npos-pfoot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.3rem;
}
.npos-pprice {
    font-size: 0.9rem;
    font-weight: 800;
    color: #9F5964;
}
.npos-stock {
    font-size: 0.66rem;
    font-weight: 700;
    padding: 0.18rem 0.48rem;
    border-radius: 6px;
    white-space: nowrap;
}
.npos-stock-ok { background: rgba(57, 134, 106, 0.14); color: #2B6D55; }
.npos-stock-low { background: rgba(214, 155, 67, 0.18); color: #9A6B1C; }
.npos-stock-out { background: rgba(239, 68, 68, 0.13); color: #C53030; }

/* Right Panel: Cart */
.npos-right {
    background: #FFFFFF;
    border: 1px solid rgba(183, 110, 121, 0.25);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 26px rgba(68, 52, 58, 0.08);
    display: flex;
    flex-direction: column;
    position: sticky;
    top: 78px;
    max-height: calc(100vh - 96px);
}
.npos-cust-bar {
    padding: 0.75rem 0.9rem;
    background: #FBF7F5;
    border-bottom: 1px solid rgba(183, 110, 121, 0.16);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.npos-order-head {
    padding: 0.65rem 1rem;
    border-bottom: 1px solid rgba(183, 110, 121, 0.14);
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.76rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #5A4B50;
}
.npos-cart-list {
    flex: 1;
    overflow-y: auto;
    padding: 0.7rem 0.85rem;
    min-height: 170px;
}
.npos-cart-item {
    border: 1px solid rgba(183, 110, 121, 0.18);
    border-radius: 11px;
    padding: 0.65rem 0.75rem;
    margin-bottom: 0.6rem;
    background: #FCFAF9;
}
.npos-ci-title {
    font-size: 0.86rem;
    font-weight: 700;
    color: #2E2529;
}
.npos-ci-meta {
    font-size: 0.72rem;
    color: #847479;
}
.npos-stepper {
    display: inline-flex;
    align-items: center;
    border: 1px solid rgba(183, 110, 121, 0.28);
    border-radius: 8px;
    background: #fff;
    overflow: hidden;
}
.npos-stepper button {
    border: none;
    background: transparent;
    width: 28px;
    height: 28px;
    font-weight: 700;
    color: #5A4B50;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.npos-stepper button:hover { background: rgba(183, 110, 121, 0.12); color: #9F5964; }
.npos-stepper input {
    width: 38px;
    height: 28px;
    border: none;
    text-align: center;
    font-weight: 700;
    font-size: 0.82rem;
    padding: 0;
    outline: none;
}
.npos-disc-box {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.74rem;
    color: #6B5B60;
}
.npos-disc-box input {
    width: 56px;
    height: 28px;
    font-size: 0.78rem;
    text-align: right;
    padding: 0 0.4rem;
    border-radius: 7px;
    border: 1px solid rgba(183, 110, 121, 0.26);
}
.npos-ci-total {
    font-size: 0.92rem;
    font-weight: 800;
    color: #2E2529;
}
.npos-ci-strike {
    font-size: 0.72rem;
    color: #9A8B90;
    text-decoration: line-through;
    display: block;
    line-height: 1;
}
.npos-remove-x {
    border: none;
    background: transparent;
    color: #B49DA3;
    cursor: pointer;
    font-size: 1.1rem;
    padding: 0;
    line-height: 1;
}
.npos-remove-x:hover { color: #dc2626; }

/* Bottom Checkout Dock */
.npos-dock {
    border-top: 1px solid rgba(183, 110, 121, 0.2);
    background: #FFFFFF;
    padding: 0.85rem 0.95rem 0.95rem;
}
.npos-charge-btn {
    background: linear-gradient(135deg, #39866A 0%, #2B6D55 100%) !important;
    border: none !important;
    color: #FFFFFF !important;
    font-weight: 700;
    font-size: 0.94rem;
    border-radius: 10px;
    padding: 0.72rem 1rem;
    box-shadow: 0 5px 16px rgba(57, 134, 106, 0.3) !important;
}
.npos-charge-btn:hover { filter: brightness(1.04); color: #fff !important; }
.npos-clear-btn {
    border-radius: 10px;
    font-weight: 600;
    padding: 0.72rem 0.9rem;
    white-space: nowrap;
}
</style>
@endsection

@section('content')
@php
    $isEdit = !is_null($invoice);
    $initialCart = $isEdit
        ? $invoice->items->map(fn ($it) => [
            'item_type' => $it->item_type ?: 'product',
            'item_id' => $it->item_id,
            'item_name' => $it->item_name,
            'sku' => $it->hsn_sac_code ?: 'ITEM',
            'hsn_sac_code' => $it->hsn_sac_code ?: '3305',
            'staff_id' => $it->staff_id,
            'quantity' => (float) $it->quantity,
            'unit_price' => (float) $it->unit_price,
            'discount_amount' => (float) $it->discount_amount,
            'tax_rate' => (float) $it->tax_rate,
        ])->values()->toArray()
        : [];
    $firstPay = $isEdit ? $invoice->payments->first() : null;
@endphp

<div class="container-fluid flex-grow-1 npos-wrap">
    <form action="{{ $isEdit ? route('admin.erp.pos.update', $invoice->id) : route('admin.erp.pos.store') }}" method="POST" id="posTerminalForm">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="billing_type" value="product">
        <div id="hiddenItemsContainer"></div>

        <!-- Top Terminal Bar -->
        <div class="npos-topbar">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <span class="npos-brand-icon"><i class="bx bx-store-alt"></i></span>
                    <div>
                        <div class="fw-bold lh-1" style="color:#2E2529;">GlamoraPOS</div>
                        <small class="text-muted" style="font-size:0.72rem;">{{ $isEdit ? 'Editing ' . $invoice->invoice_number : 'Retail Billing Terminal' }}</small>
                    </div>
                </div>
                <select name="branch_id" class="form-select form-select-sm no-select2" style="width:auto; min-width:170px;" required>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ old('branch_id', $invoice->branch_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="invoice_date" class="form-control form-control-sm" style="width:auto;" value="{{ old('invoice_date', $isEdit ? optional($invoice->invoice_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="npos-status-pill npos-status-open"><i class="bx bxs-circle" style="font-size:0.5rem;"></i> Terminal Ready</span>
                @if($isEdit)
                    <a href="{{ route('admin.pos.invoices.pdf', $invoice->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="bx bxs-file-pdf me-1"></i> PDF
                    </a>
                @endif
                <a href="{{ route('admin.erp.pos.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i> Invoices
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small mb-3">
                @foreach($errors->all() as $err) <div>{{ $err }}</div> @endforeach
            </div>
        @endif

        <!-- Split Screen Terminal -->
        <div class="npos-shell">
            <!-- LEFT: Catalog -->
            <div class="npos-left">
                <div class="npos-search-row">
                    <div class="npos-search-box">
                        <i class="bx bx-barcode-reader"></i>
                        <input type="text" id="catalogSearch" class="form-control" placeholder="Scan barcode or search by product name, SKU..." autocomplete="off">
                        <span class="npos-kbd">/</span>
                    </div>
                    <button type="button" class="npos-custom-btn" data-bs-toggle="modal" data-bs-target="#customItemModal">
                        <i class="bx bx-plus"></i> Custom Item
                    </button>
                </div>

                <!-- Category Pills -->
                <div class="npos-cats" id="categoryPills">
                    <button type="button" class="npos-cat-pill active" data-cat="all">All Products</button>
                    @foreach($productCategories as $cat)
                        <button type="button" class="npos-cat-pill" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
                    @endforeach
                </div>

                <div class="npos-meta-line">
                    <span id="productCountLabel">Showing 0 products</span>
                    <span><i class="bx bxs-zap text-warning"></i> Click product to add &bull; Press <strong>Enter</strong> on exact SKU/barcode</span>
                </div>

                <div class="npos-grid" id="productGrid"></div>
            </div>

            <!-- RIGHT: Current Order Cart -->
            <div class="npos-right">
                <div class="npos-cust-bar">
                    <i class="bx bx-user-circle fs-4 text-primary"></i>
                    <div class="flex-grow-1" style="min-width:0;">
                        <select name="customer_id" id="customerSelect" class="form-select form-select-sm">
                            <option value="">Walk-in Customer (General)</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id', $invoice->customer_id ?? '') == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}{{ $c->mobile ? ' — ' . $c->mobile : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="npos-order-head">
                    <div class="d-flex align-items-center gap-2">
                        <span>Current Order</span>
                        <span class="badge bg-label-primary rounded-pill" id="cartItemCount">0 Items</span>
                    </div>
                    <span class="text-muted fw-semibold">{{ $isEdit ? $invoice->invoice_number : 'NEW BILL' }}</span>
                </div>

                <div class="npos-cart-list" id="cartList"></div>

                <!-- Bottom Dock -->
                <div class="npos-dock">
                    <div class="row g-2 mb-2">
                        <div class="col-5">
                            <select name="payments[0][payment_mode]" id="payMode" class="form-select form-select-sm no-select2">
                                @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'bank_transfer' => 'Bank Transfer', 'wallet' => 'Wallet'] as $pm => $label)
                                    <option value="{{ $pm }}" {{ ($firstPay->payment_mode ?? 'cash') === $pm ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-4">
                            <input type="number" step="0.01" min="0" name="payments[0][amount]" id="payAmount" class="form-control form-control-sm" value="{{ $firstPay ? $firstPay->amount : '' }}" placeholder="Paid ₹">
                        </div>
                        <div class="col-3">
                            <input type="text" name="payments[0][reference_no]" class="form-control form-control-sm" value="{{ $firstPay->reference_no ?? '' }}" placeholder="Ref">
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="gstToggle" checked onchange="renderTotals()">
                                <label class="form-check-label small fw-semibold" for="gstToggle" id="gstLabel">GST (18%: 9% CGST + 9% SGST)</label>
                            </div>
                        </div>
                        <a class="small text-primary text-decoration-none" data-bs-toggle="collapse" href="#orderNoteCollapse">
                            <i class="bx bx-note"></i> Order Note
                        </a>
                    </div>

                    <div class="collapse mb-2" id="orderNoteCollapse">
                        <div class="row g-2 mb-1">
                            <div class="col-6">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="tax_inclusive" name="tax_inclusive" value="1" {{ old('tax_inclusive', $invoice->tax_inclusive ?? false) ? 'checked' : '' }} onchange="renderAll()">
                                    <label class="form-check-label small" for="tax_inclusive">Tax Inclusive</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="is_interstate" name="is_interstate" value="1" {{ old('is_interstate', $invoice->is_interstate ?? false) ? 'checked' : '' }} onchange="renderAll()">
                                    <label class="form-check-label small" for="is_interstate">Interstate (IGST)</label>
                                </div>
                            </div>
                        </div>
                        <input type="text" name="notes" class="form-control form-control-sm" value="{{ old('notes', $invoice->notes ?? '') }}" placeholder="Optional order note...">
                    </div>

                    <div class="border-top pt-2 mb-2 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold" id="sumSubtotal">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-success">Total Discount</span>
                            <span class="text-success fw-semibold" id="sumDiscount">-₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted" id="taxRowLabel">Tax (CGST 9% + SGST 9%)</span>
                            <span class="fw-semibold" id="sumTax">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1 d-none" id="commSummaryRow">
                            <span class="text-muted"><i class="bx bx-coin-stack text-warning me-1"></i>Staff Commission</span>
                            <span class="fw-semibold text-primary" id="sumComm">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">
                            <span class="fw-bold fs-6" style="color:#2E2529;">Grand Total</span>
                            <span class="fw-bold fs-4 text-primary" id="sumGrand">₹0.00</span>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-danger npos-clear-btn" onclick="clearCart()">
                            <i class="bx bx-trash me-1"></i> Clear
                        </button>
                        <button type="submit" class="btn npos-charge-btn flex-grow-1" id="chargeBtn">
                            <i class="bx bx-credit-card me-1"></i> {{ $isEdit ? 'Update Sale' : 'Charge / Complete Sale' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Custom Item Modal -->
<div class="modal fade" id="customItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Custom Product</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Product Name *</label>
                    <input type="text" id="customName" class="form-control form-control-sm" placeholder="e.g. Hair Clips Pack">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small">Price (₹) *</label>
                        <input type="number" step="0.01" min="0" id="customPrice" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">GST %</label>
                        <select id="customTax" class="form-select form-select-sm no-select2">
                            <option value="0">0%</option>
                            <option value="5">5%</option>
                            <option value="12">12%</option>
                            <option value="18" selected>18%</option>
                            <option value="28">28%</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-primary w-100" onclick="addCustomItem()">Add to Order</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
const PRODUCTS = @json($products);
const STAFFS = @json($staffs);
const COMMISSION_RULES = @json($commissionRules);
const INITIAL_CART = @json($initialCart);
const IS_EDIT = @json($isEdit);

function resolveCommRule(itemType, itemId, staffId) {
    if (!staffId) return null;
    const scope = itemType === 'service' ? 'service' : 'product';
    const idCol = scope === 'service' ? 'service_id' : 'product_id';
    return COMMISSION_RULES.find(r => r.rule_scope === scope && String(r[idCol]) === String(itemId) && String(r.staff_id) === String(staffId))
        || COMMISSION_RULES.find(r => r.rule_scope === scope && String(r[idCol]) === String(itemId) && !r.staff_id)
        || COMMISSION_RULES.find(r => r.rule_scope === scope && !r[idCol] && String(r.staff_id) === String(staffId))
        || COMMISSION_RULES.find(r => r.rule_scope === scope && !r[idCol] && !r.staff_id)
        || null;
}

function calcItemCommission(item) {
    const rule = resolveCommRule(item.item_type, item.item_id, item.staff_id);
    if (!rule) return { amount: 0, label: '' };
    const gross = Number(item.quantity) * Number(item.unit_price);
    const net = Math.max(0, gross - Number(item.discount_amount || 0));
    const base = Number(rule.apply_on_discounted_amount) ? net : gross;
    const val = Number(rule.value || 0);
    const amount = rule.calculation_type === 'flat' ? val * Number(item.quantity) : base * (val / 100);
    const label = rule.calculation_type === 'flat' ? `₹${val}/qty` : `${val}%`;
    return { amount, label };
}

const ICON_COLORS = [
    { bg: 'rgba(183, 110, 121, 0.14)', fg: '#9F5964', icon: 'bx-droplet' },
    { bg: 'rgba(57, 134, 106, 0.14)', fg: '#2B6D55', icon: 'bx-spa' },
    { bg: 'rgba(214, 155, 67, 0.16)', fg: '#9A6B1C', icon: 'bx-spray-can' },
    { bg: 'rgba(99, 102, 241, 0.13)', fg: '#4F46E5', icon: 'bx-package' },
];

let activeCat = 'all';
let searchTerm = '';
let cart = INITIAL_CART.map((c, idx) => ({ ...c, key: 'init_' + idx + '_' + (c.item_id || c.item_name) }));
let payAutoMode = !IS_EDIT;

function esc(v) {
    return String(v ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function getCartQtyForProduct(productId) {
    return cart.filter(i => String(i.item_id) === String(productId) && i.item_type === 'product')
        .reduce((s, i) => s + Number(i.quantity || 0), 0);
}

function renderCatalog() {
    const grid = document.getElementById('productGrid');
    const q = searchTerm.trim().toLowerCase();
    const filtered = PRODUCTS.filter(p => {
        const matchCat = activeCat === 'all' || String(p.category_id) === String(activeCat);
        const matchQ = !q ||
            String(p.name || '').toLowerCase().includes(q) ||
            String(p.sku || '').toLowerCase().includes(q) ||
            String(p.barcode || '').toLowerCase().includes(q);
        return matchCat && matchQ;
    });

    document.getElementById('productCountLabel').textContent = `Showing ${filtered.length} product${filtered.length === 1 ? '' : 's'}`;

    if (!filtered.length) {
        grid.innerHTML = `<div class="text-center text-muted py-5" style="grid-column:1/-1;"><i class="bx bx-search-alt fs-1 opacity-50 d-block mb-1"></i>No products match your search.</div>`;
        return;
    }

    grid.innerHTML = filtered.map((p, idx) => {
        const theme = ICON_COLORS[(p.category_id || idx) % ICON_COLORS.length];
        const stock = Number(p.stock_qty ?? 0);
        const reorder = Number(p.reorder_level ?? 5);
        const stockCls = stock <= 0 ? 'npos-stock-out' : (stock <= reorder ? 'npos-stock-low' : 'npos-stock-ok');
        const stockTxt = stock <= 0 ? 'Out of Stock' : (stock <= reorder ? `Low Stock: ${stock}` : `In Stock: ${stock}`);
        const inQty = getCartQtyForProduct(p.id);
        return `
            <div class="npos-pcard ${inQty > 0 ? 'in-cart' : ''} ${stock <= 0 ? 'out-stock' : ''}" onclick="addProductToCart(${p.id})">
                ${inQty > 0 ? `<span class="npos-qty-badge">${inQty}</span>` : ''}
                <div>
                    <div class="npos-pcard-top">
                        <span class="npos-picon" style="background:${theme.bg};color:${theme.fg};"><i class="bx ${theme.icon}"></i></span>
                        <span class="npos-psku">${esc(p.sku || '')}</span>
                    </div>
                    <div class="npos-pname">${esc(p.name)}</div>
                </div>
                <div class="npos-pfoot">
                    <span class="npos-pprice">₹${Number(p.selling_price).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                    <span class="npos-stock ${stockCls}">${stockTxt}</span>
                </div>
            </div>
        `;
    }).join('');
}

function addProductToCart(productId) {
    const p = PRODUCTS.find(x => Number(x.id) === Number(productId));
    if (!p) return;
    const existing = cart.find(i => i.item_type === 'product' && Number(i.item_id) === Number(p.id));
    if (existing) {
        existing.quantity = Number(existing.quantity) + 1;
    } else {
        cart.push({
            key: 'p_' + p.id,
            item_type: 'product',
            item_id: p.id,
            item_name: p.name,
            sku: p.sku || 'PRD',
            hsn_sac_code: p.hsn_code || '3305',
            staff_id: '',
            quantity: 1,
            unit_price: Number(p.selling_price || 0),
            discount_amount: 0,
            tax_rate: Number(p.tax_rate ?? 18),
        });
    }
    renderAll();
}

function addCustomItem() {
    const name = document.getElementById('customName').value.trim();
    const price = parseFloat(document.getElementById('customPrice').value) || 0;
    const tax = parseFloat(document.getElementById('customTax').value) || 18;
    if (!name) return;
    cart.push({
        key: 'c_' + Date.now(),
        item_type: 'product',
        item_id: '',
        item_name: name,
        sku: 'CUSTOM',
        hsn_sac_code: '3305',
        staff_id: '',
        quantity: 1,
        unit_price: price,
        discount_amount: 0,
        tax_rate: tax,
    });
    document.getElementById('customName').value = '';
    document.getElementById('customPrice').value = '0';
    bootstrap.Modal.getInstance(document.getElementById('customItemModal'))?.hide();
    renderAll();
}

function updateQty(key, delta) {
    const item = cart.find(i => i.key === key);
    if (!item) return;
    item.quantity = Math.max(1, Number(item.quantity) + delta);
    renderAll();
}

function setQty(key, val) {
    const item = cart.find(i => i.key === key);
    if (!item) return;
    item.quantity = Math.max(0.01, parseFloat(val) || 1);
    renderAll();
}

function setDisc(key, val) {
    const item = cart.find(i => i.key === key);
    if (!item) return;
    item.discount_amount = Math.max(0, parseFloat(val) || 0);
    renderTotals();
    renderCartMeta(key);
    syncHiddenInputs();
}

function setStaff(key, val) {
    const item = cart.find(i => i.key === key);
    if (!item) return;
    item.staff_id = val;
    renderCartMeta(key);
    renderTotals();
    syncHiddenInputs();
}

function removeItem(key) {
    cart = cart.filter(i => i.key !== key);
    renderAll();
}

function clearCart() {
    if (!cart.length) return;
    cart = [];
    renderAll();
}

function renderCartMeta(key) {
    const item = cart.find(i => i.key === key);
    if (!item) return;
    const gross = item.quantity * item.unit_price;
    const net = Math.max(0, gross - item.discount_amount);
    const el = document.querySelector(`[data-cart-key="${key}"] .npos-ci-total`);
    if (el) el.textContent = '₹' + net.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const commEl = document.querySelector(`[data-cart-key="${key}"] .npos-comm-pill`);
    if (commEl) {
        const c = calcItemCommission(item);
        if (c.amount > 0) {
            commEl.classList.remove('d-none');
            commEl.textContent = `Comm: ₹${c.amount.toFixed(2)} (${c.label})`;
        } else {
            commEl.classList.add('d-none');
            commEl.textContent = '';
        }
    }
}

function renderCart() {
    const list = document.getElementById('cartList');
    document.getElementById('cartItemCount').textContent = `${cart.reduce((s, i) => s + Number(i.quantity || 0), 0)} Items`;

    if (!cart.length) {
        list.innerHTML = `<div class="text-center text-muted py-5"><i class="bx bx-cart fs-1 opacity-50 d-block mb-2"></i><div class="small">Your cart is empty.<br>Click any product on the left to add it.</div></div>`;
        return;
    }

    list.innerHTML = cart.map(item => {
        const gross = Number(item.quantity) * Number(item.unit_price);
        const net = Math.max(0, gross - Number(item.discount_amount || 0));
        const staffOpts = STAFFS.map(s => {
            const nm = `${s.first_name} ${s.last_name || ''}`.trim();
            return `<option value="${s.id}" ${String(item.staff_id) === String(s.id) ? 'selected' : ''}>${esc(nm)}</option>`;
        }).join('');
        return `
            <div class="npos-cart-item" data-cart-key="${esc(item.key)}">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div>
                        <div class="npos-ci-title">${esc(item.item_name)}</div>
                        <div class="npos-ci-meta">${esc(item.sku || 'PRD')} &bull; ₹${Number(item.unit_price).toFixed(2)} / unit</div>
                    </div>
                    <button type="button" class="npos-remove-x" onclick="removeItem('${esc(item.key)}')">&times;</button>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                    <div class="npos-stepper">
                        <button type="button" onclick="updateQty('${esc(item.key)}', -1)">&minus;</button>
                        <input type="number" step="1" min="1" value="${item.quantity}" onchange="setQty('${esc(item.key)}', this.value)">
                        <button type="button" onclick="updateQty('${esc(item.key)}', 1)">+</button>
                    </div>
                    <div class="npos-disc-box">
                        <span>Disc ₹</span>
                        <input type="number" step="0.01" min="0" value="${item.discount_amount || 0}" oninput="setDisc('${esc(item.key)}', this.value)">
                    </div>
                    <div class="text-end">
                        ${item.discount_amount > 0 ? `<span class="npos-ci-strike">₹${gross.toFixed(2)}</span>` : ''}
                        <span class="npos-ci-total">₹${net.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                    </div>
                </div>
                <div class="mt-2 d-flex align-items-center gap-2">
                    <select class="form-select form-select-sm no-select2 py-0 flex-grow-1" style="font-size:0.74rem;height:26px;" onchange="setStaff('${esc(item.key)}', this.value)">
                        <option value="">Assign Staff for Commission</option>
                        ${staffOpts}
                    </select>
                    <span class="badge bg-label-success npos-comm-pill ${calcItemCommission(item).amount > 0 ? '' : 'd-none'}" style="font-size:0.7rem;white-space:nowrap;">
                        ${calcItemCommission(item).amount > 0 ? `Comm: ₹${calcItemCommission(item).amount.toFixed(2)} (${calcItemCommission(item).label})` : ''}
                    </span>
                </div>
            </div>
        `;
    }).join('');
}

function renderTotals() {
    const gstOn = document.getElementById('gstToggle').checked;
    const isInterstate = document.getElementById('is_interstate').checked;
    const taxInclusive = document.getElementById('tax_inclusive').checked;

    let subtotal = 0, totalDisc = 0, taxableSum = 0, taxSum = 0;

    cart.forEach(item => {
        const rate = gstOn ? Number(item.tax_rate ?? 18) : 0;
        const gross = Number(item.quantity) * Number(item.unit_price);
        const disc = Number(item.discount_amount || 0);
        const net = Math.max(0, gross - disc);
        let taxable = net, taxAmt = 0;
        if (taxInclusive && rate > 0) {
            taxable = net / (1 + rate / 100);
            taxAmt = net - taxable;
        } else {
            taxable = net;
            taxAmt = taxable * (rate / 100);
        }
        subtotal += gross;
        totalDisc += disc;
        taxableSum += taxable;
        taxSum += taxAmt;
    });

    const grand = Math.round(taxableSum + taxSum);
    document.getElementById('gstLabel').textContent = gstOn
        ? (isInterstate ? 'GST (18% IGST)' : 'GST (18%: 9% CGST + 9% SGST)')
        : 'GST Disabled (0%)';
    document.getElementById('taxRowLabel').textContent = isInterstate ? 'Tax (IGST)' : 'Tax (CGST + SGST)';
    document.getElementById('sumSubtotal').textContent = '₹' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('sumDiscount').textContent = '-₹' + totalDisc.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('sumTax').textContent = '₹' + taxSum.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('sumGrand').textContent = '₹' + grand.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});

    const totalComm = cart.reduce((s, item) => s + calcItemCommission(item).amount, 0);
    document.getElementById('commSummaryRow').classList.toggle('d-none', totalComm <= 0);
    document.getElementById('sumComm').textContent = '₹' + totalComm.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});

    if (payAutoMode) {
        document.getElementById('payAmount').value = grand > 0 ? grand.toFixed(2) : '';
    }
    syncHiddenInputs();
}

function syncHiddenInputs() {
    const gstOn = document.getElementById('gstToggle').checked;
    const container = document.getElementById('hiddenItemsContainer');
    container.innerHTML = cart.map((item, i) => `
        <input type="hidden" name="items[${i}][item_type]" value="${esc(item.item_type)}">
        <input type="hidden" name="items[${i}][item_id]" value="${esc(item.item_id || '')}">
        <input type="hidden" name="items[${i}][item_name]" value="${esc(item.item_name)}">
        <input type="hidden" name="items[${i}][hsn_sac_code]" value="${esc(item.hsn_sac_code || '3305')}">
        <input type="hidden" name="items[${i}][staff_id]" value="${esc(item.staff_id || '')}">
        <input type="hidden" name="items[${i}][quantity]" value="${item.quantity}">
        <input type="hidden" name="items[${i}][unit_price]" value="${item.unit_price}">
        <input type="hidden" name="items[${i}][discount_amount]" value="${item.discount_amount || 0}">
        <input type="hidden" name="items[${i}][tax_rate]" value="${gstOn ? (item.tax_rate ?? 18) : 0}">
    `).join('');
}

function renderAll() {
    renderCatalog();
    renderCart();
    renderTotals();
}

// Search & Barcode Enter
const searchInput = document.getElementById('catalogSearch');
searchInput.addEventListener('input', e => {
    searchTerm = e.target.value;
    renderCatalog();
});
searchInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        e.preventDefault();
        const q = searchTerm.trim().toLowerCase();
        const exact = PRODUCTS.find(p =>
            String(p.sku || '').toLowerCase() === q || String(p.barcode || '').toLowerCase() === q
        );
        if (exact) {
            addProductToCart(exact.id);
            searchInput.value = '';
            searchTerm = '';
            renderCatalog();
        }
    }
});

document.addEventListener('keydown', e => {
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
        e.preventDefault();
        searchInput.focus();
    }
});

document.querySelectorAll('#categoryPills .npos-cat-pill').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#categoryPills .npos-cat-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeCat = btn.dataset.cat;
        renderCatalog();
    });
});

document.getElementById('payAmount').addEventListener('input', () => {
    payAutoMode = false;
});

document.getElementById('posTerminalForm').addEventListener('submit', e => {
    if (!cart.length) {
        e.preventDefault();
        alert('Please add at least one product to the order.');
    }
});

if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
    jQuery('#customerSelect').select2({ width: '100%', placeholder: 'Walk-in Customer (General)' });
}

renderAll();
</script>
@endsection
