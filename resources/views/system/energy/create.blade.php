@extends('layouts/layoutMaster')



@section('title', 'create energy system')



@include('layouts.all')



<style>

    label, input {

        display: block;

    }



    label, table {

        margin-top: 20px;

    } 

</style>



@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">

  <span class="text-muted fw-light">Add </span> New Energy System

</h4>



<div class="card">

    <div class="card-content collapse show">

        <div class="card-body">

            <form method="POST" action="{{url('energy-system')}}" id="energySystemForm"

                enctype="multipart/form-data" >

                @csrf

                <div class="row">

                    <h6>General Details</h6> 

                </div>

                <div class="row">

                    <div class="col-xl-4 col-lg-4 col-md-4">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Community</label>

                            <select class="selectpicker form-control" name="community_id" 

                                data-live-search="true" id="communitySelected"

                                >

                                <option disabled selected>Choose one...</option>

                                @foreach($communities as $community)

                                <option value="{{$community->id}}">{{$community->english_name}}</option>

                                @endforeach

                            </select>

                        </fieldset>

                        <div id="community_id_error" style="color: red;"></div>

                    </div>
                    
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Compound
                            </label>
                            <select
                                name="compound_id"
                                class="selectpicker form-control"
                                data-live-search="true"
                                id="compoundEnergySystem"
                                disabled>
                                <option disabled selected>
                                    Choose Compound...
                                </option>
                            </select>
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Energy System Type</label>

                            <select name="energy_system_type_id" class="selectpicker form-control"

                                data-live-search="true" id="energySystemTypeSelected">

                                <option disabled selected>Choose one...</option>

                                @foreach($energyTypes as $energyType)

                                    <option value="{{$energyType->id}}">

                                        {{$energyType->name}}

                                    </option>

                                @endforeach

                            </select>

                        </fieldset>

                        <div id="energy_system_type_id_error" style="color: red;"></div>

                    </div>

                </div>

                <div class="row">

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Name</label>

                            <input type="text" name="name" id="systemEnergyName"

                            class="form-control">

                        </fieldset>

                    </div> 

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Installation Year</label>

                            <input type="number" name="installation_year" required

                            class="form-control">

                        </fieldset> 

                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Cycle Year</label>

                            <select name="energy_system_cycle_id" class="selectpicker form-control"

                                data-live-search="true" id="cycleYearValue">

                                <option disabled selected>Choose one...</option>

                                @foreach($energyCycles as $energyCycle)

                                    <option value="{{$energyCycle->id}}">

                                        {{$energyCycle->name}}

                                    </option>

                                @endforeach

                            </select>

                        </fieldset>

                        <div id="energy_system_cycle_id_error" style="color: red;"></div>

                    </div>

                </div>
                <div class="row">
    <!--<div class="col-xl-4 col-lg-4 col-md-4 mb-1">-->
    <!--    <fieldset class="form-group">-->
    <!--        <label for="serialNumber" class="col-md-12 control-label">-->
    <!--            Serial Number-->
    <!--        </label>-->

    <!--        <input type="text"-->
    <!--               name="serial_number"-->
    <!--               id="serialNumber"-->
    <!--               class="form-control @error('serial_number') is-invalid @enderror"-->
    <!--               value="{{ old('serial_number') }}"-->
    <!--               maxlength="255"-->
    <!--               placeholder="Enter system serial number">-->

    <!--        @error('serial_number')-->
    <!--            <span class="invalid-feedback">{{ $message }}</span>-->
    <!--        @enderror-->
    <!--    </fieldset>-->
    <!--</div>-->
</div>
                <div class="row">
    {{-- Earth Resistance --}}
    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
        <fieldset class="form-group">
            <label class="col-md-12 control-label">
                Earth Resistance (Ω)
            </label>

            <input type="number"
                   name="earth_resistance"
                   class="form-control @error('earth_resistance') is-invalid @enderror"
                   value="{{ old('earth_resistance') }}"
                   step="0.01"
                   min="0"
                   placeholder="Enter earth resistance">

            @error('earth_resistance')
                <span class="invalid-feedback">
                    {{ $message }}
                </span>
            @enderror
        </fieldset>
    </div>

    {{-- RCD Test Result --}}
    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
        <fieldset class="form-group">
            <label class="col-md-12 control-label">
                RCD Test Result
            </label>

            <select name="earth_leakage_breaker_test"
                    id="earthLeakageBreakerTest"
                    class="form-control @error('earth_leakage_breaker_test') is-invalid @enderror">

                <option value="">Choose one...</option>

                <option value="passed"
                    {{ old('earth_leakage_breaker_test') === 'passed' ? 'selected' : '' }}>
                    Passed
                </option>

                <option value="failed"
                    {{ old('earth_leakage_breaker_test') === 'failed' ? 'selected' : '' }}>
                    Failed
                </option>
            </select>

            @error('earth_leakage_breaker_test')
                <span class="invalid-feedback">
                    {{ $message }}
                </span>
            @enderror
        </fieldset>
    </div>

    {{-- Leakage Value --}}
    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
        <fieldset class="form-group">
            <label class="col-md-12 control-label">
                RCD Trip Current (mA)
            </label>

            <input type="number"
                   name="earth_leakage_trip_value"
                   id="earthLeakageTripValue"
                   class="form-control @error('earth_leakage_trip_value') is-invalid @enderror"
                   value="{{ old('earth_leakage_trip_value') }}"
                   step="0.01"
                   min="0"
                   placeholder="Enter leakage value">

            @error('earth_leakage_trip_value')
                <span class="invalid-feedback">
                    {{ $message }}
                </span>
            @enderror
        </fieldset>
    </div>
</div>
<div class="row">
    {{-- PSC --}}
    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
        <fieldset class="form-group">
            <label class="col-md-12 control-label">
                PSC – Prospective Short-Circuit Current
            </label>

            <div class="input-group">
                <input type="number"
                       name="psc_value"
                       step="0.001"
                       min="0"
                       class="form-control @error('psc_value') is-invalid @enderror"
                       value="{{ old('psc_value') }}"
                       placeholder="Enter PSC value">

                <select name="psc_unit"
                        class="form-control @error('psc_unit') is-invalid @enderror">
                    <option value="">Unit</option>

                    <option value="A"
                        {{ old('psc_unit') === 'A' ? 'selected' : '' }}>
                        A
                    </option>

                    <option value="kA"
                        {{ old('psc_unit') === 'kA' ? 'selected' : '' }}>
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

    {{-- PFC --}}
    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
        <fieldset class="form-group">
            <label class="col-md-12 control-label">
                PFC – Prospective Fault Current
            </label>

            <div class="input-group">
                <input type="number"
                       name="pfc_value"
                       step="0.001"
                       min="0"
                       class="form-control @error('pfc_value') is-invalid @enderror"
                       value="{{ old('pfc_value') }}"
                       placeholder="Enter PFC value">

                <select name="pfc_unit"
                        class="form-control @error('pfc_unit') is-invalid @enderror">
                    <option value="">Unit</option>

                    <option value="A"
                        {{ old('pfc_unit') === 'A' ? 'selected' : '' }}>
                        A
                    </option>

                    <option value="kA"
                        {{ old('pfc_unit') === 'kA' ? 'selected' : '' }}>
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
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>System (Old/New)</label>
                            <select name="energy_system_status_id" class="selectpicker form-control"
                                data-live-search="true" id="energySystemStatus">
                                <option disabled selected>Choose one...</option>
                                @foreach($energyStatuses as $energyStatus)
                                    <option value="{{$energyStatus->id}}">
                                        {{$energyStatus->name}}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>

                        <div id="energy_system_status_id_error" style="color: red;"></div>
                    </div>
                    {{-- Old System: choose which system was retrieved from --}}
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

                                <option value="" disabled selected>
                                    Choose system...
                                </option>

                                @foreach($energySystems as $energySystem)
                                    <option value="{{ $energySystem->id }}">
                                        {{ $energySystem->name }}
                                    </option>
                                @endforeach

                            </select>
                        </fieldset>
                    </div>
                </div>


                <div class="row">

                    <div class="col-xl-12 col-lg-12 col-md-12 mb-1">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Notes</label>

                            <textarea name="notes" class="form-control" 

                                style="resize:none" cols="20" rows="2">

                            </textarea>

                        </fieldset>

                    </div>

                </div>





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

    $('#communitySelected').on('change', function () {

        var communityId = $(this).val();
        var compoundSelect = $('#compoundEnergySystem');

        compoundSelect.empty();

        compoundSelect.append(
            '<option disabled selected>Choose Compound...</option>'
        );

        compoundSelect.prop('disabled', true);
        compoundSelect.selectpicker('refresh');

        if (!communityId) {
            return;
        }

        $.ajax({
            url: "/compounds/by-community/" + communityId,
            type: "GET",
            success: function (response) {
                compoundSelect.empty();
                compoundSelect.append(
                    '<option disabled selected>Choose Compound...</option>'
                );
                if (response.length > 0) {

                    $.each(response, function (key, compound) {

                        compoundSelect.append(
                            $('<option>', {
                                value: compound.id,
                                text: compound.english_name
                            })
                        );

                    });

                    compoundSelect.prop('disabled', false);

                } else {

                    compoundSelect.append(
                        '<option disabled>No compounds found</option>'
                    );

                }

                compoundSelect.selectpicker('refresh');

                // Clear the name until a compound is selected
                $('#systemEnergyName').val('');

            },

            error: function () {

                compoundSelect.empty();

                compoundSelect.append(
                    '<option disabled selected>Error loading compounds</option>'
                );

                compoundSelect.selectpicker('refresh');

                $('#systemEnergyName').val('');
            }
        });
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

        if (
            compoundName &&
            compoundName !== 'Choose Compound...'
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
        updateSystemEnergyName
    );

    $(document).ready(function() {

        $('#energySystemForm').on('submit', function (event) {

            var energyTypeValue = $('#energySystemTypeSelected').val();
            var communityValue = $('#communitySelected').val();
            var cycleYearValues = $('#cycleYearValue').val();
            var systemStatusValues = $('#energySystemStatus').val();

            if (communityValue == null) {

                $('#community_id_error').html('Please select a community!'); 

                return false;
            } else  if (communityValue != null) {

                $('#community_id_error').empty();
            }

            if (energyTypeValue == null) {

                $('#energy_system_type_id_error').html('Please select a type!'); 
                return false;
            } else  if (energyTypeValue != null) {

                $('#energy_system_type_id_error').empty();
            }

            if (cycleYearValues == null) {

                $('#energy_system_cycle_id_error').html('Please select a cycle year!'); 
                return false;
            } else  if (cycleYearValues != null) {

                $('#energy_system_cycle_id_error').empty();
            }

            if (systemStatusValues == null) {

                $('#energy_system_status_id_error').html('Please select a system status!'); 
                return false;
            } else  if (systemStatusValues != null) {

                $('#energy_system_status_id_error').empty();
            }

            $(this).addClass('was-validated');  
            $('#community_id_error').empty();
            $('#energy_system_type_id_error').empty();
            $('#energy_system_cycle_id_error').empty();
            $('#energy_system_status_id_error').empty();
            this.submit();
        });
    });

    $('#energySystemStatus').on('change', function () {

        var selectedText = $(this).find('option:selected').text().trim();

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
    });

</script>

@endsection



