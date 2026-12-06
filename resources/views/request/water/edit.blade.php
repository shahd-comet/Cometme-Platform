@extends('layouts/layoutMaster')

@section('title', 'edit water request')

@include('layouts.all')

<style>
    label,
    input {
        display: block;
    }

    label {
        margin-top: 20px;
    }
</style>

@section('content')
@php
    $holder = $waterRequestSystem->household_id
        ? $waterRequestSystem->Household
        : $waterRequestSystem->PublicStructure;

    $requestStatusId = old(
        'water_request_status_id',
        $waterRequestSystem->water_request_status_id
    );

    $systemTypeId = old(
        'water_system_type_id',
        $waterRequestSystem->water_system_type_id
    );

    $gridTypeId = old(
        'grid_integration_type_id',
        $waterRequestSystem->grid_integration_type_id
    );

    $systemStatusId = old(
        'water_system_status_id',
        $waterRequestSystem->water_system_status_id
    );

    $cycleId = old(
        'water_system_cycle_id',
        $waterRequestSystem->water_system_cycle_id
    );

    $holderStatusId = old(
        'water_holder_status_id',
        $holder?->water_holder_status_id
    );
@endphp

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Edit </span>
    {{ $holder?->english_name }} -
    <span class="text-muted fw-light">Information </span>
</h4>

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form
                method="POST"
                action="{{ route('water-request.update', $waterRequestSystem->id) }}"
                enctype="multipart/form-data"
            >
                @csrf
                @method('PATCH')

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Community
                            </label>

                            <select
                                class="selectpicker form-control"
                                data-live-search="true"
                                id="selectedWaterRequestCommunity"
                                name="community_id"
                                disabled
                            >
                                <option selected>
                                    {{ $waterRequestSystem->Community?->english_name ?? 'Select one...' }}
                                </option>
                            </select>
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Household
                            </label>

                            <select
                                name="household_id"
                                class="selectpicker form-control"
                                id="selectedWaterRequestHousehold"
                                data-live-search="true"
                                disabled
                            >
                                <option selected>
                                    {{ $holder?->english_name ?? 'Select one...' }}
                                </option>
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Status of request
                            </label>

                            <select
                                name="water_request_status_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                                id="actionSystemSelect"
                            >
                                <option value="" disabled @selected(!$requestStatusId)>
                                    Select one...
                                </option>

                                @foreach($requestStatuses as $requestStatus)
                                    <option
                                        value="{{ $requestStatus->id }}"
                                        @selected($requestStatusId == $requestStatus->id)
                                    >
                                        {{ $requestStatus->name }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Request Date
                            </label>

                            <input
                                type="date"
                                name="date"
                                value="{{ old('date', $waterRequestSystem->date) }}"
                                class="form-control"
                                required
                            >
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Recommended Water System Type
                            </label>

                            <select
                                name="water_system_type_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                            >
                                <option value="" disabled @selected(!$systemTypeId)>
                                    Select one...
                                </option>

                                @foreach($waterSystemTypes as $waterSystemType)
                                    <option
                                        value="{{ $waterSystemType->id }}"
                                        @selected($systemTypeId == $waterSystemType->id)
                                    >
                                        {{ $waterSystemType->type }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Grid Integration Type
                            </label>

                            <select
                                name="grid_integration_type_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                            >
                                <option value="" disabled @selected(!$gridTypeId)>
                                    Select one...
                                </option>

                                @foreach($gridTypes as $gridType)
                                    <option
                                        value="{{ $gridType->id }}"
                                        @selected($gridTypeId == $gridType->id)
                                    >
                                        {{ $gridType->name }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                New or Replacement
                            </label>

                            <select
                                name="water_system_status_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                            >
                                <option value="" disabled @selected(!$systemStatusId)>
                                    Select one...
                                </option>

                                @foreach($waterSystemStatuses as $waterSystemStatus)
                                    <option
                                        value="{{ $waterSystemStatus->id }}"
                                        @selected($systemStatusId == $waterSystemStatus->id)
                                    >
                                        {{ $waterSystemStatus->status }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Cycle Year
                            </label>

                            <select
                                name="water_system_cycle_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                            >
                                <option value="" disabled @selected(!$cycleId)>
                                    Select one...
                                </option>

                                @foreach($waterCycleYears as $waterCycleYear)
                                    <option
                                        value="{{ $waterCycleYear->id }}"
                                        @selected($cycleId == $waterCycleYear->id)
                                    >
                                        {{ $waterCycleYear->name }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Holder status
                            </label>

                            <select
                                name="water_holder_status_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                            >
                                <option value="" disabled @selected(!$holderStatusId)>
                                    Select one...
                                </option>

                                @foreach($waterHolderStatues as $waterHolderStatus)
                                    <option
                                        value="{{ $waterHolderStatus->id }}"
                                        @selected($holderStatusId == $waterHolderStatus->id)
                                    >
                                        {{ $waterHolderStatus->status }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Referred by
                            </label>

                            <textarea
                                name="referred_by"
                                class="form-control"
                                style="resize:none"
                                cols="20"
                                rows="3"
                            >{{ old('referred_by', $waterRequestSystem->referred_by) }}</textarea>
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Notes
                            </label>

                            <textarea
                                name="notes"
                                class="form-control"
                                style="resize:none"
                                cols="20"
                                rows="3"
                            >{{ old('notes', $waterRequestSystem->notes) }}</textarea>
                        </fieldset>
                    </div>
                </div>

                <div class="row" style="margin-top:20px">
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <button type="submit" class="btn btn-primary">
                            Save changes
                        </button>
                        <a href="{{ url('all-water') }}" class="btn btn-outline-secondary ms-2">
                            Back
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection