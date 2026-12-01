@extends('layouts/layoutMaster')

@section('title', 'Create Internet Return')

@include('layouts.all')

@section('content')
        <h4 class="py-3 breadcrumb-wrapper mb-4">
          <span class="text-muted fw-light">Add </span> Removed Internet System/Components
        </h4>
<div class="card container py-4">

    @if(session()->has('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="returnForm" method="POST" action="{{ route('internet.returns.store') }}">
        <h6>General Details</h6>
        @csrf
        {{-- record returned_by as current user automatically --}}
        <input type="hidden" name="returned_by" value="{{ auth()->id() }}" />
        <div class="row mb-3">
            <div class="form-group col-md-4">
                <label for="return_date">Date</label>
                <input type="date" id="return_date" name="return_date" class="form-control {{ $errors->has('return_date') ? 'is-invalid' : '' }}" value="{{ old('return_date') }}" />
                <div id="return_date_error" class="text-danger" style="display:{{ $errors->has('return_date') ? 'block' : 'none' }};">{{ $errors->first('return_date') ?? 'Please select a date' }}</div>
            </div>

            <div class="form-group col-md-4">
                <label for="community_id">Community</label>
                <select id="community_id" name="community_id" class="selectpicker form-control {{ $errors->has('community_id') ? 'is-invalid' : '' }}" data-live-search="true">
                    <option value="">-- choose community --</option>
                    @foreach($communities as $c)
                        <option value="{{ $c->id }}" {{ old('community_id') == $c->id ? 'selected' : '' }}>{{ $c->english_name }}</option>
                    @endforeach
                </select>
                <div id="community_id_error" class="text-danger" style="display:{{ $errors->has('community_id') ? 'block' : 'none' }};">{{ $errors->first('community_id') ?? 'Please select a community' }}</div>
            </div>

            <div class="form-group col-md-4">
                <label for="internet_system_id">Internet System</label>
                <select id="internet_system_id" name="internet_system_id" class="form-control {{ $errors->has('internet_system_id') ? 'is-invalid' : '' }}" data-live-search="true">
                    <option value="">-- choose system --</option>
                </select>
                <div id="internet_system_id_error" class="text-danger" style="display:{{ $errors->has('internet_system_id') ? 'block' : 'none' }};">{{ $errors->first('internet_system_id') ?? 'Please select an internet system' }}</div>
            </div>
        </div>

        <div class="row">
            <div class="form-group col-md-4">
                <label for="reason_id">Reason</label>
                <select id="reason_id" name="reason_id" class="form-control {{ $errors->has('reason_id') ? 'is-invalid' : '' }}">
                    <option value="">-- choose reason --</option>
                    @if(!empty($reasons))
                        @foreach($reasons as $r)
                            <option value="{{ $r->id }}" {{ old('reason_id') == $r->id ? 'selected' : '' }}>{{ $r->english_name ?? $r->name ?? $r->label ?? ('Reason ' . $r->id) }}</option>
                        @endforeach
                    @endif
                </select>
                <div id="reason_id_error" class="text-danger" style="display:{{ $errors->has('reason_id') ? 'block' : 'none' }};">{{ $errors->first('reason_id') ?? 'Please select a reason!' }}</div>
            </div>

            <div class="form-group col-md-4">
                <label for="repository_id">Returned To Repository?</label>
                <select id="repository_id" name="repository_id" class="form-control {{ $errors->has('repository_id') ? 'is-invalid' : '' }}">
                    <option value="">-- choose repository --</option>
                    @if(!empty($repositories))
                        @foreach($repositories as $repo)
                            <option value="{{ $repo->id }}" {{ old('repository_id') == $repo->id ? 'selected' : '' }}>{{ $repo->english_name ?? $repo->name ?? ('Repository ' . $repo->id) }}</option>
                        @endforeach
                    @endif
                </select>
                <div id="repository_id_error" class="text-danger" style="display:{{ $errors->has('repository_id') ? 'block' : 'none' }};">{{ $errors->first('repository_id') ?? 'Please select a repository or choose "None"' }}</div>
            </div>
        </div>

        <div class="form-group mt-2">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" class="form-control" placeholder="Additional notes"></textarea>
        </div>

        <hr />

        <h5>Components</h5>

        <div class="row align-items-end">
            <!-- component type selector hidden: user selects from master table instead -->
            <div class="form-group col-md-4" style="display:none;">
                <label for="component_type">Component Type</label>
                    <select id="component_type" class="selectpicker form-control" data-live-search="true">
                    <option value="">-- choose type --</option>
                    <option value="Router">Router</option>
                    <option value="Switche">Switch</option>
                    <option value="InternetPtp">PTP</option>
                    <option value="InternetUisp">UISP</option>
                    <option value="InternetAp">AP</option>
                    <option value="InternetConnector">Connector</option>
                    <option value="NetworkCabinet">Cabinet</option>
                    <option value="InternetElectrician">Electrician</option>
                    <option value="InternetSystemCable">Cable</option>
                </select>
            </div>
            <div class="form-group col-md-2" style="display:none;">
                <button type="button" id="load_components" class="btn btn-secondary">Load Components</button>
            </div>
        </div>

        <div id="components_area">
            <!-- loaded components will appear here -->
        </div>

        <!-- Single master components table is used; selected items are gathered on submit -->

        <div class="form-group mt-3">
            <button class="btn btn-primary" type="submit">Save Return</button>
            <a href="{{ url('internet-system') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
</div>

<script>
    // named route URLs available to JS
    const ROUTES = {
        index: '{{ route('internet.returns.index') }}',
        store: '{{ route('internet.returns.store') }}',
        apiComponents: '{{ url('/api/components') }}',
        apiSystems: '{{ url('/api/internet-systems') }}'
    };

    // small styles for row-level error message
    (function(){
        const s = document.createElement('style');
        s.textContent = `
            .row-error-msg { white-space: nowrap; font-size: 0.9rem; }
            .row-error td { padding-top: 0; padding-bottom: 0; }
        `;
        document.head.appendChild(s);
    })();

    //mapping labels for component types
    const TYPE_LABELS = {
        'InternetSystemCable': 'Internet Cables',
        'InternetElectrician': 'Electricians',
        'InternetConnector': 'Connectors',
        'InternetAp': 'APs',
        'NetworkCabinetComponent': 'Cabinet Components',
        'InternetPtp': 'PTPs',
        'InternetUisp': 'UISPs',
        'InternetController': 'Controllers',
        'InternetApLite': 'AP Lites',
        'Router': 'Routers',
        'Switche': 'Switches',
        'NetworkCabinet': 'Cabinets'
    };

    const systemsByCommunity = @json($systemsByCommunity ?? []);
    const OLD = @json([
        'community_id' => old('community_id'),
        'internet_system_id' => old('internet_system_id'),
        'reason_id' => old('reason_id')
    ]);
    const ALL_COMPONENT_TYPES = ['Router','Switche','InternetPtp','InternetUisp','InternetAp','InternetApLite','InternetController','InternetConnector','NetworkCabinet','InternetElectrician','InternetSystemCable'];

    // resolve units from API responses — support multiple possible field names and nested fields
    function resolveUnits(it) {
        if (typeof it === 'undefined' || it === null) return '1';
        // direct common fields
        const direct = ['unit','units','amount','quantity','total_units'];
        for (const k of direct) {
            if (typeof it[k] !== 'undefined' && it[k] !== null && it[k] !== '') return it[k];
        }

        // helper to scan an object (shallow) for keys that contain 'unit' or 'qty'
        function scan(obj) {
            try {
                for (const k in obj) {
                    if (!Object.prototype.hasOwnProperty.call(obj, k)) continue;
                    const v = obj[k];
                    const key = String(k).toLowerCase();
                    if (key.includes('unit') || key.includes('qty') || key.includes('quantity')) {
                        if (typeof v !== 'undefined' && v !== null && v !== '') return v;
                    }
                }
            } catch (e) {}
            return null;
        }

        // check shallow keys
        const found = scan(it);
        if (found !== null) return found;

        // check nested common containers
        const nestedKeys = ['component','pivot','attributes','data'];
        for (const nk of nestedKeys) {
            if (it[nk]) {
                const f = scan(it[nk]);
                if (f !== null) return f;
            }
        }

        // fallback: scan all keys for anything containing 'unit'
        try {
            for (const k in it) {
                if (!Object.prototype.hasOwnProperty.call(it, k)) continue;
                if (String(k).toLowerCase().includes('unit')) {
                    const v = it[k]; if (typeof v !== 'undefined' && v !== null && v !== '') return v;
                }
            }
        } catch (e) {}

        return '1';
    }

    // resolve cost from API responses — support multiple possible field names and nested fields
    function resolveCost(it) {
        if (typeof it === 'undefined' || it === null) return '';
        const direct = ['cost','costs','unit_cost','unitCost','price','unit_price'];
        for (const k of direct) {
            if (typeof it[k] !== 'undefined' && it[k] !== null && it[k] !== '') return it[k];
        }

        // helper to scan shallow object for cost-like keys
        function scan(obj) {
            try {
                for (const k in obj) {
                    if (!Object.prototype.hasOwnProperty.call(obj, k)) continue;
                    const v = obj[k];
                    const key = String(k).toLowerCase();
                    if (key.includes('cost') || key.includes('price')) {
                        if (typeof v !== 'undefined' && v !== null && v !== '') return v;
                    }
                }
            } catch (e) {}
            return null;
        }

        // check pivot/component nested objects first
        const nestedKeys = ['pivot','component','attributes','data'];
        for (const nk of nestedKeys) {
            if (it[nk]) {
                const f = scan(it[nk]);
                if (f !== null) return f;
            }
        }

        // scan top-level keys for cost-like names
        const f2 = scan(it);
        if (f2 !== null) return f2;

        // fallback: find any key containing 'cost' or 'price'
        try {
            for (const k in it) {
                if (!Object.prototype.hasOwnProperty.call(it, k)) continue;
                const key = String(k).toLowerCase();
                if (key.includes('cost') || key.includes('price')) {
                    const v = it[k]; if (typeof v !== 'undefined' && v !== null && v !== '') return v;
                }
            }
        } catch (e) {}

        return '';
    }
    
    // Live validation helpers for per-row count inputs (retrieved/taken/damaged)
    // Show a single row-level message (no wrapping) under the component row
    function showInvalid(input, msg) {
        try {
            if (!input) return;
            // mark input visually
            input.classList.add('is-invalid');

            // Attach a single inline row message under the primary input's cell
            let container = input.parentNode;
            if (!container) container = input.closest('td') || input.parentNode;
            if (!container) return;

            // reuse existing node if present
            if (container._rowMsg) {
                container._rowMsg.textContent = msg;
                return;
            }

            const span = document.createElement('div');
            span.className = 'row-error-msg text-danger';
            span.style.marginTop = '4px';
            span.textContent = msg;
            container.appendChild(span);
            container._rowMsg = span;
        } catch (e) {}
    }

    function clearInvalid(input) {
        try {
            if (!input) return;
            input.classList.remove('is-invalid');
            let container = input.parentNode;
            if (!container) container = input.closest('td') || input.parentNode;
            if (!container) return;
            if (container._rowMsg) { container._rowMsg.remove(); container._rowMsg = null; }
        } catch (e) {}
    }
    function toggleSubmitState() {
        try {
            const form = document.getElementById('returnForm');
            const submit = form.querySelector('button[type="submit"]');
            if (!submit) return;
            const invalid = form.querySelectorAll('.is-invalid').length > 0;
            submit.disabled = invalid;
        } catch (e) {}
    }
    function attachCountValidation(input, chk) {
        try {
            input.type = 'number';
            input.min = 0;
            const max = Number(chk.dataset.unit) || 1;
            input.dataset.maxUnits = max;
            input.addEventListener('input', function () {
                let v = Number(input.value);
                if (Number.isNaN(v) || v < 0) { v = 0; input.value = 0; }
                const mx = Number(input.dataset.maxUnits) || 1;
                // clear per-field error and defer to row-sum validator
                clearInvalid(input);
                try { validateRowCounts(chk); } catch(e) {}
                toggleSubmitState();
            });
        } catch (e) {}
    }

    function validateRowCounts(chk) {
        try {
            if (!chk || !chk._inputs) return;
            const inputs = chk._inputs;
            const r = Number(inputs.retrievedIn.value) || 0;
            const t = Number(inputs.takenIn.value) || 0;
            const d = Number(inputs.damagedIn.value) || 0;
            const sum = r + t + d;
            let units = Number(chk.dataset.unit);
            if (!units || units <= 0) {
                // try to read from row 5th cell
                const row = chk.closest('tr');
                if (row) {
                    const td = row.querySelector('td:nth-child(5)');
                    if (td) units = Number(td.textContent.trim()) || 1;
                }
            }
            const mx = (Number(units) || 1);
                if (sum > mx) {
                    const msg = 'Units must be ≤ ' + mx;
                    // show a single message on the primary input (retrievedIn)
                    showInvalid(inputs.retrievedIn, msg);
                    // ensure other inputs do not display their own messages
                    clearInvalid(inputs.takenIn);
                    clearInvalid(inputs.damagedIn);
                } else {
                    // clear only the primary message for the row
                    clearInvalid(inputs.retrievedIn);
                    clearInvalid(inputs.takenIn);
                    clearInvalid(inputs.damagedIn);
                }
            toggleSubmitState();
        } catch (e) {}
    }
    function populateSystems(communityId) {
        const sel = document.getElementById('internet_system_id');
        sel.innerHTML = '<option value="">-- choose system --</option>';
        if (! communityId) return;
        const arr = systemsByCommunity[communityId] || [];
        arr.forEach(function(s) {
            const o = document.createElement('option');
            o.value = s.id; o.text = s.label;
            if (OLD && OLD.internet_system_id && String(OLD.internet_system_id) === String(s.id)) {
                o.selected = true;
            }
            sel.appendChild(o);
        });
        // if bootstrap-select is present, refresh UI
        try {
            if (window.jQuery && typeof jQuery('.selectpicker').selectpicker === 'function') {
                jQuery('.selectpicker').selectpicker('refresh');
            }
        } catch (e) {
            // ignore
        }
    }

    // on initial load, if an old community was provided (validation redirect), populate systems
    try {
        if (OLD && OLD.community_id) {
            const commSel = document.getElementById('community_id');
            if (commSel) { commSel.value = OLD.community_id; }
            populateSystems(OLD.community_id);
            try { if (window.jQuery && typeof jQuery('.selectpicker').selectpicker === 'function') jQuery('.selectpicker').selectpicker('refresh'); } catch(e){}
        }
    } catch(e) {}

    document.getElementById('community_id').addEventListener('change', function(e) {
        populateSystems(e.target.value);
        document.getElementById('components_area').innerHTML = '';
    });
    

    // (selection is handled directly on the master table; items are gathered on submit)

    // selection is handled directly on the master table; items will be gathered on submit
    document.getElementById('internet_system_id').addEventListener('change', function(e) {
        document.getElementById('components_area').innerHTML = '';
        const sysId = e.target.value;
        if (sysId) loadAllComponentsForSystem(sysId);
    });

    // Fetch and display all component types for a system in a muted master table
    function loadAllComponentsForSystem(systemId) {
        const area = document.getElementById('components_area');
        area.innerHTML = '';
        const wrapper = document.createElement('div'); wrapper.className = 'p-3 mb-3';
        const title = document.createElement('h6'); title.textContent = 'All Components'; wrapper.appendChild(title);

        const table = document.createElement('table'); table.className = 'table table-sm table-bordered';
        table.id = 'components_master_table';
        const thead = document.createElement('thead');
        thead.innerHTML = '<tr><th style="width:40px"></th><th style="width:140px">Type</th><th>Model</th><th style="width:120px">Unit Cost</th><th style="width:80px">Units</th><th style="width:100px"># Retrieved By Us</th><th style="width:120px"># Taken By Residents</th><th style="width:90px"># Damaged</th></tr>';
        table.appendChild(thead);
        const tbody = document.createElement('tbody'); table.appendChild(tbody);
        wrapper.appendChild(table);
        area.appendChild(wrapper);

        // load each type sequentially to avoid hammering
        ALL_COMPONENT_TYPES.forEach(function(t){
            const url = ROUTES.apiComponents + '?type=' + encodeURIComponent(t) + '&internet_system_id=' + encodeURIComponent(systemId);
            fetch(url).then(r => r.json()).then(function(items){
                try { console.debug('API components response for', t, 'system', systemId, items); } catch(e){}
                if (!items || items.length === 0) return;
                items.forEach(function(it){
                    const componentType = it.type || t;
                    const componentId = it.id || '';
                    const systemPivotId = componentType === 'NetworkCabinetComponent' ? '' : (it.pivot_id || '');
                    const cabinetPivotId = componentType === 'NetworkCabinetComponent' ? (it.pivot_id || '') : '';
                    const key = componentType + '|' + componentId + '|' + systemPivotId + '|' + cabinetPivotId;                    if (tbody.querySelector('[data-key="' + key + '"]')) return; // skip duplicates

                    const tr = document.createElement('tr'); tr.dataset.key = key; tr.className = 'text-muted';
                    const tdChk = document.createElement('td');
                    const chk = document.createElement('input'); chk.type='checkbox'; chk.className='comp-master-chk';
                    chk.dataset.id = componentId;
                    chk.dataset.type = componentType;
                    chk.dataset.systemPivot = systemPivotId;
                    chk.dataset.cabinetPivot = cabinetPivotId;                    // expose cost/unit on dataset for quick transfer when auto-adding
                    chk.dataset.unit = resolveUnits(it);
                    chk.dataset.cost = resolveCost(it);
                    tdChk.appendChild(chk); tr.appendChild(tdChk);

                    const tdType = document.createElement('td'); tdType.textContent = (it.type || t) in TYPE_LABELS ? (TYPE_LABELS[it.type || t] || (it.type || t)) : (it.type || t); tdType.className = 'text-muted'; tr.appendChild(tdType);
                    const tdModel = document.createElement('td'); tdModel.textContent = it.label || ('#' + (it.id||it.pivot_id||'')); tr.appendChild(tdModel);

                    const tdCost = document.createElement('td'); const costIn = document.createElement('input'); costIn.type='number'; costIn.className='form-control form-control-sm'; costIn.step='0.01'; costIn.disabled = true; costIn.value = (resolveCost(it) !== '' ? Number(resolveCost(it)) : ''); tdCost.appendChild(costIn); tr.appendChild(tdCost);
                    const tdUnits = document.createElement('td');tdUnits.textContent = resolveUnits(it); tr.appendChild(tdUnits);
                    const tdRetrieved = document.createElement('td'); const retrievedIn = document.createElement('input'); retrievedIn.type='number'; retrievedIn.className='form-control form-control-sm'; retrievedIn.disabled = true; retrievedIn.value = 0; tdRetrieved.appendChild(retrievedIn); tr.appendChild(tdRetrieved);
                    const tdTaken = document.createElement('td'); const takenIn = document.createElement('input'); takenIn.type='number'; takenIn.className='form-control form-control-sm'; takenIn.disabled = true; takenIn.value = 0; tdTaken.appendChild(takenIn); tr.appendChild(tdTaken);
                    const tdDamaged = document.createElement('td'); const damagedIn = document.createElement('input'); damagedIn.type='number'; damagedIn.className='form-control form-control-sm'; damagedIn.disabled = true; damagedIn.value = 0; tdDamaged.appendChild(damagedIn); tr.appendChild(tdDamaged);

                    // attach inputs for later reading and add live validation
                    chk._inputs = { costIn: costIn, retrievedIn: retrievedIn, takenIn: takenIn, damagedIn: damagedIn };
                    try { attachCountValidation(retrievedIn, chk); attachCountValidation(takenIn, chk); attachCountValidation(damagedIn, chk); } catch(e) {}

                    // when checkbox toggles, enable/disable inputs and unmute/mute row
                    chk.addEventListener('change', function(e){
                        if (chk.checked) {
                            tr.classList.remove('text-muted');
                            try { chk._inputs.costIn.disabled = false; chk._inputs.retrievedIn.disabled = false; chk._inputs.takenIn.disabled = false; chk._inputs.damagedIn.disabled = false; }
                            catch(e){}
                            try { validateRowCounts(chk); } catch(e) {}
                        } else {
                            tr.classList.add('text-muted');
                            try { chk._inputs.costIn.disabled = true; chk._inputs.retrievedIn.disabled = true; chk._inputs.takenIn.disabled = true; chk._inputs.damagedIn.disabled = true; }
                            catch(e){}
                            try { clearInvalid(chk._inputs.retrievedIn); clearInvalid(chk._inputs.takenIn); clearInvalid(chk._inputs.damagedIn); } catch(e) {}
                            toggleSubmitState();
                        }
                    });

                    tbody.appendChild(tr);
                });
            }).catch(function(){ /* ignore individual failures */ });
        });
    }

    document.getElementById('load_components').addEventListener('click', function() {
        const type = document.getElementById('component_type').value;
        const systemId = document.getElementById('internet_system_id').value;
        if (! type) { swal.fire({ icon: 'warning', title: 'Choose a component type' }); return; }
        if (! systemId) { swal.fire({ icon: 'warning', title: 'Choose a system first' }); return; }

        // prevent loading the same type for the same system twice
        const key = type + '_' + systemId;
        const existing = document.querySelector('#components_area [data-block="' + key + '"]');
        if (existing) {
            existing.scrollIntoView({ behavior: 'smooth', block: 'center' });
            swal.fire({ icon: 'info', title: 'Components already loaded' });
            return;
        }

        const url = ROUTES.apiComponents + '?type=' + encodeURIComponent(type) + '&internet_system_id=' + encodeURIComponent(systemId);
        fetch(url)
            .then(r => r.json())
            .then(function(data){ try { console.debug('API components response (loader) for', type, data); } catch(e){}; renderComponents(type, data, systemId); })
            .catch(e => { console.error(e); swal.fire({ icon: 'error', title: 'Failed to load components' } ); });
    });

    // global counter for item indexes to create stable indexed inputs
    window.returnItemIndex = window.returnItemIndex || 0;
    function renderComponents(type, items, systemId) {
        const area = document.getElementById('components_area');
        if (! items || items.length === 0) {
            area.innerHTML = '<div class="alert alert-info">No components found for selected type.</div>';
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'card p-3 mb-3';
        const title = document.createElement('h6');
        const displayType = TYPE_LABELS[type] || (type + 's');
        title.textContent = displayType;
        wrapper.appendChild(title);

        // Add Selected button for this block
        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.className = 'btn btn-sm btn-primary mb-2';
        addBtn.textContent = 'Add Selected from ' + displayType;
        addBtn.disabled = true;
        wrapper.appendChild(addBtn);

        const list = document.createElement('div');
        list.className = 'list-group';

        // If items look like detailed cabinet components (have unit/cost), render grouped tables
        const firstDetailed = items[0] || null;
        if (firstDetailed && (firstDetailed.unit !== undefined || firstDetailed.cost !== undefined) ) {
            // group by underlying component_type if provided, otherwise by label prefix
            const groups = {};
            items.forEach(function(it){
                const key = it.component_type || 'Other';
                groups[key] = groups[key] || [];
                groups[key].push(it);
            });

            Object.keys(groups).forEach(function(key){
                const grp = groups[key];
                const titleH = document.createElement('h6');
                titleH.textContent = TYPE_LABELS[key] || key;
                wrapper.appendChild(titleH);

                const table = document.createElement('table');
                table.className = 'table table-sm mb-2';
                const thead = document.createElement('thead');
                thead.innerHTML = '<tr><th style="width:40px"></th><th>Model</th><th style="width:100px">Units</th><th style="width:120px">Cost</th><th style="width:120px">Total</th></tr>';
                table.appendChild(thead);
                const tb = document.createElement('tbody');

                grp.forEach(function(it){
                    const tr = document.createElement('tr');
                    const tdChk = document.createElement('td');
                    const chk = document.createElement('input'); chk.type = 'checkbox'; chk.className = 'comp-loader-chk';
                    if ((it.type || type) === 'NetworkCabinetComponent') {
                        chk.dataset.cabinetPivot = it.pivot_id || '';
                        chk.dataset.systemPivot = '';
                    } else {
                        chk.dataset.systemPivot = it.pivot_id || '';
                        chk.dataset.cabinetPivot = '';
                    }
                    chk.dataset.label = it.label; chk.dataset.type = it.type || 'NetworkCabinetComponent';
                    // expose cost and unit so selected rows can pre-populate fields
                    chk.dataset.cost = resolveCost(it);
                    chk.dataset.unit = resolveUnits(it);
                    tdChk.appendChild(chk); tr.appendChild(tdChk);

                    const tdModel = document.createElement('td'); tdModel.textContent = it.label; tr.appendChild(tdModel);
                    const tdUnits = document.createElement('td'); tdUnits.textContent = resolveUnits(it); tr.appendChild(tdUnits);
                    const tdCost = document.createElement('td'); tdCost.textContent = (resolveCost(it) !== '' ? Number(resolveCost(it)).toFixed(2) : '0.00'); tr.appendChild(tdCost);
                    const tdTotal = document.createElement('td'); tdTotal.textContent = (it.total != null ? it.total : ((Number(resolveUnits(it))||1)*(Number(resolveCost(it))||0))).toFixed(2); tr.appendChild(tdTotal);

                    tb.appendChild(tr);
                });

                table.appendChild(tb);
                wrapper.appendChild(table);

            });

            // hook checkboxes to enable add button
            wrapper.addEventListener('change', function(e){
                if (e.target && e.target.classList.contains('comp-loader-chk')) {
                    const any = wrapper.querySelectorAll('.comp-loader-chk:checked').length > 0;
                    addBtn.disabled = !any;
                }
            });

            // add button handler for detailed cabinet components — check corresponding master rows
            addBtn.addEventListener('click', function(){
                const checked = wrapper.querySelectorAll('.comp-loader-chk:checked');
                let skipped = 0;
                checked.forEach(function(chk){
                    const id = chk.dataset.id;
                    const typeVal = chk.dataset.type || 'NetworkCabinetComponent';
                    if (! id) return;
                    const master = document.querySelector('#components_master_table input.comp-master-chk[data-id="' + id + '"][data-type="' + typeVal + '"]');
                    if (master) {
                        master.checked = true;
                        try { master._inputs.costIn.disabled = false; master._inputs.retrievedIn.disabled = false; master._inputs.takenIn.disabled = false; master._inputs.damagedIn.disabled = false; } catch(e){}
                        if (chk.dataset.cost) try { master._inputs.costIn.value = Number(chk.dataset.cost); } catch(e){}
                    } else {
                        skipped++;
                    }
                    chk.checked = false;
                });
                addBtn.disabled = true;
                if (skipped) swal.fire({ icon: 'warning', title: skipped + ' item(s) were not present in master table and were skipped.' });
            });

            // append wrapper and return
            try {
                if (items && items.__block_key) wrapper.dataset.block = items.__block_key; else wrapper.dataset.block = (type + '_' + (systemId || ''));
            } catch (e) {}
            area.appendChild(wrapper);
            return;
        }

        // If API returned pivot-style cabinet entries (pivot_id present), render a cabinet selector
        const first = items[0] || null;
        if (first && first.pivot_id) {
            const selRow = document.createElement('div'); selRow.className = 'd-flex align-items-center mb-2';
            const sel = document.createElement('select'); sel.className = 'form-control mr-2';
            sel.style.maxWidth = '60%';
            const opt0 = document.createElement('option'); opt0.value = ''; opt0.text = '-- choose cabinet --'; sel.appendChild(opt0);
            items.forEach(function(c) {
                const o = document.createElement('option'); o.value = c.pivot_id; o.dataset.cabinetId = c.cabinet_id; o.text = c.label; sel.appendChild(o);
            });
            const loadCabBtn = document.createElement('button'); loadCabBtn.type = 'button'; loadCabBtn.className = 'btn btn-sm btn-secondary'; loadCabBtn.textContent = 'Load Cabinet Components';
            selRow.appendChild(sel); selRow.appendChild(loadCabBtn);
            wrapper.appendChild(selRow);

            loadCabBtn.addEventListener('click', function() {
                const pivotId = sel.value;
                if (! pivotId) { swal.fire({ icon: 'warning', title: 'Choose a cabinet first' }); return; }
                // prevent loading same cabinet components twice
                const key2 = type + '_pivot_' + pivotId;
                const existing2 = document.querySelector('#components_area [data-block="' + key2 + '"]');
                if (existing2) { existing2.scrollIntoView({ behavior: 'smooth', block: 'center' }); swal.fire({ icon: 'info', title: 'Cabinet components already loaded' }); return; }
                const url2 = ROUTES.apiComponents + '?type=' + encodeURIComponent(type) + '&internet_system_id=' + encodeURIComponent(systemId) + '&cabinet_pivot_id=' + encodeURIComponent(pivotId);
                fetch(url2).then(r => r.json()).then(function(data){
                    try { console.debug('API cabinet pivot response for', pivotId, data); } catch(e){}
                    // tag returned data with a block key so child render sets a unique data-block for this pivot
                    try { data.__block_key = key2; } catch (e) {}
                    renderComponents(type, data, systemId);
                }).catch(e => { console.error(e); swal.fire({ icon: 'error', title: 'Failed to load cabinet components' }); });
            });

            // append the cabinet list only (do not render per-item rows here)
            area.appendChild(wrapper);
            return;
        }

            items.forEach(function(it) {
            const idx = window.returnItemIndex++;
            // create list-group-item for this component
            const item = document.createElement('div');
            item.className = 'list-group-item d-flex align-items-center';

            const chk = document.createElement('input'); chk.type = 'checkbox'; chk.className = 'mr-2 comp-loader-chk';
            chk.dataset.idx = idx;
            if ((it.type || type) === 'NetworkCabinetComponent') {
                chk.dataset.cabinetPivot = it.pivot_id || '';
                chk.dataset.systemPivot = '';
            } else {
                chk.dataset.systemPivot = it.pivot_id || '';
                chk.dataset.cabinetPivot = '';
            }
            chk.dataset.label = it.label;
            // use returned item type if provided (e.g. NetworkCabinetComponent), otherwise fall back to requested type
            chk.dataset.type = it.type || type;
            // expose possible cost/unit values
            chk.dataset.cost = resolveCost(it);
            chk.dataset.unit = resolveUnits(it);
            item.appendChild(chk);

            const lbl = document.createElement('div'); lbl.className = 'flex-fill';
            // For cable items show generic label instead of id/empty label
            if (type === 'InternetSystemCable') {
                lbl.textContent = TYPE_LABELS[type] || 'Internet Cables';
            } else {
                lbl.textContent = it.label;
            }
            item.appendChild(lbl);

            // show units and cost inline for quick reference
            const meta = document.createElement('small'); meta.className = 'text-muted ml-2';
            const unitText = Number(resolveUnits(it)) || 1;
            const costText = (resolveCost(it) !== '' ? Number(resolveCost(it)).toFixed(2) : '');
            meta.textContent = 'Units: ' + unitText + (costText !== '' ? ' • Cost: ' + costText : '');
            item.appendChild(meta);

            // show id badge only for non-cable types when there is no label
            if (type !== 'InternetSystemCable') {
                const info = document.createElement('small'); info.className = 'text-muted ml-2'; info.textContent = '#'+it.id;
                item.appendChild(info);
            }

            // store metadata on element for later transfer
            item._meta = { idx: idx, id: it.id, label: it.label, type: it.type || type };

            list.appendChild(item);
        });

        // when any checkbox changes in this block, enable/disable add button
        list.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('comp-loader-chk')) {
                const any = list.querySelectorAll('.comp-loader-chk:checked').length > 0;
                addBtn.disabled = !any;
            }
        });

        wrapper.appendChild(list);

        // add button handler for list block — check corresponding master rows
        addBtn.addEventListener('click', function() {
            const checked = list.querySelectorAll('.comp-loader-chk:checked');
            let skipped = 0;
            checked.forEach(function(chk) {
                const id = chk.dataset.id;
                const type = chk.dataset.type || '';
                if (!id) return;
                const master = document.querySelector('#components_master_table input.comp-master-chk[data-id="' + id + '"][data-type="' + type + '"]');
                if (master) {
                    master.checked = true;
                    try { master._inputs.costIn.disabled = false; master._inputs.retrievedIn.disabled = false; master._inputs.takenIn.disabled = false; master._inputs.damagedIn.disabled = false; } catch(e){}
                    if (chk.dataset.cost) try { master._inputs.costIn.value = Number(chk.dataset.cost); } catch(e){}
                } else {
                    skipped++;
                }
                // remove the entry from the small list
                const li = chk.closest('.list-group-item'); if (li) li.remove();
            });
            addBtn.disabled = true;
            if (skipped) swal.fire({ icon: 'warning', title: skipped + ' item(s) were not present in master table and were skipped.' });
        });

        // mark block with type+system key and append (allow override via items.__block_key)
        try {
            if (items && items.__block_key) {
                wrapper.dataset.block = items.__block_key;
            } else {
                wrapper.dataset.block = (type + '_' + (systemId || ''));
            }
        } catch(e) {}
        // append block to area (allow multiple blocks)
        area.appendChild(wrapper);
    }
</script>

<script>
    // Initialize bootstrap-select safely and attach submit logger to help debug
    try {
        if (window.jQuery && typeof jQuery('.selectpicker').selectpicker === 'function') {
            jQuery('.selectpicker').selectpicker();
        }
    } catch (e) {
        console.warn('selectpicker init failed', e);
    }

    (function() {
        const form = document.getElementById('returnForm');
        if (! form) return;

        // Live validation for general details fields — only show after field was touched (focused) or on submit
        const _touched = {};
        function isSystemRequired() {
            try {
                const community = document.getElementById('community_id');
                const cid = community ? community.value : null;
                if (cid && typeof systemsByCommunity !== 'undefined' && Array.isArray(systemsByCommunity[cid]) && systemsByCommunity[cid].length > 0) return true;
            } catch (e) {}
            return false;
        }

        function validateField(id, forceShow) {
            const el = document.getElementById(id);
            const val = el.value;

            const errEl = document.getElementById(id + '_error');

            if (!val || val === '') {
                el.classList.add('is-invalid');
                if (errEl) errEl.style.display = 'block';
                return false;
            }

            el.classList.remove('is-invalid');
            if (errEl) errEl.style.display = 'none';
            return true;
        }

        function validateGeneralDetails(forceShowAll) {
            try {
                if (forceShowAll) {
                    ['return_date','community_id','internet_system_id','reason_id'].forEach(function(id){ _touched[id] = true; });
                }
                let ok = true;
                ['return_date','community_id','internet_system_id','reason_id'].forEach(function(id){
                    const r = validateField(id, !!forceShowAll);
                    if (! r) ok = false;
                });
                toggleSubmitState();
                return ok;
            } catch (e) { return true; }
        }

        // Attach focus/blur/input/change listeners to mark touched and validate on blur/change
        ['return_date','community_id','internet_system_id','reason_id'].forEach(function(id){
            const el = document.getElementById(id);
            if (! el) return;
            el.addEventListener('focus', function(){ _touched[id] = true; });
            el.addEventListener('blur', function(){ validateField(id, false); toggleSubmitState(); });
            el.addEventListener('input', function(){
                // live validation while typing
                _touched[id] = true;
                validateField(id, false);
                toggleSubmitState();
            });
            // change should mark touched and validate (covers selects and programmatic changes)
            el.addEventListener('change', function(){ _touched[id] = true; validateField(id, false); toggleSubmitState(); });
        });

        // Support bootstrap-select's events (changed.bs.select) so the visible widget triggers validation
        try {
            if (window.jQuery) {
                ['community_id','internet_system_id','reason_id'].forEach(function(id){
                    try {
                        jQuery('#' + id).on('changed.bs.select change', function(){ _touched[id] = true; validateField(id, false); toggleSubmitState(); });
                    } catch (e) { /* ignore individual */ }
                });
            }
        } catch (e) {}

        // Ensure default helper messages exist and show immediately when a field is touched and empty
        function getDefaultMessage(id) {
            const map = {
                'return_date': 'Please select a date',
                'community_id': 'Please select a community',
                'internet_system_id': 'Please select an internet system',
                'reason_id': 'Please select a reason'
            };
            return map[id] || 'This field is required';
        }

        // Enhance validateField to set default messages if missing
        const _origValidateField = validateField;
        validateField = function(id, forceShow) {
            const ok = _origValidateField(id, forceShow);
            const el = document.getElementById(id);
            const errEl = document.getElementById(id + '_error');
            if (errEl) {
                // if empty, populate with default message
                if (!errEl.textContent || errEl.textContent.trim() === '') {
                    errEl.textContent = getDefaultMessage(id);
                }
                // ensure visibility matches validation state
                if (!ok) errEl.style.display = 'block'; else errEl.style.display = 'none';
            }
            return ok;
        };

        form.addEventListener('submit', function (e) {
            // log form submission for debugging
            try {
                const fd = new FormData(form);
                const entries = {};
                for (const pair of fd.entries()) {
                    // collect first few entries for log
                    if (! entries[pair[0]]) entries[pair[0]] = pair[1];
                }
                console.log('Submitting internet return form', entries);
            } catch (err) {
                console.error('Failed to read form data for debug', err);
            }

            // run full validation and show messages for untouched fields on submit
            try {
                if (! validateGeneralDetails(true)) {
                    e.preventDefault();
                    const first = form.querySelector('.is-invalid'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
            } catch (e) {}

            // basic client-side validation for required fields
            const reason = document.getElementById('reason_id');
            const reasonErr = document.getElementById('reason_id_error');
            if (reason && (! reason.value || reason.value === '')) {
                if (reasonErr) reasonErr.style.display = 'block';
                e.preventDefault();
                window.scrollTo({ top: reason.offsetTop - 80, behavior: 'smooth' });
                return;
            } else {
                if (reasonErr) reasonErr.style.display = 'none';
            }

            // live counts validation: ensure no invalid count inputs exist
            try {
                if (form.querySelectorAll('.is-invalid').length > 0) {
                    swal.fire({ icon: 'error', title: 'Please fix invalid counts (must be ≤ Units)' });
                    e.preventDefault();
                    const first = form.querySelector('.is-invalid'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
            } catch (err) {}

            // build items from checked master table rows (remove any previous items inputs first)
            try {
                // remove existing item inputs
                Array.from(form.querySelectorAll('[name^="items"]')).forEach(function(el){ el.remove(); });
                let idx = 0;
                const masterRows = document.querySelectorAll('#components_master_table tbody tr');
                masterRows.forEach(function(row) {
                    const chk = row.querySelector('input.comp-master-chk');
                    if (!chk || !chk.checked) return;

                    const id = chk.dataset.id || '';
                    const type = chk.dataset.type || '';
                    const systemPivot = chk.dataset.systemPivot || '';
                    const cabinetPivot = chk.dataset.cabinetPivot || '';

                    const cost = (chk._inputs && chk._inputs.costIn)
                        ? chk._inputs.costIn.value
                        : (chk.dataset.cost || '');

                    const retrieved = (chk._inputs && chk._inputs.retrievedIn)
                        ? chk._inputs.retrievedIn.value
                        : 0;

                    const taken = (chk._inputs && chk._inputs.takenIn)
                        ? chk._inputs.takenIn.value
                        : 0;

                    const damaged = (chk._inputs && chk._inputs.damagedIn)
                        ? chk._inputs.damagedIn.value
                        : 0;

                    const units = row.querySelector('td:nth-child(5)')
                        ? row.querySelector('td:nth-child(5)').textContent.trim()
                        : (chk.dataset.unit || '1');

                    const quantity =
                        (Number(retrieved) || 0) +
                        (Number(taken) || 0) +
                        (Number(damaged) || 0);

                    function appendHidden(name, value) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = name;
                        input.value = value;
                        form.appendChild(input);
                    }

                    appendHidden(`items[${idx}][component_id]`, id);
                    appendHidden(`items[${idx}][component_type]`, type);
                    appendHidden(`items[${idx}][system_component_pivot_id]`, systemPivot);
                    appendHidden(`items[${idx}][cabinet_pivot_id]`, cabinetPivot);
                    appendHidden(`items[${idx}][unit_cost]`, cost);
                    appendHidden(`items[${idx}][units]`, units);
                    appendHidden(`items[${idx}][quantity]`, quantity);
                    appendHidden(`items[${idx}][retrieved_by_us]`, retrieved);
                    appendHidden(`items[${idx}][taken_by_residents]`, taken);
                    appendHidden(`items[${idx}][damaged]`, damaged);

                    idx++;
                });
            } catch (e) { console.error('Failed to build items from master table', e); }

            // allow normal submission to continue
        });
    })();
</script>






<!-- components Section -->


@endsection

