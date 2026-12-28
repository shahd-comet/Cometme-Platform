{{--
    One serial number field per unit of an installed component, on the energy system edit page.
    Expects $type (a catalog component_type of App\Support\EnergySystemComponents) and $row (the
    installation row); reads $componentSerialNumbers from the page. The script on the page adds
    and removes fields when the row's units change.
--}}
@php
    $serialUnitsColumn = \App\Support\EnergySystemComponents::get($type)['units'];
    $serialUnits = (int) ceil((float) ($row->{$serialUnitsColumn} ?? 0));
    $serialValues = old("component_serials.$type.{$row->id}") !== null
        ? array_values(array_filter((array) old("component_serials.$type.{$row->id}"), fn ($s) => trim((string) $s) !== ''))
        : $componentSerialNumbers->get($type . ':' . $row->id, collect())->all();
    $serialFields = max($serialUnits, count($serialValues));
    $serialName = "component_serials[{$type}][{$row->id}][]";
@endphp
<td class="component-serial-cell">
    <div class="component-serial-inputs" data-serial-name="{{ $serialName }}">
        {{-- Always sent, so clearing every field (or setting units to 0) clears the serials --}}
        <input type="hidden" name="{{ $serialName }}" value="">
        @for ($i = 0; $i < $serialFields; $i++)
            <input type="text" name="{{ $serialName }}" maxlength="255"
                class="form-control form-control-sm component-serial-input"
                placeholder="Unit {{ $i + 1 }} serial"
                value="{{ $serialValues[$i] ?? '' }}">
        @endfor
        <span class="text-muted small component-serial-empty" @if($serialFields > 0) style="display:none" @endif>
            Set the units first
        </span>
    </div>
</td>
