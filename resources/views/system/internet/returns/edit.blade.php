@extends('layouts/layoutMaster')

@section('title', 'Edit Internet Return')

@include('layouts.all')

@section('content')
<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Edit </span> Returned Internet System #{{ $ret->id }}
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

    <form id="returnForm" method="POST" action="{{ route('internet.returns.update', $ret->id) }}">
        @csrf
        @method('PUT')

        <h6>General Details</h6>

        <input
            type="hidden"
            id="returned_by"
            name="returned_by"
            value="{{ old('returned_by', $ret->returned_by ?? auth()->id()) }}"
        />

        <div class="row mb-3">
            <div class="form-group col-md-4">
                <label for="return_date">Date</label>
                <input
                    type="date"
                    id="return_date"
                    name="return_date"
                    class="form-control {{ $errors->has('return_date') ? 'is-invalid' : '' }}"
                    value="{{ old('return_date', $ret->return_date) }}"
                />
                <div id="return_date_error" class="text-danger" style="display:{{ $errors->has('return_date') ? 'block' : 'none' }};">
                    {{ $errors->first('return_date') ?? 'Please select a date' }}
                </div>
            </div>

            <div class="form-group col-md-4">
                <label for="community_id">Community</label>
                <select id="community_id" name="community_id" class="form-control {{ $errors->has('community_id') ? 'is-invalid' : '' }}">
                    <option value="">-- choose community --</option>
                    @foreach($communities as $c)
                        <option value="{{ $c->id }}" {{ old('community_id', optional($ret->internetSystemCommunity)->community_id) == $c->id ? 'selected' : '' }}>
                            {{ $c->english_name ?? $c->name ?? 'Community ' . $c->id }}
                        </option>
                    @endforeach
                </select>
                <div id="community_id_error" class="text-danger" style="display:{{ $errors->has('community_id') ? 'block' : 'none' }};">
                    {{ $errors->first('community_id') ?? 'Please select a community' }}
                </div>
            </div>

            <div class="form-group col-md-4">
                <label for="internet_system_id">Internet System</label>
                <select id="internet_system_id" name="internet_system_id" class="form-control {{ $errors->has('internet_system_id') ? 'is-invalid' : '' }}">
                    <option value="">-- choose system --</option>
                </select>
                <div id="internet_system_id_error" class="text-danger" style="display:{{ $errors->has('internet_system_id') ? 'block' : 'none' }};">
                    {{ $errors->first('internet_system_id') ?? 'Please select an internet system' }}
                </div>
            </div>
        </div>

        <div class="row">
            <div class="form-group col-md-4">
                <label for="reason_id">Reason</label>
                <select id="reason_id" name="reason_id" class="form-control {{ $errors->has('reason_id') ? 'is-invalid' : '' }}">
                    <option value="">-- choose reason --</option>
                    @foreach($reasons as $r)
                        <option value="{{ $r->id }}" {{ old('reason_id', $ret->reason_id) == $r->id ? 'selected' : '' }}>
                            {{ $r->english_name ?? $r->name ?? $r->label ?? 'Reason ' . $r->id }}
                        </option>
                    @endforeach
                </select>
                <div id="reason_id_error" class="text-danger" style="display:{{ $errors->has('reason_id') ? 'block' : 'none' }};">
                    {{ $errors->first('reason_id') ?? 'Please select a reason' }}
                </div>
            </div>

            <div class="form-group col-md-4">
                <label for="repository_id">Returned To Repository?</label>
                <select id="repository_id" name="repository_id" class="form-control {{ $errors->has('repository_id') ? 'is-invalid' : '' }}">
                    <option value="">-- choose repository --</option>
                    @foreach($repositories as $repo)
                        <option value="{{ $repo->id }}" {{ old('repository_id', $ret->repository_id) == $repo->id ? 'selected' : '' }}>
                            {{ $repo->english_name ?? $repo->name ?? 'Repository ' . $repo->id }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-group mt-2">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" class="form-control">{{ old('notes', $ret->notes) }}</textarea>
        </div>

        <hr>

        <h5>Components</h5>
        <div id="components_area"></div>

        <div class="form-group mt-3">
            <button class="btn btn-primary" type="submit">Update Return</button>
            <a href="{{ url('internet-system') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
</div>

<script>
const INITIAL = {
    community_id: {!! json_encode(old('community_id', optional($ret->internetSystemCommunity)->community_id ?? null)) !!},
    internet_system_id: {!! json_encode(old('internet_system_id', $ret->internet_system_id ?? null)) !!}
};

const systemsByCommunity = {!! json_encode($systemsByCommunity ?? []) !!};

const ROUTES = {
    apiComponents: '{{ url('/api/components') }}',
    returnDetails: '{{ url('/api/internet-returns') }}'
};

const TYPE_LABELS = {
    Router: 'Routers',
    Switche: 'Switches',
    InternetPtp: 'PTPs',
    InternetUisp: 'UISPs',
    InternetAp: 'APs',
    InternetController: 'Controllers',
    InternetConnector: 'Connectors',
    NetworkCabinet: 'Cabinets',
    NetworkCabinetComponent: 'Cabinet Components',
    InternetElectrician: 'Electricians',
    InternetSystemCable: 'Internet Cables'
};

const TABLE_TO_TYPE = {
    routers: 'Router',
    switches: 'Switche',
    internet_ptps: 'InternetPtp',
    internet_uisps: 'InternetUisp',
    internet_aps: 'InternetAp',
    internet_controllers: 'InternetController',
    internet_connectors: 'InternetConnector',
    internet_electricians: 'InternetElectrician',
    internet_system_cables: 'InternetSystemCable',
    network_cabinet_components: 'NetworkCabinetComponent'
};

window.RETURNED_ITEMS = [];
window.RETURNED_KEYS = new Set();

$(document).ready(function () {
    initInitialValues();
    bindEvents();
    loadReturnedItems();
});

function initInitialValues() {
    if (INITIAL.community_id) {
        $('#community_id').val(INITIAL.community_id);
        populateSystems(INITIAL.community_id);
    }

    if (INITIAL.internet_system_id) {
        $('#internet_system_id').val(INITIAL.internet_system_id);
    }
}

function bindEvents() {
    $('#community_id').on('change', function () {
        populateSystems($(this).val());
        $('#components_area').empty();
    });

    $('#internet_system_id').on('change', function () {
        const systemId = $(this).val();
        $('#components_area').empty();

        if (systemId) {
            loadAllComponentsForSystem(systemId);
        }
    });

    $(document).on('change', '.comp-master-chk', function () {
        toggleMasterRow($(this));
    });

    $(document).on('input', '.count-input', function () {
        validateRowCounts($(this).closest('tr'));
    });

    $('#returnForm').on('submit', function (e) {
        buildItemsFromMasterTable();

        if (!validateForm()) {
            e.preventDefault();
            return false;
        }
    });
}

function populateSystems(communityId) {
    const $sel = $('#internet_system_id');
    $sel.html('<option value="">-- choose system --</option>');

    if (!communityId) return;

    const systems = systemsByCommunity[communityId] || [];

    $.each(systems, function (_, system) {
        $sel.append(`<option value="${system.id}">${system.label}</option>`);
    });

    if (INITIAL.internet_system_id) {
        $sel.val(INITIAL.internet_system_id);
    }
}

function normalizeType(type) {
    return TABLE_TO_TYPE[type] || type || '';
}

function makeKey(type, componentId, systemPivotId, cabinetPivotId) {
    return [
        normalizeType(type),
        String(componentId || ''),
        String(systemPivotId || ''),
        String(cabinetPivotId || '')
    ].join('|');
}

function getReturnedItemKey(item) {
    return makeKey(
        item.component_type || item.type,
        item.component_id,
        item.system_component_pivot_id,
        item.cabinet_pivot_id
    );
}

function loadReturnedItems() {
    $.ajax({
        url: ROUTES.returnDetails + '/' + {{ $ret->id }},
        method: 'GET',
        dataType: 'json',
        success: function (data) {
            const items =
                data.items ||
                data.return_items ||
                data.returned_items ||
                data.internet_return_items ||
                data.components ||
                ($.isArray(data) ? data : []);

            window.RETURNED_ITEMS = items || [];
            window.RETURNED_KEYS = new Set();

            $.each(window.RETURNED_ITEMS, function (_, item) {
                window.RETURNED_KEYS.add(getReturnedItemKey(item));
            });
        },
        complete: function () {
            if (INITIAL.internet_system_id) {
                loadAllComponentsForSystem(INITIAL.internet_system_id);
            }
        }
    });
}

function loadAllComponentsForSystem(systemId) {
    const $area = $('#components_area');
    $area.empty();

    const $wrapper = $('<div class="p-3 mb-3"></div>');
    $wrapper.append('<h6>All Components</h6>');

    const $table = $(`
        <table id="components_master_table" class="table table-sm table-bordered">
            <thead>
                <tr>
                    <th style="width:40px"></th>
                    <th style="width:150px">Type</th>
                    <th>Model</th>
                    <th style="width:120px">Unit Cost</th>
                    <th style="width:80px">Units</th>
                    <th style="width:120px"># Retrieved By Us</th>
                    <th style="width:140px"># Taken By Residents</th>
                    <th style="width:100px"># Damaged</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    `);

    $wrapper.append($table);
    $area.append($wrapper);

    const types = [
        'Router',
        'Switche',
        'InternetPtp',
        'InternetUisp',
        'InternetAp',
        'InternetController',
        'InternetConnector',
        'NetworkCabinet',
        'InternetElectrician',
        'InternetSystemCable'
    ];

    const requests = $.map(types, function (type) {
        return $.ajax({
            url: ROUTES.apiComponents,
            method: 'GET',
            dataType: 'json',
            data: {
                type: type,
                internet_system_id: systemId
            },
            success: function (items) {
                if (!items || !items.length) return;

                $.each(items, function (_, item) {
                    appendMasterRow(item, type);
                });
            }
        });
    });

    $.when.apply($, requests).always(function () {
        applyReturnedSelections();
    });
}

function appendMasterRow(item, fallbackType) {
    const $tbody = $('#components_master_table tbody');

    const componentType = normalizeType(item.type || fallbackType);
    const componentId = item.id || item.component_id || '';
    const systemPivotId = componentType === 'NetworkCabinetComponent' ? '' : (item.pivot_id || '');
    const cabinetPivotId = componentType === 'NetworkCabinetComponent' ? (item.pivot_id || '') : '';

    const key = makeKey(componentType, componentId, systemPivotId, cabinetPivotId);

    if ($tbody.find(`tr[data-key="${key}"]`).length) return;

    const units = resolveUnits(item);
    const cost = resolveCost(item);
    const label = item.label || item.name || item.model || ('#' + componentId);
    const displayType = TYPE_LABELS[componentType] || componentType;

    const $row = $(`
        <tr class="text-muted" data-key="${key}">
            <td>
                <input type="checkbox" class="comp-master-chk">
            </td>
            <td>${displayType}</td>
            <td>${label}</td>
            <td>
                <input type="number" class="form-control form-control-sm cost-input" step="0.01" disabled>
            </td>
            <td class="units-cell">${units}</td>
            <td>
                <input type="number" class="form-control form-control-sm count-input retrieved-input" min="0" value="0" disabled>
            </td>
            <td>
                <input type="number" class="form-control form-control-sm count-input taken-input" min="0" value="0" disabled>
            </td>
            <td>
                <input type="number" class="form-control form-control-sm count-input damaged-input" min="0" value="0" disabled>
            </td>
        </tr>
    `);

    const $chk = $row.find('.comp-master-chk');

    $chk.data('id', componentId);
    $chk.data('type', componentType);
    $chk.data('systemPivot', systemPivotId);
    $chk.data('cabinetPivot', cabinetPivotId);
    $chk.data('unit', units);
    $chk.data('cost', cost);

    $row.find('.cost-input').val(cost);

    $tbody.append($row);
}

function applyReturnedSelections() {
    $('#components_master_table tbody tr').each(function () {
        const $row = $(this);
        const key = $row.attr('data-key');

        if (!window.RETURNED_KEYS.has(key)) return;

        const found = findReturnedItem(key);
        const $chk = $row.find('.comp-master-chk');

        $chk.prop('checked', true);
        $row.removeClass('text-muted');
        $row.find('input').prop('disabled', false);

        if (!found) return;

        $row.find('.cost-input').val(found.unit_cost ?? found.cost ?? 0);

        if (found.units || found.unit) {
            const units = found.units || found.unit;
            $chk.data('unit', units);
            $row.find('.units-cell').text(units);
        }

        $row.find('.retrieved-input').val(found.number_of_retrieved_by_us ?? found.retrieved_by_us ?? 0);
        $row.find('.taken-input').val(found.number_of_taken_by_residents ?? found.taken_by_residents ?? 0);
        $row.find('.damaged-input').val(found.number_of_damaged ?? found.damaged ?? 0);
    });
}

function findReturnedItem(key) {
    return window.RETURNED_ITEMS.find(function (item) {
        return getReturnedItemKey(item) === key;
    }) || null;
}

function toggleMasterRow($chk) {
    const $row = $chk.closest('tr');

    if ($chk.is(':checked')) {
        $row.removeClass('text-muted');
        $row.find('input').prop('disabled', false);
        $chk.prop('disabled', false);
    } else {
        $row.addClass('text-muted');
        $row.find('input:not(.comp-master-chk)').prop('disabled', true);
        $row.find('.retrieved-input, .taken-input, .damaged-input').val(0);
        clearRowError($row);
    }
}

function validateRowCounts($row) {
    const $chk = $row.find('.comp-master-chk');

    if (!$chk.is(':checked')) return true;

    const units = Number($row.find('.units-cell').text()) || 1;
    const retrieved = Number($row.find('.retrieved-input').val()) || 0;
    const taken = Number($row.find('.taken-input').val()) || 0;
    const damaged = Number($row.find('.damaged-input').val()) || 0;
    const total = retrieved + taken + damaged;

    clearRowError($row);

    if (total > units) {
        const $input = $row.find('.retrieved-input');
        $input.addClass('is-invalid');
        $input.after(`<div class="row-error-msg text-danger mt-1">Units must be ≤ ${units}</div>`);
        return false;
    }

    return true;
}

function clearRowError($row) {
    $row.find('.is-invalid').removeClass('is-invalid');
    $row.find('.row-error-msg').remove();
}

function buildItemsFromMasterTable() {
    const $form = $('#returnForm');
    $form.find('[name^="items"]').remove();

    let idx = 0;

    $('#components_master_table tbody tr').each(function () {
        const $row = $(this);
        const $chk = $row.find('.comp-master-chk');

        if (!$chk.is(':checked')) return;

        const retrieved = Number($row.find('.retrieved-input').val()) || 0;
        const taken = Number($row.find('.taken-input').val()) || 0;
        const damaged = Number($row.find('.damaged-input').val()) || 0;
        const quantity = retrieved + taken + damaged;

        appendHidden($form, `items[${idx}][component_id]`, $chk.data('id') || '');
        appendHidden($form, `items[${idx}][component_type]`, $chk.data('type') || '');
        appendHidden($form, `items[${idx}][system_component_pivot_id]`, $chk.data('systemPivot') || '');
        appendHidden($form, `items[${idx}][cabinet_pivot_id]`, $chk.data('cabinetPivot') || '');
        appendHidden($form, `items[${idx}][unit_cost]`, $row.find('.cost-input').val() || '');
        appendHidden($form, `items[${idx}][units]`, $row.find('.units-cell').text() || '1');
        appendHidden($form, `items[${idx}][quantity]`, quantity);
        appendHidden($form, `items[${idx}][retrieved_by_us]`, retrieved);
        appendHidden($form, `items[${idx}][taken_by_residents]`, taken);
        appendHidden($form, `items[${idx}][damaged]`, damaged);

        idx++;
    });
}

function appendHidden($form, name, value) {
    $('<input>', {
        type: 'hidden',
        name: name,
        value: value
    }).appendTo($form);
}

function validateForm() {
    let valid = true;

    ['return_date', 'community_id', 'internet_system_id', 'reason_id'].forEach(function (id) {
        const $el = $('#' + id);
        const $err = $('#' + id + '_error');

        if (!$el.val()) {
            $el.addClass('is-invalid');
            $err.show();
            valid = false;
        } else {
            $el.removeClass('is-invalid');
            $err.hide();
        }
    });

    if ($('#components_master_table tbody .comp-master-chk:checked').length === 0) {
        valid = false;
        alert('Please select at least one component.');
    }

    $('#components_master_table tbody tr').each(function () {
        if (!validateRowCounts($(this))) {
            valid = false;
        }
    });

    return valid;
}

function resolveUnits(item) {
    return item.unit ||
        item.units ||
        item.amount ||
        item.quantity ||
        item.total_units ||
        1;
}

function resolveCost(item) {
    return item.cost ||
        item.unit_cost ||
        item.price ||
        item.total_cost ||
        0;
}
</script>
@endsection