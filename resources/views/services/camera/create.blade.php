<style>
    label, input {
        display: block;
    }

    label, table {
        margin-top: 20px;
    } 
    #createCommunityCamera label {
    display: block;
    margin-top: 0;
    margin-bottom: 6px;
}

#createCommunityCamera table {
    margin-top: 0;
    margin-bottom: 0;
}
</style>  

<div id="createCommunityCamera" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content"> 
            <form method="POST" enctype='multipart/form-data' id="cameraForm"
                    action="{{url('camera')}}">
                    @csrf
                <div class="modal-header">
                    <h1 class="modal-title fs-5">
                        Create New Installed Camera
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" 
                        aria-label="Close">
                    </button>
                </div>
            <div class="modal-body"> 


            <div class="row">
            <div class="col-md-6">
                <fieldset class="form-group">
                    <label class="control-label">Installation Location Type</label>

                    <select
                        name="location_type"
                        id="cameraLocationType"
                        class="selectpicker form-control"
                        required
                    >
                        <option value="" selected disabled>Choose one...</option>
                        <option value="community">Community</option>
                        <option value="repository">Repository</option>
                        <option value="town">Town</option>
                        <option value="greenhouse">Green House</option>
                        <option value="energy_system">Energy Room</option>
                    </select>
                </fieldset>
            </div>
            <div class="col-md-6 camera-location-field" id="communityField">
            <fieldset class="form-group">
                <label class="control-label">Community</label>

                <select
                    class="selectpicker form-control"
                    id="communityCamera"
                    data-live-search="true"
                    name="community_id"
                >
                    <option value="" selected>Choose one...</option>

                    @foreach($communities as $community)
                        <option value="{{ $community->id }}">
                            {{ $community->english_name }}
                        </option>
                    @endforeach
                </select>
            </fieldset>
        </div>

        

        <div class="col-md-6 camera-location-field" id="repositoryField">
            <fieldset class="form-group">
                <label class="control-label">Repository</label>

                <select
                    class="selectpicker form-control"
                    id="repositoryCamera"
                    data-live-search="true"
                    name="repository_id"
                >
                    <option value="" selected>Choose one...</option>

                    @foreach($repositories as $repository)
                        <option value="{{ $repository->id }}">
                            {{ $repository->name }}
                        </option>
                    @endforeach
                </select>
            </fieldset>
        </div>

        <div class="col-md-6 camera-location-field" id="townField">
            <fieldset class="form-group">
                <label class="control-label">Town</label>

                <select
                    class="selectpicker form-control"
                    id="townCamera"
                    data-live-search="true"
                    name="town_id"
                >
                    <option value="" selected>Choose one...</option>

                    @foreach($towns as $town)
                        <option value="{{ $town->id }}">
                            {{ $town->english_name }}
                        </option>
                    @endforeach
                </select>
            </fieldset>
        </div>

        <div class="col-md-6 camera-location-field" id="greenhouseField">
            <fieldset class="form-group">
                <label class="control-label">Green House</label>

                <select
                    class="selectpicker form-control"
                    id="greenhouseCamera"
                    data-live-search="true"
                    name="greenhouse_id"
                >
                    <option value="" selected>Choose one...</option>

                    @foreach($greenHouses as $greenHouse)
                        <option value="{{ $greenHouse->id }}">
                            {{ $greenHouse->english_name }}
                        </option>
                    @endforeach
                </select>
            </fieldset>
        </div>

        <div class="col-md-6 camera-location-field" id="energySystemField">
            <fieldset class="form-group">
                <label class="control-label">Energy Room</label>

                <select
                    class="selectpicker form-control"
                    id="energySystemCamera"
                    data-live-search="true"
                    name="energy_system_id"
                >
                    <option value="" selected>Choose one...</option>

                    @foreach($energySystems as $energySystem)
                        <option value="{{ $energySystem->id }}">
                            {{ $energySystem->name }}
                        </option>
                    @endforeach
                </select>
            </fieldset>
        </div>
        </div>

    <div id="location_error" class="text-danger"></div>

    <div class="row">
        
        <div class="col-md-6 camera-location-field" id="compoundField">
            <fieldset class="form-group">
                <label class="control-label">Compound</label>

                <select
                    id="compound_id_select"
                    name="compound_id"
                    class="selectpicker form-control"
                    data-live-search="true"
                >
                    <option value="" selected>Choose Compound...</option>
                </select>
            </fieldset>
        </div>
        <div class="col-md-6" id="responsibleField">

            <fieldset class="form-group">
                <label class="control-label">Responsible?</label>

                <select
                    name="household_id"
                    id="householdResponsible"
                    class="selectpicker form-control"
                    data-live-search="true"
                >
                    <option value="">Choose one...</option>
                </select>
            </fieldset>
        </div>
    </div>

                        <div class="row">
                            <div class="col-xl-6 col-lg-6 col-md-6">
                                <fieldset class="form-group">
                                    <label class='col-md-12 control-label'>Date Of Installation</label>
                                    <input type="date" name="date" class="form-control" required>
                                </fieldset>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <label class='col-md-12 control-label'>Ci4</label>
                                    <input type="number" name="ci4" class="form-control" 
                                        placeholder="Ci4" min="0">
                                </fieldset>
                            </div>

                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <label class='col-md-12 control-label'>Electricity cable length in meters</label>
                                    <input type="number" name="electricity_cable_number" class="form-control" 
                                        placeholder="Electricity cable length in meters" min="0" step="0.1">
                                </fieldset>
                            </div>
                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <label class='col-md-12 control-label'>Camera Accessories Number</label>
                                    <input type="text" name="camera_accessories_number" class="form-control" 
                                        placeholder="Camera Accessories Number">
                                </fieldset>
                            </div>
                        </div>

                        <hr>
                    <div>
                        <div class="row" style="margin-top:12px">
                            <h6>Cameras</h6>
                        </div>
                        <div class="row">
                            <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                                <table class="table table-bordered" id="dynamicAddRemoveCamera">
                                    <tr>
                                        <th>Camera Model</th>
                                        <th># of Camera</th>
                                        <th>SD Card Number</th>
                                        <th>Camera Base Number</th>
                                        <th>Internet cable length in meters</th>
                                        <th>Options</th>
                                    </tr>
                                    <tr> 
                                        <td>
                                            <select class="selectpicker form-control" 
                                                data-live-search="true" name="camera_id[]" required>
                                                <option disabled selected>Choose one...</option>
                                                @foreach($cameras as $camera)
                                                <option value="{{$camera->id}}">
                                                    {{$camera->model}}
                                                </option>
                                                @endforeach
                                            </select>
                                            <div id="camera_id_error" style="color: red;"></div>
                                        </td>
                                        <td>
                                            <input type="text" name="addMoreInputFieldsCameraNumber[0][subject]" 
                                            placeholder="# of Camera" class="target_point form-control" 
                                            data-id="0" required/>
                                        </td>
                                        <td>
                                            <input type="number" name="addMoreInputFieldsSdCard[0][subject]" 
                                            placeholder="SD Card Number" class="target_point form-control" 
                                            data-id="0"/>
                                        </td>
                                        <td>
                                            <input type="text" name="addMoreInputFieldsCameraBaseNumber[0][subject]" 
                                            placeholder="Camera Base Number" class="target_point form-control" 
                                            data-id="0"/>
                                        </td>
                                        <td>
                                            <input type="number" name="addMoreInputFieldsInternetCableNumber[0][subject]" 
                                            placeholder="Internet cable length in meters" class="target_point form-control" 
                                            data-id="0" min="0" step="0.1"/>
                                        </td>
                                        <td>
                                            <button type="button" name="add" id="addCameraForCommunityButton" 
                                            class="btn btn-outline-primary">
                                                Add More
                                            </button>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <hr>
                        <div class="row" style="margin-top:12px">
                            <h6>NVR Cameras</h6>
                        </div>
                        <div class="row">
                            <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                                <table class="table table-bordered" id="dynamicAddRemoveNvr">
                                    <tr>
                                        <th>NVR Model</th>
                                        <th># of NVR</th>
                                        <th>IP Address</th>
                                        <th>Options</th>
                                    </tr>
                                    <tr> 
                                        <td>
                                            <select class="selectpicker form-control"
                                                data-live-search="true" name="nvr_id[]">
                                                <option disabled selected>Choose one...</option>
                                                @foreach($nvrCameras as $nvrCamera)
                                                <option value="{{$nvrCamera->id}}">
                                                    {{$nvrCamera->model}}
                                                </option>
                                                @endforeach
                                            </select>
                                            <div id="nvr_id_error" style="color: red;"></div>
                                        </td>
                                        <td>
                                            <input type="text" name="addMoreInputFieldsNvrNumber[0][subject]" 
                                            placeholder="# of NVR" class="target_point form-control" 
                                            data-id="0" />
                                        </td>
                                        <td>
                                            <input type="text" name="addMoreInputFieldsNvrIpAddress[0][subject]" 
                                            placeholder="IP Address" class="target_point form-control" 
                                            data-id="0" />
                                        </td>
                                        <td>
                                            <button type="button" name="add" id="addNvrForCommunityButton" 
                                            class="btn btn-outline-primary">
                                                Add More
                                            </button>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    
                        <div class="row">
                            <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                                <fieldset class="form-group">
                                    <label class='col-md-12 control-label'>Notes</label>
                                    <textarea name="notes" class="form-control" 
                                    style="resize:none" cols="20" rows="3"></textarea>
                                </fieldset>
                            </div>
                        </div>
                    

                        <div class="row">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Upload photos</label>
                                <input type="file" name="photos[]"
                                    class="btn btn-primary me-2 mb-4 block w-full mt-1 rounded-md"
                                    accept="image/png, image/jpeg, image/jpg, image/gif" multiple/>
                            </fieldset>
                            <p class="mb-0">Allowed JPG, JPEG, GIF or PNG.</p>
                        </div>
                    </div>
                </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>

            </form>
        </div>
    </div>
</div>


<script>

    $(document).ready(function() {
        function clearCameraLocationFields() {
    $('#communityCamera').val('');
    $('#repositoryCamera').val('');
    $('#townCamera').val('');
    $('#greenhouseCamera').val('');
    $('#energySystemCamera').val('');

    $('#compound_id_select')
        .html('<option value="">Choose Compound...</option>')
        .val('')
        .prop('disabled', true);

    $('#householdResponsible')
        .html('<option value="">Choose one...</option>')
        .val('');

    $('.selectpicker').selectpicker('refresh');
}

function showCameraLocationFields(type) {
    $('.camera-location-field').hide();
    $('#responsibleField').hide();

    if (type === 'community') {
        $('#communityField').show();
        $('#responsibleField').show();
    } else if (type === 'repository') {
        $('#repositoryField').show();
    } else if (type === 'town') {
        $('#townField').show();
    } else if (type === 'greenhouse') {
        $('#greenhouseField').show();
    } else if (type === 'energy_system') {
        $('#energySystemField').show();
    }
}

$('.camera-location-field').hide();
$('#responsibleField').hide();

$(document).on('change', '#cameraLocationType', function () {
    const type = $(this).val();

    clearCameraLocationFields();
    showCameraLocationFields(type);
    $('#location_error').empty();
});

$(document).on('change', '#communityCamera', function () {
    const communityId = $(this).val();

    $('#householdResponsible')
        .html('<option value="">Choose one...</option>')
        .selectpicker('refresh');

    $('#compound_id_select')
        .html('<option value="">Choose Compound...</option>')
        .prop('disabled', true)
        .selectpicker('refresh');

    $('#compoundField').hide();

    if (!communityId) {
        return;
    }

    $.ajax({
        url: "{{ url('progress-household/household/get_by_community') }}/" + communityId,
        method: 'GET',
        success: function (data) {
            $('#householdResponsible')
                .html(data.html)
                .selectpicker('refresh');
        }
    });

    $.ajax({
        url: "{{ url('compounds/by-community') }}/" + communityId,
        method: 'GET',
        success: function (compounds) {
            if (!Array.isArray(compounds) || compounds.length === 0) {
                return;
            }

            let options = '<option value="">Choose Compound...</option>';

            compounds.forEach(function (compound) {
                options +=
                    '<option value="' + compound.id + '">' +
                    compound.english_name +
                    '</option>';
            });

            $('#compound_id_select')
                .html(options)
                .prop('disabled', false);

            $('#compoundField').show();
            $('#compound_id_select').selectpicker('refresh');
        },
        error: function () {
            $('#compound_id_select')
                .html('<option value="">Choose Compound...</option>')
                .prop('disabled', true)
                .selectpicker('refresh');

            $('#compoundField').hide();
        }
    });
});

        // Add More Cameras
        var j = 0;
        const cameras = {!! json_encode($cameras) !!};
        $("#addCameraForCommunityButton").click(function () {
            ++j;

            let options = '<option disabled selected>Choose one...</option>';
            for (const cameraId in cameras) {
                const camera = cameras[cameraId];
                options += '<option value="' + camera.id + '">' + camera.model + '</option>';
            }                  

            $("#dynamicAddRemoveCamera").append('<tr><td><select class="selectpicker form-control"' + 
                'data-live-search="true" name="camera_id[]">' + options +
                '</select></td><td>' +
                '<input required type="text"' +
                'name="addMoreInputFieldsCameraNumber[][subject]" placeholder="# of Camera"' +
                'class="target_point form-control" data-id="'+ j +'" /></td><td>' +
                '<input type="number"' +
                'name="addMoreInputFieldsSdCard[][subject]" placeholder="SD Card Number"' +
                'class="target_point form-control" data-id="'+ j +'" /></td><td>' +
                '<input type="text"' +
                'name="addMoreInputFieldsCameraBaseNumber[][subject]" placeholder="Camera Base Number"' +
                'class="target_point form-control" data-id="'+ j +'" /></td><td>' +
                '<input type="number"' +
                'name="addMoreInputFieldsInternetCableNumber[][subject]" placeholder="Internet cable length in meters"' +
                'class="target_point form-control" data-id="'+ j +'" min="0" step="0.1"/></td><td><button type="button"' +
                'class="btn btn-outline-danger remove-input-field-target-points">Delete</button></td>' +
                '</tr>'
            );

            $(".selectpicker").selectpicker('refresh');
        });
        $(document).on('click', '.remove-input-field-target-points', function () {
            $(this).parents('tr').remove();
        });


        // Add More NVRs
        var i = 0;
        const nvrCameras = {!! json_encode($nvrCameras) !!};
        $("#addNvrForCommunityButton").click(function () {
            ++i;

            let options = '<option disabled selected>Choose one...</option>';
            for (const nvrId in nvrCameras) {
                const nvr = nvrCameras[nvrId];
                options += '<option value="' + nvr.id + '">' + nvr.model + '</option>';
            }                  

            $("#dynamicAddRemoveNvr").append('<tr><td><select class="selectpicker form-control"' + 
                'data-live-search="true" name="nvr_id[]">' + options +
                '</select></td><td>' +
                '<input required type="text"' +
                'name="addMoreInputFieldsNvrNumber[][subject]" placeholder="# of NVR"' +
                'class="target_point form-control" data-id="'+ i +'" /></td><td><input type="text"'+ 
                'name="addMoreInputFieldsNvrIpAddress[][subject]" required placeholder="IP Address"'+
                'data-id="'+ i +'" class="target_point form-control"></td><td><button type="button"' +
                'class="btn btn-outline-danger remove-input-field-nvr">Delete</button></td>' +
                '</tr>'
            );

            $(".selectpicker").selectpicker('refresh');
        });
        $(document).on('click', '.remove-input-field-nvr', function () {
            $(this).parents('tr').remove();
        });
    });

    $('#cameraForm').on('submit', function (event) {
    event.preventDefault();

    const locationType = $('#cameraLocationType').val();
    const cameraIds = $('select[name="camera_id[]"]').map(function () {
        return $(this).val();
    }).get();

    let locationError = '';

    if (!locationType) {
        locationError = 'Please select an installation location type.';
    } else if (
        locationType === 'community' &&
        !$('#communityCamera').val()
    ) {
        locationError = 'Please select a community.';
    } else if (
        locationType === 'repository' &&
        !$('#repositoryCamera').val()
    ) {
        locationError = 'Please select a repository.';
    } else if (
        locationType === 'town' &&
        !$('#townCamera').val()
    ) {
        locationError = 'Please select a town.';
    } else if (
        locationType === 'greenhouse' &&
        !$('#greenhouseCamera').val()
    ) {
        locationError = 'Please select a green house.';
    } else if (
        locationType === 'energy_system' &&
        !$('#energySystemCamera').val()
    ) {
        locationError = 'Please select an energy room.';
    }

    if (locationError) {
        $('#location_error').html(locationError);
        return;
    }

    $('#location_error').empty();

    if (
        cameraIds.length === 0 ||
        cameraIds.some(function (cameraId) {
            return !cameraId;
        })
    ) {
        $('#camera_id_error').html(
            'Please select at least one camera model.'
        );

        return;
    }

    $('#camera_id_error').empty();
    $('#nvr_id_error').empty();

    this.submit();
});
</script>