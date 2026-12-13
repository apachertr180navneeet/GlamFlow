@php
    $isEdit = isset($appointment) && $appointment;
    $formAction = $isEdit ? route('admin.appointments.update', $appointment->id) : route('admin.appointments.store');
    $defaultDate = $isEdit && $appointment->appointment_date
        ? \Carbon\Carbon::parse($appointment->appointment_date)->format('Y-m-d\TH:i')
        : now()->format('Y-m-d\TH:i');

    $initialItems = [];
    if ($isEdit && $appointment->appointmentServices && $appointment->appointmentServices->isNotEmpty()) {
        foreach ($appointment->appointmentServices as $as) {
            $initialItems[] = [
                'service_id' => $as->service_id,
                'service_name' => $as->service->service_name ?? 'Service',
                'price' => (float) ($as->price ?? $as->service->price ?? 0),
                'duration' => (int) ($as->duration ?? $as->service->duration ?? 30),
                'staff_id' => $as->staff_id ?? '',
            ];
        }
    } elseif ($isEdit && $appointment->service_id) {
        $initialItems[] = [
            'service_id' => $appointment->service_id,
            'service_name' => $appointment->service->service_name ?? 'Service',
            'price' => (float) ($appointment->total_amount ?? $appointment->service->price ?? 0),
            'duration' => (int) ($appointment->service->duration ?? 30),
            'staff_id' => $appointment->staff_id ?? '',
        ];
    }
@endphp

<style>
.apos-wrap { padding: 0.75rem 1rem 1.25rem; }
.apos-shell {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(350px, 1fr);
    gap: 1rem;
    align-items: start;
}
@media (max-width: 1199.98px) {
    .apos-shell { grid-template-columns: 1fr; }
}
.apos-topbar {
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
.apos-brand-icon {
    width: 38px; height: 38px; border-radius: 10px;
    background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%);
    color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem;
}
.apos-left {
    background: #FBF9F8;
    border: 1px solid rgba(183, 110, 121, 0.2);
    border-radius: 16px;
    padding: 1rem;
    box-shadow: 0 4px 18px rgba(68, 52, 58, 0.04);
}
.apos-search-box { position: relative; margin-bottom: 0.85rem; }
.apos-search-box input {
    padding-left: 2.5rem; padding-right: 2.2rem; height: 44px;
    border-radius: 10px; border: 1px solid rgba(183, 110, 121, 0.28); background: #FFFFFF;
}
.apos-search-box i {
    position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%);
    color: #9F5964; font-size: 1.2rem;
}
.apos-cats { display: flex; flex-wrap: wrap; gap: 0.45rem; margin-bottom: 0.9rem; }
.apos-cat-pill {
    border: 1px solid rgba(183, 110, 121, 0.24); background: #FFFFFF; color: #5A4B50;
    font-size: 0.8rem; font-weight: 600; padding: 0.36rem 0.9rem; border-radius: 999px; cursor: pointer;
}
.apos-cat-pill.active {
    background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%);
    color: #fff; border-color: transparent; box-shadow: 0 4px 12px rgba(183, 110, 121, 0.3);
}
.apos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
    gap: 0.75rem;
    max-height: 60vh;
    overflow-y: auto;
    padding: 0.2rem 0.15rem 0.4rem;
}
.apos-scard {
    position: relative; background: #FFFFFF; border: 1px solid rgba(183, 110, 121, 0.18);
    border-radius: 13px; padding: 0.85rem; cursor: pointer;
    display: flex; flex-direction: column; justify-content: space-between; min-height: 140px;
    transition: all 0.15s ease; user-select: none;
}
.apos-scard:hover { border-color: #B76E79; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(183, 110, 121, 0.14); }
.apos-scard.in-cart { border-color: #B76E79; box-shadow: 0 0 0 2px rgba(183, 110, 121, 0.2); }
.apos-qty-badge {
    position: absolute; top: -7px; right: -7px; min-width: 24px; height: 24px;
    border-radius: 999px; background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%);
    color: #fff; font-size: 0.75rem; font-weight: 700; display: flex; align-items: center; justify-content: center;
}
.apos-sicon {
    width: 36px; height: 36px; border-radius: 9px;
    display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem;
}
.apos-sname { font-size: 0.86rem; font-weight: 700; color: #2E2529; line-height: 1.28; margin: 0.5rem 0 0.6rem; }
.apos-sprice { font-size: 0.9rem; font-weight: 800; color: #9F5964; }
.apos-sdur {
    font-size: 0.68rem; font-weight: 700; padding: 0.18rem 0.5rem;
    border-radius: 6px; background: rgba(183, 110, 121, 0.12); color: #7E434D;
}

.apos-right {
    background: #FFFFFF; border: 1px solid rgba(183, 110, 121, 0.25);
    border-radius: 16px; overflow: hidden; box-shadow: 0 8px 26px rgba(68, 52, 58, 0.08);
    display: flex; flex-direction: column; position: sticky; top: 78px; max-height: calc(100vh - 96px);
}
.apos-cust-bar {
    padding: 0.75rem 0.9rem; background: #FBF7F5;
    border-bottom: 1px solid rgba(183, 110, 121, 0.16);
}
.apos-order-head {
    padding: 0.6rem 1rem; border-bottom: 1px solid rgba(183, 110, 121, 0.14);
    display: flex; align-items: center; justify-content: space-between;
    font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #5A4B50;
}
.apos-cart-list { flex: 1; overflow-y: auto; padding: 0.7rem 0.85rem; min-height: 160px; }
.apos-cart-item {
    border: 1px solid rgba(183, 110, 121, 0.18); border-radius: 11px;
    padding: 0.65rem 0.75rem; margin-bottom: 0.6rem; background: #FCFAF9;
}
.apos-dock { border-top: 1px solid rgba(183, 110, 121, 0.2); background: #FFFFFF; padding: 0.85rem 0.95rem 0.95rem; }
.apos-charge-btn {
    background: linear-gradient(135deg, #39866A 0%, #2B6D55 100%) !important;
    border: none !important; color: #FFFFFF !important; font-weight: 700;
    border-radius: 10px; padding: 0.72rem 1rem; box-shadow: 0 5px 16px rgba(57, 134, 106, 0.3) !important;
}
</style>

<div class="container-fluid flex-grow-1 apos-wrap">
    <form action="{{ $formAction }}" method="POST" id="appointmentPosForm">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div id="hiddenApptItems"></div>
        <input type="hidden" name="total_amount" id="inputTotalAmount" value="0">
        <input type="hidden" name="final_amount" id="inputFinalAmount" value="0">
        <input type="hidden" name="payment_status" id="inputPaymentStatus" value="unpaid">

        <!-- Top Terminal Bar -->
        <div class="apos-topbar">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="apos-brand-icon"><i class="bx bx-calendar-plus"></i></span>
                <div class="me-2">
                    <div class="fw-bold lh-1" style="color:#2E2529;">{{ $isEdit ? 'Edit Appointment' : 'New Appointment' }}</div>
                    <small class="text-muted" style="font-size:0.72rem;">{{ $isEdit ? ($appointment->appointment_number ?? '#' . $appointment->id) : 'Quick Booking Terminal' }}</small>
                </div>
                <select class="form-select form-select-sm no-select2" name="store_id" id="store_id" style="width:auto;min-width:140px;" required {{ (!$canViewAllStores && $selectedStoreId) ? 'disabled' : '' }}>
                    <option value="">Select Store</option>
                    @foreach($stores as $store)
                        <option value="{{ $store->id }}" {{ (string)old('store_id', $selectedStoreId ?? auth()->user()->store_id) === (string)$store->id ? 'selected' : '' }}>{{ $store->store_name ?? $store->name }}</option>
                    @endforeach
                </select>
                @if(!$canViewAllStores && $selectedStoreId)
                    <input type="hidden" name="store_id" value="{{ $selectedStoreId }}">
                @endif

                <select class="form-select form-select-sm no-select2" name="branch_id" id="branch_id" style="width:auto;min-width:150px;" required {{ (!$canViewAllBranches && $selectedBranchId) ? 'disabled' : '' }}>
                    <option value="">Select Branch</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" data-store="{{ $branch->store_id }}" {{ (string)old('branch_id', $selectedBranchId ?? auth()->user()->branch_id) === (string)$branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
                @if(!$canViewAllBranches && $selectedBranchId)
                    <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
                @endif

                <input type="datetime-local" class="form-control form-control-sm" name="appointment_date" style="width:auto;" value="{{ old('appointment_date', $defaultDate) }}" required>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($isEdit)
                    <select name="status" class="form-select form-select-sm no-select2" style="width:auto;">
                        @foreach(['pending','confirmed','checked_in','in_progress','completed','cancelled','no_show'] as $st)
                            <option value="{{ $st }}" {{ ($appointment->status ?? 'pending') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                @endif
                <a href="{{ route('admin.appointments.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i> Back
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small mb-3">
                @foreach($errors->all() as $err) <div>{{ $err }}</div> @endforeach
            </div>
        @endif

        <div class="apos-shell">
            <!-- LEFT: Service Catalog -->
            <div class="apos-left">
                <div class="apos-search-box">
                    <i class="bx bx-search"></i>
                    <input type="text" id="serviceSearch" class="form-control" placeholder="Search service by name..." autocomplete="off">
                </div>

                <div class="apos-cats" id="serviceCatPills">
                    <button type="button" class="apos-cat-pill active" data-cat="all">All Services</button>
                    @foreach($serviceCategories as $cat)
                        <button type="button" class="apos-cat-pill" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
                    @endforeach
                </div>

                <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                    <span id="serviceCountLabel">Showing 0 services</span>
                    <span><i class="bx bxs-zap text-warning"></i> Click service to add to booking</span>
                </div>

                <div class="apos-grid" id="serviceGrid"></div>
            </div>

            <!-- RIGHT: Booking Cart -->
            <div class="apos-right">
                <div class="apos-cust-bar">
                    <label class="form-label small fw-bold text-muted mb-1"><i class="bx bx-user me-1"></i>Client <span class="text-danger">*</span></label>
                    <select name="customer_id" id="apptCustomerSelect" class="form-select form-select-sm" required>
                        <option value="">Select Client...</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ (string)old('customer_id', $appointment->customer_id ?? '') === (string)$c->id ? 'selected' : '' }}>
                                {{ $c->name }}{{ $c->mobile ? ' — ' . $c->mobile : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="apos-order-head">
                    <div class="d-flex align-items-center gap-2">
                        <span>Selected Services</span>
                        <span class="badge bg-label-primary rounded-pill" id="apptServiceCount">0</span>
                    </div>
                    <span class="text-muted" id="apptDurationTotal">0 min</span>
                </div>

                <div class="apos-cart-list" id="apptCartList"></div>

                <div class="apos-dock">
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">Discount (₹)</label>
                            <input type="number" step="0.01" min="0" name="discount" id="apptDiscount" class="form-control form-control-sm" value="{{ old('discount', $appointment->discount ?? 0) }}" oninput="renderApptTotals()">
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">Payment Mode</label>
                            <select name="payment_type" class="form-select form-select-sm no-select2">
                                <option value="">Unpaid</option>
                                @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'split' => 'Split'] as $pt => $label)
                                    <option value="{{ $pt }}" {{ old('payment_type', $appointment->payment_type ?? '') === $pt ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small text-muted mb-0">Paid (₹)</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="apptPaid" class="form-control form-control-sm" value="{{ old('paid_amount', $appointment->paid_amount ?? 0) }}" oninput="renderApptTotals()">
                        </div>
                    </div>

                    <div class="mb-2">
                        <input type="text" name="notes" class="form-control form-control-sm" value="{{ old('notes', $appointment->notes ?? '') }}" placeholder="Booking notes (optional)...">
                    </div>

                    <div class="border-top pt-2 mb-2 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold" id="apptSumSubtotal">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-success">Discount</span>
                            <span class="text-success fw-semibold" id="apptSumDiscount">-₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">
                            <span class="fw-bold fs-6">Total Payable</span>
                            <span class="fw-bold fs-4 text-primary" id="apptSumFinal">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between small mt-1">
                            <span class="text-muted">Balance Due</span>
                            <span class="fw-semibold text-danger" id="apptSumDue">₹0.00</span>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-danger" style="border-radius:10px;" onclick="clearApptCart()">
                            <i class="bx bx-trash"></i>
                        </button>
                        <button type="submit" class="btn apos-charge-btn flex-grow-1">
                            <i class="bx bx-check-circle me-1"></i> {{ $isEdit ? 'Update Appointment' : 'Confirm Appointment' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const APPT_SERVICES = @json($services);
const APPT_STAFFS = @json($staffs);
const APPT_INITIAL_ITEMS = @json($initialItems);

const APPT_COLORS = [
    { bg: 'rgba(183, 110, 121, 0.14)', fg: '#9F5964', icon: 'bx-cut' },
    { bg: 'rgba(57, 134, 106, 0.14)', fg: '#2B6D55', icon: 'bx-spa' },
    { bg: 'rgba(214, 155, 67, 0.16)', fg: '#9A6B1C', icon: 'bx-palette' },
    { bg: 'rgba(99, 102, 241, 0.13)', fg: '#4F46E5', icon: 'bx-star' },
];

let apptCat = 'all';
let apptQuery = '';
let apptCart = APPT_INITIAL_ITEMS.map((i, idx) => ({ ...i, key: 'as_' + idx + '_' + i.service_id }));

function aEsc(v) {
    return String(v ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function renderServiceGrid() {
    const grid = document.getElementById('serviceGrid');
    const q = apptQuery.trim().toLowerCase();
    const list = APPT_SERVICES.filter(s => {
        const mc = apptCat === 'all' || String(s.category_id) === String(apptCat);
        const mq = !q || String(s.service_name || '').toLowerCase().includes(q);
        return mc && mq;
    });

    document.getElementById('serviceCountLabel').textContent = `Showing ${list.length} service${list.length === 1 ? '' : 's'}`;
    if (!list.length) {
        grid.innerHTML = `<div class="text-center text-muted py-5" style="grid-column:1/-1;">No services found.</div>`;
        return;
    }

    grid.innerHTML = list.map((s, idx) => {
        const theme = APPT_COLORS[(s.category_id || idx) % APPT_COLORS.length];
        const count = apptCart.filter(i => Number(i.service_id) === Number(s.id)).length;
        return `
            <div class="apos-scard ${count > 0 ? 'in-cart' : ''}" onclick="addServiceToAppt(${s.id})">
                ${count > 0 ? `<span class="apos-qty-badge">${count}</span>` : ''}
                <div>
                    <span class="apos-sicon" style="background:${theme.bg};color:${theme.fg};"><i class="bx ${theme.icon}"></i></span>
                    <div class="apos-sname">${aEsc(s.service_name)}</div>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="apos-sprice">₹${Number(s.price).toLocaleString('en-IN')}</span>
                    <span class="apos-sdur">${s.duration || 30} min</span>
                </div>
            </div>
        `;
    }).join('');
}

function addServiceToAppt(serviceId) {
    const s = APPT_SERVICES.find(x => Number(x.id) === Number(serviceId));
    if (!s) return;
    apptCart.push({
        key: 's_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
        service_id: s.id,
        service_name: s.service_name,
        price: Number(s.price || 0),
        duration: Number(s.duration || 30),
        staff_id: '',
    });
    renderApptAll();
}

function updateApptItem(key, field, value) {
    const item = apptCart.find(i => i.key === key);
    if (!item) return;
    item[field] = field === 'staff_id' ? value : Math.max(0, parseFloat(value) || 0);
    renderApptTotals();
    syncApptHidden();
}

function removeApptItem(key) {
    apptCart = apptCart.filter(i => i.key !== key);
    renderApptAll();
}

function clearApptCart() {
    apptCart = [];
    renderApptAll();
}

function renderApptCart() {
    const list = document.getElementById('apptCartList');
    document.getElementById('apptServiceCount').textContent = apptCart.length;
    const totalDur = apptCart.reduce((s, i) => s + Number(i.duration || 0), 0);
    document.getElementById('apptDurationTotal').textContent = `${totalDur} min`;

    if (!apptCart.length) {
        list.innerHTML = `<div class="text-center text-muted py-5"><i class="bx bx-cut fs-1 opacity-50 d-block mb-2"></i><div class="small">No services selected.<br>Click any service card on the left.</div></div>`;
        return;
    }

    list.innerHTML = apptCart.map(item => {
        const staffOpts = APPT_STAFFS.map(st => {
            const nm = `${st.first_name} ${st.last_name || ''}`.trim();
            return `<option value="${st.id}" ${String(item.staff_id) === String(st.id) ? 'selected' : ''}>${aEsc(nm)}</option>`;
        }).join('');
        return `
            <div class="apos-cart-item">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-bold small" style="color:#2E2529;">${aEsc(item.service_name)}</div>
                        <div class="text-muted" style="font-size:0.72rem;">${item.duration} min</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeApptItem('${aEsc(item.key)}')"><i class="bx bx-x fs-5"></i></button>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <select class="form-select form-select-sm no-select2" onchange="updateApptItem('${aEsc(item.key)}', 'staff_id', this.value)">
                            <option value="">Assign Stylist</option>
                            ${staffOpts}
                        </select>
                    </div>
                    <div class="col-6">
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end fw-semibold" value="${item.price}" oninput="updateApptItem('${aEsc(item.key)}', 'price', this.value)" placeholder="Price ₹">
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function renderApptTotals() {
    const subtotal = apptCart.reduce((s, i) => s + Number(i.price || 0), 0);
    const disc = Math.max(0, parseFloat(document.getElementById('apptDiscount').value) || 0);
    const finalAmt = Math.max(0, subtotal - disc);
    const paid = Math.max(0, parseFloat(document.getElementById('apptPaid').value) || 0);
    const due = Math.max(0, finalAmt - paid);

    document.getElementById('apptSumSubtotal').textContent = '₹' + subtotal.toFixed(2);
    document.getElementById('apptSumDiscount').textContent = '-₹' + disc.toFixed(2);
    document.getElementById('apptSumFinal').textContent = '₹' + finalAmt.toFixed(2);
    document.getElementById('apptSumDue').textContent = '₹' + due.toFixed(2);

    document.getElementById('inputTotalAmount').value = subtotal.toFixed(2);
    document.getElementById('inputFinalAmount').value = finalAmt.toFixed(2);
    document.getElementById('inputPaymentStatus').value = (finalAmt > 0 && paid >= finalAmt) ? 'paid' : (paid > 0 ? 'partial' : 'unpaid');
}

function syncApptHidden() {
    document.getElementById('hiddenApptItems').innerHTML = apptCart.map((item, i) => `
        <input type="hidden" name="items[${i}][service_id]" value="${item.service_id}">
        <input type="hidden" name="items[${i}][staff_id]" value="${item.staff_id || ''}">
        <input type="hidden" name="items[${i}][price]" value="${item.price}">
        <input type="hidden" name="items[${i}][duration]" value="${item.duration}">
    `).join('');
}

function renderApptAll() {
    renderServiceGrid();
    renderApptCart();
    renderApptTotals();
    syncApptHidden();
}

document.getElementById('serviceSearch').addEventListener('input', e => {
    apptQuery = e.target.value;
    renderServiceGrid();
});

document.querySelectorAll('#serviceCatPills .apos-cat-pill').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#serviceCatPills .apos-cat-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        apptCat = btn.dataset.cat;
        renderServiceGrid();
    });
});

document.getElementById('appointmentPosForm').addEventListener('submit', e => {
    if (!apptCart.length) {
        e.preventDefault();
        alert('Please select at least one service.');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        jQuery('#apptCustomerSelect').select2({ width: '100%', placeholder: 'Select Client...' });
    }
});

renderApptAll();
</script>
