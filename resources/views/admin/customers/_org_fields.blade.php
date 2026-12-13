@php
    $selectedCompany = old('company_id', $scopedId ?? (isset($customer) ? $customer->company_id : ''));
    $selectedStore = old('store_id', isset($customer) ? $customer->store_id : '');
    $selectedBranch = old('branch_id', isset($customer) ? $customer->branch_id : '');
    $isCompanyLocked = $scopedId !== null;
@endphp

<div class="border rounded-3 p-3 mb-4" style="background:#FCFAF9;border-color:rgba(183,110,121,0.22)!important;">
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width:30px;height:30px;background:rgba(183,110,121,0.14);color:#9F5964;">
            <i class="bx bx-buildings"></i>
        </span>
        <div>
            <h6 class="fw-bold mb-0" style="color:#44343A;">Organization Assignment</h6>
            <small class="text-muted">Assign this customer to a Company, Store, and Branch.</small>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label fw-semibold" for="company_id">Company <span class="text-danger">*</span></label>
            <select name="company_id" id="company_id" class="form-select no-select2 @error('company_id') is-invalid @enderror" {{ $isCompanyLocked ? 'disabled' : '' }} required>
                <option value="">Select Company</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" {{ (string)$selectedCompany === (string)$company->id ? 'selected' : '' }}>
                        {{ $company->name }} {{ $company->code ? '(' . $company->code . ')' : '' }}
                    </option>
                @endforeach
            </select>
            @if($isCompanyLocked)
                <input type="hidden" name="company_id" value="{{ $scopedId }}">
            @endif
            @error('company_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
            <label class="form-label fw-semibold" for="store_id">Store</label>
            <select name="store_id" id="store_id" class="form-select no-select2 @error('store_id') is-invalid @enderror">
                <option value="">Select Company First</option>
            </select>
            @error('store_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
            <label class="form-label fw-semibold" for="branch_id">Branch</label>
            <select name="branch_id" id="branch_id" class="form-select no-select2 @error('branch_id') is-invalid @enderror">
                <option value="">Select Store First</option>
            </select>
            @error('branch_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ALL_STORES = @json($stores);
    const ALL_BRANCHES = @json($branches);
    const INITIAL_COMPANY = @json((string) $selectedCompany);
    const INITIAL_STORE = @json((string) $selectedStore);
    const INITIAL_BRANCH = @json((string) $selectedBranch);

    const companyEl = document.getElementById('company_id');
    const storeEl = document.getElementById('store_id');
    const branchEl = document.getElementById('branch_id');

    function populateStores(companyId, selectStoreId) {
        storeEl.innerHTML = '';
        if (!companyId) {
            storeEl.innerHTML = '<option value="">Select Company First</option>';
            storeEl.disabled = true;
            return;
        }
        const matched = ALL_STORES.filter(s => String(s.company_id) === String(companyId));
        storeEl.disabled = matched.length === 0;
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = matched.length ? 'Select Store (Optional)' : 'No stores in this company';
        storeEl.appendChild(defOpt);

        matched.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.store_name;
            if (selectStoreId && String(s.id) === String(selectStoreId)) opt.selected = true;
            storeEl.appendChild(opt);
        });
    }

    function populateBranches(companyId, storeId, selectBranchId) {
        branchEl.innerHTML = '';
        if (!companyId) {
            branchEl.innerHTML = '<option value="">Select Company First</option>';
            branchEl.disabled = true;
            return;
        }
        const matched = ALL_BRANCHES.filter(b => {
            const sameCompany = !b.company_id || String(b.company_id) === String(companyId);
            const sameStore = !storeId || String(b.store_id) === String(storeId);
            return sameCompany && sameStore;
        });

        branchEl.disabled = matched.length === 0;
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = matched.length
            ? (storeId ? 'Select Branch (Optional)' : 'Select Branch (All Company)')
            : (storeId ? 'No branches in this store' : 'No branches in this company');
        branchEl.appendChild(defOpt);

        matched.forEach(b => {
            const opt = document.createElement('option');
            opt.value = b.id;
            opt.textContent = b.name;
            if (selectBranchId && String(b.id) === String(selectBranchId)) opt.selected = true;
            branchEl.appendChild(opt);
        });
    }

    companyEl.addEventListener('change', function () {
        const cid = this.value;
        populateStores(cid, '');
        populateBranches(cid, '', '');
    });

    storeEl.addEventListener('change', function () {
        populateBranches(companyEl.value || INITIAL_COMPANY, this.value, '');
    });

    // Initialize on page load
    const activeCompany = companyEl.value || INITIAL_COMPANY;
    populateStores(activeCompany, INITIAL_STORE);
    populateBranches(activeCompany, storeEl.value || INITIAL_STORE, INITIAL_BRANCH);
});
</script>
@endsection
