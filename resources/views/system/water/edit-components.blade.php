
@php
    $icons = [
        'tank'      => 'bx-water',
        'pump'      => 'bx-cog',
        'pipe'      => 'bx-git-merge',
        'filter'    => 'bx-filter-alt',
        'connector' => 'bx-wifi',
        'tap'       => 'bx-droplet',
        'valve'     => 'bx-slider-alt',
        'electrical'     => 'bx-bulb',
        'cable'     => 'bx-plug',
    ];

    $plurals = [
        'tank'      => 'Tanks',
        'pump'      => 'Pumps',
        'pipe'      => 'Pipes',
        'filter'    => 'Filters',
        'connector' => 'UISP',
        'tap'       => 'Taps',
        'valve'     => 'Valves',
        'electrical'     => 'Electricals',
        'cable'     => 'Cables',
    ];
@endphp

<style>
    .uc-group-head { display: flex; justify-content: space-between; align-items: center;
       padding: .75rem 1.25rem; background: #f5f6fa; border-top: 1px solid #e6e8f0; }
    .uc-icon  { width: 32px; height: 32px; border-radius: 8px; display: inline-flex;
        align-items: center; justify-content: center; font-size: 1.1rem; }
    .uc-group table td { vertical-align: middle; }
</style>

<input type="hidden" name="components_present" value="1">

@error('items')
    <div class="alert alert-danger mt-4">{{ $message }}</div>
@enderror

<div class="card border mt-4 mb-4" id="componentsCard">

    <div class="card-header">
        <h5 class="mb-1">Installation components</h5>
        <div class="text-muted small mb-3">
            Pick a type to add a row. Rows of the same type are kept together.
            Everything is saved when you press <strong>Save changes</strong>.
        </div>

        <div class="d-flex flex-wrap gap-2">
            @foreach($catalog as $type => $c)
                <button type="button" class="btn btn-sm btn-outline-primary js-add-type" data-type="{{ $type }}">
                    <i class="bx {{ $icons[$type] ?? 'bx-plus' }} me-1"></i>
                    + {{ $c['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    <div id="groups"></div>

    <div id="emptyHint" class="text-center text-muted py-5 border-top">
        No components yet. Use the buttons above to add some.
    </div>

    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Installation total</span>
        <span class="fs-5 fw-bold text-success" id="grandTotal">0.00 ₪</span>
    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const catalog  = @json($catalog);
    const existing = @json(old('items', $items));
    const icons    = @json($icons);
    const plurals  = @json($plurals);
    const order    = Object.keys(catalog);

    const groupsEl = document.getElementById('groups');
    const emptyEl  = document.getElementById('emptyHint');
    let   index    = 0;

    //  groups 

    function getGroup(type) {
        let group = groupsEl.querySelector('.uc-group[data-type="' + type + '"]');
        if (group) return group;

        const simple = !!catalog[type].simple;

        group = document.createElement('div');
        group.className = 'uc-group';
        group.dataset.type = type;
        group.innerHTML =
            '<div class="uc-group-head">' +
                '<div class="d-flex align-items-center gap-2">' +
                    '<span class="uc-icon bg-label-primary"><i class="bx ' + (icons[type] || 'bx-package') + '"></i></span>' +
                    '<strong>' + (plurals[type] || catalog[type].label) + '</strong>' +
                    '<span class="badge bg-label-secondary js-count">0</span>' +
                '</div>' +
                '<span class="fw-semibold js-subtotal">0.00 ₪</span>' +
            '</div>' +
            '<div class="table-responsive">' +
                '<table class="table mb-0">' +
                    '<thead><tr>' +
                        '<th style="width:42%">' + (simple ? '' : 'Model') + '</th>' +
                        '<th style="width:16%">Units</th>' +
                        '<th style="width:20%">Cost / unit (₪)</th>' +
                        '<th class="text-end" style="width:15%">Line total</th>' +
                        '<th style="width:7%"></th>' +
                    '</tr></thead>' +
                    '<tbody></tbody>' +
                '</table>' +
            '</div>' +
            '<div class="px-4 py-2">' +
                '<button type="button" class="btn btn-sm btn-link js-add-type" data-type="' + type + '">' +
                    '<i class="bx bx-plus"></i> Add ' + catalog[type].label +
                '</button>' +
            '</div>';

        // keep groups in the same order as the type buttons
        let before = null;
        groupsEl.querySelectorAll('.uc-group').forEach(function (g) {
            if (!before && order.indexOf(g.dataset.type) > order.indexOf(type)) before = g;
        });
        groupsEl.insertBefore(group, before);

        return group;
    }

    function fillModels(select, type, selected) {
        select.innerHTML = '';
        select.add(new Option('Choose model...', ''));
        catalog[type].models.forEach(function (m) {
            select.add(new Option(m.model + (m.brand ? ' · ' + m.brand : ''), m.id));
        });
        if (selected) select.value = String(selected);
    }

    //  rows 
    function addRow(type, item, focus) {
        item = item || {};
        if (!catalog[type]) return;

        const i      = index++;
        const group  = getGroup(type);
        const simple = !!catalog[type].simple;
        const tr     = document.createElement('tr');

        // hidden id = the saved row (empty for a new row)
        let firstCell =
            '<input type="hidden" name="items[' + i + '][id]" value="' + (item.id || '') + '">' +
            '<input type="hidden" name="items[' + i + '][type]" value="' + type + '">';

        firstCell += simple
            ? '<span class="text-muted">' + catalog[type].label + '</span>'
            : '<select class="form-select js-model" name="items[' + i + '][model_id]" required></select>';

        tr.innerHTML =
            '<td>' + firstCell + '</td>' +
            '<td><input type="number" step="any" min="0" class="form-control js-unit" name="items[' + i + '][unit]" required></td>' +
            '<td><input type="number" step="any" min="0" class="form-control js-cost" name="items[' + i + '][cost]" required></td>' +
            '<td class="text-end js-line">0.00 ₪</td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger js-remove" title="Remove"><i class="bx bx-trash"></i></button></td>';

        group.querySelector('tbody').appendChild(tr);

        const modelSel = tr.querySelector('.js-model');
        if (modelSel) fillModels(modelSel, type, item.model_id);

        tr.querySelector('.js-unit').value = item.unit ?? '';
        tr.querySelector('.js-cost').value = item.cost ?? '';

        recalc();

        if (focus) {
            tr.scrollIntoView({ behavior: 'smooth', block: 'center' });
            (modelSel || tr.querySelector('.js-unit')).focus();
        }
    }

    //  totals 
    function recalc() {
        let grand = 0;

        groupsEl.querySelectorAll('.uc-group').forEach(function (group) {
            const rows = group.querySelectorAll('tbody tr');

            // remove a group when its last row was deleted
            if (rows.length === 0) { group.remove(); return; }

            let subtotal = 0;
            rows.forEach(function (tr) {
                const unit = parseFloat(tr.querySelector('.js-unit').value) || 0;
                const cost = parseFloat(tr.querySelector('.js-cost').value) || 0;
                const line = unit * cost;
                tr.querySelector('.js-line').textContent = line.toFixed(2) + ' ₪';
                subtotal += line;
            });

            group.querySelector('.js-count').textContent    = rows.length;
            group.querySelector('.js-subtotal').textContent = subtotal.toFixed(2) + ' ₪';
            grand += subtotal;
        });

        document.getElementById('grandTotal').textContent = grand.toFixed(2) + ' ₪';
        emptyEl.style.display = groupsEl.querySelector('.uc-group') ? 'none' : '';
    }

    //  events 
    const card = document.getElementById('componentsCard');

    card.addEventListener('click', function (e) {
        const addBtn = e.target.closest('.js-add-type');
        if (addBtn) {
            addRow(addBtn.dataset.type, {}, true);
            return;
        }

        const rmBtn = e.target.closest('.js-remove');
        if (rmBtn) {
            rmBtn.closest('tr').remove();
            recalc();
        }
    });

    card.addEventListener('input', function (e) {
        if (e.target.classList.contains('js-unit') || e.target.classList.contains('js-cost')) recalc();
    });

    //  initial rows (saved items or old input) 

    if (existing) {
        Object.values(existing).forEach(function (it) { addRow(it.type, it, false); });
    }
    recalc();
});
</script>