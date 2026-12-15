@extends('layouts/layoutMaster')

@section('title', $upgrade->exists ? 'Edit Energy Upgrade' : 'Add Energy Upgrade')

@include('layouts.all')

@section('content')

@php
    $dateValue = old('date', $upgrade->date ? \Carbon\Carbon::parse($upgrade->date)->format('Y-m-d') : now()->format('Y-m-d'));
    $backUrl   = route('energy-system.show', $energySystem->id) . '#tab-upgrades';
    $location  = optional($energySystem->Community)->english_name;
    if ($energySystem->compound_id && optional($energySystem->Compound)->english_name) {
        $location .= ' - ' . $energySystem->Compound->english_name;
    }
    $catalogTypes = collect($catalog)->filter(fn ($c) => $c['catalog']);
    $plainTypes   = collect($catalog)->reject(fn ($c) => $c['catalog']);
@endphp

<style>
    .eu-head-icon { width: 44px; height: 44px; border-radius: 10px; display: inline-flex; align-items: center;
        justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
    .eu-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3; }
    .eu-value { font-weight: 600; margin: 0; }
    .eu-table thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3;
        background: #fafbfd; border-bottom: 0; white-space: nowrap; }
    .eu-table td { vertical-align: middle; }
    .eu-table .js-line { font-weight: 600; white-space: nowrap; }
    .eu-quick .btn { --bs-btn-padding-y: .2rem; --bs-btn-padding-x: .55rem; --bs-btn-font-size: .78rem; }
    .eu-type-icon { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center;
        justify-content: center; font-size: 1rem; flex-shrink: 0; background: #fff4de; color: #ffab00; }
    .eu-total { font-size: 1.4rem; font-weight: 700; color: #1e8e5a; }
    .eu-empty { padding: 2.5rem 1rem; text-align: center; color: #8592a3; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2 gap-2">
    <h4 class="breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">{{ $energySystem->name }} /</span>
        {{ $upgrade->exists ? 'Edit Upgrade' : 'Add Upgrade' }}
    </h4>
    <a href="{{ $backUrl }}" class="btn btn-outline-secondary">
        <i class="bx bx-arrow-back me-1"></i> Back to system
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bx bx-error-circle me-1"></i> Please fix the following:</div>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- System being upgraded --}}
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                <span class="eu-head-icon bg-label-primary"><i class="bx bx-bolt-circle"></i></span>
                <div>
                    <div class="eu-label">Energy system</div>
                    <p class="eu-value">{{ $energySystem->name }}</p>
                </div>
            </div>
            <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                <span class="eu-head-icon bg-label-info"><i class="bx bx-map"></i></span>
                <div>
                    <div class="eu-label">Community</div>
                    <p class="eu-value">{{ $location ?: '-' }}</p>
                </div>
            </div>
            <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                <span class="eu-head-icon bg-label-warning"><i class="bx bx-category"></i></span>
                <div>
                    <div class="eu-label">System type</div>
                    <p class="eu-value">{{ optional($energySystem->EnergySystemType)->name ?? '-' }}</p>
                </div>
            </div>
            <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                <span class="eu-head-icon bg-label-success"><i class="bx bx-calendar"></i></span>
                <div>
                    <div class="eu-label">Installation year</div>
                    <p class="eu-value">{{ $energySystem->installation_year ?: '-' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Previous upgrades (outside the main form: no nested forms) --}}
@if($previousUpgrades->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                Previous upgrades
                <span class="badge rounded-pill bg-label-primary ms-1">{{ $previousUpgrades->count() }}</span>
            </h5>
        </div>

        <div class="table-responsive">
            <table class="table eu-table mb-0">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th class="text-end">Components</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($previousUpgrades as $prev)
                        @php $isCurrent = $upgrade->exists && $upgrade->id == $prev->id; @endphp
                        <tr class="{{ $isCurrent ? 'table-active' : '' }}">
                            <td class="fw-semibold">{{ $prev->year }}</td>
                            <td>{{ $prev->date ? \Carbon\Carbon::parse($prev->date)->format('d M Y') : '-' }}</td>
                            <td class="text-muted">{{ \Illuminate\Support\Str::limit($prev->description, 60) ?: '-' }}</td>
                            <td class="text-end">{{ $prev->items_count }}</td>
                            <td class="text-end">{{ number_format($prev->total_cost, 2) }} ₪</td>
                            <td class="text-end">
                                @if($isCurrent)
                                    <span class="badge bg-label-warning">Editing now</span>
                                @else
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a href="{{ route('energy-system-upgrade.edit', [$energySystem->id, $prev->id]) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('energy-system-upgrade.destroy', [$energySystem->id, $prev->id]) }}"
                                              onsubmit="return confirm('Delete this upgrade and all its components?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<form method="POST" action="{{ $action }}" id="upgradeForm">
    @csrf
    @if($upgrade->exists)
        @method('PUT')
    @endif

    {{-- Upgrade details --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Upgrade details</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label" for="year">Year <span class="text-danger">*</span></label>
                    <input type="number" id="year" name="year" class="form-control" required
                           min="1980" max="{{ date('Y') + 1 }}"
                           value="{{ old('year', $upgrade->year ?? date('Y')) }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="date">Date</label>
                    <input type="date" id="date" name="date" class="form-control" value="{{ $dateValue }}">
                </div>

                <div class="col-12">
                    <label class="form-label" for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4"
                        placeholder="What was upgraded and why? (e.g. replaced 8 batteries, added 4 panels)">{{ old('description', $upgrade->description) }}</textarea>
                </div>

                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" class="form-control" rows="3"
                        placeholder="Anything else worth remembering...">{{ old('notes', $upgrade->notes) }}</textarea>
                </div>

            </div>
        </div>
    </div>


    {{-- Components --}}
    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">Components in this upgrade</h5>
                <button type="button" class="btn btn-sm btn-primary" id="addItemRow">
                    <i class="bx bx-plus me-1"></i> Add component
                </button>
            </div>
            <div class="eu-quick d-flex flex-wrap gap-1 mt-3">
                <span class="text-muted small me-1 align-self-center">Quick add:</span>
                @foreach(['battery', 'pv', 'inverter', 'charge_controller', 'pv_mount', 'battery_mount', 'cable'] as $quick)
                    @isset($catalog[$quick])
                        <button type="button" class="btn btn-outline-secondary js-quick" data-type="{{ $quick }}">
                            <i class="bx {{ $catalog[$quick]['icon'] }} me-1"></i>{{ $catalog[$quick]['label'] }}
                        </button>
                    @endisset
                @endforeach
            </div>
        </div>

        <div class="table-responsive">
            <table class="table eu-table mb-0">
                <thead>
                    <tr>
                        <th style="width:22%">Component</th>
                        <th style="width:32%">Model</th>
                        <th style="width:11%">Units</th>
                        <th style="width:15%">Cost / unit (₪)</th>
                        <th class="text-end" style="width:14%">Line total</th>
                        <th style="width:6%"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody"></tbody>
            </table>
        </div>
        <div id="emptyHint" class="eu-empty d-none">
            <i class="bx bx-package fs-1 d-block mb-2"></i>
            No components yet. Use "Add component" or a quick-add button above.
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center border-top">
            <span class="text-muted"><span id="itemCount">0</span> component(s)</span>
            <div class="text-end">
                <div class="eu-label">Upgrade total</div>
                <div class="eu-total" id="grandTotal">0.00 ₪</div>
            </div>
        </div>
    </div>


    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary">
            <i class="bx bx-save me-1"></i>
            {{ $upgrade->exists ? 'Save changes' : 'Save upgrade' }}
        </button>
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancel</a>
    </div>

</form>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const catalog  = @json($catalog);
    const existing = @json(old('items', $items));
    const groups   = [
        { label: 'Equipment',        types: @json($catalogTypes->keys()->values()) },
        { label: 'Cost-only items',  types: @json($plainTypes->keys()->values()) },
    ];
    const tbody    = document.getElementById('itemsBody');
    const money    = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₪';
    let   index    = 0;

    function fillModels(select, type, selected) {
        select.innerHTML = '';
        const c = catalog[type];

        if (!c.catalog) {
            select.add(new Option('No model (cost only)', ''));
            select.disabled = true;
            select.required = false;
            return;
        }

        select.disabled = false;
        select.required = true;
        select.add(new Option(c.models.length ? 'Choose model...' : 'No models in the catalog', ''));
        c.models.forEach(function (m) {
            select.add(new Option(m.model + (m.brand ? ' · ' + m.brand : ''), m.id));
        });
        if (selected) select.value = String(selected);
    }

    function fillTypes(select, selected) {
        groups.forEach(function (g) {
            const og = document.createElement('optgroup');
            og.label = g.label;
            g.types.forEach(function (t) { og.appendChild(new Option(catalog[t].label, t)); });
            select.appendChild(og);
        });
        select.value = selected && catalog[selected] ? selected : groups[0].types[0];
    }

    function setIcon(tr, type) {
        tr.querySelector('.js-icon').className = 'bx ' + (catalog[type].icon || 'bx-cube') + ' js-icon';
    }

    function addRow(item) {
        item = item || {};
        const i  = index++;
        const tr = document.createElement('tr');

        tr.innerHTML =
            '<td><div class="d-flex align-items-center gap-2">' +
                '<span class="eu-type-icon"><i class="bx js-icon"></i></span>' +
                '<select class="form-select js-type" name="items[' + i + '][type]"></select>' +
            '</div></td>' +
            '<td><select class="form-select js-model" name="items[' + i + '][model_id]"></select></td>' +
            '<td><input type="number" step="any" min="0" class="form-control js-unit" name="items[' + i + '][unit]" required></td>' +
            '<td><input type="number" step="any" min="0" class="form-control js-cost" name="items[' + i + '][cost]" required></td>' +
            '<td class="text-end js-line">0.00 ₪</td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-icon btn-outline-danger js-remove" title="Remove"><i class="bx bx-trash"></i></button></td>';

        tbody.appendChild(tr);

        const typeSel  = tr.querySelector('.js-type');
        fillTypes(typeSel, item.type);
        fillModels(tr.querySelector('.js-model'), typeSel.value, item.model_id);
        setIcon(tr, typeSel.value);

        tr.querySelector('.js-unit').value = item.unit ?? '';
        tr.querySelector('.js-cost').value = item.cost ?? '';

        recalc();
        return tr;
    }

    function recalc() {
        let grand = 0, count = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const unit = parseFloat(tr.querySelector('.js-unit').value) || 0;
            const cost = parseFloat(tr.querySelector('.js-cost').value) || 0;
            tr.querySelector('.js-line').textContent = money(unit * cost);
            grand += unit * cost;
            count++;
        });
        document.getElementById('grandTotal').textContent = money(grand);
        document.getElementById('itemCount').textContent = count;
        document.getElementById('emptyHint').classList.toggle('d-none', count > 0);
    }

    // Events (delegated)
    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('js-type')) {
            const tr = e.target.closest('tr');
            fillModels(tr.querySelector('.js-model'), e.target.value, null);
            setIcon(tr, e.target.value);
        }
    });

    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('js-unit') || e.target.classList.contains('js-cost')) recalc();
    });

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-remove');
        if (!btn) return;
        btn.closest('tr').remove();
        recalc();
    });

    document.getElementById('addItemRow').addEventListener('click', function () {
        addRow().querySelector('.js-type').focus();
    });

    document.querySelectorAll('.js-quick').forEach(function (b) {
        b.addEventListener('click', function () {
            addRow({ type: b.dataset.type }).querySelector(catalog[b.dataset.type].catalog ? '.js-model' : '.js-unit').focus();
        });
    });

    document.getElementById('upgradeForm').addEventListener('submit', function (e) {
        if (!tbody.querySelector('tr')) {
            e.preventDefault();
            alert('Add at least one component to this upgrade.');
        }
    });

    // Initial rows: saved items / old input, or one empty row
    if (existing && Object.keys(existing).length) {
        Object.values(existing).forEach(addRow);
    } else {
        addRow();
    }
});
</script>

@endsection
