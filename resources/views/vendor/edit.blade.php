@extends('layouts/layoutMaster')

@section('title', 'edit vending point')

@include('layouts.all')

<style>

    label, input {

        display: block;
    }

    label {

        margin-top: 20px;
    }

    /* Communities container */
    .selected-communities {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .selected-communities .community-item {
        display: flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 5px;
        background-color: #f1f1f1;
        margin: 0;
        font-size: 0.9em; /* Communities slightly bigger */
    }

    .selected-communities .community-item button {
        margin-left: 5px;
        padding: 0 5px;
    }

    /* Towns container */
    .selected-towns {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .selected-towns .community-item { /* Use same .community-item class for towns */
        display: flex;
        align-items: center;
        padding: 1px 5px; /* smaller padding for towns */
        border-radius: 4px;
        background-color: #e0e0e0; /* slightly different color for towns */
        margin: 0;
        font-size: 0.9em; /* smaller font for towns */
    }

    .selected-towns .community-item button {
        margin-left: 3px;
        padding: 0 4px;
        font-size: 0.9em;
    }
</style>

@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Edit </span> 
        {{$vendingPoint->english_name}} - 
    <span class="text-muted fw-light">Information </span> 
</h4>


<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{route('vending-point.update', $vendingPoint->id)}}"
                enctype="multipart/form-data" >
                @csrf
                @method('PATCH')

                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>English Name</label>
                            <input type="text" name="english_name" 
                            class="form-control" value="{{$vendingPoint->english_name}}">
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Arabic Name</label>
                            <input type="text" name="arabic_name" 
                            class="form-control" value="{{$vendingPoint->arabic_name}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Phone Number</label>
                            <input type="text" name="phone_number" class="form-control" 
                                value="{{$vendingPoint->phone_number}}">
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Additional Phone Number</label>
                            <input type="text" name="additional_phone_number" class="form-control"
                                value="{{$vendingPoint->additional_phone_number}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Community/Town</label>
                            <select name="community_town" id="communityTownPlace" 
                                class="selectpicker form-control" required>
                                @if($vendingPoint->community_id)
                                    <option disabled selected>Community</option>
                                @else @if($vendingPoint->town_id)
                                    <option disabled selected>Town</option>
                                @endif
                                @endif
                                    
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
                                @if($vendingPoint->community_id)
                                    <option disabled selected>{{$vendingPoint->Community?->english_name}}</option>
                                    @foreach($communities as $community)
                                        <option value="{{$community->id}}">{{$community->english_name}}</option>
                                    @endforeach
                                @else @if($vendingPoint->town_id)
                                    <option disabled selected>{{$vendingPoint->Town?->english_name}}</option>
                                    @foreach($towns as $town)
                                        <option value="{{$town->id}}">{{$town->english_name}}</option>
                                    @endforeach
                                @endif 
                                @endif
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
                                @if($vendingPoint->vendor_region_id)
                                <option disabled selected>{{$vendingPoint->VendorRegion->english_name}}</option>
                                @foreach($vendorRegions as $vendorRegion)
                                <option value="{{$vendorRegion->id}}">{{$vendorRegion->english_name}}</option>
                                @endforeach
                                @else
                                <option disabled selected>Choose one...</option>
                                @foreach($vendorRegions as $vendorRegion)
                                <option value="{{$vendorRegion->id}}">{{$vendorRegion->english_name}}</option>
                                @endforeach
                                @endif
                            </select>
                        </fieldset>
                        <div id="vendor_region_id_error" style="color: red;"></div>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Status</label>
                            <select name="status" 
                                class="selectpicker form-control" 
                                data-live-search="true">
                                <option disabled selected>{{$vendingPoint->status}}</option>
                                <option value="Active">Active</option>
                                <option value="Not active">Not active</option>
                            </select>
                        </fieldset>
                    </div>
                </div>

                <hr>
                <label class="text-info mb-3">Vendor UserNames & Served Communities</label>
                @foreach($services as $service)

                    @php
                        $serviceUsers = $vendorData[$service->id] ?? collect();
                    @endphp

                    <div class="col-md-12 mb-4">
                        <div class="card shadow-sm">
                            <div class="card-body">

                                <!-- SERVICE CHECKBOX -->
                                <div class="form-check mb-3">
                                    <input type="checkbox"
                                        class="form-check-input service-checkbox"
                                        name="service_type_id[]"
                                        value="{{ $service->id }}"
                                        data-service-id="{{ $service->id }}"
                                        {{ $serviceUsers->count() ? 'checked' : '' }}>
                                    
                                    <label class="form-check-label">
                                        {{ $service->service_name }}
                                    </label>
                                </div>

                                <!-- USERS -->
                                <div id="usersContainer{{ $service->id }}">

                                    @if($serviceUsers->count())

                                        @foreach($serviceUsers as $user)

                                            @php
                                                $communitiesList = $vendorCommunities[$service->id][$user->vendor_user_name_id] ?? collect();
                                                $townsList = $vendorCommunities[$service->id][$user->vendor_user_name_id] ?? collect();

                                            @endphp

                                            <div class="border p-2 mb-3">

                                                <label>Vendor Username</label>

                                                <select name="vendor_user_name_id[{{ $service->id }}][]"
                                                    class="selectpicker form-control"
                                                    data-live-search="true">

                                                    @foreach($vendorUsers as $u)
                                                        <option value="{{ $u->id }}"
                                                            {{ $u->id == $user->vendor_user_name_id ? 'selected' : '' }}>
                                                            {{ $u->name }}
                                                        </option>
                                                    @endforeach
                                                </select>

                                                <!-- Communities -->
                                                <label class="mt-2">Communities</label>
                                                <select name="served_communities[{{ $service->id }}][{{ $user->vendor_user_name_id }}][]"
                                                        class="selectpicker form-control community-select"
                                                        multiple
                                                        data-service="{{ $service->id }}"
                                                        data-user="{{ $user->vendor_user_name_id }}">
                                                    @foreach($communities as $community)
                                                        <option value="{{ $community->id }}"
                                                            {{ $communitiesList->pluck('community_id')->contains($community->id) ? 'selected' : '' }}>
                                                            {{ $community->english_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="selected-communities mt-2" id="tagsCommunity{{ $service->id }}{{ $user->vendor_user_name_id }}"></div>

                                                <!-- Towns -->
                                                <label class="mt-2">Towns</label>
                                                <select name="served_towns[{{ $service->id }}][{{ $user->vendor_user_name_id }}][]"
                                                        class="selectpicker form-control town-select"
                                                        multiple
                                                        data-service="{{ $service->id }}"
                                                        data-user="{{ $user->vendor_user_name_id }}">
                                                    @foreach($towns as $town)
                                                        <option value="{{ $town->id }}"
                                                            {{ $communitiesList->pluck('town_id')->contains($town->id) ? 'selected' : '' }}>
                                                            {{ $town->english_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="selected-towns mt-2" id="tagsTown{{ $service->id }}{{ $user->vendor_user_name_id }}"></div>

                                            </div>

                                        @endforeach

                                    @else

                                        <!-- EMPTY STATE -->
                                        <div class="text-muted">
                                            No usernames added yet. Enable service to add one.
                                        </div>

                                    @endif

                                </div>

                            </div>
                        </div>
                    </div>

                @endforeach

                <script type="text/template" id="usernameTemplate">
                    <div class="border p-2 mb-3 username-block">
                        <label>Vendor Username</label>
                        <select class="selectpicker form-control username-select" data-live-search="true">
                            <option disabled selected>Choose username</option>
                            @foreach($vendorUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>

                        <label class="mt-2">Communities</label>
                        <select class="selectpicker form-control community-select" multiple data-live-search="true">
                            <option disabled selected>Choose communities</option>
                            @foreach($communities as $c)
                                <option value="{{ $c->id }}">{{ $c->english_name }}</option>
                            @endforeach
                        </select>

                        <div class="selected-communities mt-2" id="tagsCommunity{{ $service->id }}{{ $user->vendor_user_name_id }}"></div>

                        <label class="mt-2">Towns</label>
                        <select class="selectpicker form-control community-select" multiple data-live-search="true">
                            <option disabled selected>Choose towns</option>
                            @foreach($towns as $town)
                                <option value="{{ $town->id }}">{{ $town->english_name }}</option>
                            @endforeach
                        </select>

                        <div class="selected-towns mt-2" id="tagsTown{{ $service->id }}{{ $user->vendor_user_name_id }}"></div>
                    </div>
                </script>

                <div id="usersContainer1"></div>


                <div class="row">
                    <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Notes</label>
                            <textarea name="notes" class="form-control" 
                                style="resize:none" cols="20" rows="3">
                                {{$vendingPoint->notes}}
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

@include('vendor.create-vendor-username')
<script>

    // This function is for showing the place (town or community)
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


    // When clicking "Add New Username"
    $(document).on('click', '.open-add-username-modal', function() {

        let serviceId = $(this).data('service-id');
        $('#modalServiceId').val(serviceId); 
        $('#newVendorUsername').val('');     
        $('#addVendorUsernameModal').modal('show');
    });

    $('#addVendorUsernameForm').on('submit', function(e) {
        e.preventDefault();

        let serviceId = $('#modalServiceId').val();
        let username = $('#newVendorUsername').val();

        // Create a temporary ID for the new username
        let tempId = 'temp_' + Date.now();

        // Append the new username to the corresponding select
        let $select = $(`.vendor-user-entry select[name='vendor_user_name_id[${serviceId}][]']`).last();
        $select.append(`<option value="${tempId}" selected>${username}</option>`);
        $select.selectpicker('refresh');

        // Close modal
        $('#addVendorUsernameModal').modal('hide');

        // Optionally, store the temporary new username in a hidden field so it can be processed on the backend
        if($('#newVendorUsernames').length === 0) {
            // Create container if it doesn't exist
            $('form').append('<input type="hidden" id="newVendorUsernames" name="new_vendor_usernames" value="">');
        }

        let existing = $('#newVendorUsernames').val();
        let newEntry = existing ? JSON.parse(existing) : {};
        if(!newEntry[serviceId]) newEntry[serviceId] = [];
        newEntry[serviceId].push({id: tempId, name: username});
        $('#newVendorUsernames').val(JSON.stringify(newEntry));
    });



    // Render tags for both communities and towns
    function renderTags(serviceId, userId) {

        // Communities
        const selectCommunity = $(`select[name="served_communities[${serviceId}][${userId}][]"]`);
        const containerCommunity = $(`#tagsCommunity${serviceId}${userId}`);
        containerCommunity.empty();

        let selectedCommunity = selectCommunity.val() || [];
        if (!Array.isArray(selectedCommunity)) selectedCommunity = [selectedCommunity];

        selectedCommunity.forEach(id => {
            const text = selectCommunity.find(`option[value="${id}"]`).text();
            containerCommunity.append(`
                <div class="community-item">
                    ${text}
                    <button type="button" class="btn btn-sm btn-danger remove-community"
                            data-service="${serviceId}" data-user="${userId}" data-id="${id}">×</button>
                </div>
            `);
        });

        // Towns
        const selectTown = $(`select[name="served_towns[${serviceId}][${userId}][]"]`);
        const containerTown = $(`#tagsTown${serviceId}${userId}`);
        containerTown.empty();

        let selectedTown = selectTown.val() || [];
        if (!Array.isArray(selectedTown)) selectedTown = [selectedTown];

        selectedTown.forEach(id => {
            const text = selectTown.find(`option[value="${id}"]`).text();
            containerTown.append(`
                <div class="community-item">
                    ${text}
                    <button type="button" class="btn btn-sm btn-danger remove-town"
                            data-service="${serviceId}" data-user="${userId}" data-id="${id}">×</button>
                </div>
            `);
        });
    }

    // Trigger rendering on change
    $(document).on('changed.bs.select change', '.community-select, .town-select', function() {

        const serviceId = $(this).data('service');
        const userId = $(this).data('user');
        renderTags(serviceId, userId);
    });

    // Remove community
    $(document).on('click', '.remove-community', function() {

        const serviceId = $(this).data('service');
        const userId = $(this).data('user');
        const id = String($(this).data('id'));
        const select = $(`select[name="served_communities[${serviceId}][${userId}][]"]`);

        let values = select.val() || [];
        if (!Array.isArray(values)) values = [values];
        values = values.map(String).filter(v => v !== id);

        select.val(values).selectpicker('refresh');
        renderTags(serviceId, userId);
    });

    // Remove town
    $(document).on('click', '.remove-town', function() {

        const serviceId = $(this).data('service');
        const userId = $(this).data('user');
        const id = String($(this).data('id'));
        const select = $(`select[name="served_towns[${serviceId}][${userId}][]"]`);

        let values = select.val() || [];
        if (!Array.isArray(values)) values = [values];
        values = values.map(String).filter(v => v !== id);

        select.val(values).selectpicker('refresh');
        renderTags(serviceId, userId);
    });

    // Initialize on page load
    $(document).ready(function() {
        $('.community-select, .town-select').each(function() {

            const serviceId = $(this).data('service');
            const userId = $(this).data('user');
            renderTags(serviceId, userId);
        });
    });

    // Enable/disable select based on service checkbox
    $(document).on('change', '.service-checkbox', function () {

        const serviceId = $(this).data('service-id');
        const container = $('#usersContainer' + serviceId);
        container.empty();

        if ($(this).is(':checked')) {
            const templateHtml = $('#usernameTemplate').html();
            const newRow = $(templateHtml);

            newRow.addClass('username-block');

            // Set dynamic names for new user
            newRow.find('.username-select').attr('name', `vendor_user_name_id[${serviceId}][]`);
            newRow.find('.community-select')
                .attr('name', `served_communities[${serviceId}][new][]`)
                .attr('data-service', serviceId)
                .attr('data-user', 'new');
            newRow.find('.town-select')
                .attr('name', `served_towns[${serviceId}][new][]`)
                .attr('data-service', serviceId)
                .attr('data-user', 'new');

            // Unique containers for tags
            newRow.find('.selected-communities').attr('id', `tagsCommunity${serviceId}new`);
            newRow.find('.selected-towns').attr('id', `tagsTown${serviceId}new`);

            container.append(newRow);

            newRow.find('.selectpicker').each(function () { $(this).selectpicker(); });
        }
    });

</script>

@endsection