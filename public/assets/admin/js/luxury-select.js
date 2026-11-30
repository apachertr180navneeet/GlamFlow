/* =========================================================
   Glamora Global Luxury Select2 Initializer
   ========================================================= */
(function ($) {
    'use strict';

    if (!$ || !$.fn || !$.fn.select2) {
        return;
    }

    function initLuxurySelects(context) {
        $(context).find('select.form-select').not('.no-select2, .select2-hidden-accessible').each(function () {
            var $select = $(this);

            // Skip DataTables length-change selects or tiny inline table selects
            if ($select.closest('.dt-length, .dataTables_length, table.attendance-management-table').length) {
                return;
            }

            var $modal = $select.closest('.modal');
            var options = {
                width: '100%',
                minimumResultsForSearch: 6
            };

            if ($modal.length) {
                options.dropdownParent = $modal;
            }

            $select.select2(options);
        });
    }

    $(document).ready(function () {
        initLuxurySelects(document);

        $(document).on('shown.bs.modal', '.modal', function () {
            initLuxurySelects(this);
        });
    });

    window.initLuxurySelects = initLuxurySelects;
})(window.jQuery);
