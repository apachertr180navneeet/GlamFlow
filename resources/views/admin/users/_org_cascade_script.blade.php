<script>
$(document).ready(function() {
    var ALL_STORES = @json($stores);
    var ALL_BRANCHES = @json($branches);
    var INITIAL_COMPANY = @json(old('company_id', isset($user) ? $user->company_id : ''));
    var INITIAL_STORE = @json(old('store_id', isset($user) ? $user->store_id : ''));
    var INITIAL_BRANCH = @json(old('branch_id', isset($user) ? $user->branch_id : ''));

    function isAdminRole() {
        return String($('#role').val() || '').trim().toLowerCase() === 'admin';
    }

    function applyRoleRequirements() {
        var admin = isAdminRole();
        $('.org-req-star').toggleClass('d-none', admin);
        $('.org-opt-note').toggleClass('d-none', !admin);
        $('#company_id, #store_id, #branch_id').prop('required', !admin);
    }

    function filterStores(companyId, selectedStoreId) {
        var $store = $('#store_id');
        $store.empty();

        if (!companyId) {
            $store.append('<option value="">' + (isAdminRole() ? 'All Stores (Optional)' : 'Select Company First') + '</option>');
            $store.prop('disabled', !isAdminRole());
            $store.trigger('change.select2');
            return;
        }

        var matched = ALL_STORES.filter(function(s) {
            return String(s.company_id) === String(companyId);
        });

        $store.prop('disabled', matched.length === 0 && !isAdminRole());
        $store.append('<option value="">' + (matched.length ? 'Select Store' : 'No stores in this company') + '</option>');
        matched.forEach(function(s) {
            $store.append($('<option>', {
                value: s.id,
                text: s.store_name,
                'data-company': s.company_id
            }));
        });

        if (selectedStoreId) {
            $store.val(String(selectedStoreId));
        }
        $store.trigger('change.select2');
    }

    function filterBranches(companyId, storeId, selectedBranchId) {
        var $branch = $('#branch_id');
        $branch.empty();

        if (!companyId || !storeId) {
            $branch.append('<option value="">' + (isAdminRole() ? 'All Branches (Optional)' : 'Select Store First') + '</option>');
            $branch.prop('disabled', !isAdminRole());
            $branch.trigger('change.select2');
            return;
        }

        var matched = ALL_BRANCHES.filter(function(b) {
            return String(b.store_id) === String(storeId) && (!b.company_id || String(b.company_id) === String(companyId));
        });

        $branch.prop('disabled', matched.length === 0 && !isAdminRole());
        $branch.append('<option value="">' + (matched.length ? 'Select Branch' : 'No branches in this store') + '</option>');
        matched.forEach(function(b) {
            $branch.append($('<option>', {
                value: b.id,
                text: b.name,
                'data-store': b.store_id,
                'data-company': b.company_id
            }));
        });

        if (selectedBranchId) {
            $branch.val(String(selectedBranchId));
        }
        $branch.trigger('change.select2');
    }

    $(document).on('change select2:select select2:clear', '#role', function() {
        applyRoleRequirements();
        filterStores($('#company_id').val(), $('#store_id').val());
        filterBranches($('#company_id').val(), $('#store_id').val(), $('#branch_id').val());
    });

    $(document).on('change select2:select select2:clear', '#company_id', function() {
        var cid = $(this).val();
        filterStores(cid, null);
        filterBranches(cid, null, null);
    });

    $(document).on('change select2:select select2:clear', '#store_id', function() {
        filterBranches($('#company_id').val(), $(this).val(), null);
    });

    // Initial state
    applyRoleRequirements();
    if (INITIAL_COMPANY) {
        $('#company_id').val(String(INITIAL_COMPANY)).trigger('change.select2');
    }
    filterStores($('#company_id').val(), INITIAL_STORE);
    filterBranches($('#company_id').val(), INITIAL_STORE, INITIAL_BRANCH);
});
</script>
