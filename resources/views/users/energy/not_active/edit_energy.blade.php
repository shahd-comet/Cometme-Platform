@php

    $pricingModal = true;

    $isFbs = false;

    if (isset($energyUser->energy_system_type_id) && $energyUser->energy_system_type_id == 2) {

        $isFbs = true;

    }

@endphp



@extends('layouts/layoutMaster')



@section('title', 'edit energy user')



@include('layouts.all')



<style>

    label, input {



        display: block;

    }



    label {



        margin-top: 20px;

    }



</style>



@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">

    <span class="text-muted fw-light">Edit </span> 
    @if($energyUser->Household)
    {{$energyUser->Household->english_name}}
    @else @if($energyUser->PublicStructure)
    {{$energyUser->PublicStructure->english_name}}
    @endif
    @endif

    <span class="text-muted fw-light">Information </span> 

</h4>

 

@if(session('error'))

    <div class="alert alert-danger">

        {{ session('error') }}

    </div>

@endif



<div class="card">

    <div class="card-content collapse show">

        <div class="card-body"> 

            <form method="POST" action="{{route('all-meter.update', $energyUser->id)}}"

             enctype="multipart/form-data" >

                @csrf

                @method('PATCH')

                

                <div class="row">

                    <h5>General Details</h5>

                </div>

                

                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Community</label>

                            <select id="selectedCommunityFbs" class="selectpicker form-control" name="community_id" data-live-search="true">

                                <option value="{{$energyUser->Community->id}}" selected>{{$energyUser->Community->english_name}}</option>

                                @foreach($communities as $community)

                                <option value="{{$community->id}}">

                                    {{$community->english_name}}

                                </option>

                                

                                @endforeach

                            </select>







                        </fieldset>

                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Cycle Year</label>

                            <select name="energy_system_cycle_id" data-live-search="true"

                            class="selectpicker form-control" >

                            @if($energyUser->energy_system_cycle_id)

                                <option disabled selected>

                                    {{$energyUser->EnergySystemCycle->name}}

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



                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Meter Number</label>

                            <input type="text" class="form-control" name="meter_number"

                                value="{{$energyUser->meter_number}}" id="updatedMeterNumber"

                                maxlength="11" oninput="validateMeterNumber()"> 

                                <small id="meterError" class="text-danger" style="display: none;">

                                    Meter number must be 11 digits and not already exist.

                                </small>

                        </fieldset>

                    </div> 

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Daily limit</label> 

                            <input type="text" class="form-control" name="daily_limit"

                                value="{{$energyUser->daily_limit}}"> 

                        </fieldset> 

                    </div>

                </div>



                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Installation date</label>

                            <input type="date" class="form-control" name="installation_date" 

                            value="{{$energyUser->installation_date}}"> 

                        </fieldset>

                    </div>
                    @if($household && $displacedHousehold)
    <div class="col-xl-6 col-lg-6 col-md-6">
        <fieldset class="form-group">
            <label class="col-md-12 control-label">
                Reconnection Date
            </label>

            <input type="date"
                   name="reconnection_date"
                   class="form-control"
                   value="{{ old('reconnection_date', $energyUser->reconnection_date) }}">
        </fieldset>
    </div>
@endif

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Meter Active</label> 

                            <select name='meter_active'  data-live-search="true"

                            class="selectpicker form-control">

                                <option selected disabled>

                                    {{$energyUser->meter_active}}

                                </option>

                                <option value="Yes">Yes</option>

                                <option value="No">No</option>

                            </select> 

                        </fieldset> 

                    </div>

                </div>

                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label' for="region_id">Meter Case</label>

                            <select name='meter_case_id' data-live-search="true"

                            class="selectpicker form-control">

                                <option disabled selected>

                                    {{$energyUser->MeterCase->meter_case_name_english}}

                                </option>

                                @foreach($meterCases as $meterCase)

                                    <option value="{{$meterCase->id}}">

                                        {{$meterCase->meter_case_name_english}}

                                    </option>

                                @endforeach

                            </select> 

                        </fieldset> 

                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 text-info">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Updated date (only for meter case)</label>

                            <input type="date" class="form-control text-info" name="last_update_date" 

                            > 

                        </fieldset>

                    </div> 

                </div>



                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Energy System Type</label> 

                            <select name='energy_system_type_id'  data-live-search="true"

                            class="selectpicker form-control">

                                <option selected disabled>

                                    {{$energyUser->EnergySystem->EnergySystemType->name}}

                                </option>

                                @foreach($energySystemTypes as $energySystemType)

                                    <option value="{{$energySystemType->id}}">{{$energySystemType->name}}</option>

                                @endforeach

                            </select> 

                        </fieldset> 

                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Energy System</label> 

                            <select name='energy_system_id'  data-live-search="true"

                            class="selectpicker form-control">

                                <option selected disabled>

                                    {{$energyUser->EnergySystem->name}}

                                </option>

                                @foreach($energySystems as $energySystem)

                                    <option value="{{$energySystem->id}}">{{$energySystem->name}}</option>

                                @endforeach

                            </select> 

                        </fieldset> 

                    </div>

  

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Installation Type</label>

                            <select name='installation_type_id'  data-live-search="true"

                            class="selectpicker form-control">

                                <option value="">

                                    {{$energyUser->InstallationType->type}}

                                </option>

                                @foreach($installationTypes as $installationType)

                                    <option value="{{$installationType->id}}">

                                        {{$installationType->type}}

                                    </option>

                                @endforeach

                            </select>



                            @if($isFbs)

                                <div class="row mt-2" name="sharedUsers" >

                                    <div class="col-12">

                                        <div class="card p-3 mb-3" style="background:#f8f9fa; border:1px solid #e0e0e0;">

                                            <div class="form-check mb-2">

                                                <input class="form-check-input" type="checkbox" value="1" id="isMeterSharedFbs" name="is_meter_shared" {{ old('is_meter_shared', isset($energyUser->is_meter_shared) ? $energyUser->is_meter_shared : 0) ? 'checked' : '' }}>

                                                <span class="text-muted ms-2">this meter is shared with other households</span>

                                            </div>

                                            <div class="row align-items-end shared-meter-row-fbs" style="display:none;">

                                                <div class="col-md-4 mb-2 mb-md-0">

                                                    <label class="form-label">How many shared users?</label>

                                                    <input type="number" id="sharedUsersCountFbs" min="1" class="form-control" placeholder="Enter number of shared households" >

                                                </div>

                                                <div class="col-md-8">

                                                    <label class="form-label">Shared households</label>

                                                    <div id="sharedUsersListFbs" class="mb-2">

                                                        <!-- shared users as list items -->

                                                    </div>



                                                    <label class="form-label">Add a shared household</label>

                                                    <select id="addSharedUserSelectFbs" class="selectpicker form-control" data-live-search="true">

                                                        <option value="" selected disabled>Choose household to add...</option>

                                                    </select>

                                                    <small class="form-text text-muted">Select a household from the dropdown to append it to the list.</small>

                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            @endif

                        </fieldset> 

                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                System (Old/New)
                            </label>

                            <select name="energy_system_status_id"
                                class="selectpicker form-control"
                                data-live-search="true">
                        
                            <option value="" disabled
                                {{ old('energy_system_status_id', $energyUser->energy_system_status_id) ? '' : 'selected' }}>
                                Choose one...
                            </option>
                        
                            @foreach($energyStatuses as $energyStatus)
                                <option value="{{ $energyStatus->id }}"
                                    {{ (string) old('energy_system_status_id', $energyUser->energy_system_status_id) === (string) $energyStatus->id
                                        ? 'selected'
                                        : '' }}>
                                    {{ $energyStatus->name }}
                                </option>
                            @endforeach
                        
                        </select>
                        </fieldset>
                    </div>

                </div> 

                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Ground Connected</label> 

                            <select name='ground_connected'  data-live-search="true"

                            class="selectpicker form-control">

                                <option selected disabled>

                                    {{$energyUser->ground_connected}}

                                </option>

                                <option value="Yes">Yes</option>

                                <option value="No">No</option>

                            </select> 

                        </fieldset> 

                    </div>

                </div> 

                

                <div class="row">

                    <div class="col-xl-12 col-lg-12 col-md-12">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>Notes</label> 

                            <textarea class="form-control" name="notes" style="resize: none;">

                                {{$energyUser->notes}}

                            </textarea>

                        </fieldset> 

                    </div>

                </div> 

                <hr>



                <div class="row">

                    <h5>CI & PH</h5>

                </div>



                <div class="row">

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>CI</label> 

                            <select name='electricity_collection_box_id' data-live-search="true"

                            class="selectpicker form-control">

                                @if($allEnergyMeterPhase)

                                <option selected disabled>

                                    {{$allEnergyMeterPhase->ElectricityCollectionBox->name}}

                                </option>

                                @foreach($electricityCollectionBoxes as $electricityCollectionBox)

                                    <option value="{{$electricityCollectionBox->id}}">{{$electricityCollectionBox->name}}</option>

                                @endforeach

                                @else

                                

                                <option selected disabled>Choose one...</option>

                                @foreach($electricityCollectionBoxes as $electricityCollectionBox)

                                    <option value="{{$electricityCollectionBox->id}}">{{$electricityCollectionBox->name}}</option>

                                @endforeach

                                @endif

                            </select> 

                        </fieldset> 

                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6">

                        <fieldset class="form-group">

                            <label class='col-md-12 control-label'>PH (L)</label> 

                            <select name='electricity_phase_id' data-live-search="true"

                            class="selectpicker form-control">

                                @if($allEnergyMeterPhase)

                                <option selected disabled>

                                    {{$allEnergyMeterPhase->ElectricityPhase->name}}

                                </option>

                                @foreach($electricityPhases as $electricityPhasE)

                                    <option value="{{$electricityPhasE->id}}">{{$electricityPhasE->name}}</option>

                                @endforeach

                                @else

                                

                                <option selected disabled>Choose one...</option>

                                @foreach($electricityPhases as $electricityPhasE)

                                    <option value="{{$electricityPhasE->id}}">{{$electricityPhasE->name}}</option>

                                @endforeach

                                @endif

                            </select> 

                        </fieldset> 

                    </div>

                </div> 

                

                <hr>
                <div class="row">
                    <h5>Old Donors</h5>
                </div>
                @if(count($energyDonors) > 0)

                    <table id="energyDonorsTable" class="table table-striped data-table-energy-donors my-2">
                        
                        <tbody>
                            @foreach($energyDonors as $energyDonor)
                            <tr id="energyDonorRow">
                                <td class="text-center">
                                    {{$energyDonor->Donor->donor_name}}
                                </td>
                                <td class="text-center">
                                    <a class="btn deleteEnergyDonor" id="deleteEnergyDonor" data-id="{{$energyDonor->id}}">
                                        <i class="fa fa-trash text-danger"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="row">
                        <div class="col-xl-4 col-lg-4 col-md-4">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Add more donors</label>
                                <select class="selectpicker form-control" 
                                    multiple data-live-search="true" name="donors[]">
                                    <option selected disabled>Choose one...</option>
                                    @foreach($moreDonors as $moreDonor)
                                        <option value="{{$moreDonor->id}}">
                                            {{$moreDonor->donor_name}}
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>
                        </div>
                    </div>
                @else 
                    <div class="row">
                        <div class="col-xl-4 col-lg-4 col-md-4">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Add Donors</label>
                                <select class="selectpicker form-control" 
                                    multiple data-live-search="true" name="new_donors[]">
                                    <option selected disabled>Choose one...</option>
                                    @foreach($donors as $donor)
                                        <option value="{{$donor->id}}">{{$donor->donor_name}}</option>
                                    @endforeach
                                </select>
                            </fieldset>
                        </div>
                    </div>
                @endif


                <hr>
                <div class="row">
                    <h5>New Donors</h5>
                </div>
                @if(count($energyNewDonors) > 0)

                    <table id="energyNewDonorsTable" class="table table-striped data-table-energy-donors my-2">
                        
                        <tbody>
                            @foreach($energyNewDonors as $energyNewDonor)
                            <tr id="energyDonorRow">
                                <td class="text-center">
                                    {{$energyNewDonor->Donor->donor_name}}
                                </td>
                                <td class="text-center">
                                    <a class="btn deleteEnergyNewDonor" id="deleteEnergyNewDonor" data-id="{{$energyNewDonor->id}}">
                                        <i class="fa fa-trash text-danger"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="row">
                        <div class="col-xl-4 col-lg-4 col-md-4">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Add more donors</label>
                                <select class="selectpicker form-control" 
                                    multiple data-live-search="true" name="ndonors[]">
                                    <option selected disabled>Choose one...</option>
                                    @foreach($moreNewDonors as $moreNewDonor)
                                        <option value="{{$moreNewDonor->id}}">
                                            {{$moreNewDonor->donor_name}}
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>
                        </div>
                    </div>
                @else 
                    <div class="row">
                        <div class="col-xl-4 col-lg-4 col-md-4">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Add Donors</label>
                                <select class="selectpicker form-control" 
                                    multiple data-live-search="true" name="new_ndonors[]">
                                    <option selected disabled>Choose one...</option>
                                    @foreach($donors as $donor)
                                        <option value="{{$donor->id}}">{{$donor->donor_name}}</option>
                                    @endforeach
                                </select>
                            </fieldset>
                        </div>
                    </div>
                @endif



                <div class="row" style="margin-top:20px">

                    <div class="col-xl-4 col-lg-4 col-md-4">

                        <button type="submit" class="btn btn-primary">

                            Save changes

                        </button>

                    </div>

                    <div  class="col-xl-4 col-lg-4 col-md-4">
                           @if($energyUser->Household)
                                <button type="button" class="btn btn-info" id="editHousehold"
                                data-id="{{$energyUser->Household->id}}">
                            Go to Edit Household Details!
                            @else @if($energyUser->PublicStructure)
                                <button type="button" class="btn btn-info" id="editPublic"
                                data-id="{{$energyUser->PublicStructure->id}}">
                            Go to Edit Public Details!
                            @endif
                            @endif
                            
                        </button>
                    </div>

                </div>
 
            </form>

        </div>

    </div>

</div>



<script type="text/javascript">


    // View record edit
    $('#editHousehold, #editPublic').on('click', function () {

        var id = $(this).data('id');

        var url;

        if ($(this).attr('id') === 'editHousehold') {

            url = '/household/' + id + '/edit';

        } else if ($(this).attr('id') === 'editPublic') {

            url = '/public-structure/' + id + '/edit';
        }

        window.open(url, "_blank");
    }); 


    // check the critera for the meter number

    function validateMeterNumber() {



        var meterNumber = document.getElementById("updatedMeterNumber").value;

        var errorElement = document.getElementById("meterError");



        // Check if the meter number has exactly 11 digits

        if (meterNumber.length > 11) {



            errorElement.style.display = 'block';

            errorElement.innerText = 'Meter number cannot exceed 11 digits.';

        } else if (meterNumber.length < 11) {



            errorElement.style.display = 'block';

            errorElement.innerText = 'Meter number cannot be less than 11 digits.';

        } else {



            errorElement.style.display = 'none';

        }

    }



    $(function () {

        // delete energy donor

        $('#energyDonorsTable').on('click', '.deleteEnergyDonor',function() {

            var id = $(this).data('id');

            var $ele = $(this).parent().parent();



            Swal.fire({

                icon: 'warning',

                title: 'Are you sure you want to delete this donor?',

                showDenyButton: true,

                confirmButtonText: 'Confirm'

            }).then((result) => {

                if(result.isConfirmed) {

                    $.ajax({

                        url: "{{ route('deleteEnergyDonor') }}",

                        type: 'get',

                        data: {id: id},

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

    });


    // delete energy donor
    $('#energyNewDonorsTable').on('click', '.deleteEnergyNewDonor',function() {
        var id = $(this).data('id');
        var $ele = $(this).parent().parent();

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this donor?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteEnergyNewDonor') }}",
                    type: 'get',
                    data: {id: id},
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
    
</script>



<script src="/js/energy-request.js"></script>



<script>

    // Shared-users list UI for FBS

    (function(){

        var initialShared = @json($sharedHouseholdIds ?? []);

        var initialSharedMap = @json($sharedHouseholdMap ?? []);



        function updateSharedCount() {

            var cnt = $('#sharedUsersListFbs').find('.shared-user-item').length;

            $('#sharedUsersCountFbs').val(cnt);

        }



        function addSharedListItem(id, name, original) {

            if (!id) return;

            if ($('#sharedUsersListFbs').find('.shared-user-item[data-id="' + id + '"]').length) return;

            var $item = $('<div class="shared-user-item d-flex align-items-start mb-2" data-id="'+id+'"></div>');

            var $left = $('<div class="flex-grow-1"></div>');

            var $name = $('<div class="fw-semibold">' + (name || id) + '</div>');

            // info area to display meter/request/main-holder text

            var $info = $('<div class="shared-user-info small text-muted mt-1"></div>');

            $left.append($name).append($info);



            var $controls = $('<div class="ms-2 text-nowrap"></div>');

            var $remove = $('<button type="button" class="btn btn-sm btn-outline-danger remove-shared-item" title="Remove"><i class="fa fa-times"></i></button>');

            $controls.append($remove);



            // mark original ones so removals create remove_shared_fbs[] on submit

            if (original) $item.attr('data-original', '1');



            // hidden input to submit current shared list

            var $hidden = $('<input type="hidden" name="shared_users_fbs[]" value="'+id+'">');

            $item.append($left).append($controls).append($hidden);



            $('#sharedUsersListFbs').append($item);

            if (typeof $('.selectpicker').selectpicker === 'function') $('.selectpicker').selectpicker('refresh');

            updateSharedCount();



            // fetch and render household info only for newly added items (not originals)

            if (!original) {

                $.ajax({

                    url: '/energy_user/get_by_household/' + id,

                    method: 'GET',

                    success: function(data) {

                        var text = '';

                        if (!data) {

                            text = 'No details available';

                        } else if (data.meter_number && data.meter_number !== '' && data.meter_number !== 'No') {

                            text = '<span class="text-danger">Household has a meter: <strong>' + data.meter_number + '</strong></span>';

                        } else if (data.main_holder) {

                            text = '<span class="text-warning">Previously shared with <strong>' + data.main_holder + '</strong></span>';

                        } else if (data.is_requested) {

                            var referredBy = data.referred_by ? data.referred_by : 'Unknown';

                            text = '<span class="text-info">Requested (referred by <strong>' + referredBy + '</strong>)</span>';

                        } else {

                            var display = (data.meter_number && data.meter_number !== '') ? data.meter_number : 'None';

                            text = '<span class="text-primary">Shared household meter: <strong>' + display + '</strong></span>';

                        }

                        $info.html(text);

                    },

                    error: function() {

                        $info.html('<span class="text-danger">Could not fetch household info.</span>');

                    }

                });

            }

        }



        function removeSharedListItem(id, $element) {

            if ($element && $element.length) {

                var wasOriginal = $element.attr('data-original') === '1';

                if (wasOriginal) {

                    // create an input to tell server to remove this household link

                    var $rm = $('<input type="hidden" name="remove_shared_fbs[]" value="'+id+'">');

                    $('#sharedUsersListFbs').append($rm);

                }

                $element.remove();

                updateSharedCount();

            }

        }



        // initialize existing shared items

        if (initialShared && initialShared.length > 0) {

            $('#isMeterSharedFbs').prop('checked', true);

            $('.shared-meter-row-fbs').show();

            for (var i=0;i<initialShared.length;i++) {

                var hid = initialShared[i];

                var label = initialSharedMap[hid] || hid;

                addSharedListItem(hid, label, true);

            }

        }



        // wire remove handler

        $(document).on('click', '.remove-shared-item', function(e){

            var $parent = $(this).closest('.shared-user-item');

            var id = $parent.data('id');

            removeSharedListItem(id, $parent);

        });



        // populate add-select when community changes or on load

        function refreshAddSelect() {

            var communityId = $('#selectedCommunityFbs').val();

            var mainId = $('#selectedEnergyUserFbs').val();

            fetchHouseholdsIfNeededFbs(communityId, function(optionsHtml){

                if (!optionsHtml) return;

                var $tmp = $('<select></select>').html(optionsHtml);

                var $add = $('#addSharedUserSelectFbs');

                $add.empty();

                $add.append('<option value="" selected disabled>Choose household to add...</option>');

                $tmp.find('option').each(function(){

                    var v = $(this).attr('value');

                    var t = $(this).text();

                    if (!v) return;

                    if (String(v) === String(mainId)) return;

                    // skip already in list

                    if ($('#sharedUsersListFbs').find('.shared-user-item[data-id="'+v+'"]').length) return;

                    $add.append('<option value="'+v+'">'+t+'</option>');

                });

                if (typeof $add.selectpicker === 'function') $add.selectpicker('refresh');

            });

        }



        $('#selectedCommunityFbs').on('change', function(){

            refreshAddSelect();

        });



        // when an item is chosen from add-select, append to list

        $(document).on('change', '#addSharedUserSelectFbs', function(){

            var v = $(this).val();

            var txt = $('#addSharedUserSelectFbs option:selected').text();

            if (!v) return;

            addSharedListItem(v, txt, false);

            // remove option from add-select

            $(this).find('option[value="'+v+'"]').remove();

            if (typeof $(this).selectpicker === 'function') $(this).selectpicker('refresh');

        });



        // if decreased, remove extras from end; if increased, just update value 

        $(document).on('input', '#sharedUsersCountFbs', function(){

            var desired = parseInt($(this).val() || 0);

            if (!desired || desired < 0) return;

            var current = $('#sharedUsersListFbs').find('.shared-user-item').length;

            if (desired < current) {

                var toRemove = current - desired;

                var $items = $('#sharedUsersListFbs').find('.shared-user-item');

                for (var i=0;i<toRemove;i++) {

                    var $el = $($items[$items.length - 1 - i]);

                    var id = $el.data('id');

                    removeSharedListItem(id, $el);

                }

            }

            updateSharedCount();

        });



        $(function(){

            refreshAddSelect();

            $('#isMeterSharedFbs').on('change', function(){

                if ($(this).is(':checked')) {

                    $('.shared-meter-row-fbs').show();

                } else {

                    $('.shared-meter-row-fbs').hide();

                }

            });

        });

    })();

</script>



@endsection