@extends('layouts/layoutMaster')

@section('title', 'Agriculture Users')

@section('vendor-style')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.css') }}" />
@endsection

@section('vendor-script')
<script src="{{ asset('assets/vendor/libs/moment/moment.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>
<script src="{{ asset('assets/js/extended-ui-sweetalert2.js') }}"></script>
@endsection

@section('page-style')
<style>

    .agriculture-action-btn {
        width: 180px;
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 12px;
        margin-bottom: 0;
        white-space: nowrap;
    }
    .kpi-hero {
        height: 140px;
        border-radius: .6rem;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
    }

    .kpi-hero .num {
        font-size: 3.2rem;
        font-weight: 700;
    }

    .kpi-hero.dark {
        background: #596673;
    }

    .kpi-hero.blue {
        background: #4e7cff;
    }

    .kpi-hero.blue2 {
        background: #2563eb;
    }
    .kpi-card {
        height: 100px;
        border-radius: .5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
    }

    .kpi-card.orange {
        background: #f7a33a;
    }

    .kpi-card.gray {
        background: #3f4a56;
    }

    .kpi-card.blue {
        background: #99b3fd;
    }

    .kpi-card.red {
        background: #e57373;
    }

    .summary-mini {
        display: flex;
        gap: 1.25rem;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
    }

    .summary-mini .mini-tile {
        display: flex;
        align-items: center;
        gap: .8rem;
        padding: .15rem .5rem;
        min-width: 150px;
    }

    .summary-mini .mini-tile .icon {
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 20px;
    }

    .summary-mini .mini-tile .mini-text {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .summary-mini .mini-tile .value {
        font-weight: 800;
        font-size: 1.05rem;
        color: #0b2545;
        line-height: 1;
    }

    .summary-mini .mini-tile .label {
        font-size: .78rem;
        color: #6c757d;
        margin-top: 2px;
    }

    .summary-mini .mini-tile .icon.bg-teal {
        color: #0d9488;
    }

    .summary-mini .mini-tile .icon.bg-blue {
        color: #2563eb;
    }

    .summary-mini .mini-tile .icon.bg-purple {
        color: #7c3aed;
    }

    .summary-mini .mini-tile .icon.bg-orange {
        color: #f97316;
    }

    .served-bar {
        background: #f8fafc;
        border-radius: 6px;
        border: 1px solid rgba(31, 45, 61, .06);
        padding: .75rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }

    #agricultureUserTabContent .tab-pane {
        display: none;
    }

    #agricultureUserTabContent .tab-pane.show.active {
        display: block;
    }

    @media (max-width: 767px) {
        .summary-mini {
            justify-content: flex-start;
            gap: 1rem;
        }

        .summary-mini .mini-tile {
            min-width: 72px;
        }

        .summary-mini .mini-tile .value {
            font-size: 1rem;
        }
    }
</style>
@endsection

@section('page-script')
<script src="{{ asset('assets/js/tables-datatables-basic.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        initializeSelect2();
        bindTopActions();
        bindQuickSearch();
        bindTableSearchInputs();
        initAgricultureDataTables();
        bindActionButtons();
        bindClearFilters();
        cascadeCommunitiesByRegion();
        bindFilterEvents();
        // bind community links after DOM ready
        try { bindCommunityLinks(); } catch (e) { }
        try { initWorkshopModal(); } catch (e) { }
        // apply any default filters on load
        applyFilters();
    });

    function initializeSelect2() {
        const selects = [
            '#filterByRegion',
            '#filterByCommunityVisible',
            '#filterByNewMisc',
            '#filterBySystemType',
            '#filterByHolderStatus',
            '#filterByServiceYear',
            '#filterByCommunity'
        ];

        selects.forEach((selector) => {
            const element = document.querySelector(selector);
            if (element && window.jQuery && $(element).select2) {
                $(element).select2({ width: '100%' });
            }
        });
    }

    function bindTopActions() {
        const exportBtn = document.getElementById('topExportBtn');
        const reportBtn = document.getElementById('topPurchaseBtn');
        const toggleBtn = document.getElementById('topToggleAllBtn');
        const exportCollapse = document.getElementById('collapseAgricultureExport');

        if (exportBtn && exportCollapse && window.bootstrap) {
            exportBtn.addEventListener('click', function () {
                bootstrap.Collapse.getOrCreateInstance(exportCollapse).toggle();
            });
        }

        if (reportBtn) {
            reportBtn.addEventListener('click', function () {
                const form = document.getElementById('agricultureExportForm');
                const exportType = document.getElementById('collapseExportTypeSelect');

                if (exportType) {
                    exportType.value = 'survey';
                }

                if (form) {
                    form.submit();
                }
            });
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                document.querySelectorAll('.collapse').forEach((element) => {
                    if (window.bootstrap) {
                        bootstrap.Collapse.getOrCreateInstance(element).toggle();
                    }
                });
            });
        }

        // Update the export button label/icon based on selected export type
        const exportTypeSelect = document.getElementById('collapseExportTypeSelect');
        const collapseExportButton = document.getElementById('collapseExportButton');

        function refreshExportButton() {
            if (!collapseExportButton || !exportTypeSelect) return;
            const v = exportTypeSelect.value;
            if (v === 'qr_codes') {
                collapseExportButton.innerHTML = '<i class="fa-solid fa-qrcode"></i> Export QR Codes';
            } else {
                collapseExportButton.innerHTML = '<i class="fa-solid fa-file-excel"></i> Export Excel';
            }
        }

        if (exportTypeSelect) {
            exportTypeSelect.addEventListener('change', refreshExportButton);
            // set initial state
            refreshExportButton();
        }
    }

    function bindQuickSearch() {
        const globalSearch = document.getElementById('tabGlobalSearch');
        if (!globalSearch) return;

        globalSearch.addEventListener('input', function () {
            const activePane = document.querySelector('#agricultureUserTabContent .tab-pane.show.active');
            const table = activePane ? activePane.querySelector('table') : null;
            const value = this.value.toLowerCase().trim();

            if (!table) return;

            table.querySelectorAll('tbody tr').forEach((row) => {
                row.style.display = row.innerText.toLowerCase().includes(value) ? '' : 'none';
            });
        });
    }

    function bindTableSearchInputs() {
        bindSearchInput('requestedSearch', 'requestedHoldersTable');
        bindSearchInput('confirmedSearch', 'confirmedHoldersTable');
        bindSearchInput('progressSearch', 'progressHoldersTable');
        bindSearchInput('completedSearch', 'completedHoldersTable');
    }

    function bindSearchInput(inputId, tableId) {
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);

        if (!input || !table) return;

        input.addEventListener('input', function () {
            const value = this.value.trim();
            try {
                // If DataTable is initialized, use its search API
                if (window.jQuery && $.fn.dataTable && $.fn.dataTable.isDataTable('#' + tableId)) {
                    const dt = $('#' + tableId).DataTable();
                    dt.search(value).draw();
                    return;
                }
            } catch (e) { }

            // fallback: simple DOM filter
            const v = value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach((row) => {
                row.style.display = row.innerText.toLowerCase().includes(v) ? '' : 'none';
            });
        });
    }

    function initAgricultureDataTables() {
        // Initialize DataTables for agriculture holder tables to enable pagination
        const tableIds = ['requestedHoldersTable','confirmedHoldersTable','progressHoldersTable','completedHoldersTable','holdersByCommunityTable'];
        tableIds.forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            try {
                if (window.jQuery && $.fn.dataTable) {
                    if ($.fn.dataTable.isDataTable('#' + id)) {
                        const existingTable = $('#' + id).DataTable();
                        existingTable.page.len(10).draw(false);
                        return;
                    }

                    $('#' + id).DataTable({
                        paging: true,
                        pagingType: 'simple_numbers',
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                        lengthChange: true,
                        searching: true,
                        info: true,
                        responsive: true,
                        columnDefs: [{ targets: 'no-sort', orderable: false }]
                    });
                    return;
                }
            } catch (e) { /* ignore init errors */ }

            // If we reach here DataTables isn't available or initialization failed — apply simple fallback pagination
            try {
                applySimplePagination(id, 10);
            } catch (e) { /* ignore fallback errors */ }
        });
    }

    // Simple client-side pagination fallback for tables (no dependencies)
    function applySimplePagination(tableId, pageLength = 10) {
        const table = document.getElementById(tableId);
        if (!table) return;
        // avoid double-initializing
        if (table.dataset.simplePager === '1') return;
        table.dataset.simplePager = '1';

        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        let filterPredicate = () => true;
        let filteredRows = rows;
        let total = filteredRows.length;
        let pages = Math.max(1, Math.ceil(total / pageLength));

        // create pager elements
        const pager = document.createElement('div');
        pager.className = 'simple-table-pager d-flex justify-content-between align-items-center mt-2';

        const info = document.createElement('div');
        info.className = 'simple-table-info text-muted small';
        pager.appendChild(info);

        const controls = document.createElement('ul');
        controls.className = 'pagination pagination-sm mb-0';
        pager.appendChild(controls);

        table.parentNode.insertBefore(pager, table.nextSibling);

        let current = 1;

        function addPageButton(label, page, disabled = false, active = false) {
            const item = document.createElement('li');
            item.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.textContent = label;
            button.disabled = disabled;

            if (!disabled && !active) {
                button.addEventListener('click', function () {
                    current = page;
                    render();
                });
            }

            item.appendChild(button);
            controls.appendChild(item);
        }

        function renderPagination() {
            controls.innerHTML = '';
            addPageButton('Previous', current - 1, current === 1);

            const visiblePages = [];
            for (let page = 1; page <= pages; page++) {
                if (page === 1 || page === pages || Math.abs(page - current) <= 2) {
                    visiblePages.push(page);
                }
            }

            let previousPage = 0;
            visiblePages.forEach(page => {
                if (previousPage && page - previousPage > 1) {
                    addPageButton('…', current, true);
                }
                addPageButton(String(page), page, false, page === current);
                previousPage = page;
            });

            addPageButton('Next', current + 1, current === pages);
        }

        function render() {
            filteredRows = rows.filter(row => filterPredicate(row));
            total = filteredRows.length;
            pages = Math.max(1, Math.ceil(total / pageLength));
            current = Math.min(current, pages);

            const start = (current - 1) * pageLength;
            const end = start + pageLength;

            rows.forEach(row => {
                row.style.display = 'none';
            });

            filteredRows.slice(start, end).forEach(row => {
                row.style.display = '';
            });

            info.textContent = `Showing ${total ? start + 1 : 0} to ${Math.min(total, end)} of ${total} entries`;
            renderPagination();
        }

        window.simpleTablePagers = window.simpleTablePagers || {};
        window.simpleTablePagers[tableId] = {
            setFilter(predicate) {
                filterPredicate = typeof predicate === 'function' ? predicate : (() => true);
                current = 1;
                render();
            },
            redraw() {
                render();
            }
        };

        // initial render
        render();
    }

    function bindActionButtons() {
        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-action]');
            if (!trigger) return;

            event.preventDefault();

            const holderId = trigger.dataset.holderId;
            const holderName = trigger.dataset.holderName || 'this holder';
            const action = trigger.dataset.action;

            if (action === 'move-to-progress') moveToProgress(holderId);
            if (action === 'revert-to-requested') revertToRequested(holderId);
            if (action === 'mark-complete') markComplete(holderId);
            if (action === 'delete-holder') deleteHolder(holderId, holderName);
        });
    }

    function bindClearFilters() {
        const button = document.getElementById('clearFiltersButton');
        if (!button) return;

        button.addEventListener('click', function () {
            document.querySelectorAll('#agricultureFilters select').forEach((select) => {
                select.value = '';
                if (window.jQuery && $(select).data('select2')) {
                    $(select).trigger('change');
                }
            });

            const fromDate = document.getElementById('filterFromDate');
            if (fromDate) {
                fromDate.value = '';
            }
            applyFilters();
        });
    }

    function cascadeCommunitiesByRegion() {
        const regionSelect = document.getElementById('filterByRegion');
        const communitySelects = [document.getElementById('filterByCommunityVisible'), document.getElementById('filterByCommunity')];
        if (!regionSelect) return;

        regionSelect.addEventListener('change', function () {
            const region = this.value;
            communitySelects.forEach((sel) => {
                if (!sel) return;
                sel.querySelectorAll('option').forEach((opt) => {
                    const optRegion = opt.getAttribute('data-region') || '';
                    const shouldDisable = region ? (optRegion && optRegion !== region) : false;
                    opt.disabled = shouldDisable;
                    // also hide disabled options for non-select2 fallback
                    opt.hidden = shouldDisable;
                });
                // Reset visible select value when region changes
                sel.value = '';
                if (window.jQuery && $(sel).data('select2')) {
                    // trigger Select2 to refresh options
                    $(sel).trigger('change.select2');
                    $(sel).trigger('change');
                } else {
                    // native select
                    sel.dispatchEvent(new Event('change'));
                }
            });
            applyFilters();
        });
    }

    function applyFilters() {
        const region = document.getElementById('filterByRegion')?.value || '';
        const community = document.getElementById('filterByCommunityVisible')?.value || '';
        const system = document.getElementById('filterBySystemType')?.value || '';
        const year = document.getElementById('filterByServiceYear')?.value || '';
        const fromDate = document.getElementById('filterFromDate')?.value || '';

        // Prepare map of DataTable instances for tables present
        const dtMap = {};
        document.querySelectorAll('#agricultureUserTabContent table').forEach(tbl => {
            try {
                const id = tbl.id;
                if (id && window.jQuery && $.fn.dataTable && $.fn.dataTable.isDataTable('#' + id)) {
                    dtMap[id] = $('#' + id).DataTable();
                }
            } catch (e) { }
        });

        // Helper: compute visibility for a row element based on selected filters
        function computeVisibleForRow(tr) {
            if (!tr) return false;
            // prefer explicit dataset attributes when present
            let trRegion = (tr.dataset && tr.dataset.region) ? tr.dataset.region : '';
            let trCommunity = (tr.dataset && tr.dataset.community) ? tr.dataset.community : '';
            const trSystems = (tr.dataset && tr.dataset.systems) ? tr.dataset.systems : '';
            const trRequested = (tr.dataset && tr.dataset.requested) ? tr.dataset.requested : '';
            const trCompleted = (tr.dataset && tr.dataset.completed) ? tr.dataset.completed : '';

            // If no filters are active, show all rows (prevents hiding shared-users on load)
            if (!region && !community && !system && !year && !fromDate) return true;

            // Some tables do not include every data attribute, so infer missing values from cells.
            if (!trCommunity) {
                try {
                    const tds = tr.querySelectorAll('td');
                    const communityText = (tds[2] && tds[2].innerText) ? tds[2].innerText.trim() : '';
                    if (communityText) trCommunity = communityText;
                } catch (e) { }
            }

            // infer region from community option if needed
            if (region && !trRegion) {
                try {
                    const communitySelect = document.getElementById('filterByCommunity') || document.getElementById('filterByCommunityVisible');
                    if (communitySelect && trCommunity) {
                        const opts = Array.from(communitySelect.options || []);
                        const match = opts.find(o => {
                            const txt = (o.textContent||'').trim();
                            return txt === trCommunity || (o.value === trCommunity) || (txt.toLowerCase() === trCommunity.toLowerCase());
                        });
                        if (match) trRegion = match.getAttribute('data-region') || '';
                    }
                } catch (e) { }
            }

            // prepare a normalized community filter text to compare against row text
            let communityFilterText = '';
            try {
                const communitySelect = document.getElementById('filterByCommunity') || document.getElementById('filterByCommunityVisible');
                if (community && communitySelect) {
                    // if community filter is an id (option value), map to option text
                    const opt = Array.from(communitySelect.options || []).find(o => String(o.value) === String(community));
                    communityFilterText = opt ? (opt.textContent || '').trim() : community;
                } else {
                    communityFilterText = community || '';
                }
            } catch (e) { communityFilterText = community || ''; }

            let visible = true;
            if (region) visible = visible && (trRegion === region);
            if (community) visible = visible && (trCommunity === community);
            if (system) visible = visible && (trSystems.split(',').map(s => s.trim()).includes(system));
            if (year) {
                const years = [];
                if (trRequested) years.push((new Date(trRequested)).getFullYear().toString());
                if (trCompleted) years.push((new Date(trCompleted)).getFullYear().toString());
                visible = visible && (years.includes(year));
            }
            if (fromDate) {
                const from = new Date(fromDate);
                let ok = false;
                if (trRequested) ok = ok || (new Date(trRequested) >= from);
                if (trCompleted) ok = ok || (new Date(trCompleted) >= from);
                visible = visible && ok;
            }
            return visible;
        }

                // Remove the previously registered agriculture filter
        if (
            window.jQuery &&
            $.fn.dataTable &&
            window.agricultureDataTableFilter
        ) {
            const oldFilterIndex = $.fn.dataTable.ext.search.indexOf(
                window.agricultureDataTableFilter
            );

            if (oldFilterIndex !== -1) {
                $.fn.dataTable.ext.search.splice(oldFilterIndex, 1);
            }
        }

        window.agricultureDataTableFilter = function (settings, data, dataIndex) {
            const filterableTables = [
                'requestedHoldersTable',
                'confirmedHoldersTable',
                'progressHoldersTable',
                'completedHoldersTable'
            ];

            const tableId = settings.nTable?.id ?? '';

            if (!filterableTables.includes(tableId)) {
                return true;
            }

            const row = settings.aoData[dataIndex]?.nTr;

            return computeVisibleForRow(row);
        };

        if (window.jQuery && $.fn.dataTable) {
            $.fn.dataTable.ext.search.push(
                window.agricultureDataTableFilter
            );
        }

        // Redraw DataTables after applying the custom filter
        Object.keys(dtMap).forEach(id => {
            try {
                dtMap[id].draw();
            } catch (e) {
                console.error(
                    'Error filtering DataTable:',
                    id,
                    e
                );
            }
        });

// Filter tables using their simple pagination instance
document
    .querySelectorAll('#agricultureUserTabContent table')
    .forEach(table => {
        const tableId = table.id || '';

        if (tableId && dtMap[tableId]) {
            return;
        }

        const simplePager =
            window.simpleTablePagers?.[tableId];

        if (simplePager) {
            simplePager.setFilter(row => {
                return computeVisibleForRow(row);
            });

            return;
        }

        table.querySelectorAll('tbody tr').forEach(row => {
            try {
                row.style.display =
                    computeVisibleForRow(row) ? '' : 'none';
            } catch (error) {
                row.style.display = '';
            }
        });
    });

        // // After filtering rows, update summary metrics and community table to reflect visible rows
        // try { updateSummaryMetrics(); } catch (e) { }
        // Holders by Community is a complete server-side summary of all active
        // agriculture holders and must not be reduced to visible table rows.
    }

    // Helpers to compute summary metrics from visible rows
    function getVisibleRows(tableId) {
        const table = document.getElementById(tableId);
        if (!table) return [];
        try {
            if (window.jQuery && $.fn.dataTable && $.fn.dataTable.isDataTable('#' + tableId)) {
                const dt = $('#' + tableId).DataTable();
                // rows({search:'applied'}) returns all rows matching current search/filter
                const nodes = dt.rows({ search: 'applied' }).nodes();
                return Array.from(nodes || []);
            }
        } catch (e) { /* ignore */ }

        const rows = Array.from(table.querySelectorAll('tbody tr'));
        return rows.filter(r => r.style.display !== 'none');
    }

    function sumDataAttr(rows, attr) {
        return rows.reduce((s, r) => {
            try {
                const v = (r.dataset && r.dataset[attr]) ? parseInt(r.dataset[attr]) : 0;
                return s + (isNaN(v) ? 0 : v);
            } catch (e) { return s; }
        }, 0);
    }

    function updateSummaryMetrics() {
        const mainTableIds = ['requestedHoldersTable','confirmedHoldersTable','progressHoldersTable','completedHoldersTable'];
        const aggregateTableIds = mainTableIds;
        const counts = {};
        let totalMain = 0;
        let totalSheep = 0;
        let totalMixing = 0;
        let totalShared = 0;
        let totalWorkshop = 0;
        let completedAzolla = 0;
        const communitySet = new Set();

        // counts and holder totals
        mainTableIds.forEach(id => {
            const rows = getVisibleRows(id);
            // mainCount = visible main holder rows for this tab
            const mainCount = rows.length;
            // sharedAttached = sum of shared holders attached to those main rows
            const sharedAttached = sumDataAttr(rows, 'sharedcount');
            // counts[id] represents combined main + shared for the tab badge
            counts[id] = mainCount + sharedAttached;
            // totalMain should remain the count of main holders only
            totalMain += mainCount;
            if (id === 'completedHoldersTable') {
                completedAzolla = sumDataAttr(rows, 'azolla');
            }
            rows.forEach(r => {
                try { const c = (r.dataset && r.dataset.community) ? r.dataset.community : ''; if (c) communitySet.add(c); } catch (e) {}
            });
        });

        // aggregates from the visible holder tables
        aggregateTableIds.forEach(id => {
            const rows = getVisibleRows(id);
            totalSheep += sumDataAttr(rows, 'sheep');
            totalMixing += sumDataAttr(rows, 'mixing');
            totalShared += sumDataAttr(rows, 'sharedcount');
            totalWorkshop += sumDataAttr(rows, 'workshop');
        });

        // update DOM elements if present
        const setText = (id, val) => { try { const el = document.getElementById(id); if (el) el.innerText = val; } catch (e) {} };

        setText('summaryBadge', totalMain);
        setText('summaryCommunities', communitySet.size);
        setText('summaryAzolla', completedAzolla);
        setText('summaryMainHolders', totalMain);
        setText('summarySharedHolders', totalShared);
        setText('kpiTotalCurrentHolders', totalMain + totalShared);
        setText('kpiTotalSheep', totalSheep);
        setText('kpiTotalMixingMachines', totalMixing);
        setText('kpiTotalSharedHolders', totalShared);
        setText('kpiWorkshopHouseholds', totalWorkshop);

        setText('requestedCountKpi', counts['requestedHoldersTable'] || 0);
        setText('confirmedCountKpi', counts['confirmedHoldersTable'] || 0);
        setText('progressCountKpi', counts['progressHoldersTable'] || 0);
        setText('completedCountKpi', counts['completedHoldersTable'] || 0);
        // update top tab badges as well
        setText('tabRequestedCount', counts['requestedHoldersTable'] || 0);
        setText('tabConfirmedCount', counts['confirmedHoldersTable'] || 0);
        setText('tabProgressCount', counts['progressHoldersTable'] || 0);
        setText('tabCompletedCount', counts['completedHoldersTable'] || 0);
    }

    // Recompute and update the Holders by Community table based on visible holder rows
    function updateHoldersByCommunityTable() {
        const tableId = 'holdersByCommunityTable';
        const table = document.getElementById(tableId);
        if (!table) return;

        // build name map from existing table rows (preserve order)
        const existingRows = Array.from(table.querySelectorAll('tbody tr'));
        const nameMap = [];
        existingRows.forEach(r => {
            const a = r.querySelector('a.community-link');
            if (a) {
                const cid = a.dataset.communityId ?? '';
                const name = a.textContent.trim() || (cid === '' ? 'N/A' : cid);
                if (!nameMap.find(x => x.id === cid)) nameMap.push({ id: cid, name });
            }
        });

        // ensure N/A exists if present originally
        if (!nameMap.find(x => x.id === '')) {
            const naRow = existingRows.find(r => r.querySelector('a.community-link') && (r.querySelector('a.community-link').textContent||'').trim().toUpperCase() === 'N/A');
            if (naRow) nameMap.push({ id: '', name: 'N/A' });
        }

        // initialize counts (main holders) and shared counts
        const counts = {};
        const sharedCounts = {};
        nameMap.forEach(n => { counts[n.id] = 0; sharedCounts[n.id] = 0; }); 

        const holderTableIds = ['requestedHoldersTable','confirmedHoldersTable','progressHoldersTable','completedHoldersTable'];
        holderTableIds.forEach(id => {
            const rows = getVisibleRows(id);
            rows.forEach(r => {
                try {
                    let cid = (r.dataset && typeof r.dataset.community !== 'undefined') ? String(r.dataset.community) : '';
                    if (!cid) cid = '';
                    if (typeof counts[cid] === 'undefined') {
                        // if this community wasn't in original list, add it with a friendly name
                        counts[cid] = 0;
                        sharedCounts[cid] = 0;
                        // try to find a matching option in the community selects to get a display name
                        let displayName = cid || 'N/A';
                        try {
                            const opt = document.querySelector('#filterByCommunityVisible option[value="' + cid + '"]') || document.querySelector('#filterByCommunity option[value="' + cid + '"]');
                            if (opt && opt.textContent && opt.textContent.trim()) {
                                displayName = opt.textContent.trim();
                            } else {
                                // fallback: try to read the community cell text from this holder row
                                const txt = (r.querySelectorAll('td')[2]?.innerText || '').trim();
                                if (txt) displayName = txt;
                            }
                        } catch (e) { /* ignore */ }
                        nameMap.push({ id: cid, name: displayName });
                    }
                    // increment main holder count
                    counts[cid] = (counts[cid] || 0) + 1;
                    // accumulate shared holders attached to this main holder (data-sharedcount)
                    try {
                        const sc = parseInt(r.dataset.sharedcount) || 0;
                        sharedCounts[cid] = (sharedCounts[cid] || 0) + sc;
                    } catch (e) { }
                } catch (e) { }
            });
        });

        // rebuild tbody
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        let html = '';
        // Only include communities that have a count > 0
        const visibleNameMap = nameMap.filter(n => 
            (counts[n.id] || 0) > 0 &&
            String(n.name || '').trim().toLowerCase() !== 'search community'
        );        
        if (visibleNameMap.length === 0) {
            html = '<tr><td colspan="2" class="text-center text-muted">No community data available</td></tr>';
        } else {
            visibleNameMap.forEach(n => {
                const mainCount = counts[n.id] || 0;
                const sharedCount = sharedCounts[n.id] || 0;
                const total = mainCount + sharedCount;
                html += '<tr>' +
                    '<td><a href="#" class="community-link" data-community-id="' + (n.id ?? '') + '">' + escapeHtml(n.name) + '</a></td>' +
                    '<td class="text-end">' + total + '</td>' +
                    '</tr>';
            });
        }

        // remove existing simple pager if present
        const nextSibling = table.nextElementSibling;
        if (nextSibling && nextSibling.classList && nextSibling.classList.contains('simple-table-pager')) {
            nextSibling.remove();
        }

        // destroy DataTable instance if present
        try {
            if (window.jQuery && $.fn.dataTable && $.fn.dataTable.isDataTable('#' + tableId)) {
                $('#' + tableId).DataTable().destroy();
            }
        } catch (e) { }

        tbody.innerHTML = html;

        // re-init pagination for the updated table
        try {
            if (window.jQuery && $.fn.dataTable) {
                $('#' + tableId).DataTable({ paging:true, pageLength:10, lengthChange:true, searching:true, info:true, responsive:true });
            } else {
                applySimplePagination(tableId, 10);
            }
        } catch (e) { try { applySimplePagination(tableId, 10); } catch (err) { } }

        // rebind community links
        try { bindCommunityLinks(); } catch (e) { }
    }

    function bindFilterEvents() {
        ['filterByRegion','filterByCommunityVisible','filterBySystemType','filterByServiceYear','filterFromDate'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', applyFilters);
            // also handle select2 change via jQuery
            if (window.jQuery && $(el).data('select2')) {
                $(el).on('change', applyFilters);
            }
        });
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function makeAjaxRequest(url, method, onSuccess, onError) {
        fetch(url, {
            method,
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw data;
            }
            return data;
        })
        .then(onSuccess)
        .catch(onError);
    }

    function approveHolder(holderId) {
        Swal.fire({
            title: 'Approve Holder',
            text: 'Are you sure you want to approve this holder?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            cancelButtonText: 'No',
            customClass: {
                confirmButton: 'btn btn-primary me-3',
                cancelButton: 'btn btn-label-danger'
            },
            buttonsStyling: false
        }).then((result) => {
            if (!result.isConfirmed) return;

            makeAjaxRequest(
                '/agriculture-user/approve/' + holderId,
                'POST',
                (response) => {
                    Swal.fire('Approved', response.message || 'Agriculture holder approved.', 'success')
                        .then(() => location.reload());
                },
                (error) => {
                    Swal.fire('Error', error.message || 'Approval failed.', 'error');
                }
            );
        });
    }

    function rejectHolder(holderId) {
        Swal.fire({
            title: 'Reject Holder',
            text: 'Are you sure you want to reject this holder?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            cancelButtonText: 'No',
            customClass: {
                confirmButton: 'btn btn-primary me-3',
                cancelButton: 'btn btn-label-danger'
            },
            buttonsStyling: false
        }).then((result) => {
            if (!result.isConfirmed) return;

            makeAjaxRequest(
                '/agriculture-user/reject/' + holderId,
                'POST',
                (response) => {
                    Swal.fire('Rejected', response.message || 'Agriculture holder rejected.', 'success')
                        .then(() => location.reload());
                },
                (error) => {
                    Swal.fire('Error', error.message || 'Rejection failed.', 'error');
                }
            );
        });
    }

    function moveToProgress(holderId) {
        Swal.fire({
            title: 'Move to Progress',
            text: 'Are you sure you want to move this holder to progress?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            cancelButtonText: 'No',
            customClass: {
                confirmButton: 'btn btn-primary me-3',
                cancelButton: 'btn btn-label-danger'
            },
            buttonsStyling: false
        }).then((result) => {
            if (!result.isConfirmed) return;

            makeAjaxRequest(
                '/agriculture-user/move-to-progress/' + holderId,
                'POST',
                (response) => {
                    Swal.fire('Moved', response.message || 'Holder moved to progress.', 'success')
                        .then(() => location.reload());
                },
                (error) => {
                    Swal.fire('Error', error.message || 'Move failed.', 'error');
                }
            );
        });
    }

    function revertToRequested(holderId) {
        Swal.fire({
            title: 'Revert to Requested',
            text: 'Are you sure you want to revert this holder to requested?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            cancelButtonText: 'No',
            customClass: {
                confirmButton: 'btn btn-primary me-3',
                cancelButton: 'btn btn-label-danger'
            },
            buttonsStyling: false
        }).then((result) => {
            if (!result.isConfirmed) return;

            makeAjaxRequest(
                '/agriculture-user/revert-to-requested/' + holderId,
                'POST',
                (response) => {
                    Swal.fire('Updated', response.message || 'Holder reverted to requested.', 'success')
                        .then(() => location.reload());
                },
                (error) => {
                    Swal.fire('Error', error.message || 'Operation failed.', 'error');
                }
            );
        });
    }

    function markComplete(holderId) {
        Swal.fire({
            title: 'Mark as Complete',
            text: 'Are you sure you want to mark this holder as complete?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            cancelButtonText: 'No',
            customClass: {
                confirmButton: 'btn btn-primary me-3',
                cancelButton: 'btn btn-label-danger'
            },
            buttonsStyling: false
        }).then((result) => {
            if (!result.isConfirmed) return;

            makeAjaxRequest(
                '/agriculture-user/mark-complete/' + holderId,
                'POST',
                (response) => {
                    Swal.fire('Completed', response.message || 'Holder marked as completed.', 'success')
                        .then(() => location.reload());
                },
                (error) => {
                    Swal.fire('Error', error.message || 'Operation failed.', 'error');
                }
            );
        });
    }

    function deleteHolder(holderId, holderName = 'this holder') {
        Swal.fire({
            title: 'Delete Holder',
            text: `Are you sure you want to delete ${holderName}? This action archives the record.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            customClass: {
                confirmButton: 'btn btn-danger me-3',
                cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false
        }).then((result) => {
            if (!result.isConfirmed) return;

            makeAjaxRequest(
                '/agriculture-user/delete/' + holderId,
                'POST',
                (response) => {
                    Swal.fire('Deleted', response.message || 'Holder archived successfully.', 'success')
                        .then(() => location.reload());
                },
                (error) => {
                    Swal.fire('Error', error.message || 'Delete failed.', 'error');
                }
            );
        });
    }

    // Community modal helpers
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function bindCommunityLinks() {
        document.querySelectorAll('.community-link').forEach((el) => {
            el.onclick = function (e) {
                e.preventDefault();
                    console.log('clicked');

                const communityId = this.dataset.communityId || '';
                const communityName = this.textContent.trim();
                showCommunityModal(communityId, communityName);
            };
        });
    }


    function showCommunityModal(communityId, communityName) {
    const holderTableIds = [
        'requestedHoldersTable',
        'confirmedHoldersTable',
        'progressHoldersTable',
        'completedHoldersTable'
    ];

    const rows = Array.from(document.querySelectorAll('#agricultureUserTabContent table tbody tr'));

    const matched = rows.filter(r => {
        const tableId = r.closest('table')?.id || '';
        if (!holderTableIds.includes(tableId)) return false;

        const dataCommunity = (r.dataset.community || '').toString();

        if (communityId === '') {
            return !dataCommunity;
        }

        return dataCommunity === communityId ||
            r.querySelectorAll('td')[2]?.innerText.trim() === communityName;
    });

    const modalBody = document.querySelector('#communityDetailsModal .modal-body');
    const modalLabel = document.getElementById('communityDetailsModalLabel');

    if (modalLabel) modalLabel.innerText = communityName || 'Community Details';
    if (!modalBody) return;

    if (matched.length === 0) {
        modalBody.innerHTML = '<p class="text-muted">No agriculture details found for ' + escapeHtml(communityName) + '.</p>';
    } else {
        let html = '<div class="table-responsive"><table id="communityDetailsTable" class="table table-sm">' +
            '<thead><tr>' +
            '<th>Name</th>' +
            '<th>System(s)</th>' +
            '<th>Requested</th>' +
            '<th>Completed</th>' +
            '<th class="text-end">Shared</th>' +
            '</tr></thead><tbody>';

        matched.forEach(mainRow => {
            const tds = mainRow.querySelectorAll('td');
            const name = (tds[0]?.innerText || '').trim();
            const system = (tds[3]?.innerText || '').trim();
            const req = mainRow.dataset.requested || (tds[4]?.innerText.trim() || '');
            const comp = mainRow.dataset.completed || '';
            const shared = mainRow.dataset.sharedCount || mainRow.dataset.sharedcount || '0';

            html += '<tr class="table-light">' +
                '<td><strong>' + escapeHtml(name) + '</strong></td>' +
                '<td>' + escapeHtml(system) + '</td>' +
                '<td>' + escapeHtml(req) + '</td>' +
                '<td>' + escapeHtml(comp) + '</td>' +
                '<td class="text-end">' + escapeHtml(shared) + '</td>' +
                '</tr>';

        });

        html += '</tbody></table></div>';
        modalBody.innerHTML = html;

        try {
            if (window.jQuery && $.fn.dataTable) {
                if ($.fn.dataTable.isDataTable('#communityDetailsTable')) {
                    $('#communityDetailsTable').DataTable().destroy();
                }

                $('#communityDetailsTable').DataTable({
                    paging: true,
                    pageLength: 10,
                    lengthChange: true,
                    searching: true,
                    info: true,
                    responsive: true,
                    ordering: false
                });
            } else {
                applySimplePagination('communityDetailsTable', 10);
            }
        } catch (e) {
            try { applySimplePagination('communityDetailsTable', 10); } catch (err) { }
        }
    }

    if (window.bootstrap) {
        const modalEl = document.getElementById('communityDetailsModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}
    // Workshop modal initializer & open
    function initWorkshopModal() {
        const btn = document.getElementById('workshopKpiBtn');
        if (!btn) return;
        btn.addEventListener('click', function () {
            const modalEl = document.getElementById('workshopHouseholdsModal');
            const modal = new bootstrap.Modal(modalEl);
            // initialize table pagination inside modal
            try {
                if (window.jQuery && $.fn.dataTable) {
                    if ($.fn.dataTable.isDataTable('#workshopHouseholdsTable')) {
                        $('#workshopHouseholdsTable').DataTable().destroy();
                    }
                    $('#workshopHouseholdsTable').DataTable({
                        paging: true,
                        pageLength: 10,
                        lengthChange: true,
                        searching: true,
                        info: true,
                        responsive: true
                    });
                } else {
                    applySimplePagination('workshopHouseholdsTable', 10);
                }
            } catch (e) {
                try { applySimplePagination('workshopHouseholdsTable', 10); } catch (err) { }
            }
            modal.show();
        });
    }
    function showFeedingModal(holderId) {

        console.log('feeding holderId:', holderId);
        

        const modalEl = document.getElementById('feedingDetailsModal');

        if (!modalEl) return;

        const modalBody = modalEl.querySelector('.modal-body');

        const modal = new bootstrap.Modal(modalEl);

        modalBody.innerHTML = `
            <div class="text-center p-4">
                <div class="spinner-border text-success"></div>
            </div>
        `;

        fetch('/agriculture-feeding/details/' + holderId)
            .then(response => response.text())
            .then(html => {

                modalBody.innerHTML = html;

            })
            .catch(error => {

                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        Failed to load data
                    </div>
                `;

                console.log(error);

            });

        modal.show();
    }

    $(document).on('submit', '#feedingForm', function(e) {
    e.preventDefault();

    const form = $(this);
    const holderId = form.attr('action').split('/').pop();

    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: form.serialize(),

        success: function(response) {
            fetch('/agriculture-feeding/details/' + holderId)
                .then(res => res.text())
                .then(html => {
                    document.querySelector('#feedingDetailsModal .modal-body').innerHTML = html;
                });
        },

        error: function(xhr) {
            console.log(xhr.responseText);
        }
    });
});

function deleteFeeding(id) {
    Swal.fire({
        title: 'Delete Feeding Record',
        text: 'Are you sure you want to delete this feeding record?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel',
        customClass: {
            confirmButton: 'btn btn-danger me-3',
            cancelButton: 'btn btn-label-secondary'
        },
        buttonsStyling: false
    }).then((result) => {
        if (!result.isConfirmed) return;

        const holderId = $('#feedingForm').attr('action').split('/').pop();

        $.ajax({
            url: '/agriculture-feeding/' + id,
            type: 'DELETE',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function() {
                fetch('/agriculture-feeding/details/' + holderId)
                    .then(res => res.text())
                    .then(html => {
                        document.querySelector('#feedingDetailsModal .modal-body').innerHTML = html;
                    });
            },
            error: function(xhr) {
                console.log(xhr.responseText);
            }
        });
    });
}
function editFeeding(id) {
    const row = $('#feeding-row-' + id);
    if (!row.length) return;

    const cells = row.find('td');

    const animalTypeId = row.data('animal-type-id');
    const feedItemId = row.data('feed-item-id');
    const amountUnitId = row.data('amount-unit-id');

    cells.eq(0).html(`<select class="form-select form-select-sm">${$('#animalTypesTemplate').html()}</select>`);
    cells.eq(0).find('select').val(String(animalTypeId));

    cells.eq(1).html(`<input type="number" class="form-control form-control-sm" value="${cells.eq(1).text().trim()}">`);

    cells.eq(2).html(`<select class="form-select form-select-sm">${$('#feedItemsTemplate').html()}</select>`);
    cells.eq(2).find('select').val(String(feedItemId));

    cells.eq(3).html(`<input type="number" step="0.01" class="form-control form-control-sm" value="${cells.eq(3).text().trim()}">`);

    cells.eq(4).html(`<select class="form-select form-select-sm">${$('#amountUnitsTemplate').html()}</select>`);
    cells.eq(4).find('select').val(String(amountUnitId));

    cells.eq(5).html(`<input type="number" step="0.0001" class="form-control form-control-sm" value="${cells.eq(5).text().trim()}">`);
    cells.eq(6).html(`<input type="number" step="0.0001" class="form-control form-control-sm" value="${cells.eq(6).text().trim()}">`);
    cells.eq(7).html(`<input type="number" step="0.0001" class="form-control form-control-sm" value="${cells.eq(7).text().trim()}">`);
    cells.eq(8).html(`<input type="number" step="0.0001" class="form-control form-control-sm" value="${cells.eq(8).text().trim()}">`);


    cells.eq(9).html(`
        <button type="button" class="btn btn-success btn-sm" onclick="updateFeeding(${id})">
            Save
        </button>
    `);
}

function updateFeeding(id) {
    const row = $('#feeding-row-' + id);
    const holderId = $('#feedingForm').attr('action').split('/').pop();

    $.ajax({
        url: '/agriculture-feeding/' + id,
        type: 'PUT',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),

            animal_type_id: row.find('select').eq(0).val(),
            animal_number: row.find('input').eq(0).val(),
            feed_item_id: row.find('select').eq(1).val(),
            amount: row.find('input').eq(1).val(),
            amount_unit_id: row.find('select').eq(2).val(),
            protein: row.find('input').eq(2).val(),
            calcium: row.find('input').eq(3).val(),
            phosphorus: row.find('input').eq(4).val(),
            sodium: row.find('input').eq(5).val(),
            notes: row.find('input').eq(6).val()
        },
        success: function() {
            $.ajax({
                url: '/agriculture-feeding/details/' + holderId,
                type: 'GET',
                success: function(html) {
                    $('#feedingDetailsModal .modal-body').html(html);
                }
            });
        },
        error: function(xhr) {
            console.log(xhr.responseText);
        }
    });
}
function initSamplingTable() {
    const rows = $('#samplingTable tbody tr');
    const perPage = 5;
    let page = 1;
    const totalPages = Math.ceil(rows.length / perPage);

    function render() {
        rows.hide();

        const start = (page - 1) * perPage;
        const end = start + perPage;

        rows.slice(start, end).show();

        $('#samplingPageInfo').text(
            'Showing ' + (start + 1) + ' to ' + Math.min(end, rows.length) + ' of ' + rows.length
        );

        $('#samplingPrevBtn').prop('disabled', page === 1);
        $('#samplingNextBtn').prop('disabled', page >= totalPages);
    }

    $('#samplingPrevBtn').off('click').on('click', function () {
        if (page > 1) {
            page--;
            render();
        }
    });

    $('#samplingNextBtn').off('click').on('click', function () {
        if (page < totalPages) {
            page++;
            render();
        }
    });

    render();
}

function loadSamplingModal(holderId) {
    $.ajax({
        url: '/agriculture-sampling/' + holderId,
        type: 'GET',
        
        success: function(html) {
            $('#samplingDetailsModal .modal-body').html(html);

            initSamplingTable();
        },
        error: function(xhr) {
            console.log(xhr.responseText);
        }
    });
}

function showSamplingModal(holderId) {
    const modalEl = document.getElementById('samplingDetailsModal');

    $('#samplingDetailsModal .modal-body').html(
        '<div class="text-center p-4"><div class="spinner-border"></div></div>'
    );

    bootstrap.Modal.getOrCreateInstance(modalEl).show();

    loadSamplingModal(holderId);
}

$(document).on('submit', '#SamplingForm', function(e) {
    e.preventDefault();

    const form = $(this);
    const holderId = form.attr('action').split('/').pop();

    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: form.serialize(),
        success: function() {
            loadSamplingModal(holderId);
        },
        error: function(xhr) {
            console.log(xhr.responseText);
        }
    });
});

function deleteSampling(id) {
    Swal.fire({
        title: 'Delete Sampling',
        text: 'Are you sure you want to delete this sampling record?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel',
        customClass: {
            confirmButton: 'btn btn-danger me-3',
            cancelButton: 'btn btn-label-secondary'
        },
        buttonsStyling: false
    }).then((result) => {
        if (!result.isConfirmed) return;

        const holderId = $('#SamplingForm').attr('action').split('/').pop();

        $.ajax({
            url: '/agriculture-sampling/' + id,
            type: 'DELETE',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function() {
                loadSamplingModal(holderId);
            },
            error: function(xhr) {
                console.log(xhr.responseText);
            }
        });
    });
}

function editSampling(id) {
    const row = $('#sampling-row-' + id);
    if (!row.length) return;

    const cells = row.find('td');

    cells.eq(0).html(`<input type="date" class="form-control form-control-sm" value="${cells.eq(0).text().trim()}">`);
    cells.eq(1).html(`<input type="number" step="0.01" class="form-control form-control-sm" value="${cells.eq(1).text().trim()}">`);
    cells.eq(2).html(`<input type="number" step="0.01" class="form-control form-control-sm" value="${cells.eq(2).text().trim()}">`);
    cells.eq(3).html(`<input type="number" step="0.01" class="form-control form-control-sm" value="${cells.eq(3).text().trim()}">`);
    cells.eq(4).html(`<input type="number" step="0.01" class="form-control form-control-sm" value="${cells.eq(4).text().trim()}">`);
    cells.eq(5).html(`<input type="number" step="0.01" class="form-control form-control-sm" value="${cells.eq(5).text().trim()}">`);

    cells.eq(6).html(`
        <button type="button" class="btn btn-success btn-sm" onclick="updateSampling(${id})">
            Save
        </button>
    `);
}

function updateSampling(id) {
    const row = $('#sampling-row-' + id);
    const inputs = row.find('input');
    const holderId = $('#SamplingForm').attr('action').split('/').pop();

    $.ajax({
        url: '/agriculture-sampling/' + id,
        type: 'PUT',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            date: inputs.eq(0).val(),
            ph: inputs.eq(1).val(),
            ec: inputs.eq(2).val(),
            tds: inputs.eq(3).val(),
            turbidity: inputs.eq(4).val(),
            colony: inputs.eq(5).val()
        },
        success: function() {
            loadSamplingModal(holderId);
        },
        error: function(xhr) {
            console.log(xhr.responseText);
        }
    });
}
    // Open single-holder QR code route in a new tab (backend should handle this route)
    function generateQRCode(holderId) {
        try {
            const url = '/agriculture-user/qrcode/' + holderId;
            window.open(url, '_blank');
        } catch (e) { console.warn('Unable to open QR code:', e); }
    }

    // Intercept export form submission to handle QR export (downloads ZIP)
    (function() {
        const form = document.getElementById('agricultureExportForm');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            try {
                const exportType = document.getElementById('collapseExportTypeSelect')?.value || '';
                if (exportType === 'qr_codes') {
                    e.preventDefault();
                    // build query params from relevant fields
                    const params = new URLSearchParams();
                    const cycle = document.getElementById('collapseCycleYearSelect')?.value || '';
                    const community = document.getElementById('filterByCommunity')?.value || '';
                    if (cycle) params.append('cycle_year', cycle);
                    if (community) params.append('community', community);
                    const url = '/agriculture-user/download-all-qrcodes' + (params.toString() ? ('?' + params.toString()) : '');
                    window.location = url;
                }
            } catch (err) { /* ignore and allow normal submit */ }
        });
    })();
    

    
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll(
        '#agricultureUserTabs button[data-bs-toggle="tab"]'
    );

    const savedTab = sessionStorage.getItem('agricultureActiveTab');

    if (savedTab) {
        const trigger = document.querySelector(
            '#agricultureUserTabs button[data-bs-target="' + savedTab + '"]'
        );

        if (trigger) {
            bootstrap.Tab.getOrCreateInstance(trigger).show();
        }
    }

    tabs.forEach(tab => {
        tab.addEventListener('shown.bs.tab', function (e) {
            const target = e.target.getAttribute('data-bs-target');

            sessionStorage.setItem(
                'agricultureActiveTab',
                target
            );
        });
    });
});
</script>

@endsection

@section('content')
@php
    $requestedHolders = $requestedHolders ?? collect();
    $confirmedHolders = $confirmedHolders ?? collect();
    $progressHolders = $progressHolders ?? collect();
    $completedHolders = $completedHolders ?? collect();

    $allHolders = $requestedHolders
        ->concat($confirmedHolders)
        ->concat($progressHolders)
        ->concat($completedHolders)
        ->unique('id')
        ->values();

    $holdersByCommunity = ($holdersByCommunity ?? $allHolders)
        ->unique('id')
        ->values();

    $servedHolders = $completedHolders;

    $filterCommunities = $holdersByCommunity
        ->map(fn ($holder) => $holder->community)
        ->filter()
        ->reject(function ($community) {
            $name = trim($community->english_name ?? $community->name ?? '');
            return strtolower($name) === 'search community';
        })
        ->unique('id')
        ->values();
    
    // Main and shared holders are both stored in agriculture_holders.
    $totalMainHolders = $servedHolders
        ->where('is_main_mixer', 1)
        ->count();

    $totalSharedHolders = $servedHolders
        ->where('is_main_mixer', 0)
        ->count();

    $totalCurrentHolders = $servedHolders->count();
    $requestedCount = $requestedHolders->count();
    $confirmedCount = $confirmedHolders->count();
    $progressCount = $progressHolders->count();
    $completedCount = $completedHolders->count();

    // Status collections already include shared records from agriculture_holders.
    // Keep these at zero to prevent adding shared holders a second time.
    $requestedShared = 0;
    $confirmedShared = 0;
    $progressShared = 0;
    $completedShared = 0;

    $percentage = fn ($count) => $totalMainHolders > 0
        ? round(($count / $totalMainHolders) * 100)
        : 0;

    $totalSheep = $servedHolders->sum('size_of_herds');

    // Completed holders already contain main and shared agriculture_holder records.
    $totalAzolla = $completedHolders->sum('azolla_unit');

$communityStats = $servedHolders
    ->filter(fn ($holder) => $holder->community)
    ->groupBy(
        fn ($holder) =>
            $holder->community->english_name
            ?? $holder->community->name
            ?? 'Unknown'
    )
    ->map(fn ($group) => $group->count())
    ->sortDesc();

$communityCount = $communityStats->count();
    $canManage = in_array(optional(Auth::guard('user')->user())->user_type_id, [1, 2, 14,15]);

    // Count households that attended agriculture workshop (workshop_type_id = 6)


    // Load workshop entries (fall back to per-row lookups to avoid join issues)
    try {
        $rawEntries = \Illuminate\Support\Facades\DB::table('workshop_communities')
            ->where('workshop_type_id', 6)
            ->distinct()
            ->get();

        $workshopEntries = collect();
        foreach ($rawEntries as $we) {
            try {
                $householdName = null;
                if (!empty($we->household_id)) {
                    $householdName = \Illuminate\Support\Facades\DB::table('households')->where('id', $we->household_id)->value('english_name');
                }
                $communityName = null;
                if (!empty($we->community_id)) {
                    $communityName = \Illuminate\Support\Facades\DB::table('communities')->where('id', $we->community_id)->value('english_name');
                }

                $leaderName = null;
                $leaderIdCandidates = [$we->led_by ?? null, $we->lead_by ?? null, $we->created_by ?? null];
                foreach ($leaderIdCandidates as $lid) {
                    if (empty($lid)) continue;
                    $ln = \Illuminate\Support\Facades\DB::table('users')->where('id', $lid)->value('name');
                    if ($ln) { $leaderName = $ln; break; }
                }

                $entry = (object) array_merge((array) $we, [
                    'household_name' => $householdName,
                    'community_name' => $communityName,
                    'leader_name' => $leaderName,
                ]);
                $workshopEntries->push($entry);
                $agricultureWorkshopHouseholds = $workshopEntries->count();
            } catch (\Throwable $e) {
                // skip problematic row
            }
        }
    } catch (\Throwable $e) {
        $workshopEntries = collect();
    }

@endphp

@if(session()->has('message'))
    <div class="row">
        <div class="col-12">
            <div class="alert alert-success">{{ session('message') }}</div>
        </div>
    </div>
@endif

@if(session()->has('error'))
    <div class="row">
        <div class="col-12">
            <div class="alert alert-danger">{{ session('error') }}</div>
        </div>
    </div>
@endif

<div class="container">
    <div class="mb-3 d-flex flex-wrap gap-2">
        <button class="btn btn-primary" id="topExportBtn" type="button">
            <i class="fa-solid fa-file-export me-1"></i> Export Data
        </button>
        <button class="btn btn-primary" id="topPurchaseBtn" type="button">
            <i class="fa-solid fa-receipt me-1"></i> Agriculture Holders Report
        </button>
        <button class="btn btn-primary" id="topToggleAllBtn" type="button">
            <i class="fa-solid fa-expand me-1"></i> Toggle All
        </button>
    </div>


    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <span class="text-muted fw-light">This page shows </span> Services Related to Agriculture Holders
    </h4>
        <div class="collapse" id="collapseAgricultureExport">
        <div class="card mb-3">
            <div class="card-header">
                <strong>Export Agriculture Holders</strong>
            </div>
            <form id="agricultureExportForm" method="GET" action="{{ route('agriculture-user.export') }}">
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label">Cycle Year</label>
                            <select id="collapseCycleYearSelect" name="cycle_year" class="form-select">
                                <option value="">All</option>
                                @foreach(($agricultureSystemCycles ?? []) as $cycle)
                                    <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Export Type</label>
                            <select id="collapseExportTypeSelect" name="export_type" class="form-select">
                                <option value="survey">Agriculture Holders Report</option>
                                <option value="project_progress">Agriculture Project Progress</option>
                                <option value="qr_codes">Export QR codes</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Filter by Community</label>
                            <select id="filterByCommunity" class="form-select" name="community">
                                <option value="">All Communities</option>
                                @foreach($filterCommunities as $community)
                                    <option value="{{ $community->id }}" data-region="{{ $community->region_id ?? '' }}">{{ $community->english_name ?? $community->name ?? $community->id }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 d-flex align-items-end">
                            <button id="collapseExportButton" class="btn btn-info w-100" type="submit">
                                <i class="fa-solid fa-file-excel"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div id="agricultureFilters" class="card mb-3 p-3">
        <div class="row g-3">
            <div class="col-xl-3 col-lg-4 col-md-6">
                <label class="form-label">Filter By Region</label>
                <select id="filterByRegion" class="form-select">
                    <option value="">Search Region</option>
                    @foreach(($regions ?? []) as $region)
                        <option value="{{ $region->id }}">{{ $region->english_name ?? $region->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-3 col-lg-4 col-md-6">
                <label class="form-label">Filter By Community</label>
                <select id="filterByCommunityVisible" class="form-select">
                    <option value="">Search Community</option>
                    @foreach($filterCommunities as $community)
                        <option value="{{ $community->id }}" data-region="{{ $community->region_id ?? '' }}">{{ $community->english_name ?? $community->name ?? $community->id }}</option>
                    @endforeach
                </select>
            </div>



            <div class="col-xl-3 col-lg-4 col-md-6">
                <label class="form-label">Filter By System Type</label>
                <select id="filterBySystemType" class="form-select">
                    <option value="">Choose one...</option>
                    @foreach(($agricultureSystems ?? []) as $system)
                        <option value="{{ $system->id }}">{{ $system->name }}</option>
                    @endforeach
                </select>
            </div>



            <div class="col-xl-3 col-lg-4 col-md-6">
                <label class="form-label">Filter By Service Year</label>
                <select id="filterByServiceYear" class="form-select">
                    <option value="">Choose one...</option>
                    @php
                        $years = collect();
                        foreach ($allHolders as $holder) {
                            try {
                                if (!empty($holder->requested_date)) {
                                    $years->push(is_string($holder->requested_date) ? substr($holder->requested_date, 0, 4) : $holder->requested_date->format('Y'));
                                }
                                if (!empty($holder->completed_date)) {
                                    $years->push(is_string($holder->completed_date) ? substr($holder->completed_date, 0, 4) : $holder->completed_date->format('Y'));
                                }
                            } catch (\Throwable $e) {
                            }
                        }
                        $years = $years->unique()->sortDesc()->values();
                    @endphp
                    @foreach($years as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-3 col-lg-4 col-md-6">
                <label class="form-label">Installation date from</label>
                <input type="date" id="filterFromDate" class="form-control">
            </div>

            <div class="col-12 col-lg-4 col-md-6 d-flex align-items-end">
                <div>
                    <label class="form-label d-block">Clear All Filters</label>
                    <button class="btn btn-dark" id="clearFiltersButton" type="button">
                        <i class="fa-solid fa-eraser"></i> Clear Filters
                    </button>
                </div>
            </div>
        </div>
    </div>



    <div class="card my-2">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    @if($canManage)
                        <a class="btn btn-success me-2" href="{{ url('agriculture-user', 'create') }}">
                            <i class="fa-solid fa-plus fs-5"></i> Create New Agriculture User
                        </a>
                    @endif
                </div>
            </div>

            <ul class="nav nav-tabs" id="agricultureUserTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="summary-tab" data-bs-toggle="tab" data-bs-target="#summary-holders" type="button" role="tab" aria-controls="summary-holders" aria-selected="true">
                        <i class="fas fa-chart-pie me-2"></i> Summary
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="requested-tab" data-bs-toggle="tab" data-bs-target="#requested-holders" type="button" role="tab" aria-controls="requested-holders" aria-selected="false">
                        <i class="fas fa-clock me-2"></i> All Requested Holders
                        <span id="tabRequestedCount" class="badge ms-2" style="background-color: #d6f7fa; color: #00cfdd;">{{ $requestedCount + ($requestedShared ?? 0) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="confirmed-tab" data-bs-toggle="tab" data-bs-target="#confirmed-holders" type="button" role="tab" aria-controls="confirmed-holders" aria-selected="false">
                        <i class="fas fa-check-circle me-2"></i> All Confirmed
                        <span id="tabConfirmedCount" class="badge ms-2" style="background-color: #bcbdbe; color: #28a745;">{{ $confirmedCount + ($confirmedShared ?? 0) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="progress-tab" data-bs-toggle="tab" data-bs-target="#progress-holders" type="button" role="tab" aria-controls="progress-holders" aria-selected="false">
                        <i class="fas fa-spinner me-2"></i> All In Progress
                        <span id="tabProgressCount" class="badge ms-2" style="background-color: #e7ebef; color: #69809a;">{{ $progressCount + ($progressShared ?? 0) }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed-holders" type="button" role="tab" aria-controls="completed-holders" aria-selected="false">
                        <i class="fas fa-check-double me-2"></i> All Completed
                        <span id="tabCompletedCount" class="badge ms-2" style="background-color: #dff9ec; color: #3fdb8d;">{{ $completedCount + ($completedShared ?? 0) }}</span>
                    </button>
                </li>
            </ul>

            <div class="tab-content mt-3" id="agricultureUserTabContent">   
                <div class="tab-pane fade show active" id="summary-holders" role="tabpanel" aria-labelledby="summary-tab">
                    <div class="served-bar mb-3">
                        <div>
                            <div class="title fw-bold">Served Summary</div>
                            <div class="subtitle text-muted">Overview of Agriculture Holders and Communities</div>
                        </div>

                        <div class="summary-mini">
                            <div class="mini-tile">
                                <div class="icon bg-teal"><i class="fas fa-users"></i></div>
                                <div class="mini-text">
                                    <div class="value" id="summaryCommunities">{{ $communityCount }}</div>
                                    <div class="label">Served communities</div>
                                </div>
                            </div>

                            

                            <div class="mini-tile">
                                <div class="icon bg-orange"><i class="fas fa-users-cog"></i></div>
                                <div class="mini-text">
                                    <div class="value" id="summaryMainHolders">{{ $totalMainHolders }}</div>
                                    <div class="label">Total main holders</div>
                                </div>
                            </div>
                            <div class="mini-tile">
                                <div class="icon bg-purple"><i class="fas fa-user-friends"></i></div>
                                <div class="mini-text">
                                    <div class="value" id="summarySharedHolders">{{ $totalSharedHolders }}</div>
                                    <div class="label">Total shared holders</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 justify-content-center">
                        <div class="col-md-3">
                            <div class="kpi-hero dark shadow-sm">
                                <div class="text-center">
                                    <div class="small text-light opacity-75">Total Current Holders</div>
                                    <div class="num" id="kpiTotalCurrentHolders">{{ $totalCurrentHolders }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="kpi-hero blue2 shadow-sm">
                                <div class="text-center">
                                    <div class="small text-light opacity-75">Total Mixing Machines</div>
                                    <div class="num" id="kpiTotalMixingMachines">{{ $totalMixingMachines ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                    
                        <div class="col-md-3">
                            <div class="kpi-hero dark shadow-sm">
                                <div class="text-center">
                                    <div class="small text-light opacity-75">Total Shared Holders: </div>
                                    <div class="num" id="kpiTotalSharedHolders">{{ $totalSharedHolders }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="kpi-hero blue shadow-sm">
                                <div class="text-center">
                                    <div class="small text-light opacity-75">Total Sheeps</div>
                                    <div class="num" id="kpiTotalSheep">{{ $totalSheep }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1 justify-content-center">
                        <div class="col-md-2">
                            <div class="kpi-card orange shadow-sm text-center">
                                <div>
                                    <div class="small">Requested</div>
                                    <div class="h3 mb-0" id="requestedCountKpi">{{ $requestedCount }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="kpi-card red shadow-sm text-center">
                                <div>
                                    <div class="small">Confirmed</div>
                                    <div class="h3 mb-0" id="confirmedCountKpi">{{ $confirmedCount }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="kpi-card blue shadow-sm text-center">
                                <div>
                                    <div class="small">In Progress</div>
                                    <div class="h3 mb-0" id="progressCountKpi">{{ $progressCount }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="kpi-card red shadow-sm text-center">
                                <div>
                                    <div class="small">Completed</div>
                                    <div class="h3 mb-0" id="completedCountKpi">{{ $completedCount }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div id="workshopKpiBtn" class="kpi-card orange shadow-sm text-center" style="cursor:pointer;">
                                <div>
                                        <div class="small">Workshop Households</div>
                                        <div class="h3 mb-0" id="kpiWorkshopHouseholds">{{ $agricultureWorkshopHouseholds ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body">
                            <h6 class="mb-3">Holders by Community</h6>
                            <div class="table-responsive">
                                <table id="holdersByCommunityTable" class="table table-sm table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Community</th>
                                            <th class="text-end">Holders</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            // Build counts keyed by community id so we can link by id
                                            $communityCounts = [];
                                            foreach ($filterCommunities as $c) {
                                                $name = trim($c->english_name ?? $c->name ?? '');

                                                if (strtolower($name) === 'search community') {
                                                    continue;
                                                }

                                                $cid = $c->id ?? null;
                                                if ($cid === null) continue;

                                                $count = $holdersByCommunity->filter(fn($h) => optional($h->community)->id == $cid)->count();
                                                $communityCounts[$cid] = ['name' => $name ?: $cid, 'count' => $count];
                                            }
                                            // handle holders without community
                                            $naCount = $holdersByCommunity->filter(fn($h) => empty(optional($h->community)->id))->count();
                                        @endphp

                                        @if(count($communityCounts) === 0 && $naCount === 0)
                                            <tr>
                                                <td colspan="2" class="text-center text-muted">No community data available</td>
                                            </tr>
                                        @else
                                            @foreach($communityCounts as $cid => $info)
                                                <tr>
                                                    <td>
                                                        <a href="#" class="community-link" data-community-id="{{ $cid }}">{{ $info['name'] }}</a>
                                                    </td>
                                                    <td class="text-end">{{ $info['count'] }}</td>
                                                </tr>
                                            @endforeach
                                            @if($naCount > 0)
                                                <tr>
                                                    <td><a href="#" class="community-link" data-community-id="">N/A</a></td>
                                                    <td class="text-end">{{ $naCount }}</td>
                                                </tr>
                                            @endif
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="requested-holders" role="tabpanel" aria-labelledby="requested-tab">
                    <div class="served-bar mb-3">
                        <div class="d-flex gap-2">
                            @if($canManage)
                                <button type="button" class="btn btn-warning" id="importRequestedBtn">
                                    <i class="fa-solid fa-upload fs-5"></i> Import Requested Holders
                                </button>
                            @endif
                        </div>

                        <div style="min-width:260px;">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input id="requestedSearch" type="text" class="form-control" placeholder="Search requested holders...">
                            </div>
                        </div>
                    </div>

                    <table id="requestedHoldersTable" class="table table-striped my-2">
                        <thead>
                            <tr>
                                <th class="text-center">Household Name</th>
                                <th class="text-center">Holder Type</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Agriculture System</th>
                                <th class="text-center">Request Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($requestedHolders as $holder)
                                @php
                                    $reqSystems = $holder->agricultureSystems->pluck('id')->join(',');
                                    $reqCommunityId = $holder->community->id ?? '';
                                    $reqRegionId = $holder->community->region_id ?? '';
                                    $reqRequestedDate = $holder->requested_date ? (is_string($holder->requested_date) ? $holder->requested_date : $holder->requested_date->format('Y-m-d')) : '';
                                    $reqCompletedDate = '';
                                @endphp
                                <tr data-community="{{ $reqCommunityId }}" data-region="{{ $reqRegionId }}" data-systems="{{ $reqSystems }}" data-requested="{{ $reqRequestedDate }}" data-completed="{{ $reqCompletedDate }}" data-azolla="{{ $holder->azolla_unit ?? 0 }}" data-sheep="{{ $holder->size_of_herds ?? 0 }}" data-mixing="{{ $mixingPerHolder[$holder->id] ?? 0 }}" data-sharedcount="0" data-workshop="{{ $workshopPerHolder[$holder->id] ?? 0 }}">
                                    <td>{{ $holder->household->english_name ?? 'N/A' }}</td>
                                    <td class="text-center">
                                        @if((int) $holder->is_main_mixer === 1)
                                            <span class="badge bg-primary">Main</span>
                                        @else
                                            <span class="badge bg-info">Shared</span>
                                        @endif
                                    </td>
                                    <td>{{ $holder->community->english_name ?? $holder->community->name ?? 'N/A' }}</td>
                                    <td>
                                        @if($holder->agricultureSystems->count() > 0)
                                            <div class="fw-medium">
                                                {{ $holder->agricultureSystems->pluck('name')->filter()->join(', ') ?: 'Unknown Systems' }}
                                            </div>
                                            <small class="text-muted">{{ $holder->size_of_herds }} sheep • {{ $holder->azolla_unit }} units</small>
                                        @else
                                            <span class="text-muted">No systems assigned</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $holder->requested_date ? (is_string($holder->requested_date) ? $holder->requested_date : $holder->requested_date->format('Y-m-d')) : 'N/A' }}
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('agriculture-user.show', $holder->id) }}" class="text-decoration-none me-2" title="View Details">
                                            <i class="fas fa-eye text-primary fs-5"></i>
                                        </a>
                                        @if($canManage)
                                            <a href="{{ route('agriculture-user.edit', $holder->id) }}" class="text-decoration-none me-2" title="Edit">
                                                <i class="fa-solid fa-edit text-warning fs-5"></i>
                                            </a>
                                            <a href="#" class="text-decoration-none me-2" title="Approve" onclick="approveHolder({{ $holder->id }})">
                                                <i class="fas fa-check text-success fs-5"></i>
                                            </a>
                                            <a href="#" class="text-decoration-none" title="Reject" onclick="rejectHolder({{ $holder->id }})">
                                                <i class="fas fa-times text-danger fs-5"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        No requested holders found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="tab-pane fade" id="confirmed-holders" role="tabpanel" aria-labelledby="confirmed-tab">
                    <div class="served-bar mb-3">
                        <div>
                            <strong>Confirmed Holders</strong>
                        </div>

                        <div style="min-width:260px;">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input id="confirmedSearch" type="text" class="form-control" placeholder="Search confirmed holders...">
                            </div>
                        </div>
                    </div>

                    <table id="confirmedHoldersTable" class="table table-striped my-2">
                        <thead>
                            <tr>
                                <th class="text-center">Name</th>
                                <th class="text-center">Holder Type</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Agriculture System</th>
                                <th class="text-center">Confirmation Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($confirmedHolders as $holder)
                                @php
                                    $confSystems = $holder->agricultureSystems->pluck('id')->join(',');
                                    $confCommunityId = $holder->community->id ?? '';
                                    $confRegionId = $holder->community->region_id ?? '';
                                    $confRequestedDate = $holder->requested_date ? (is_string($holder->requested_date) ? $holder->requested_date : $holder->requested_date->format('Y-m-d')) : '';
                                    $confCompletedDate = $holder->confirmed_date ?? '';
                                @endphp
                                <tr data-community="{{ $confCommunityId }}" data-region="{{ $confRegionId }}" data-systems="{{ $confSystems }}" data-requested="{{ $confRequestedDate }}" data-completed="{{ $confCompletedDate }}" data-azolla="{{ $holder->azolla_unit ?? 0 }}" data-sheep="{{ $holder->size_of_herds ?? 0 }}" data-mixing="{{ $mixingPerHolder[$holder->id] ?? 0 }}" data-sharedcount="0" data-workshop="{{ $workshopPerHolder[$holder->id] ?? 0 }}">
                                    <td>{{ $holder->household->english_name ?? 'N/A' }}</td>
                                    <td class="text-center">
                                        @if((int) $holder->is_main_mixer === 1)
                                            <span class="badge bg-primary">Main</span>
                                        @else
                                            <span class="badge bg-info">Shared</span>
                                        @endif
                                    </td>
                                    <td>{{ $holder->community->english_name ?? $holder->community->name ?? 'N/A' }}</td>
                                    <td>
                                        @if($holder->agricultureSystems->count() > 0)
                                            <div class="fw-medium text-success">
                                                {{ $holder->agricultureSystems->pluck('name')->filter()->join(', ') ?: 'Unknown Systems' }}
                                            </div>
                                            <small class="text-muted">{{ $holder->size_of_herds }} sheep • {{ $holder->azolla_unit }} units</small>
                                        @else
                                            <span class="text-muted">No systems assigned</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $holder->confirmed_date ?? ($holder->requested_date ? (is_string($holder->requested_date) ? $holder->requested_date : $holder->requested_date->format('Y-m-d')) : 'N/A') }}
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('agriculture-user.show', $holder->id) }}" class="text-decoration-none me-2" title="View Details">
                                            <i class="fa-solid fa-eye text-primary fs-5"></i>
                                        </a>
                                        @if($canManage)
                                            <a href="{{ route('agriculture-user.edit', $holder->id) }}" class="text-decoration-none me-2" title="Edit">
                                                <i class="fa-solid fa-edit text-warning fs-5"></i>
                                            </a>
                                            <a href="#" class="text-decoration-none" title="Move to Progress" data-action="move-to-progress" data-holder-id="{{ $holder->id }}" data-holder-name="{{ $holder->household->english_name ?? 'N/A' }}">
                                                <i class="fa-solid fa-arrow-right text-info fs-5"></i>
                                            </a>
                                            <a href="#" class="text-decoration-none ms-2" title="Revert to Requested" data-action="revert-to-requested" data-holder-id="{{ $holder->id }}" data-holder-name="{{ $holder->household->english_name ?? 'N/A' }}">
                                                <i class="fa-solid fa-arrow-rotate-left text-secondary fs-5"></i>
                                            </a>
                                            <a href="#" class="text-decoration-none ms-2" title="Delete" data-action="delete-holder" data-holder-id="{{ $holder->id }}" data-holder-name="{{ $holder->household->english_name ?? 'N/A' }}">
                                                <i class="fas fa-trash text-danger fs-5"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                        <i class="fas fa-check-circle fa-2x mb-2 d-block"></i>
                                        No confirmed holders found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="tab-pane fade" id="progress-holders" role="tabpanel" aria-labelledby="progress-tab">
                    <div class="served-bar mb-3">
                        <div>
                            <strong>In Progress Holders</strong>
                        </div>

                        <div style="min-width:260px;">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input id="progressSearch" type="text" class="form-control" placeholder="Search in-progress holders...">
                            </div>
                        </div>
                    </div>

                    <table id="progressHoldersTable" class="table table-striped my-2">
                        <thead>
                            <tr>
                                <th class="text-center">Name</th>
                                <th class="text-center">Holder Type</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Agriculture System</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($progressHolders as $holder)
                                @php
                                    $progSystems = $holder->agricultureSystems->pluck('id')->join(',');
                                    $progCommunityId = $holder->community->id ?? '';
                                    $progRegionId = $holder->community->region_id ?? '';
                                    $progRequestedDate = $holder->requested_date ? (is_string($holder->requested_date) ? $holder->requested_date : $holder->requested_date->format('Y-m-d')) : '';
                                    $progCompletedDate = $holder->completed_date ?? '';
                                @endphp
                                <tr data-community="{{ $progCommunityId }}" data-region="{{ $progRegionId }}" data-systems="{{ $progSystems }}" data-requested="{{ $progRequestedDate }}" data-completed="{{ $progCompletedDate }}" data-azolla="{{ $holder->azolla_unit ?? 0 }}" data-sheep="{{ $holder->size_of_herds ?? 0 }}" data-mixing="{{ $mixingPerHolder[$holder->id] ?? 0 }}" data-sharedcount="0" data-workshop="{{ $workshopPerHolder[$holder->id] ?? 0 }}">
                                    <td>{{ $holder->household->english_name ?? 'N/A' }}</td>
                                    <td class="text-center">
                                        @if((int) $holder->is_main_mixer === 1)
                                            <span class="badge bg-primary">Main</span>
                                        @else
                                            <span class="badge bg-info">Shared</span>
                                        @endif
                                    </td>
                                    <td>{{ $holder->community->english_name ?? $holder->community->name ?? 'N/A' }}</td>
                                    <td>
                                        @if($holder->agricultureSystems->count() > 0)
                                            <div class="fw-medium text-info">
                                                {{ $holder->agricultureSystems->pluck('name')->filter()->join(', ') ?: 'Unknown Systems' }}
                                            </div>
                                            <small class="text-muted">{{ $holder->size_of_herds }} sheep • {{ $holder->azolla_unit }} units</small>
                                        @else
                                            <span class="text-muted">No systems assigned</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('agriculture-user.show', $holder->id) }}" class="text-decoration-none me-2" title="View Details">
                                            <i class="fa-solid fa-eye text-primary fs-5"></i>
                                        </a>
                                        <a href="#" class="text-decoration-none me-2" title="Generate QR" onclick="generateQRCode({{ $holder->id }})">
                                            <i class="fa-solid fa-qrcode text-secondary fs-5"></i>
                                        </a>
                                        @if($canManage)
                                            <a href="{{ route('agriculture-user.edit', $holder->id) }}" class="text-decoration-none me-2" title="Edit">
                                                <i class="fa-solid fa-edit text-warning fs-5"></i>
                                            </a>
                                            <a href="#" class="btn btn-sm btn-success" title="Mark Complete" data-action="mark-complete" data-holder-id="{{ $holder->id }}" data-holder-name="{{ $holder->household->english_name ?? 'N/A' }}">
                                                <i class="fa-solid fa-check-double"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="fas fa-spinner fa-2x mb-2 d-block"></i>
                                        No holders in progress found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="tab-pane fade" id="completed-holders" role="tabpanel" aria-labelledby="completed-tab">
                    <div class="served-bar mb-3">
                        <div>
                            <strong>Completed Holders</strong>
                        </div>

                        <div style="min-width:260px;">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input id="completedSearch" type="text" class="form-control" placeholder="Search completed holders...">
                            </div>
                        </div>
                    </div>
                    
<form id="samplingImportForm"
      action="{{ route('agriculture-sampling.import') }}"
      method="POST"
      enctype="multipart/form-data"
      class="d-inline">
    @csrf

    <input type="file"
           name="file"
           id="samplingImportFile"
           accept=".xlsx,.xls,.csv"
           class="d-none"
           onchange="document.getElementById('samplingImportForm').submit()">

    <button type="button"
            class="btn btn-info"
            onclick="document.getElementById('samplingImportFile').click()">
        Import Sampling
    </button>
</form>

       <form id="feedingImportForm"
      action="{{ route('agriculture-feeding.import') }}"
      method="POST"
      enctype="multipart/form-data"
      class="d-inline">
    @csrf

    <input type="file"
           name="file"
           id="feedingImportFile"
           accept=".xlsx,.xls,.csv"
           class="d-none"
           onchange="document.getElementById('feedingImportForm').submit()">

    <button type="button"
            class="btn btn-success agriculture-action-btn"
            onclick="document.getElementById('feedingImportFile').click()">
        Import Feeding
    </button>

    <a href="{{ route('agriculture-sampling.analysis') }}"
       class="btn btn-primary agriculture-action-btn">
        <i class="bx bx-bar-chart-alt-2"></i>
        Sampling Analysis
    </a>
</form>
                    <table id="completedHoldersTable" class="table table-striped my-2">
                        <thead>
                            <tr>
                                <th class="text-center">Name</th>
                                <th class="text-center">Holder Type</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Agriculture System</th>
                                <th class="text-center">Completion Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($completedHolders as $holder)
                                @php
                                    $compSystems = $holder->agricultureSystems->pluck('id')->join(',');
                                    $compCommunityId = $holder->community->id ?? '';
                                    $compRegionId = $holder->community->region_id ?? '';
                                    $compRequestedDate = $holder->requested_date ? (is_string($holder->requested_date) ? $holder->requested_date : $holder->requested_date->format('Y-m-d')) : '';
                                    $compCompletedDate = $holder->completed_date ?? '';
                                @endphp
                                <tr data-community="{{ $compCommunityId }}" data-region="{{ $compRegionId }}" data-systems="{{ $compSystems }}" data-requested="{{ $compRequestedDate }}" data-completed="{{ $compCompletedDate }}" data-azolla="{{ $holder->azolla_unit ?? 0 }}" data-sheep="{{ $holder->size_of_herds ?? 0 }}" data-mixing="{{ $mixingPerHolder[$holder->id] ?? 0 }}" data-sharedcount="0" data-workshop="{{ $workshopPerHolder[$holder->id] ?? 0 }}">
                                    <td>{{ $holder->household->english_name ?? 'N/A' }}</td>
                                    <td class="text-center">
                                        @if((int) $holder->is_main_mixer === 1)
                                            <span class="badge bg-primary">Main</span>
                                        @else
                                            <span class="badge bg-info">Shared</span>
                                        @endif
                                    </td>
                                    <td>{{ $holder->community->english_name ?? $holder->community->name ?? 'N/A' }}</td>
                                    <td>
                                        @if($holder->agricultureSystems->count() > 0)
                                            <div class="fw-medium text-success">
                                                {{ $holder->agricultureSystems->pluck('name')->filter()->join(', ') ?: 'Unknown Systems' }}
                                            </div>
                                            <small class="text-muted">{{ $holder->size_of_herds }} sheep • {{ $holder->azolla_unit }} units</small>
                                        @else
                                            <span class="text-muted">No systems assigned</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($holder->completed_date)->format('Y-m-d') }}</td>
                                    <td class="text-center">
                                    <a href="#"
                                    onclick="showSamplingModal({{ $holder->id }}); return false;"
                                    class="text-decoration-none me-2"
                                    title="Sampling Data">
                                        <i class="fa-solid fa-water text-info fs-5"></i>
                                    </a>
                                        <a href="javascript:void(0);"
                                        onclick="showFeedingModal({{ $holder->id }})"
                                        class="text-decoration-none me-2"
                                        title="Feeding Data">
                                            <i class="fa-solid fa-bowl-rice text-success fs-5"></i>
                                        </a>

                                        <a href="{{ route('agriculture-user.show', $holder->id) }}" class="text-decoration-none me-2" title="View Details">
                                            <i class="fa-solid fa-eye text-primary fs-5"></i>
                                        </a>
                                        @if($canManage)
                                            <a href="{{ route('agriculture-user.edit', $holder->id) }}" class="text-decoration-none me-2" title="Edit">
                                                <i class="fa-solid fa-edit text-warning fs-5"></i>
                                            </a>
                                        @endif
                                                                                @if($canManage)
                                        <a href="#"
                                           class="text-decoration-none me-2"
                                           title="Delete"
                                           data-action="delete-holder"
                                           data-holder-id="{{ $holder->id }}"
                                           data-holder-name="{{ $holder->household->english_name ?? 'N/A' }}">
                                            <i class="fa-solid fa-trash text-danger fs-5"></i>
                                        </a>
                                    @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                        <i class="fas fa-check-double fa-2x mb-2 d-block"></i>
                                        No completed holders found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Feeding Details Modal -->
<div class="modal fade" id="feedingDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Feeding Details</h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
            </div>

        </div>
    </div>
</div>

<!-- Sampling Details Modal -->
<div class="modal fade" id="samplingDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Sampling Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body"></div>
        </div>
    </div>
</div>
                        <!-- Workshop Households Modal -->
                        <div class="modal fade" id="workshopHouseholdsModal" tabindex="-1" aria-labelledby="workshopHouseholdsModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="workshopHouseholdsModalLabel">Workshop Households</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="table-responsive">
                                            <table id="workshopHouseholdsTable" class="table table-sm table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Household</th>
                                                        <th>Community</th>
                                                        <th>Workshop Date</th>
                                                        <th>Led By</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($workshopEntries as $we)
                                                        <tr>
                                                            <td>{{ $we->household_name ?? ($we->household_id ?? 'Group Workshop') }}</td>
                                                            <td>{{ $we->community_name ?? ($we->community_id ?? 'N/A') }}</td>
                                                            <td>{{ $we->workshop_date ?? ($we->created_at ?? 'N/A') }}</td>
                                                            <td>{{ $we->leader_name ?? ($we->lead_by ?? $we->led_by ?? $we->lead ?? $we->leader ?? $we->created_by ?? 'N/A') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted">No workshop entries found.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

            <div class="modal fade" id="communityDetailsModal" tabindex="-1" aria-labelledby="communityDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="communityDetailsModalLabel">
                    Community Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                Loading...
            </div>

        </div>
    </div>
</div>
            @endsection
