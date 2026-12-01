@extends('layouts/layoutMaster')

@section('title', $upgrade->exists ? 'Edit Upgrade' : 'Add Upgrade')

@include('layouts.all')

@section('content')

@php
    $dateValue = old('date', $upgrade->date ? \Carbon\Carbon::parse($upgrade->date)->format('Y-m-d') : now()->format('Y-m-d'));
    $backUrl   = route('water-system.show', $waterSystem->id) . '#tab-upgrades';
@endphp

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">{{ $waterSystem->name }} /</span>
    {{ $upgrade->exists ? 'Edit Upgrade' : 'Add Upgrade' }}
</h4>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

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
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Date</th>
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
                            <td class="text-end">{{ $prev->items_count }}</td>
                            <td class="text-end">{{ number_format($prev->total_cost, 2) }} ₪</td>
                            <td class="text-end">
                                @if($isCurrent)
                                    <span class="badge bg-label-warning">Editing now</span>
                                @else
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a href="{{ route('water-system-upgrade.edit', [$waterSystem->id, $prev->id]) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('water-system-upgrade.destroy', [$waterSystem->id, $prev->id]) }}"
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

<form method="POST" action="{{ $action }}">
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
                    <textarea id="description" name="description" class="form-control" rows="5"
                        placeholder="What was upgraded and why?">{{ old('description', $upgrade->description) }}</textarea>
                </div>

                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" class="form-control" rows="5"
                        placeholder="Anything else worth remembering...">{{ old('notes', $upgrade->notes) }}</textarea>
                </div>

            </div>
        </div>
    </div>


    {{-- Components --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Components in this upgrade</h5>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addItemRow">
                <i class="bx bx-plus me-1"></i> Add component
            </button>
        </div>

        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width:15%">Type</th>
                        <th style="width:33%">Model</th>
                        <th style="width:13%">Units</th>
                        <th style="width:17%">Cost / unit (₪)</th>
                        <th class="text-end" style="width:15%">Line total</th>
                        <th style="width:7%"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody"></tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="4" class="text-end">Upgrade total</td>
                        <td class="text-end" id="grandTotal">0.00 ₪</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>


    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary">
            {{ $upgrade->exists ? 'Save changes' : 'Save upgrade' }}
        </button>
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancel</a>
    </div>

</form>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const catalog  = @json($catalog);
    const existing = @json(old('items', $items));
    const types    = Object.keys(catalog);
    const tbody    = document.getElementById('itemsBody');
    let   index    = 0;

    function fillModels(select, type, selected) {
        select.innerHTML = '';
        select.add(new Option('Choose model...', ''));
        catalog[type].models.forEach(function (m) {
            select.add(new Option(m.model + (m.brand ? ' · ' + m.brand : ''), m.id));
        });
        if (selected) select.value = String(selected);
    }

    function addRow(item) {
        item = item || {};
        const i  = index++;
        const tr = document.createElement('tr');

        tr.innerHTML =
            '<td><select class="form-select js-type" name="items[' + i + '][type]"></select></td>' +
            '<td><select class="form-select js-model" name="items[' + i + '][model_id]" required></select></td>' +
            '<td><input type="number" step="any" min="0" class="form-control js-unit" name="items[' + i + '][unit]" required></td>' +
            '<td><input type="number" step="any" min="0" class="form-control js-cost" name="items[' + i + '][cost]" required></td>' +
            '<td class="text-end js-line">0.00 ₪</td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger js-remove" title="Remove"><i class="bx bx-trash"></i></button></td>';

        tbody.appendChild(tr);

        const typeSel  = tr.querySelector('.js-type');
        const modelSel = tr.querySelector('.js-model');

        types.forEach(function (t) { typeSel.add(new Option(catalog[t].label, t)); });
        typeSel.value = item.type || types[0];
        fillModels(modelSel, typeSel.value, item.model_id);

        tr.querySelector('.js-unit').value = item.unit ?? '';
        tr.querySelector('.js-cost').value = item.cost ?? '';

        recalc();
    }

    function recalc() {
        let grand = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const unit = parseFloat(tr.querySelector('.js-unit').value) || 0;
            const cost = parseFloat(tr.querySelector('.js-cost').value) || 0;
            const line = unit * cost;
            tr.querySelector('.js-line').textContent = line.toFixed(2) + ' ₪';
            grand += line;
        });
        document.getElementById('grandTotal').textContent = grand.toFixed(2) + ' ₪';
    }

    // Events (delegated)
    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('js-type')) {
            const tr = e.target.closest('tr');
            fillModels(tr.querySelector('.js-model'), e.target.value, null);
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

    document.getElementById('addItemRow').addEventListener('click', function () { addRow(); });

    // Initial rows: saved items / old input, or one empty row
    if (existing && Object.keys(existing).length) {
        Object.values(existing).forEach(addRow);
    } else {
        addRow();
    }
});
</script>

@endsection