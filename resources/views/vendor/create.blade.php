@extends('layouts/layoutMaster')

@section('title', 'Create Vendor')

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

  <span class="text-muted fw-light">Add </span> New Vending Point

</h4> 

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" enctype='multipart/form-data' id="vendingPointForm"
                action="{{url('vending-point')}}">
                @csrf
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>English Name</label>
                            <input type="text" name="english_name" 
                            class="form-control" required>
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Arabic Name</label>
                            <input type="text" name="arabic_name" 
                            class="form-control" required>
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Phone Number</label>
                            <input type="number" name="phone_number" class="form-control" required>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Additional Phone Number</label>
                            <input type="number" name="additional_phone_number" class="form-control">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Community/Town</label>
                            <select name="community_town" id="communityTownPlace" 
                                class="selectpicker form-control" required>
                                <option disabled selected>Choose one...</option>
                                <option value="community">Community</option> 
                                <option value="town">Town</option>
                            </select>
                        </fieldset>
                        <div id="community_town_error" style="color: red;"></div>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Vending Point Place</label>
                            <select name="community_town_id" id="communityTownVendingPoint" 
                                class="selectpicker form-control" 
                                data-live-search="true">
                            </select>
                        </fieldset>
                        <div id="community_town_id_error" style="color: red;"></div>
                    </div>
                </div>


                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Region</label>
                            <select name="vendor_region_id" id="vendorRegion" 
                                class="selectpicker form-control" 
                                data-live-search="true">
                                <option disabled selected>Choose one...</option>
                                @foreach($vendorRegions as $vendorRegion)
                                <option value="{{$vendorRegion->id}}">{{$vendorRegion->english_name}}</option>
                                @endforeach
                            </select>
                        </fieldset>
                        <div id="vendor_region_id_error" style="color: red;"></div>
                    </div>
                </div>

                <hr>
                <label class="text-info" style="margin-bottom:15px">Vendor UserNames & Served Communities</label>

                @foreach($services as $service)
                <div class="col-md-12 mb-4">
                    <div class="card h-100 shadow-sm"> 
                        <div class="card-body">
                            <!-- Checkbox + Add Button -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="form-check">
                                    <input class="form-check-input service-checkbox" type="checkbox" 
                                        id="serviceCheck{{ $service->id }}" name="service_type_id[]"
                                        data-service-id="{{ $service->id }}"  value="{{ $service->id }}">
                                    <label class="form-check-label mb-0" for="serviceCheck{{ $service->id }}">
                                        Activate Vendor UserName for:
                                        <span class="text-info">{{ $service->service_name }}</span>
                                    </label>
                                </div>
                                <button type="button" disabled
                                        class="btn btn-sm btn-success add-vendor-btn"
                                        data-service-id="{{ $service->id }}">
                                    Add a new username
                                </button>
                            </div>

                            <!-- Row for Username + Served Communities -->
                            <div class="row g-2">
                                <!-- Vendor Username -->
                                <div class="col-md-4">
                                    <label class="form-label mb-1">Vendor UserName</label>
                                    <select name="vendor_user_name_id[{{ $service->id }}][]" 
                                            class="vendingPointUsername selectpicker form-control" 
                                            data-live-search="true" 
                                            id="vendingPointUsername{{ $service->id }}" 
                                            title="Select vendor usernames" 
                                            disabled>
                                        @foreach($vendorUsers as $vendorUser)
                                            <option value="{{ $vendorUser->id }}">
                                                {{ $vendorUser->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="vendor-username-error" style="color: red;"></div>
                                </div>

                                <!-- Served Communities -->
                                <div class="col-md-4">
                                    <label class="form-label mb-1">Served Communities</label>
                                    <select name="served_communities[{{ $service->id }}][]" 
                                            class="selectpicker form-control" 
                                            data-live-search="true" 
                                            multiple 
                                            disabled>
                                        @foreach($communities as $community)
                                            <option value="{{ $community->id }}">
                                                {{ $community->english_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="served-communities-error" style="color: red;"></div>
                                </div>

                                <!-- Served towns -->
                                <div class="col-md-4">
                                    <label class="form-label mb-1">Served Towns</label>
                                    <select name="served_towns[{{ $service->id }}][]" 
                                            class="selectpicker form-control" 
                                            data-live-search="true" 
                                            multiple 
                                            disabled>
                                        @foreach($towns as $town)
                                            <option value="{{ $town->id }}">
                                                {{ $town->english_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="served-towns-error" style="color: red;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach

                <div class="row">
                    <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Notes</label>
                            <textarea name="notes" class="form-control" 
                                style="resize:none" cols="20" rows="3"></textarea>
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


@include('vendor.create-vendor-username')

<script>

    $(document).on('change', '#communityTownPlace', function () {

        communityTown = $('#communityTownPlace').val();
        $.ajax({
            url: "/vendor/community_town/" + communityTown,
            method: 'GET',
            success: function(data) {

                var select = $('#communityTownVendingPoint');
                select.prop('disabled', false); 
                select.html(data.html);
                select.selectpicker('refresh');
            }
        });
    });

    // Enable/disable select based on checkbox
    $(document).on('change', '.service-checkbox', function() {

        const serviceId = $(this).data('service-id');
        const usernameSelect = $('#vendingPointUsername' + serviceId);
        const communitiesSelect = $('select[name="served_communities[' + serviceId + '][]"]');
        const townsSelect = $('select[name="served_towns[' + serviceId + '][]"]');
        const addBtn = $('.add-vendor-btn[data-service-id="' + serviceId + '"]');

        if ($(this).is(':checked')) {

            usernameSelect.prop('disabled', false);
            communitiesSelect.prop('disabled', false);
            townsSelect.prop('disabled', false);
            addBtn.prop('disabled', false);
        } else {

            usernameSelect.prop('disabled', true).val(null).selectpicker('refresh');
            communitiesSelect.prop('disabled', true).val(null).selectpicker('refresh');
            townsSelect.prop('disabled', true).val(null).selectpicker('refresh');
            addBtn.prop('disabled', true);
            $(this).closest('.card-body').find('.vendor-username-error').text('');
            $(this).closest('.card-body').find('.served-communities-error').text('');
        }

        usernameSelect.selectpicker('refresh');
        communitiesSelect.selectpicker('refresh');
        townsSelect.selectpicker('refresh');
    });

    $(document).on('click', '.add-vendor-btn', function() {

        const serviceId = $(this).data('service-id');
        $('#modalServiceId').val(serviceId);
        $('#newVendorUsername').val('');
        $('#addVendorUsernameModal').modal('show');
    });

    // This for adding a new vendor username
    $('#addVendorUsernameForm').on('submit', function(e) {
        e.preventDefault();

        const serviceId = $('#modalServiceId').val();
        const newUsername = $('#newVendorUsername').val().trim();

        if (!newUsername) {
            alert('Please enter a username.');
            return;
        }

        // Get the select element for this service
        const select = $('#vendingPointUsername' + serviceId);

        // Check if option already exists
        if (select.find("option[value='" + newUsername + "']").length === 0) {
            const newOption = new Option(newUsername, newUsername, true, true);
            select.append(newOption);
        }

        // Get currently selected values; force array
        let selectedValues = select.val();
        if (!Array.isArray(selectedValues)) {
            selectedValues = selectedValues ? [selectedValues] : [];
        }

        // Add new username
        selectedValues.push(newUsername);
        select.val(selectedValues);

        // Refresh Bootstrap Select
        select.selectpicker('refresh');

        // Close modal
        $('#addVendorUsernameModal').modal('hide');
    });
    
    $(document).ready(function() {

        $('#vendingPointForm').on('submit', function (event) {

            var vendorRegion = $('#vendorRegion').val();
            var communityTownValue = $('#communityTownPlace').val();
            var communityTownVendingPoint = $('#communityTownVendingPoint').val();

            if (communityTownValue == null) {

                $('#community_town_error').html('Please select an option!'); 
                return false;
            } else if (communityTownValue != null){

                $('#community_town_error').empty();
            }

            if (communityTownVendingPoint == null) {

                $('#community_town_id_error').html('Please select an option!'); 

                return false;

            } else if (communityTownVendingPoint != null){

                $('#community_town_id_error').empty();
            }


            if (vendorRegion == null) {

                $('#vendor_region_id_error').html('Please select a region!'); 

                return false;
            } else if (vendorRegion != null){

                $('#vendor_region_id_error').empty();
            }


            let valid = true;

            $('.service-checkbox').each(function() {

                const serviceId = $(this).data('service-id');
                const usernameSelect = $('#vendingPointUsername' + serviceId);
                const communitiesSelect = $('select[name="served_communities[' + serviceId + '][]"]');
                const townsSelect = $('select[name="served_towns[' + serviceId + '][]"]');
                const card = $(this).closest('.card-body');

                if ($(this).is(':checked')) {

                    if (!usernameSelect.val() || usernameSelect.val().length === 0) {
                        valid = false;
                        card.find('.vendor-username-error').text('Please select at least one username.');
                    } else {
                        card.find('.vendor-username-error').text('');
                    }

                    if (!communitiesSelect.val() || communitiesSelect.val().length === 0) {
                        valid = false;
                        card.find('.served-communities-error').text('Please select at least one community.');
                    } else {
                        card.find('.served-communities-error').text('');
                    }

                    if (!townsSelect.val() || townsSelect.val().length === 0) {
                        valid = false;
                        card.find('.served-towns-error').text('Please select at least one town.');
                    } else {
                        card.find('.served-towns-error').text('');
                    }
                } else {
                    card.find('.vendor-username-error').text('');
                    card.find('.served-communities-error').text('');
                    card.find('.served-towns-error').text('');
                }
            });

            if (!valid) {
                e.preventDefault();
                alert('Please fill all required fields for the checked services.');
            }

            $(this).addClass('was-validated');  
            $('#vendor_region_id_error').empty();  
            $('#vendor_user_name_id_error').empty();
            $('#community_town_error').empty();
            $('#community_town_id_error').empty();
            $('#vendor_username_id_error').empty();

            this.submit();
        });
    });
</script>
@endsection