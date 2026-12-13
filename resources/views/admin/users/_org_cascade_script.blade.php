<script>
$(document).ready(function() {
    var ALL_STORES = @json($stores);
    var ALL_BRANCHES = @json($branches);
    var INITIAL_COMPANY = @json(old('company_id', isset($user) ? $user->company_id : ''));
    var INITIAL_STORE = @json(old('store_id', isset($user) ? $user->store_id : ''));
    var INITIAL_BRANCH = @json(old('branch_id', isset($user) ? $user->branch_id : ''));

    function getRoleName() {
        return String($('#role').val() || '').trim().toLowerCase();
    }

    function isAdminRole() {
        return getRoleName() === 'admin';
    }

    function isStoreBranchOptional() {
        var r = getRoleName();
        return r === 'admin' || r === 'company admin';
    }

    function applyRoleRequirements() {
        var admin = isAdminRole();
        var sbOpt = isStoreBranchOptional();

        $('.company-req-star').toggleClass('d-none', admin);
        $('.company-opt-note').toggleClass('d-none', !admin);
        $('#company_id').prop('required', !admin);

        $('.sb-req-star').toggleClass('d-none', sbOpt);
        $('.sb-opt-note').toggleClass('d-none', !sbOpt);
        $('#store_id, #branch_id').prop('required', !sbOpt);
    }

    function filterStores(companyId, selectedStoreId) {
        var $store = $('#store_id');
        var sbOpt = isStoreBranchOptional();
        $store.empty();

        if (!companyId) {
            $store.append('<option value="">' + (sbOpt ? 'All Stores (Optional)' : 'Select Company First') + '</option>');
            $store.prop('disabled', !sbOpt);
            $store.trigger('change.select2');
            return;
        }

        var matched = ALL_STORES.filter(function(s) {
            return String(s.company_id) === String(companyId);
        });

        $store.prop('disabled', matched.length === 0 && !sbOpt);
        $store.append('<option value="">' + (sbOpt ? 'All Stores (Optional)' : (matched.length ? 'Select Store' : 'No stores in this company')) + '</option>');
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
        var sbOpt = isStoreBranchOptional();
        $branch.empty();

        if (!companyId || !storeId) {
            $branch.append('<option value="">' + (sbOpt ? 'All Branches (Optional)' : 'Select Store First') + '</option>');
            $branch.prop('disabled', !sbOpt);
            $branch.trigger('change.select2');
            return;
        }

        var matched = ALL_BRANCHES.filter(function(b) {
            return String(b.store_id) === String(storeId) && (!b.company_id || String(b.company_id) === String(companyId));
        });

        $branch.prop('disabled', matched.length === 0 && !sbOpt);
        $branch.append('<option value="">' + (sbOpt ? 'All Branches (Optional)' : (matched.length ? 'Select Branch' : 'No branches in this store')) + '</option>');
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

    // Custom Module Permissions Controls
    var ROLE_PERMS_MAP = @json($rolePermissionsMap ?? []);

    function syncModuleMasterCheckboxes() {
        $('.module-master-cb').each(function() {
            var mod = $(this).data('module');
            var $items = $('.perm-mod-' + mod);
            var checked = $items.filter(':checked').length;
            $(this).prop('checked', $items.length > 0 && checked === $items.length);
            $(this).prop('indeterminate', checked > 0 && checked < $items.length);
        });
    }

    function applyRoleDefaultCheckboxesIfEmpty() {
        if ($('.perm-cb:checked').length > 0) return;
        var roleName = $('#role').val();
        var perms = ROLE_PERMS_MAP[roleName] || [];
        $('.perm-cb').each(function() {
            $(this).prop('checked', perms.includes($(this).val()));
        });
        syncModuleMasterCheckboxes();
    }

    $('#customize_permissions').on('change', function() {
        var on = $(this).is(':checked');
        $('#customPermsPanel').toggleClass('d-none', !on);
        $('#defaultRolePermsHint').toggleClass('d-none', on);
        if (on) {
            applyRoleDefaultCheckboxesIfEmpty();
        }
    });

    $(document).on('change', '.module-master-cb', function() {
        var mod = $(this).data('module');
        $('.perm-mod-' + mod).prop('checked', $(this).is(':checked'));
    });

    $(document).on('change', '.perm-cb', syncModuleMasterCheckboxes);

    $('#btnSelectAllPerms').on('click', function() {
        $('.perm-cb').prop('checked', true);
        syncModuleMasterCheckboxes();
    });

    $('#btnClearAllPerms').on('click', function() {
        $('.perm-cb').prop('checked', false);
        syncModuleMasterCheckboxes();
    });

    syncModuleMasterCheckboxes();
});
</script>
