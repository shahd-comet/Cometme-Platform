
<div class="modal fade" id="createFireExtinguisherModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="createFireExtinguisherForm" method="POST" action="{{url('fire-extinguisher')}}" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        Add Fire Extinguisher Installation
                    </h5>
                    <button type="button" class="btn-close"
                        data-bs-dismiss="modal">
                    </button>
                </div>
 
                <div class="modal-body">

                    <div class="row">
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Repository / Energy System</label>
                                <select class="selectpicker form-control" name="location_id" 
                                    data-live-search="true" id="location_id">
                                    <option disabled selected>Choose one...</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location['id'] }}"
                                            data-type="{{ $location['type'] }}">
                                            {{ $location['name'] }}
                                            ({{ ucfirst(str_replace('_',' ', $location['type'])) }})
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>
                            <div id="location_id_error" style="color: red;"></div>
                        </div>
                        <input type="text" name="location_type" id="locationType" hidden>
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Installation Date </label>
                                <input type="date" class="form-control" name="installation_date" required>
                            </fieldset>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'> Installed By</label>
                                <select name="installed_by[]" class="selectpicker form-control" multiple data-live-search="true" 
                                    id="installed_by">
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="installed_by_error" style="color: red;"></div>
                            </fieldset>
                        </div>

                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Total Quantity</label>
                                <input type="number" class="form-control" name="quantity" id="totalQuantity" disabled>
                            </fieldset>
                        </div>
                        <div class="col-md-12 mb-3">
                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="3"></textarea>
                            </fieldset>
                        </div>
                    </div>

                    <hr>
                    <div class="row">
                        <h6>
                            Fire Extinguisher Types
                        </h6>

                        <div class="col-md-6 mb-3">
                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">Type 1</label>
                                <select name="type1" class="selectpicker form-control" data-live-search="true" 
                                    id="type1">
                                    <option selected disabled>Select Type </option>
                                    @foreach($extinguishers as $ext)
                                        <option value="{{ $ext->id }}">
                                            {{ $ext->model }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="type1_error" style="color: red;"></div>
                            </fieldset>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="col-md-12 control-label"> Quantity Type 1</label>
                            <input type="number" name="q_type1" id="q_type1" class="form-control" min="0" required disabled>
                        </div>

                        <!-- Type 2 -->
                        <div class="col-md-6 mb-3">
                            <label class="col-md-12 control-label">Type 2</label>
                            <select name="type2" class="selectpicker form-control" id="type2" data-live-search="true" >
                                <option selected disabled>Select Type</option>
                                @foreach($extinguishers as $ext)
                                    <option value="{{ $ext->id }}">
                                        {{ $ext->model }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="col-md-12 control-label">Quantity Type 2</label>
                            <input type="number" name="q_type2" id="q_type2" class="form-control" min="0" disabled>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>

    $('#createFireExtinguisherForm').on('submit', function (event) {

        event.preventDefault(); 

        let valid = true;

        var locationValue = $('#location_id').val();
        var installedByValue = $('#installed_by').val();
        var modelTypeValue = $('#type1').val();

        if (locationValue == null) {

            $('#location_id_error').html('Please select a location!'); 
            return false;
        } else  if (locationValue != null) {

            $('#location_id_error').empty();
        }

        if (!installedByValue || installedByValue.length === 0) {

            $('#installed_by_error').html('Please select at least one team memeber!');
            valid = false;
            return false;
        } else {

            $('#installed_by_error').empty();
        }

        if (modelTypeValue == null) {

            $('#type1_error').html('Please select a Model!'); 
            return false;
        } else  if (modelTypeValue != null) {

            $('#type1_error').empty();
        }

        $('#location_id_error').empty();
        $('#installed_by_error').empty();
        $('#type1_error').empty();

        if (valid) {

            $(this).addClass('was-validated');
            this.submit(); // submit the form
        }
    });

    // Type 1
    $('#type1').on('changed.bs.select change', function () {

        if ($(this).val()) {
            $('#q_type1').prop('disabled', false);
        } else {
            $('#q_type1')
                .prop('disabled', true)
                .val('');
        }

        updateTotalQuantity();
    });

    // Type 2
    $('#type2').on('changed.bs.select change', function () {

        if ($(this).val()) {
            $('#q_type2').prop('disabled', false);
        } else {
            $('#q_type2')
                .prop('disabled', true)
                .val('');
        }

        updateTotalQuantity();
    });

    function updateTotalQuantity() {
        let q1 = parseInt($('#q_type1').val()) || 0;
        let q2 = parseInt($('#q_type2').val()) || 0;

        $('#totalQuantity').val(q1 + q2);
    }

    $(document).on('input', '#q_type1, #q_type2', updateTotalQuantity);

    $('#location_id').on('changed.bs.select change', function () {
        
        let locationType = $(this).find('option:selected').data('type');

        $('#locationType').val(locationType);
    });
</script>