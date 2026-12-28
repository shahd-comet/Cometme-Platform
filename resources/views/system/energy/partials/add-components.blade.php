{{--
    "Add components" panel of the energy system edit page, the same list as the upgrade form:
    new_components[i][type|model_id|unit|cost], saved by App\Support\EnergySystemNewComponents.
    Needs $energySystem.
--}}
@php
    $addTypes = \App\Support\EnergySystemNewComponents::formTypes($energySystem);
    $quickTypes = array_values(array_filter(
        ['battery', 'pv', 'inverter', 'charge_controller', 'pv_mount', 'battery_mount', 'cable'],
        fn ($t) => isset($addTypes[$t])
    ));
    $moreTypes = array_values(array_diff(array_keys($addTypes), $quickTypes));
@endphp

<style>
    .ac-panel { border: 1px solid #e4e6e8; border-radius: 10px; margin-top: 24px; }
    .ac-panel .ac-head { padding: 16px 20px 12px; }
    .ac-panel label, .ac-panel input, .ac-panel table { margin-top: 0; }
    .ac-quick .btn { --bs-btn-padding-y: .2rem; --bs-btn-padding-x: .55rem; --bs-btn-font-size: .78rem; }
    .ac-table thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3;
        background: #fafbfd; border-bottom: 0; white-space: nowrap; }
    .ac-table td { vertical-align: middle; }
    .ac-table .ac-line { font-weight: 600; white-space: nowrap; }
    .ac-icon { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center;
        justify-content: center; font-size: 1rem; flex-shrink: 0; background: #fff4de; color: #ffab00; }
    .ac-foot { padding: 12px 20px; border-top: 1px solid #e4e6e8; }
    .ac-total { font-size: 1.2rem; font-weight: 700; color: #1e8e5a; }
    .ac-empty { padding: 1.5rem 1rem; text-align: center; color: #8592a3; }
    .ac-more { position: relative; }
    .ac-more-menu { display: none; position: absolute; top: calc(100% + 4px); left: 0; z-index: 1050;
        min-width: 220px; max-height: 320px; overflow-y: auto; margin: 0; padding: 6px 0; list-style: none;
        background: #fff; border: 1px solid #e4e6e8; border-radius: 8px; box-shadow: 0 6px 18px rgba(67, 89, 113, .15); }
    .ac-more-menu.show { display: block; }
    .ac-more-item { display: block; padding: 6px 14px; color: #566a7f; white-space: nowrap; text-decoration: none; }
    .ac-more-item:hover { background: #f2f4f6; color: #566a7f; }
    .ac-more-item.disabled { opacity: .45; pointer-events: none; }
</style>

<div class="ac-panel">
    <div class="ac-head">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">Add components</h5>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" id="acAddRow">
                    <i class="bx bx-plus me-1"></i> Add component
                </button>
                <button type="button" class="btn btn-sm btn-success" id="acSave" disabled>
                    <i class="bx bx-save me-1"></i> Save components
                </button>
            </div>
        </div>
        <div id="acErrors" class="alert alert-danger mt-3 mb-0 d-none"></div>
        <div class="ac-quick d-flex flex-wrap gap-1 mt-3">
            <span class="text-muted small me-1 align-self-center">Quick add:</span>
            @foreach($quickTypes as $quick)
                <button type="button" class="btn btn-outline-secondary ac-quick-btn" data-type="{{ $quick }}">
                    <i class="bx {{ $addTypes[$quick]['icon'] }} me-1"></i>{{ $addTypes[$quick]['label'] }}
                </button>
            @endforeach
            @if($moreTypes)
                {{-- Opened by our own script: the page loads Bootstrap's JS twice, so data-bs-toggle opens and closes at once --}}
                <div class="ac-more">
                    <button type="button" class="btn btn-outline-secondary" id="acMoreBtn" aria-expanded="false">
                        More <i class="bx bx-chevron-down"></i>
                    </button>
                    <ul class="ac-more-menu" id="acMoreMenu">
                        @foreach($moreTypes as $more)
                            <li>
                                <a class="ac-more-item ac-quick-btn" href="javascript:void(0)" data-type="{{ $more }}">
                                    <i class="bx {{ $addTypes[$more]['icon'] }} me-1"></i>{{ $addTypes[$more]['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <div class="table-responsive">
        <table class="table ac-table mb-0">
            <thead>
                <tr>
                    <th style="width:24%">Component</th>
                    <th style="width:32%">Model</th>
                    <th style="width:11%">Units</th>
                    <th style="width:14%">Cost / unit (₪)</th>
                    <th class="text-end" style="width:13%">Line total</th>
                    <th style="width:6%"></th>
                </tr>
            </thead>
            <tbody id="acBody"></tbody>
        </table>
    </div>
    <div id="acEmpty" class="ac-empty">
        Nothing to add yet. Use "Add component" or a quick-add button, then "Save components":
        they are added to the installed components below, ready for serial numbers.
    </div>

    <div class="ac-foot d-flex justify-content-between align-items-center">
        <span class="text-muted"><span id="acCount">0</span> new component(s)</span>
        <div class="text-end">
            <div class="text-muted small text-uppercase">New components total</div>
            <div class="ac-total" id="acTotal">0.00 ₪</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let   types    = @json($addTypes);
    const previous = @json(array_values((array) old('new_components', [])));
    const tbody    = document.getElementById('acBody');
    const money    = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₪';
    let   typeKeys = Object.keys(types);
    let   index    = 0;
    const saveBtn  = document.getElementById('acSave');
    const errorBox = document.getElementById('acErrors');
    const saveUrl  = @json(route('energy-system.add-components', $energySystem->id));
    const editUrl  = @json(route('energy-system.edit', $energySystem->id));
    const csrf     = @json(csrf_token());

    if (!typeKeys.length) {
        document.getElementById('acAddRow').disabled = true;
        return;
    }

    // Types a system gets once: no second row
    function usedOnce(exceptRow) {
        const used = {};
        tbody.querySelectorAll('tr').forEach(function (tr) {
            if (tr === exceptRow) return;
            const t = tr.querySelector('.ac-type').value;
            if (types[t] && types[t].once) used[t] = true;
        });
        return used;
    }

    function refreshOnce() {
        const used = usedOnce(null);
        document.querySelectorAll('.ac-quick-btn').forEach(function (b) {
            const off = !!used[b.dataset.type];
            b.classList.toggle('disabled', off);
            if (b.tagName === 'BUTTON') b.disabled = off;
        });
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const mine = usedOnce(tr);
            tr.querySelectorAll('.ac-type option').forEach(function (o) {
                o.disabled = !!mine[o.value];
            });
        });
    }

    function fillTypes(select, selected) {
        const groups = [
            { label: 'Equipment',       keys: typeKeys.filter(t => types[t].catalog) },
            { label: 'Cost-only items', keys: typeKeys.filter(t => !types[t].catalog) },
        ];
        groups.forEach(function (g) {
            if (!g.keys.length) return;
            const og = document.createElement('optgroup');
            og.label = g.label;
            g.keys.forEach(t => og.appendChild(new Option(types[t].label, t)));
            select.appendChild(og);
        });
        select.value = selected && types[selected] ? selected : typeKeys[0];
    }

    function fillModels(tr, type, selected) {
        const select = tr.querySelector('.ac-model');
        const c = types[type];
        select.innerHTML = '';

        if (!c.catalog) {
            select.add(new Option('No model (cost only)', ''));
            select.disabled = true;
        } else {
            select.disabled = false;
            select.add(new Option(c.models.length ? 'Choose model...' : 'No models in the catalog', ''));
            c.models.forEach(m => select.add(new Option(m.model + (m.brand ? ' · ' + m.brand : ''), m.id)));
            if (selected) select.value = String(selected);
        }

        const unit = tr.querySelector('.ac-unit');
        unit.disabled = !!c.auto_units;
        unit.placeholder = c.auto_units ? 'From meters' : '';
        if (c.auto_units) unit.value = '';

        tr.querySelector('.ac-icon i').className = 'bx ' + (c.icon || 'bx-cube');
    }

    function addRow(item) {
        item = item || {};
        const i  = index++;
        const tr = document.createElement('tr');

        tr.innerHTML =
            '<td><div class="d-flex align-items-center gap-2">' +
                '<span class="ac-icon"><i class="bx"></i></span>' +
                '<select class="form-select ac-type" name="new_components[' + i + '][type]"></select>' +
            '</div></td>' +
            '<td><select class="form-select ac-model" name="new_components[' + i + '][model_id]"></select></td>' +
            '<td><input type="number" step="any" min="0" class="form-control ac-unit" name="new_components[' + i + '][unit]"></td>' +
            '<td><input type="number" step="any" min="0" class="form-control ac-cost" name="new_components[' + i + '][cost]"></td>' +
            '<td class="text-end ac-line">0.00 ₪</td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-icon btn-outline-danger ac-remove" title="Remove"><i class="bx bx-trash"></i></button></td>';

        tbody.appendChild(tr);

        const typeSel = tr.querySelector('.ac-type');
        fillTypes(typeSel, item.type);
        fillModels(tr, typeSel.value, item.model_id);
        if (!types[typeSel.value].auto_units) tr.querySelector('.ac-unit').value = item.unit ?? '';
        tr.querySelector('.ac-cost').value = item.cost ?? '';

        recalc();
        refreshOnce();
        return tr;
    }

    function recalc() {
        let total = 0, count = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const unit = parseFloat(tr.querySelector('.ac-unit').value) || 0;
            const cost = parseFloat(tr.querySelector('.ac-cost').value) || 0;
            tr.querySelector('.ac-line').textContent = money(unit * cost);
            total += unit * cost;
            count++;
        });
        document.getElementById('acTotal').textContent = money(total);
        document.getElementById('acCount').textContent = count;
        document.getElementById('acEmpty').classList.toggle('d-none', count > 0);
        saveBtn.disabled = count === 0;
    }

    function showErrors(list) {
        errorBox.innerHTML = '';
        if (!list.length) {
            errorBox.classList.add('d-none');
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'mb-0';
        list.forEach(function (m) {
            const li = document.createElement('li');
            li.textContent = m;
            ul.appendChild(li);
        });
        errorBox.appendChild(ul);
        errorBox.classList.remove('d-none');
    }

    // After a save: types added once are gone from the choices
    function applyTypes(newTypes) {
        types = newTypes;
        typeKeys = Object.keys(types);
        document.querySelectorAll('.ac-quick-btn').forEach(function (b) {
            const keep = !!types[b.dataset.type];
            (b.closest('li') || b).classList.toggle('d-none', !keep);
        });
    }

    // Reload the installed components from the edit page, keeping serials typed but not saved yet
    function refreshInstalled() {
        return fetch(editUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(function (html) {
                const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('installedComponents');
                const current = document.getElementById('installedComponents');
                if (!fresh || !current) {
                    window.location.reload();
                    return;
                }

                const typed = {};
                current.querySelectorAll('.component-serial-input').forEach(function (input) {
                    (typed[input.name] = typed[input.name] || []).push(input.value);
                });

                current.innerHTML = fresh.innerHTML;

                const seen = {};
                current.querySelectorAll('.component-serial-input').forEach(function (input) {
                    const n = seen[input.name] = (seen[input.name] || 0) + 1;
                    const values = typed[input.name];
                    if (values && values[n - 1] !== undefined && values[n - 1] !== '') input.value = values[n - 1];
                });
            });
    }

    saveBtn.addEventListener('click', function () {
        const body = new FormData();
        tbody.querySelectorAll('select, input').forEach(function (el) {
            if (!el.disabled && el.name) body.append(el.name, el.value);
        });

        saveBtn.disabled = true;
        showErrors([]);

        fetch(saveUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        })
            .then(r => r.json().then(data => ({ ok: r.ok, data: data })))
            .then(function (res) {
                if (!res.ok) {
                    const errors = res.data.errors ? Object.values(res.data.errors).flat() : [res.data.message || 'Could not save.'];
                    showErrors(errors);
                    saveBtn.disabled = false;
                    return;
                }

                tbody.innerHTML = '';
                applyTypes(res.data.types);
                recalc();
                refreshOnce();

                return refreshInstalled().then(function () {
                    const msg = res.data.saved + ' component(s) added. You can edit them and add serial numbers below.';
                    if (window.Swal) {
                        Swal.fire({ icon: 'success', title: msg, confirmButtonText: 'Okay!' });
                    }
                    const installed = document.getElementById('installedComponents');
                    if (installed) installed.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            })
            .catch(function () {
                showErrors(['Could not save. Check the connection and try again.']);
                saveBtn.disabled = false;
            });
    });

    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('ac-type')) {
            fillModels(e.target.closest('tr'), e.target.value, null);
            recalc();
            refreshOnce();
        }
    });

    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('ac-unit') || e.target.classList.contains('ac-cost')) recalc();
    });

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.ac-remove');
        if (!btn) return;
        btn.closest('tr').remove();
        recalc();
        refreshOnce();
    });

    document.getElementById('acAddRow').addEventListener('click', function () {
        const used = usedOnce(null);
        const free = typeKeys.find(t => !used[t]);
        if (free) addRow({ type: free }).querySelector('.ac-type').focus();
    });

    // "More" menu
    const moreBtn  = document.getElementById('acMoreBtn');
    const moreMenu = document.getElementById('acMoreMenu');
    function closeMore() {
        if (!moreMenu) return;
        moreMenu.classList.remove('show');
        moreBtn.setAttribute('aria-expanded', 'false');
    }
    if (moreBtn && moreMenu) {
        moreBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = !moreMenu.classList.contains('show');
            moreMenu.classList.toggle('show', open);
            moreBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!moreMenu.contains(e.target)) closeMore();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeMore();
        });
    }

    document.querySelectorAll('.ac-quick-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            closeMore();
            if (b.classList.contains('disabled')) return;
            const type = b.dataset.type;
            addRow({ type: type }).querySelector(types[type].catalog ? '.ac-model' : '.ac-cost').focus();
        });
    });

    // Rows sent before a validation error come back
    previous.forEach(addRow);
});
</script>
