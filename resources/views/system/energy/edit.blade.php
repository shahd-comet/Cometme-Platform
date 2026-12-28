@extends('layouts/layoutMaster')

@section('title', 'edit energy system')

@include('layouts.all')

<style>
    label, input {
        display: block;
    }

    label, table {
        margin-top: 20px;
    } 

    .component-serial-cell {
        min-width: 180px;
        vertical-align: middle;
    }

    .component-serial-inputs {
        display: flex;
        flex-direction: column;
        gap: 4px;
        max-height: 160px;
        overflow-y: auto;
    }

    .component-serial-inputs label,
    .component-serial-inputs input {
        margin-top: 0;
    }

    .component-serial-list {
        display: flex;
        flex-wrap: wrap;
        align-content: flex-start;
        gap: 4px;
        max-height: 110px;
        overflow-y: auto;
    }

    .component-serial-badge {
        max-width: 100%;
        white-space: normal;
        overflow-wrap: anywhere;
    }

</style>

@section('content')
@php
    // Fetch once for this system; group by the same keys used by the API.
    $componentSerialNumbers = \Illuminate\Support\Facades\DB::table('energy_system_component_serials')
        ->where('energy_system_id', $energySystem->id)
        ->where('is_archived', 0)
        ->orderBy('serial_number')
        ->get(['component_type', 'component_row_id', 'serial_number'])
        ->groupBy(fn($item) => $item->component_type . ':' . $item->component_row_id)
        ->map(fn($items) => $items->pluck('serial_number'));
@endphp
<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Edit </span> {{$energySystem->name}}
    <span class="text-muted fw-light">Information </span> 
</h4> 

@if($errors->has('component_serials') || $errors->has('new_components'))
    <div class="alert alert-danger">
        <strong>Nothing was saved. Please fix the following:</strong>
        <ul class="mb-0">
            @foreach(array_merge($errors->get('new_components'), $errors->get('component_serials')) as $componentError)
                <li>{{ $componentError }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{route('energy-system.update', $energySystem->id)}}"
             enctype="multipart/form-data" >
                @csrf
                @method('PATCH')
                <div class="row">
                    <h6>General Details</h6> 
                </div>
                <div class="row">
                    @if($energySystem->Community)
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Community</label>
                            <select name="community_id" class="selectpicker form-control"
                                data-live-search="true" id="communitySelected">
                                <option value="{{$energySystem->Community->id}}" disabled selected>
                                    {{$energySystem->Community->english_name}}
                                </option>
                                @foreach($communities as $community)
                                    <option value="{{$community->id}}">
                                        {{$community->english_name}}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                    @endif
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Compound</label>
                            <select name="compound_id" class="selectpicker form-control"
                                data-live-search="true" id="compoundEnergySystem">
                                @if($energySystem->Compound)
                                <option value="{{$energySystem->Compound->id}}" disabled selected>
                                    {{$energySystem->Compound->english_name}}
                                </option>
                                @endif
                            </select>
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Energy System Type</label>
                            <select name="energy_system_type_id" class="selectpicker form-control"
                                data-live-search="true" id="energySystemTypeSelected">
                                <option value="{{$energySystem->EnergySystemType->id}}" disabled selected>
                                    {{$energySystem->EnergySystemType->name}}
                                </option>
                                @foreach($energyTypes as $energyType)
                                    <option value="{{$energyType->id}}">
                                        {{$energyType->name}}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Name</label>
                            <input type="text" name="name" id="systemEnergyName"
                            class="form-control" value="{{$energySystem->name}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Installation Year</label>
                            <input type="number" name="installation_year" 
                            class="form-control" value="{{$energySystem->installation_year}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Cycle Year</label>
                            <select name="energy_system_cycle_id" class="selectpicker form-control"
                                data-live-search="true">
                                @if($energySystem->energy_system_cycle_id)
                                <option value="{{$energySystem->EnergySystemCycle->id}}" disabled selected>
                                    {{$energySystem->EnergySystemCycle->name}}
                                </option>
                                @foreach($energyCycles as $energyCycle)
                                    <option value="{{$energyCycle->id}}">
                                        {{$energyCycle->name}}
                                    </option>
                                @endforeach
                                @else 

                                <option disabled selected>Choose one...</option>
                                @foreach($energyCycles as $energyCycle)
                                    <option value="{{$energyCycle->id}}">
                                        {{$energyCycle->name}}
                                    </option>
                                @endforeach
                                @endif
                            </select>
                        </fieldset>
                    </div>
                </div>
<!--                <div class="col-xl-4 col-lg-4 col-md-4 mb-1">-->
<!--    <fieldset class="form-group">-->
<!--        <label for="serialNumber" class="col-md-12 control-label">-->
<!--            Serial Number-->
<!--        </label>-->

<!--        <input type="text"-->
<!--               name="serial_number"-->
<!--               id="serialNumber"-->
<!--               class="form-control @error('serial_number') is-invalid @enderror"-->
<!--               value="{{ old('serial_number', $energySystem->serial_number) }}"-->
<!--               maxlength="255"-->
<!--               placeholder="Enter system serial number">-->

<!--        @error('serial_number')-->
<!--            <span class="invalid-feedback">{{ $message }}</span>-->
<!--        @enderror-->
<!--    </fieldset>-->
<!--</div>-->
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Upgrade Year 1</label>
                            <input type="number" name="upgrade_year1" 
                            class="form-control" value="{{$energySystem->upgrade_year1}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Upgrade Year 2</label>
                            <input type="number" name="upgrade_year2" 
                            class="form-control" value="{{$energySystem->upgrade_year2}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Rated Power</label>
                            <input type="text" name="total_rated_power" 
                            class="form-control"value="{{$energySystem->total_rated_power}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Generated Power</label>
                            <input type="text" name="generated_power" 
                            class="form-control"value="{{$energySystem->generated_power}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Turbine Power</label>
                            <input type="text" name="turbine_power" 
                            class="form-control"value="{{$energySystem->turbine_power}}">
                        </fieldset>
                    </div>
                    
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                System (Old/New)
                            </label>

                            <select name="energy_system_status_id"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    id="energySystemStatus">

                                @if($energySystem->energy_system_status_id) 
                                    <option value="{{$energySystem->EnergySystemStatus->id}}">
                                    {{$energySystem->EnergySystemStatus->name}}
                                    </option>
                                @else
                                <option selected disabled>
                                    Choose one...
                                </option>
                                @endif
                                @foreach($energyStatuses as $energyStatus)
                                    <option value="{{ $energyStatus->id }}"
                                        {{ optional($energySystem->EnergySystemStatus)->id == $energyStatus->id ? 'selected' : '' }}>
                                        {{ $energyStatus->name }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Earth Resistance (Ω)
                            </label>

                            <input type="number"
                                   name="earth_resistance"
                                   class="form-control @error('earth_resistance') is-invalid @enderror"
                                   step="0.01"
                                   min="0"
                                   value="{{ old('earth_resistance', $energySystem->earth_resistance) }}">

                            @error('earth_resistance')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                RCD Test Result
                            </label>

                            <select name="earth_leakage_breaker_test"
                                    class="selectpicker form-control @error('earth_leakage_breaker_test') is-invalid @enderror"
                                    data-live-search="true">
                                <option value="">Choose one...</option>
                                <option value="passed"
                                    {{ old('earth_leakage_breaker_test', $energySystem->earth_leakage_breaker_test) === 'passed' ? 'selected' : '' }}>
                                    Passed
                                </option>
                                <option value="failed"
                                    {{ old('earth_leakage_breaker_test', $energySystem->earth_leakage_breaker_test) === 'failed' ? 'selected' : '' }}>
                                    Failed
                                </option>
                            </select>

                            @error('earth_leakage_breaker_test')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                RCD Trip Current (mA)
                            </label>

                            <input type="number"
                                   name="earth_leakage_trip_value"
                                   class="form-control @error('earth_leakage_trip_value') is-invalid @enderror"
                                   step="0.01"
                                   min="0"
                                   value="{{ old('earth_leakage_trip_value', $energySystem->earth_leakage_trip_value) }}">

                            @error('earth_leakage_trip_value')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                PSC – Prospective Short-Circuit Current
                            </label>

                            <div class="input-group">
                                <input type="number"
                                       name="psc_value"
                                       class="form-control @error('psc_value') is-invalid @enderror"
                                       step="0.001"
                                       min="0"
                                       value="{{ old('psc_value', $energySystem->psc_value) }}"
                                       placeholder="Enter PSC value">

                                <select name="psc_unit"
                                        class="form-select @error('psc_unit') is-invalid @enderror">
                                    <option value="">Unit</option>
                                    <option value="A"
                                        {{ old('psc_unit', $energySystem->psc_unit) === 'A' ? 'selected' : '' }}>
                                        A
                                    </option>
                                    <option value="kA"
                                        {{ old('psc_unit', $energySystem->psc_unit) === 'kA' ? 'selected' : '' }}>
                                        kA
                                    </option>
                                </select>
                            </div>

                            @error('psc_value')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                            @error('psc_unit')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                PFC – Prospective Fault Current
                            </label>

                            <div class="input-group">
                                <input type="number"
                                       name="pfc_value"
                                       class="form-control @error('pfc_value') is-invalid @enderror"
                                       step="0.001"
                                       min="0"
                                       value="{{ old('pfc_value', $energySystem->pfc_value) }}"
                                       placeholder="Enter PFC value">

                                <select name="pfc_unit"
                                        class="form-select @error('pfc_unit') is-invalid @enderror">
                                    <option value="">Unit</option>
                                    <option value="A"
                                        {{ old('pfc_unit', $energySystem->pfc_unit) === 'A' ? 'selected' : '' }}>
                                        A
                                    </option>
                                    <option value="kA"
                                        {{ old('pfc_unit', $energySystem->pfc_unit) === 'kA' ? 'selected' : '' }}>
                                        kA
                                    </option>
                                </select>
                            </div>

                            @error('pfc_value')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                            @error('pfc_unit')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </fieldset>
                    </div>
                </div>

                <div class="row">

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1"
                        id="retrievedFromContainer"
                        style="display: none;">

                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Retrieved From
                            </label>

                            <select name="retrieved_energy_system_id"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    id="retrievedFromEnergySystem">

                                @if($energySystem->retrieved_energy_system_id) 
                                    <option value="{{$energySystem->RetrievedEnergySystem->id}}">
                                    {{$energySystem->RetrievedEnergySystem->name}}
                                    </option>
                                @else
                                <option selected disabled>
                                    Choose system...
                                </option>
                                @endif 

                                @foreach($energySystems as $system)
                                    <option value="{{ $system->id }}"
                                        {{ optional($energySystem->RetrievedEnergySystem)->id == $system->id ? 'selected' : '' }}>
                                        {{ $system->name }}
                                    </option>
                                @endforeach

                            </select>
                        </fieldset>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-8 col-lg-8 col-md-8 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Notes</label>
                            <textarea name="notes" class="form-control" 
                                style="resize:none" cols="20" rows="2">
                                {{$energySystem->notes}}
                            </textarea>
                        </fieldset>
                    </div>
                </div>

                @include('system.energy.partials.add-components')

                {{-- Replaced after "Save components" (see add-components partial) --}}
                <div id="installedComponents">
                <h5 class="mt-4 mb-0">Installed components</h5>

                @if(count($battarySystems) > 0)
                <hr class="mt-4">
                <h5>Batteries</h5>
                    <table class="table table-striped my-2" id="batteryTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($battarySystems as $index => $battery)
                                <tr data-battery-id="{{ $battery->id }}">
                                    <td class="text-center">{{ $battery->battery_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="battery_units[{{ $battery->id }}]" class="form-control battery-units" 
                                        data-battery-index="{{ $index }}" value="{{ $battery->battery_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="battery_costs[{{ $battery->id }}]" class="form-control battery-costs" 
                                        data-battery-index="{{ $index }}" value="{{ $battery->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-battery-{{ $index }}">{{ $battery->battery_units * $battery->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteBattery" data-id="{{ $battery->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'battery', 'row' => $battery])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($battaryMountSystems) > 0)
                <hr class="mt-4">
                <h5>Battery Mounts</h5>
                    <table class="table table-striped my-2" id="batteryMountTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($battaryMountSystems as $index => $battery)
                                <tr data-battery-mount-id="{{ $battery->id }}">
                                    <td class="text-center">{{ $battery->model }}</td>
                                    <td>
                                        <input type="number" step="any" name="battery_mount_units[{{ $battery->id }}]" class="form-control battery-mount-units" 
                                        data-battery-mount-index="{{ $index }}" value="{{ $battery->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="battery_mount_costs[{{ $battery->id }}]" class="form-control battery-mount-costs" 
                                        data-battery-mount-index="{{ $index }}" value="{{ $battery->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-battery-mount-{{ $index }}">{{ $battery->unit * $battery->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteBatteryMount" data-id="{{ $battery->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'battery_mount', 'row' => $battery])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($pvSystems) > 0)
                <hr class="mt-4">
                <h5>Solar Panels</h5>
                    <table class="table table-striped my-2" id="pvTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pvSystems as $index => $pv)
                                <tr data-pv-id="{{ $pv->id }}">
                                    <td class="text-center">{{ $pv->pv_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="pv_units[{{ $pv->id }}]" class="form-control pv-units" 
                                        data-pv-index="{{ $index }}" value="{{ $pv->pv_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="pv_costs[{{ $pv->id }}]" class="form-control pv-costs" 
                                        data-pv-index="{{ $index }}" value="{{ $pv->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-pv-{{ $index }}">{{ $pv->pv_units * $pv->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deletePv" data-id="{{ $pv->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'pv', 'row' => $pv])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($pvMountSystems) > 0)
                <hr class="mt-4">
                <h5>Solar Panel Mounts</h5>
                    <table class="table table-striped my-2" id="pvMountTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pvMountSystems as $index => $pv)
                                <tr data-pv-mount-id="{{ $pv->id }}">
                                    <td class="text-center">{{ $pv->model }}</td>
                                    <td>
                                        <input type="number"step="any" name="pv_mount_units[{{ $pv->id }}]" class="form-control pv-mount-units" 
                                        data-pv-mount-index="{{ $index }}" value="{{ $pv->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any"name="pv_mount_costs[{{ $pv->id }}]" class="form-control pv-mount-costs" 
                                        data-pv-mount-index="{{ $index }}" value="{{ $pv->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-pv-mount-{{ $index }}">{{ $pv->unit * $pv->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deletePvMount" data-id="{{ $pv->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'pv_mount', 'row' => $pv])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif


                @if(count($controllerSystems) > 0)
                <hr class="mt-4">
                <h5>Controlles</h5>
                    <table class="table table-striped my-2" id="controllerTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($controllerSystems as $index => $controller)
                                <tr data-controller-id="{{ $controller->id }}">
                                    <td class="text-center">{{ $controller->charge_controller_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="controller_units[{{ $controller->id }}]" class="form-control controller-units" 
                                        data-controller-index="{{ $index }}" value="{{ $controller->controller_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="controller_costs[{{ $controller->id }}]" class="form-control controller-costs" 
                                        data-controller-index="{{ $index }}" value="{{ $controller->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-controller-{{ $index }}">{{ $controller->controller_units * $controller->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteController" data-id="{{ $controller->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'charge_controller', 'row' => $controller])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($inverterSystems) > 0)
                <hr class="mt-4">
                <h5>Inverter</h5>
                    <table class="table table-striped my-2" id="inverterTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inverterSystems as $index => $inverter)
                                <tr data-inverter-id="{{ $inverter->id }}">
                                    <td class="text-center">{{ $inverter->inverter_model }}</td>
                                    <td>
                                        <input type="number" step="any"  name="inverter_units[{{ $inverter->id }}]" class="form-control inverter-units" 
                                        data-inverter-index="{{ $index }}" value="{{ $inverter->inverter_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any"  name="inverter_costs[{{ $inverter->id }}]" class="form-control inverter-costs" 
                                        data-inverter-index="{{ $index }}" value="{{ $inverter->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-inverter-{{ $index }}">{{ $inverter->inverter_units * $inverter->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteInverter" data-id="{{ $inverter->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'inverter', 'row' => $inverter])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($relayDriverSystems) > 0)
                <hr class="mt-4">
                <h5>Relay Drivers</h5>
                    <table class="table table-striped my-2" id="relayDriverTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($relayDriverSystems as $index => $relayDriver)
                                <tr data-relay-driver-id="{{ $relayDriver->id }}">
                                    <td class="text-center">{{ $relayDriver->model }}</td>
                                    <td>
                                        <input type="number" step="any"  name="relay-driver_units[{{ $relayDriver->id }}]" class="form-control relay-driver-units" 
                                        data-relay-driver-index="{{ $index }}" value="{{ $relayDriver->relay_driver_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any"  name="relay-driver_costs[{{ $relayDriver->id }}]" class="form-control relay-driver-costs" 
                                        data-relay-driver-index="{{ $index }}" value="{{ $relayDriver->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-relay-driver-{{ $index }}">{{ $relayDriver->relay_driver_units * $relayDriver->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteRelayDriver" data-id="{{ $relayDriver->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'relay_driver', 'row' => $relayDriver])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif




                @if(count($loadRelaySystems) > 0)
                <hr class="mt-4">
                <h5>Load Relay</h5>
                    <table class="table table-striped my-2" id="loadRelayTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($loadRelaySystems as $index => $loadRelay)
                            <tr data-load-relay-id="{{ $loadRelay->id }}">
                                <td class="text-center">{{ $loadRelay->load_relay_model }}</td>
                                <td>
                                    <input type="number" step="any" name="load-relay-units[{{ $index }}][subject]" 
                                        class="form-control load-relay-units" 
                                        data-load-relay-index="{{ $index }}" 
                                        value="{{ $loadRelay->load_relay_units }}">
                                </td>
                                <td>
                                    <input type="number" step="any" name="load-relay-costs[{{ $index }}][subject]" 
                                        class="form-control load-relay-costs" 
                                        data-load-relay-index="{{ $index }}" 
                                        value="{{ $loadRelay->cost }}">
                                </td>
                                <td>
                                    <span id="total-load-relay-{{ $index }}">{{ number_format($loadRelay->load_relay_units * $loadRelay->cost, 2) }}</span>
                                </td>
                                <td>
                                    <a class="btn deleteLoadRelay" data-id="{{ $loadRelay->id }}">
                                        <i class="fa fa-trash text-danger"></i>
                                    </a>
                                </td>
                                @include('system.energy.partials.component-serial-inputs', ['type' => 'load_relay', 'row' => $loadRelay])
                            </tr>
                            @endforeach

                        </tbody>
                    </table>
                @endif



                @if(count($bspSystems) > 0)
                <hr class="mt-4">
                <h5>Battery Proccessor</h5>
                    <table class="table table-striped my-2" id="bspTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bspSystems as $index => $bsp)
                                <tr data-bsp-id="{{ $bsp->id }}">
                                    <td class="text-center">{{ $bsp->model }}</td>
                                    <td>
                                        <input type="number" step="any" name="bsp_units[{{ $bsp->id }}]" class="form-control bsp-units" 
                                        data-bsp-index="{{ $index }}" value="{{ $bsp->bsp_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="bsp_costs[{{ $bsp->id }}]" class="form-control bsp-costs" 
                                        data-bsp-index="{{ $index }}" value="{{ $bsp->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-bsp-{{ $index }}">{{ $bsp->bsp_units * $bsp->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteBsp" data-id="{{ $bsp->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'bsp', 'row' => $bsp])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($btsSystems) > 0)
                <hr class="mt-4">
                <h5>BTS</h5>
                    <table class="table table-striped my-2" id="btsTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($btsSystems as $index => $bts)
                                <tr data-bts-id="{{ $bts->id }}">
                                    <td class="text-center">{{ $bts->BTS_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="bts_units[{{ $bts->id }}]" class="form-control bts-units" 
                                        data-bts-index="{{ $index }}" value="{{ $bts->bts_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="bts_costs[{{ $bts->id }}]" class="form-control bts-costs" 
                                        data-bts-index="{{ $index }}" value="{{ $bts->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-bts-{{ $index }}">{{ $bts->bts_units * $bts->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteBts" data-id="{{ $bts->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'bts', 'row' => $bts])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($rccSystems) > 0)
                <hr class="mt-4">
                <h5>Control Center</h5>
                    <table class="table table-striped my-2" id="rccTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rccSystems as $index => $rcc)
                                <tr data-rcc-id="{{ $rcc->id }}">
                                    <td class="text-center">{{ $rcc->model }}</td>
                                    <td>
                                        <input type="number" step="any" name="rcc_units[{{ $rcc->id }}]" class="form-control rcc-units" 
                                        data-rcc-index="{{ $index }}" value="{{ $rcc->rcc_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="rcc_costs[{{ $rcc->id }}]" class="form-control rcc-costs" 
                                        data-rcc-index="{{ $index }}" value="{{ $rcc->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-rcc-{{ $index }}">{{ $rcc->rcc_units * $rcc->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteRcc" data-id="{{ $rcc->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'rcc', 'row' => $rcc])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif




                @if(count($loggerSystems) > 0)
                <hr class="mt-4">
                <h5>Logger</h5>
                    <table class="table table-striped my-2" id="loggerTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($loggerSystems as $index => $logger)
                                <tr data-logger-id="{{ $logger->id }}">
                                    <td class="text-center">{{ $logger->monitoring_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="logger_units[{{ $logger->id }}]" class="form-control logger-units" 
                                        data-logger-index="{{ $index }}" value="{{ $logger->monitoring_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="logger_costs[{{ $logger->id }}]" class="form-control logger-costs" 
                                        data-logger-index="{{ $index }}" value="{{ $logger->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-logger-{{ $index }}">{{ $logger->monitoring_units * $logger->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteLogger" data-id="{{ $logger->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'monitoring', 'row' => $logger])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($generatorSystems) > 0)
                <hr class="mt-4">
                <h5>Generator</h5>
                    <table class="table table-striped my-2" id="generatorTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($generatorSystems as $index => $generator)
                                <tr data-generator-id="{{ $generator->id }}">
                                    <td class="text-center">{{ $generator->generator_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="generator_units[{{ $generator->id }}]" class="form-control generator-units" 
                                        data-generator-index="{{ $index }}" value="{{ $generator->generator_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="generator_costs[{{ $generator->id }}]" class="form-control generator-costs" 
                                        data-generator-index="{{ $index }}" value="{{ $generator->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-generator-{{ $index }}">{{ $generator->generator_units * $generator->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteGenerator" data-id="{{ $generator->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'generator', 'row' => $generator])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($turbineSystems) > 0)
                <hr class="mt-4">
                <h5>Wind Turbine</h5>
                    <table class="table table-striped my-2" id="turbineTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($turbineSystems as $index => $turbine)
                                <tr data-turbine-id="{{ $turbine->id }}">
                                    <td class="text-center">{{ $turbine->wind_turbine_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="turbine_units[{{ $turbine->id }}]" class="form-control turbine-units" 
                                        data-turbine-index="{{ $index }}" value="{{ $turbine->turbine_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="turbine_costs[{{ $turbine->id }}]" class="form-control turbine-costs" 
                                        data-turbine-index="{{ $index }}" value="{{ $turbine->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-turbine-{{ $index }}">{{ $turbine->turbine_units * $turbine->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteTurbine" data-id="{{ $turbine->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'wind_turbine', 'row' => $turbine])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif


                @if(count($pvMcbSystems) > 0)
                <hr class="mt-4">
                <h5>Solar Panel MCB</h5>
                    <table class="table table-striped my-2" id="mcbPvTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pvMcbSystems as $index => $mcbPv)
                                <tr data-mcb-pv-id="{{ $mcbPv->id }}">
                                    <td class="text-center">{{ $mcbPv->model }}</td>
                                    <td>
                                        <input type="number" step="any" name="mcb_pv_units[{{ $mcbPv->id }}]" class="form-control mcb-pv-units" 
                                        data-mcb-pv-index="{{ $index }}" value="{{ $mcbPv->mcb_pv_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="mcb_pv_costs[{{ $mcbPv->id }}]" class="form-control mcb-pv-costs" 
                                        data-mcb-pv-index="{{ $index }}" value="{{ $mcbPv->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-mcb-pv-{{ $index }}">{{ $mcbPv->mcb_pv_units * $mcbPv->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteMcbPv" data-id="{{ $mcbPv->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'mcb_pv', 'row' => $mcbPv])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if(count($controllerMcbSystems) > 0)
                <hr class="mt-4">
                <h5>Charge Controller MCB</h5>
                    <table class="table table-striped my-2" id="mcbControllerTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($controllerMcbSystems as $index => $mcbController)
                                <tr data-mcb-controller-id="{{ $mcbController->id }}">
                                    <td class="text-center">{{ $mcbController->model }}</td>
                                    <td>
                                        <input type="number" step="any" name="mcb_controller_units[{{ $mcbController->id }}]" class="form-control mcb-controller-units" 
                                        data-mcb-controller-index="{{ $index }}" value="{{ $mcbController->mcb_controller_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="mcb_controller_costs[{{ $mcbController->id }}]" class="form-control mcb-controller-costs" 
                                        data-mcb-controller-index="{{ $index }}" value="{{ $mcbController->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-mcb-controller-{{ $index }}">{{ $mcbController->mcb_controller_units * $mcbController->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteMcbController" data-id="{{ $mcbController->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'mcb_controller', 'row' => $mcbController])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif




                @if(count($inventerMcbSystems) > 0)
                <hr class="mt-4">
                <h5>Inverter MCB</h5>
                    <table class="table table-striped my-2" id="mcbInverterTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inventerMcbSystems as $index => $mcbInventor)
                                <tr data-mcb-inverter-id="{{ $mcbInventor->id }}">
                                    <td class="text-center">{{ $mcbInventor->inverter_MCB_model }}</td>
                                    <td>
                                        <input type="number" step="any" name="mcb_inverter_units[{{ $mcbInventor->id }}]" class="form-control mcb-inverter-units" 
                                        data-mcb-inverter-index="{{ $index }}" value="{{ $mcbInventor->mcb_inverter_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="mcb_inverter_costs[{{ $mcbInventor->id }}]" class="form-control mcb-inverter-costs" 
                                        data-mcb-inverter-index="{{ $index }}" value="{{ $mcbInventor->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-mcb-inverter-{{ $index }}">{{ $mcbInventor->mcb_inverter_units * $mcbInventor->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteMcbInverter" data-id="{{ $mcbInventor->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'mcb_inverter', 'row' => $mcbInventor])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif





                @if(count($airConditionerSystems) > 0)
                <hr class="mt-4">
                <h5>Air Conditioner</h5>
                    <table class="table table-striped my-2" id="airConditionerTable">
                        <thead>
                            <tr>
                                <th>Model</th>
                                <th>Units</th>
                                <th>Cost</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($airConditionerSystems as $index => $conditioner)
                                <tr data-conditioner-id="{{ $conditioner->id }}">
                                    <td class="text-center">{{ $conditioner->model }}</td>
                                    <td>
                                        <input type="number" step="any" name="conditioner_units[{{ $conditioner->id }}]" class="form-control conditioner-units" 
                                        data-conditioner-index="{{ $index }}" value="{{ $conditioner->energy_air_conditioner_units }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="conditioner_costs[{{ $conditioner->id }}]" class="form-control conditioner-costs" 
                                        data-conditioner-index="{{ $index }}" value="{{ $conditioner->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-conditioner-{{ $index }}">{{ $conditioner->energy_air_conditioner_units * $conditioner->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteConditioner" data-id="{{ $conditioner->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    @include('system.energy.partials.component-serial-inputs', ['type' => 'air_conditioner', 'row' => $conditioner])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif


                @if(count($cables) > 0)
                <hr class="mt-4">
                <h5>Cables</h5>
                    <table class="table table-striped my-2" id="cableTable">
                        <thead>
                            <tr>
                                <th>Units</th>
                                <th>Cost per unit</th>
                                <th>Total</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cables as $index => $cable)
                                <tr data-cable-id="{{ $cable->id }}">
                                    <td>
                                        <input type="number" step="any" name="cable_units[{{ $cable->id }}]" class="form-control cable-units" 
                                        data-cable-index="{{ $index }}" value="{{ $cable->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="cable_costs[{{ $cable->id }}]" class="form-control cable-costs" 
                                        data-cable-index="{{ $index }}" value="{{ $cable->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-cable-{{ $index }}">{{ $cable->unit * $cable->cost }}</span>
                                    </td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get('cable:' . $cable->id, collect()) as $serial)
                                                <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif



                @if($energySystem->energy_system_type_id == 2) 

                    @if(count($fbsCabinets) > 0)
                    <hr class="mt-4">
                    <h5>FBS Cabinets</h5>
                        <table class="table table-striped my-2" id="fbsCabinetTable">
                            <thead>
                                <tr>
                                    <th>Units</th>
                                    <th>Cost per unit</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                    <th>Serial Numbers</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fbsCabinets as $index => $cabinet)
                                    <tr data-cabinet-id="{{ $cabinet->id }}">
                                        <td>
                                            <input type="number" step="any" name="cabinet_units[{{ $cabinet->id }}]" class="form-control cabinet-units" 
                                            data-cabinet-index="{{ $index }}" value="{{ $cabinet->unit }}">
                                        </td>
                                        <td>
                                            <input type="number" step="any" name="cabinet_costs[{{ $cabinet->id }}]" class="form-control cabinet-costs" 
                                            data-cabinet-index="{{ $index }}" value="{{ $cabinet->cost }}">
                                        </td>
                                        <td>
                                            <span id="total-cabinet-{{ $index }}">{{ $cabinet->unit * $cabinet->cost }}</span>
                                        </td>
                                        <td>
                                            <a class="btn deleteCabinet" data-id="{{ $cabinet->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                        <td class="component-serial-cell">
                                            <div class="component-serial-list">
                                                @forelse($componentSerialNumbers->get('fbs_cabinet:' . $cabinet->id, collect()) as $serial)
                                                    <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                                @empty
                                                    <span class="text-muted small">Not available</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                    @endif

                    

                    @if(count($fbsFans) > 0)
                    <hr class="mt-4">
                    <h5>FBS Fans</h5>
                        <table class="table table-striped my-2" id="fbsFanTable">
                            <thead>
                                <tr>
                                    <th>Units</th>
                                    <th>Cost per unit</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                    <th>Serial Numbers</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fbsFans as $index => $fan)
                                    <tr data-fan-id="{{ $fan->id }}">
                                        <td>
                                            <input type="number" step="any" name="fan_units[{{ $fan->id }}]" class="form-control fan-units" 
                                            data-fan-index="{{ $index }}" value="{{ $fan->unit }}">
                                        </td>
                                        <td>
                                            <input type="number" step="any" name="fan_costs[{{ $fan->id }}]" class="form-control fan-costs" 
                                            data-fan-index="{{ $index }}" value="{{ $fan->cost }}">
                                        </td>
                                        <td>
                                            <span id="total-fan-{{ $index }}">{{ $fan->unit * $fan->cost }}</span>
                                        </td>
                                        <td>
                                            <a class="btn deleteFan" data-id="{{ $fan->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                        <td class="component-serial-cell">
                                            <div class="component-serial-list">
                                                @forelse($componentSerialNumbers->get('fbs_fan:' . $fan->id, collect()) as $serial)
                                                    <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                                @empty
                                                    <span class="text-muted small">Not available</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                    @endif

                    

                    @if(count($fbsLocks) > 0)
                    <hr class="mt-4">
                    <h5>FBS Locks</h5>
                        <table class="table table-striped my-2" id="fbsLockTable">
                            <thead>
                                <tr>
                                    <th>Units</th>
                                    <th>Cost per unit</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                    <th>Serial Numbers</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fbsLocks as $index => $lock)
                                    <tr data-lock-id="{{ $lock->id }}">
                                        <td>
                                            <input type="number" step="any" name="lock_units[{{ $lock->id }}]" class="form-control lock-units" 
                                            data-lock-index="{{ $index }}" value="{{ $lock->unit }}">
                                        </td>
                                        <td>
                                            <input type="number" step="any" name="lock_costs[{{ $lock->id }}]" class="form-control lock-costs" 
                                            data-lock-index="{{ $index }}" value="{{ $lock->cost }}">
                                        </td>
                                        <td>
                                            <span id="total-lock-{{ $index }}">{{ $lock->unit * $lock->cost }}</span>
                                        </td>
                                        <td>
                                            <a class="btn deleteLock" data-id="{{ $lock->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                        <td class="component-serial-cell">
                                            <div class="component-serial-list">
                                                @forelse($componentSerialNumbers->get('fbs_lock:' . $lock->id, collect()) as $serial)
                                                    <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                                @empty
                                                    <span class="text-muted small">Not available</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                    @endif

                    @if(count($fbsWirings) > 0)
                    <hr class="mt-4">
                    <h5>FBS Wirings</h5>
                        <table class="table table-striped my-2" id="fbsWiringTable">
                            <thead>
                                <tr>
                                    <th>Units</th>
                                    <th>Cost per unit</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                    <th>Serial Numbers</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fbsWirings as $index => $wiring)
                                    <tr data-wiring-id="{{ $wiring->id }}">
                                        <td>
                                            <input type="number" step="any" name="wiring_units[{{ $wiring->id }}]" class="form-control wiring-units" 
                                            data-wiring-index="{{ $index }}" value="{{ $wiring->unit }}">
                                        </td>
                                        <td>
                                            <input type="number" step="any" name="wiring_costs[{{ $wiring->id }}]" class="form-control wiring-costs" 
                                            data-wiring-index="{{ $index }}" value="{{ $wiring->cost }}">
                                        </td>
                                        <td>
                                            <span id="total-wiring-{{ $index }}">{{ $wiring->unit * $wiring->cost }}</span>
                                        </td>
                                        <td>
                                            <a class="btn deleteFbsWiring" data-id="{{ $wiring->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                        <td class="component-serial-cell">
                                            <div class="component-serial-list">
                                                @forelse($componentSerialNumbers->get('fbs_wiring:' . $wiring->id, collect()) as $serial)
                                                    <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                                @empty
                                                    <span class="text-muted small">Not available</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                    @endif

                @endif

                @if(count($houseWirings) > 0)
                <hr class="mt-4">
                <h5>House Wirings</h5>
                    <table class="table table-striped my-2" id="wiringHouseTable">
                        <thead>
                            <tr>
                                <th>Units</th>
                                <th>Cost per unit</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($houseWirings as $index => $wiringHouse)
                                <tr data-wiring-house-id="{{ $wiringHouse->id }}">
                                    <td>
                                        <input type="number" step="any" name="wiring_house_units[{{ $wiringHouse->id }}]" class="form-control wiring-house-units" 
                                        data-wiring-house-index="{{ $index }}" value="{{ $wiringHouse->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="wiring_house_costs[{{ $wiringHouse->id }}]" class="form-control wiring-house-costs" 
                                        data-wiring-house-index="{{ $index }}" value="{{ $wiringHouse->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-wiring-house-{{ $index }}">{{ $wiringHouse->unit * $wiringHouse->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteWiringHouse" data-id="{{ $wiringHouse->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get('house_wiring:' . $wiringHouse->id, collect()) as $serial)
                                                <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @endif
                    
                @if($energySystem->energy_system_type_id != 2) 
                @if(count($electricityRooms) > 0)
                <hr class="mt-4">
                <h5>Electricity rooms</h5>
                    <table class="table table-striped my-2" id="electricityRoomTable">
                        <thead>
                            <tr>
                                <th>Units</th>
                                <th>Cost per unit</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($electricityRooms as $index => $electricityRoom)
                                <tr data-electricity-room-id="{{ $electricityRoom->id }}">
                                    <td>
                                        <input type="number" step="any" name="electricity_room_units[{{ $electricityRoom->id }}]" class="form-control electricity-room-units" 
                                        data-electricity-room-index="{{ $index }}" value="{{ $electricityRoom->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="electricity_room_costs[{{ $electricityRoom->id }}]" class="form-control electricity-room-costs" 
                                        data-electricity-room-index="{{ $index }}" value="{{ $electricityRoom->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-electricity-room-{{ $index }}">{{ $electricityRoom->unit * $electricityRoom->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteElectricityRoom" data-id="{{ $electricityRoom->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get('electricity_room:' . $electricityRoom->id, collect()) as $serial)
                                                <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @endif

                @if(count($electricityBosRooms) > 0)
                <hr class="mt-4">
                <h5>Electricity Bos rooms</h5>
                    <table class="table table-striped my-2" id="electricityBosRoomTable">
                        <thead>
                            <tr>
                                <th>Units</th>
                                <th>Cost per unit</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($electricityBosRooms as $index => $electricityBosRoom)
                                <tr data-electricity-bos-room-id="{{ $electricityBosRoom->id }}">
                                    <td>
                                        <input type="number" step="any" name="electricity_bos_room_units[{{ $electricityBosRoom->id }}]" class="form-control electricity-bos-room-units" 
                                        data-electricity-bos-room-index="{{ $index }}" value="{{ $electricityBosRoom->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="electricity_bos_room_costs[{{ $electricityBosRoom->id }}]" class="form-control electricity-bos-room-costs" 
                                        data-electricity-bos-room-index="{{ $index }}" value="{{ $electricityBosRoom->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-electricity-bos-room-{{ $index }}">{{ $electricityBosRoom->unit * $electricityBosRoom->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteElectricityBosRoom" data-id="{{ $electricityBosRoom->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get('electricity_bos_room:' . $electricityBosRoom->id, collect()) as $serial)
                                                <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @endif


                @if(count($communityGrids) > 0)
                <hr class="mt-4">
                <h5>Community/Compound Grid</h5>
                    <table class="table table-striped my-2" id="gridTable">
                        <thead>
                            <tr>
                                <th>Units</th>
                                <th>Cost per unit</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($communityGrids as $index => $communityGrid)
                                <tr data-grid-id="{{ $communityGrid->id }}">
                                    <td>
                                        <input type="number" step="any" name="grid_units[{{ $communityGrid->id }}]" class="form-control grid-units" 
                                        data-grid-index="{{ $index }}" value="{{ $communityGrid->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="grid_costs[{{ $communityGrid->id }}]" class="form-control grid-costs" 
                                        data-grid-index="{{ $index }}" value="{{ $communityGrid->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-grid-{{ $index }}">{{ $communityGrid->unit * $communityGrid->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteGrid" data-id="{{ $communityGrid->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get('community_grid:' . $communityGrid->id, collect()) as $serial)
                                                <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @endif

                @endif
                @if(count($refrigerators) > 0)
                <hr class="mt-4">
                <h5>Refrigerator</h5>
                    <table class="table table-striped my-2" id="refrigeratorTable">
                        <thead>
                            <tr>
                                <th>Units</th>
                                <th>Cost per unit</th>
                                <th>Total</th>
                                <th>Action</th>
                                <th>Serial Numbers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($refrigerators as $index => $refrigerator)
                                <tr data-refrigerator-id="{{ $refrigerator->id }}">
                                    <td>
                                        <input type="number" step="any" name="refrigerator_units[{{ $refrigerator->id }}]" class="form-control refrigerator-units" 
                                        data-refrigerator-index="{{ $index }}" value="{{ $refrigerator->unit }}">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="refrigerator_costs[{{ $refrigerator->id }}]" class="form-control refrigerator-costs" 
                                        data-refrigerator-index="{{ $index }}" value="{{ $refrigerator->cost }}">
                                    </td>
                                    <td>
                                        <span id="total-refrigerator-{{ $index }}">{{ $refrigerator->unit * $refrigerator->cost }}</span>
                                    </td>
                                    <td>
                                        <a class="btn deleteRefrigerator" data-id="{{ $refrigerator->id }}"><i class="fa fa-trash text-danger"></i></a>
                                    </td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get('refrigerator:' . $refrigerator->id, collect()) as $serial)
                                                <span class="badge bg-label-primary component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @endif

                </div>{{-- #installedComponents --}}

                <div class="row" style="margin-top:20px">
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <button type="submit" class="btn btn-primary">
                            Save changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>


    function loadCompounds(communityId, selectedCompoundId = null) {

        var compoundSelect = $('#compoundEnergySystem');

        compoundSelect.empty();

        if (!communityId) {
            compoundSelect.append(
                '<option value="" selected>No Compound</option>'
            );

            compoundSelect.selectpicker('refresh');
            updateSystemEnergyName();
            return;
        }

        $.ajax({

            url: "/compounds/by-community/" + communityId,

            type: "GET",

            success: function (response) {

                // Optional compound
                compoundSelect.append(
                    '<option value="">No Compound</option>'
                );

                $.each(response, function (key, compound) {

                    var option = $('<option>', {
                        value: compound.id,
                        text: compound.english_name
                    });

                    // Select the existing compound on edit
                    if (
                        selectedCompoundId !== null &&
                        selectedCompoundId == compound.id
                    ) {
                        option.prop('selected', true);
                    }

                    compoundSelect.append(option);
                });

                // If editing an existing system with a compound,
                // select it. Otherwise select No Compound.
                if (selectedCompoundId) {
                    compoundSelect.val(selectedCompoundId);
                } else {
                    compoundSelect.val('');
                }

                compoundSelect.selectpicker('refresh');

                updateSystemEnergyName();
            },

            error: function () {

                compoundSelect.empty();

                compoundSelect.append(
                    '<option value="" selected>No Compound</option>'
                );

                compoundSelect.selectpicker('refresh');

                updateSystemEnergyName();
            }
        });
    }

    $('#communitySelected').on('change', function () {

        var communityId = $(this).val();

        // Don't keep the old compound when changing community
        loadCompounds(communityId, null);

    });

    function updateSystemEnergyName() {

        var communityName = $('#communitySelected option:selected').text().trim();
        var compoundName = $('#compoundEnergySystem option:selected').text().trim();
        var energyType = $('#energySystemTypeSelected option:selected').text().trim();

        var parts = [];

        if (
            communityName &&
            communityName !== 'Choose one...'
        ) {
            parts.push(communityName);
        }

        // Only add compound if an actual compound was selected
        if (
            $('#compoundEnergySystem').val() &&
            compoundName !== 'No Compound'
        ) {
            parts.push(compoundName);
        }

        if (
            energyType &&
            energyType !== 'Choose one...'
        ) {
            parts.push(energyType);
        }

        $('#systemEnergyName').val(parts.join(' '));
    }


    $(document).on(
        'change',
        '#communitySelected, #compoundEnergySystem, #energySystemTypeSelected',
        function () {
            updateSystemEnergyName();
        }
    );


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Battery
    const debounceTimersBattery = {};
    $(document).on('input', '.battery-units, .battery-costs', function () {
        const indexBattery = $(this).data('battery-index'); 

        // Use correct attribute selector data-battery-index
        const unit = parseFloat($(`.battery-units[data-battery-index="${indexBattery}"]`).val()) || 0;
        const cost = parseFloat($(`.battery-costs[data-battery-index="${indexBattery}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-battery-${indexBattery}`).text(total);

        clearTimeout(debounceTimersBattery[indexBattery]);
        debounceTimersBattery[indexBattery] = setTimeout(() => {
            const row = $(this).closest('tr');
            const batteryId = row.data('battery-id');

            $.ajax({
                url: `/update-energy-battery/${batteryId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system battery
    $(document).on('click', '#batteryTable .deleteBattery', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this battery?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemBattery') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total BatteryMount
    const debounceTimersBatteryMount = {};
    $(document).on('input', '.battery-mount-units, .battery-mount-costs', function () {
        const indexBatteryMount = $(this).data('battery-mount-index'); 

        // Use correct attribute selector data-battery-index
        const unit = parseFloat($(`.battery-mount-units[data-battery-mount-index="${indexBatteryMount}"]`).val()) || 0;
        const cost = parseFloat($(`.battery-mount-costs[data-battery-mount-index="${indexBatteryMount}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-battery-mount-${indexBatteryMount}`).text(total);

        clearTimeout(debounceTimersBatteryMount[indexBatteryMount]);
        debounceTimersBatteryMount[indexBatteryMount] = setTimeout(() => {
            const row = $(this).closest('tr');
            const batteryMountId = row.data('battery-mount-id');

            $.ajax({
                url: `/update-energy-battery-mount/${batteryMountId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system battery mount
    $(document).on('click', '#batteryMountTable .deleteBatteryMount', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this battery mount?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemBatteryMount') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total PV
    const debounceTimersPv = {};
    $(document).on('input', '.pv-units, .pv-costs', function () {
        const indexPv = $(this).data('pv-index'); 

        // Use correct attribute selector data-pv-index
        const unit = parseFloat($(`.pv-units[data-pv-index="${indexPv}"]`).val()) || 0;
        const cost = parseFloat($(`.pv-costs[data-pv-index="${indexPv}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-pv-${indexPv}`).text(total);

        clearTimeout(debounceTimersPv[indexPv]);
        debounceTimersPv[indexPv] = setTimeout(() => {
            const row = $(this).closest('tr');
            const pvId = row.data('pv-id');

            $.ajax({
                url: `/update-energy-pv/${pvId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system pv
    $(document).on('click', '#pvTable .deletePv', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Solar Panel?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemPv') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    }); 


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total pv Mount
    const debounceTimersPvMount = {};
    $(document).on('input', '.pv-mount-units, .pv-mount-costs', function () {
        const indexPvMount = $(this).data('pv-mount-index'); 

        // Use correct attribute selector data-pv-index
        const unit = parseFloat($(`.pv-mount-units[data-pv-mount-index="${indexPvMount}"]`).val()) || 0;
        const cost = parseFloat($(`.pv-mount-costs[data-pv-mount-index="${indexPvMount}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-pv-mount-${indexPvMount}`).text(total);

        clearTimeout(debounceTimersPvMount[indexPvMount]);
        debounceTimersPvMount[indexPvMount] = setTimeout(() => {
            const row = $(this).closest('tr');
            const pvMountId = row.data('pv-mount-id');

            $.ajax({
                url: `/update-energy-pv-mount/${pvMountId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system pv Mount
    $(document).on('click', '#pvMountTable .deletePvMount', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Solar Panel Mount?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemPvMount') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Controller
    const debounceTimersController = {};
    $(document).on('input', '.controller-units, .controller-costs', function () {
        const indexController = $(this).data('controller-index'); 

        // Use correct attribute selector data-controller-index
        const unit = parseFloat($(`.controller-units[data-controller-index="${indexController}"]`).val()) || 0;
        const cost = parseFloat($(`.controller-costs[data-controller-index="${indexController}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-controller-${indexController}`).text(total);

        clearTimeout(debounceTimersController[indexController]);
        debounceTimersController[indexController] = setTimeout(() => {
            const row = $(this).closest('tr');
            const controllerId = row.data('controller-id');

            $.ajax({
                url: `/update-energy-controller/${controllerId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system controller
    $(document).on('click', '#controllerTable .deleteController', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this controller?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemController') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total McbPv
    const debounceTimersMcbPv = {};
    $(document).on('input', '.mcb-pv-units, .mcb-pv-costs', function () {
        const indexMcbPv = $(this).data('mcb-pv-index'); 

        // Use correct attribute selector data-mcb-pv-index
        const unit = parseFloat($(`.mcb-pv-units[data-mcb-pv-index="${indexMcbPv}"]`).val()) || 0;
        const cost = parseFloat($(`.mcb-pv-costs[data-mcb-pv-index="${indexMcbPv}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-mcb-pv-${indexMcbPv}`).text(total);

        clearTimeout(debounceTimersMcbPv[indexMcbPv]);
        debounceTimersMcbPv[indexMcbPv] = setTimeout(() => {
            const row = $(this).closest('tr');
            const mcbPvId = row.data('mcb-pv-id');

            $.ajax({
                url: `/update-energy-mcb-pv/${mcbPvId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system MCB PV
    $(document).on('click', '#mcbPvTable .deleteMcbPv', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this MCB PV?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemMcbPv') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Bsp
    const debounceTimersBsp = {};
    $(document).on('input', '.bsp-units, .bsp-costs', function () {
        const indexBsp = $(this).data('bsp-index'); 

        // Use correct attribute selector data-bsp-index
        const unit = parseFloat($(`.bsp-units[data-bsp-index="${indexBsp}"]`).val()) || 0;
        const cost = parseFloat($(`.bsp-costs[data-bsp-index="${indexBsp}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-bsp-${indexBsp}`).text(total);

        clearTimeout(debounceTimersBsp[indexBsp]);
        debounceTimersBsp[indexBsp] = setTimeout(() => {
            const row = $(this).closest('tr');
            const bspId = row.data('bsp-id');

            $.ajax({
                url: `/update-energy-bsp/${bspId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system BSP
    $(document).on('click', '#bspTable .deleteBsp', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this BSP?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemBsp') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Logger
    const debounceTimersLogger = {};
    $(document).on('input', '.logger-units, .logger-costs', function () {
        const indexLogger = $(this).data('logger-index'); 

        // Use correct attribute selector data-logger-index
        const unit = parseFloat($(`.logger-units[data-logger-index="${indexLogger}"]`).val()) || 0;
        const cost = parseFloat($(`.logger-costs[data-logger-index="${indexLogger}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-logger-${indexLogger}`).text(total);

        clearTimeout(debounceTimersLogger[indexLogger]);
        debounceTimersLogger[indexLogger] = setTimeout(() => {
            const row = $(this).closest('tr');
            const loggerId = row.data('logger-id');

            $.ajax({
                url: `/update-energy-logger/${loggerId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Logger
    $(document).on('click', '#loggerTable .deleteLogger', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Logger?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemMonitoring') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total (existing + dynamic rows)
    const debounceTimersLoadRelay = {};
    $(document).on('input', '.load-relay-units, .load-relay-costs', function () {
        const index = $(this).data('load-relay-index');

        const unit = parseFloat($(`.load-relay-units[data-load-relay-index="${index}"]`).val()) || 0;
        const cost = parseFloat($(`.load-relay-costs[data-load-relay-index="${index}"]`).val()) || 0;
        const total = (unit * cost).toFixed(2);

        $(`#total-load-relay-${index}`).text(total);

        // Only send AJAX if this row has a load-relay ID (i.e., it's from the DB)
        const row = $(this).closest('tr');
        const loadRelayId = row.data('load-relay-id');

        if (loadRelayId) {
            clearTimeout(debounceTimersLoadRelay[index]);
            debounceTimersLoadRelay[index] = setTimeout(() => {
                $.ajax({
                    url: `/update-energy-load-relay/${loadRelayId}/${unit}/${cost}`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success === 1) {
                            Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                        }
                    },
                    error: function () {
                        Swal.fire({ icon: 'error', title: 'Update failed', confirmButtonText: 'Retry' });
                    }
                });
            }, 500);
        }
    });

    // delete energy system Load Relay
    $(document).on('click', '#loadRelayTable .deleteLoadRelay', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Load Relay?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemLoadRelay') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Inverter
    const debounceTimersInverter = {};
    $(document).on('input', '.inverter-units, .inverter-costs', function () {
        const indexInverter = $(this).data('inverter-index'); 

        // Use correct attribute selector data-inverter-index
        const unit = parseFloat($(`.inverter-units[data-inverter-index="${indexInverter}"]`).val()) || 0;
        const cost = parseFloat($(`.inverter-costs[data-inverter-index="${indexInverter}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-inverter-${indexInverter}`).text(total);

        clearTimeout(debounceTimersInverter[indexInverter]);
        debounceTimersInverter[indexInverter] = setTimeout(() => {
            const row = $(this).closest('tr');
            const inverterId = row.data('inverter-id');

            $.ajax({
                url: `/update-energy-inverter/${inverterId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Inverter
    $(document).on('click', '#inverterTable .deleteInverter', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Inverter?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemInverter') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Bts
    const debounceTimersBts = {};
    $(document).on('input', '.bts-units, .bts-costs', function () {
        const indexBts = $(this).data('bts-index'); 

        // Use correct attribute selector data-bts-index
        const unit = parseFloat($(`.bts-units[data-bts-index="${indexBts}"]`).val()) || 0;
        const cost = parseFloat($(`.bts-costs[data-bts-index="${indexBts}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-bts-${indexBts}`).text(total);

        clearTimeout(debounceTimersBts[indexBts]);
        debounceTimersBts[indexBts] = setTimeout(() => {
            const row = $(this).closest('tr');
            const btsId = row.data('bts-id');

            $.ajax({
                url: `/update-energy-bts/${btsId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system BTS
    $(document).on('click', '#btsTable .deleteBts', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this bts?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemBts') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Generator
    const debounceTimersGenerator = {};
    $(document).on('input', '.generator-units, .generator-costs', function () {
        const indexGenerator = $(this).data('generator-index'); 

        // Use correct attribute selector data-generator-index
        const unit = parseFloat($(`.generator-units[data-generator-index="${indexGenerator}"]`).val()) || 0;
        const cost = parseFloat($(`.generator-costs[data-generator-index="${indexGenerator}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-generator-${indexGenerator}`).text(total);

        clearTimeout(debounceTimersGenerator[indexGenerator]);
        debounceTimersGenerator[indexGenerator] = setTimeout(() => {
            const row = $(this).closest('tr');
            const generatorId = row.data('generator-id');

            $.ajax({
                url: `/update-energy-generator/${generatorId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Generator
    $(document).on('click', '#generatorTable .deleteGenerator', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Generator?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemGenerator') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Rcc
    const debounceTimersRcc = {};
    $(document).on('input', '.rcc-units, .rcc-costs', function () {
        const indexRcc = $(this).data('rcc-index'); 

        // Use correct attribute selector data-rcc-index
        const unit = parseFloat($(`.rcc-units[data-rcc-index="${indexRcc}"]`).val()) || 0;
        const cost = parseFloat($(`.rcc-costs[data-rcc-index="${indexRcc}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-rcc-${indexRcc}`).text(total);

        clearTimeout(debounceTimersRcc[indexRcc]);
        debounceTimersRcc[indexRcc] = setTimeout(() => {
            const row = $(this).closest('tr');
            const rccId = row.data('rcc-id');

            $.ajax({
                url: `/update-energy-rcc/${rccId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system RCC
    $(document).on('click', '#rccTable .deleteRcc', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Rcc?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemRcc') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total RelayDriver
    const debounceTimersRelayDriver = {};
    $(document).on('input', '.relay-driver-units, .relay-driver-costs', function () {
        const indexRelayDriver = $(this).data('relay-driver-index'); 

        // Use correct attribute selector data-relay-driver-index
        const unit = parseFloat($(`.relay-driver-units[data-relay-driver-index="${indexRelayDriver}"]`).val()) || 0;
        const cost = parseFloat($(`.relay-driver-costs[data-relay-driver-index="${indexRelayDriver}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-relay-driver-${indexRelayDriver}`).text(total);

        clearTimeout(debounceTimersRelayDriver[indexRelayDriver]);
        debounceTimersRelayDriver[indexRelayDriver] = setTimeout(() => {
            const row = $(this).closest('tr');
            const relayDriverId = row.data('relay-driver-id');

            $.ajax({
                url: `/update-energy-relay-driver/${relayDriverId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Relay Driver
    $(document).on('click', '#relayDriverTable .deleteRelayDriver', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Relay Driver?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemRelayDriver') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Turbine
    const debounceTimersTurbine = {};
    $(document).on('input', '.turbine-units, .turbine-costs', function () {
        const indexTurbine = $(this).data('turbine-index'); 

        // Use correct attribute selector data-turbine-index
        const unit = parseFloat($(`.turbine-units[data-turbine-index="${indexTurbine}"]`).val()) || 0;
        const cost = parseFloat($(`.turbine-costs[data-turbine-index="${indexTurbine}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-turbine-${indexTurbine}`).text(total);

        clearTimeout(debounceTimersTurbine[indexTurbine]);
        debounceTimersTurbine[indexTurbine] = setTimeout(() => {
            const row = $(this).closest('tr');
            const turbineId = row.data('turbine-id');

            $.ajax({
                url: `/update-energy-turbine/${turbineId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Turbine
    $(document).on('click', '#turbineTable .deleteTurbine', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Turbine?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemTurbine') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total McbController
    const debounceTimersMcbController = {};
    $(document).on('input', '.mcb-controller-units, .mcb-controller-costs', function () {
        const indexMcbController = $(this).data('mcb-controller-index'); 

        // Use correct attribute selector data-mcb-controller-index
        const unit = parseFloat($(`.mcb-controller-units[data-mcb-controller-index="${indexMcbController}"]`).val()) || 0;
        const cost = parseFloat($(`.mcb-controller-costs[data-mcb-controller-index="${indexMcbController}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-mcb-controller-${indexMcbController}`).text(total);

        clearTimeout(debounceTimersMcbController[indexMcbController]);
        debounceTimersMcbController[indexMcbController] = setTimeout(() => {
            const row = $(this).closest('tr');
            const mcbControllerId = row.data('mcb-controller-id');

            $.ajax({
                url: `/update-energy-mcb-controller/${mcbControllerId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });
    // delete energy system Mcb Controller
    $(document).on('click', '#mcbControllerTable .deleteMcbController', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Mcb Controller?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemMcbController') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total McbInverter
    const debounceTimersMcbInverter = {};
    $(document).on('input', '.mcb-inverter-units, .mcb-inverter-costs', function () {
        const indexMcbInverter = $(this).data('mcb-inverter-index'); 

        // Use correct attribute selector data-mcb-inverter-index
        const unit = parseFloat($(`.mcb-inverter-units[data-mcb-inverter-index="${indexMcbInverter}"]`).val()) || 0;
        const cost = parseFloat($(`.mcb-inverter-costs[data-mcb-inverter-index="${indexMcbInverter}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-mcb-inverter-${indexMcbInverter}`).text(total);

        clearTimeout(debounceTimersMcbInverter[indexMcbInverter]);
        debounceTimersMcbInverter[indexMcbInverter] = setTimeout(() => {
            const row = $(this).closest('tr');
            const mcbinverterId = row.data('mcb-inverter-id');

            $.ajax({
                url: `/update-energy-mcb-inverter/${mcbinverterId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });
    // delete energy system Mcb Inverter
    $(document).on('click', '#mcbInverterTable .deleteMcbInverter', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Mcb Inverter?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemMcbInverter') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });



    // Air Conditioner 

    $(document).on('click', '.remove-input-row', function () {
        $(this).closest('tr').remove();
    });

    // Auto-calculate total Air Conditioner
    const debounceTimersAirConditioner = {};
    $(document).on('input', '.conditioner-units, .conditioner-costs', function () {
        const indexAirConditioner = $(this).data('conditioner-index'); 

        // Use correct attribute selector data-conditioner-index
        const unit = parseFloat($(`.conditioner-units[data-conditioner-index="${indexAirConditioner}"]`).val()) || 0;
        const cost = parseFloat($(`.conditioner-costs[data-conditioner-index="${indexAirConditioner}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-conditioner-${indexAirConditioner}`).text(total);

        clearTimeout(debounceTimersAirConditioner[indexAirConditioner]);
        debounceTimersAirConditioner[indexAirConditioner] = setTimeout(() => {
            const row = $(this).closest('tr');
            const conditionerId = row.data('conditioner-id');

            $.ajax({
                url: `/update-energy-conditioner/${conditionerId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Air Conditioner    
    $(document).on('click', '#airConditionerTable .deleteConditioner', function() {    
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Air Conditioner?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemAirConditioner') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // FBS Cabinet
    // Auto-calculate total Cabinet
    const debounceTimersCabinet = {};
    $(document).on('input', '.cabinet-units, .cabinet-costs', function () {
        const indexcabinet = $(this).data('cabinet-index'); 

        // Use correct attribute selector data-cabinet-index
        const unit = parseFloat($(`.cabinet-units[data-cabinet-index="${indexcabinet}"]`).val()) || 0;
        const cost = parseFloat($(`.cabinet-costs[data-cabinet-index="${indexcabinet}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-cabinet-${indexcabinet}`).text(total);

        clearTimeout(debounceTimersCabinet[indexcabinet]);
        debounceTimersCabinet[indexcabinet] = setTimeout(() => {
            const row = $(this).closest('tr');
            const cabinetId = row.data('cabinet-id');

            $.ajax({
                url: `/update-energy-cabinet/${cabinetId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system cabinet
    $(document).on('click', '#fbsCabinetTable .deleteCabinet', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Cabinet?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemCabinet') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // FBS Fan
    // Auto-calculate total Fan
    const debounceTimersFan = {};
    $(document).on('input', '.fan-units, .fan-costs', function () {
        const indexfan = $(this).data('fan-index'); 

        // Use correct attribute selector data-fan-index
        const unit = parseFloat($(`.fan-units[data-fan-index="${indexfan}"]`).val()) || 0;
        const cost = parseFloat($(`.fan-costs[data-fan-index="${indexfan}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-fan-${indexfan}`).text(total);

        clearTimeout(debounceTimersFan[indexfan]);
        debounceTimersFan[indexfan] = setTimeout(() => {
            const row = $(this).closest('tr');
            const fanId = row.data('fan-id');

            $.ajax({
                url: `/update-energy-fan/${fanId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system fan
    $(document).on('click', '#fbsFanTable .deleteFan', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Fan?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemFan') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // FBS Lock
    // Auto-calculate total Lock
    const debounceTimersLock = {};
    $(document).on('input', '.lock-units, .lock-costs', function () {
        const indexlock = $(this).data('lock-index'); 

        // Use correct attribute selector data-lock-index
        const unit = parseFloat($(`.lock-units[data-lock-index="${indexlock}"]`).val()) || 0;
        const cost = parseFloat($(`.lock-costs[data-lock-index="${indexlock}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-lock-${indexlock}`).text(total);

        clearTimeout(debounceTimersLock[indexlock]);
        debounceTimersLock[indexlock] = setTimeout(() => {
            const row = $(this).closest('tr');
            const lockId = row.data('lock-id');

            $.ajax({
                url: `/update-energy-lock/${lockId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system lock
    $(document).on('click', '#fbsLockTable .deleteLock', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Lock?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemLock') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // FBS Wiring
    // Auto-calculate total wiring
    const debounceTimersWiring = {};
    $(document).on('input', '.wiring-units, .wiring-costs', function () {
        const indexwiring = $(this).data('wiring-index'); 

        // Use correct attribute selector data-wiring-index
        const unit = parseFloat($(`.wiring-units[data-wiring-index="${indexwiring}"]`).val()) || 0;
        const cost = parseFloat($(`.wiring-costs[data-wiring-index="${indexwiring}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-wiring-${indexwiring}`).text(total);

        clearTimeout(debounceTimersWiring[indexwiring]);
        debounceTimersWiring[indexwiring] = setTimeout(() => {
            const row = $(this).closest('tr');
            const wiringId = row.data('wiring-id');

            $.ajax({
                url: `/update-energy-wiring/${wiringId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system wiring
    $(document).on('click', '#fbsWiringTable .deleteFbsWiring', function() {
        var id = $(this).data('id');
        var $ele = $(this).closest('tr'); 

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this FBS Wiring?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemWiring') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                confirmButtonText: 'Okay!'
                            }).then(() => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info');
            }
        });
    });





    // electricity room
    // Auto-calculate total ElectricityRoom
    const debounceTimersElectricityRoom = {};
    $(document).on('input', '.electricity-room-units, .electricity-room-costs', function () {
        const indexElectricityRoom = $(this).data('electricity-room-index'); 

        // Use correct attribute selector data-electricity-room-index
        const unit = parseFloat($(`.electricity-room-units[data-electricity-room-index="${indexElectricityRoom}"]`).val()) || 0;
        const cost = parseFloat($(`.electricity-room-costs[data-electricity-room-index="${indexElectricityRoom}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-electricity-room-${indexElectricityRoom}`).text(total);

        clearTimeout(debounceTimersElectricityRoom[indexElectricityRoom]);
        debounceTimersElectricityRoom[indexElectricityRoom] = setTimeout(() => {
            const row = $(this).closest('tr');
            const electricityRoomId = row.data('electricity-room-id');

            $.ajax({
                url: `/update-energy-electricity-room/${electricityRoomId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system ElectricityRoom
    $(document).on('click', '#electricityRoomTable .deleteElectricityRoom', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Electricity Room?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemElectricityRoom') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                confirmButtonText: 'Okay!'
                            }).then(() => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // electricity bos room
    // Auto-calculate total ElectricityRoom
    const debounceTimersElectricityBosRoom = {};
    $(document).on('input', '.electricity-bos-room-units, .electricity-bos-room-costs', function () {
        const indexElectricityBosRoom = $(this).data('electricity-bos-room-index'); 

        // Use correct attribute selector data-electricity-room-index
        const unit = parseFloat($(`.electricity-bos-room-units[data-electricity-bos-room-index="${indexElectricityBosRoom}"]`).val()) || 0;
        const cost = parseFloat($(`.electricity-bos-room-costs[data-electricity-bos-room-index="${indexElectricityBosRoom}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-electricity-bos-room-${indexElectricityBosRoom}`).text(total);

        clearTimeout(debounceTimersElectricityBosRoom[indexElectricityBosRoom]);
        debounceTimersElectricityBosRoom[indexElectricityBosRoom] = setTimeout(() => {
            const row = $(this).closest('tr');
            const electricityBosRoomId = row.data('electricity-bos-room-id');

            $.ajax({
                url: `/update-energy-electricity-room-bos/${electricityBosRoomId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Electricity Bos Room
    $(document).on('click', '#electricityBosRoomTable .deleteElectricityBosRoom', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Electricity Bos Room?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemElectricityBosRoom') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    // House Wiring
    // Auto-calculate total Wiring
    const debounceTimersWiringHouse = {};
    $(document).on('input', '.wiring-house-units, .wiring-house-costs', function () {
        const indexwiringHouse = $(this).data('wiring-house-index'); 

        // Use correct attribute selector data-wiring-index
        const unit = parseFloat($(`.wiring-house-units[data-wiring-house-index="${indexwiringHouse}"]`).val()) || 0;
        const cost = parseFloat($(`.wiring-house-costs[data-wiring-house-index="${indexwiringHouse}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-wiring-house-${indexwiringHouse}`).text(total);

        clearTimeout(debounceTimersWiringHouse[indexwiringHouse]);
        debounceTimersWiringHouse[indexwiringHouse] = setTimeout(() => {
            const row = $(this).closest('tr');
            const wiringHouseId = row.data('wiring-house-id');

            $.ajax({
                url: `/update-energy-wiring-house/${wiringHouseId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Wiring House
    $(document).on('click', '#wiringHouseTable .deleteWiringHouse', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this House Wiring?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemWiringHouse') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    // Cables
    // Auto-calculate Cables
    const debounceTimersCable = {};
    $(document).on('input', '.cable-units, .cable-costs', function () {
        const indexcable = $(this).data('cable-index'); 

        // Use correct attribute selector data-wiring-index
        const unit = parseFloat($(`.cable-units[data-cable-index="${indexcable}"]`).val()) || 0;
        const cost = parseFloat($(`.cable-costs[data-cable-index="${indexcable}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-cable-${indexcable}`).text(total);

        clearTimeout(debounceTimersCable[indexcable]);
        debounceTimersCable[indexcable] = setTimeout(() => {
            const row = $(this).closest('tr');
            const cableId = row.data('cable-id');

            $.ajax({
                url: `/update-energy-cable/${cableId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });


    // Grids
    // Auto-calculate total Grid
    const debounceTimersGrid = {};
    $(document).on('input', '.grid-units, .grid-costs', function () {

        const indexGrid = $(this).data('grid-index'); 

        // Use correct attribute selector data-grid-index
        const unit = parseFloat($(`.grid-units[data-grid-index="${indexGrid}"]`).val()) || 0;
        const cost = parseFloat($(`.grid-costs[data-grid-index="${indexGrid}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-grid-${indexGrid}`).text(total);

        clearTimeout(debounceTimersGrid[indexGrid]);
        debounceTimersGrid[indexGrid] = setTimeout(() => {
            const row = $(this).closest('tr');
            const gridId = row.data('grid-id');

            $.ajax({
                url: `/update-energy-grid/${gridId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system Grid
    $(document).on('click', '#gridTable .deleteGrid', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Grid?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemGrid') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // refrigerator
    // Auto-calculate total Refrigerator
    const debounceTimersRefrigerator = {};
    $(document).on('input', '.refrigerator-units, .refrigerator-costs', function () {

        const indexRefrigerator = $(this).data('refrigerator-index'); 

        // Use correct attribute selector data-refrigerator-index
        const unit = parseFloat($(`.refrigerator-units[data-refrigerator-index="${indexRefrigerator}"]`).val()) || 0;
        const cost = parseFloat($(`.refrigerator-costs[data-refrigerator-index="${indexRefrigerator}"]`).val()) || 0;
        
        const total = (unit * cost).toFixed(2);

        // Update total with correct ID selector
        $(`#total-refrigerator-${indexRefrigerator}`).text(total);

        clearTimeout(debounceTimersRefrigerator[indexRefrigerator]);
        debounceTimersRefrigerator[indexRefrigerator] = setTimeout(() => {
            const row = $(this).closest('tr');
            const refrigeratorId = row.data('refrigerator-id');

            $.ajax({
                url: `/update-energy-refrigerator/${refrigeratorId}/${unit}/${cost}`,
                method: 'GET',
                success: function (response) {
                    if (response.success === 1) {
                        Swal.fire({ icon: 'success', title: response.msg, confirmButtonText: 'Okay!' });
                    }
                }
            });
        }, 500);
    });

    // delete energy system refrigerator
    $(document).on('click', '#refrigeratorTable .deleteRefrigerator', function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this Rrefrigerator?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergySystemRefrigerator') }}",
                    type: 'post',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: id
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {
                                $ele.fadeOut(1000, function () {
                                    $ele.remove();
                                });
                            });
                        } 
                    }
                });
            } else if (result.isDenied) {
                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });


    $(document).ready(function () {

        function checkEnergySystemStatus() {

            var selectedText = $('#energySystemStatus')
                .find('option:selected')
                .text() 
                .trim();

            if (selectedText === 'Old (Retrieved) System') {

                $('#retrievedFromContainer').show();

                $('#retrievedFromEnergySystem')
                    .prop('required', true)
                    .selectpicker('refresh');

            } else {

                $('#retrievedFromContainer').hide();

                $('#retrievedFromEnergySystem')
                    .val('')
                    .prop('required', false)
                    .selectpicker('refresh');
            }
        }

        // When user changes the status
        $('#energySystemStatus').on('change', function () {
            checkEnergySystemStatus();
        });

        // IMPORTANT: run it when edit page loads
        checkEnergySystemStatus();

    });

    // One serial number field per unit: follow the units field of the same row.
    // Empty fields beyond the units are removed; filled ones stay, so nothing typed is lost
    // (the server refuses more serials than units).
    $(document).on('input', 'tr', function (e) {
        const row = $(this);
        const box = row.find('.component-serial-inputs');
        const unitsInput = row.find('input[type="number"]').first();
        if (!box.length || !unitsInput.length || e.target !== unitsInput[0]) {
            return;
        }

        const units = Math.max(0, Math.ceil(parseFloat(unitsInput.val()) || 0));
        let fields = box.find('.component-serial-input');

        for (let i = fields.length; i < units; i++) {
            $('<input>', {
                type: 'text',
                name: box.data('serial-name'),
                maxlength: 255,
                class: 'form-control form-control-sm component-serial-input',
                placeholder: 'Unit ' + (i + 1) + ' serial'
            }).insertBefore(box.find('.component-serial-empty'));
        }

        fields = box.find('.component-serial-input');
        for (let i = fields.length - 1; i >= units; i--) {
            if ($(fields[i]).val().trim() !== '') {
                break;
            }
            $(fields[i]).remove();
        }

        box.find('.component-serial-empty').toggle(box.find('.component-serial-input').length === 0);
    });
</script>

@endsection
