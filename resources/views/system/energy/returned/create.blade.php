@extends('layouts/layoutMaster')

@section('title', 'create returned energy system')

@include('layouts.all')

<style>

    label, input {

        display: block;
    }

    label, table {

        margin-top: 20px;
    } 
    .component-row {
        transition: 0.2s;
    }
    .component-row td:first-child {
        cursor: pointer;
    }
</style>

@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">
  <span class="text-muted fw-light">Add </span> Reterned Energy System/Components
</h4>


<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{url('energy-system-returned')}}" id="energySystemReturnedForm"
                enctype="multipart/form-data" >
                @csrf
                <div class="row">
                    <h6>General Details</h6> 
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Date</label>
                            <input type="date" name="date" required class="form-control">
                        </fieldset>
                    </div> 
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Community</label>
                            <select class="selectpicker form-control" name="community_id" 
                                data-live-search="true" id="communitySelected">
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
                            <label class='col-md-12 control-label'>Energy System</label>
                            <select name="energy_system_id" class="selectpicker form-control"
                                data-live-search="true" id="energySystemSelected">
                            </select>
                        </fieldset>
                        <div id="energy_system_id_error" style="color: red;"></div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Reason</label>
                            <select class="selectpicker form-control" name="returned_system_reason_id" 
                                data-live-search="true" id="reasonSelected">
                                <option disabled selected>Choose one...</option>
                                @foreach($returnedReasons as $returnedReason)
                                <option value="{{$returnedReason->id}}">{{$returnedReason->english_name}}</option>
                                @endforeach
                            </select>
                        </fieldset>
                        <div id="returned_system_reason_id_error" style="color: red;"></div>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Returned to Repository?</label>
                            <select class="selectpicker form-control" name="repository_id" 
                                data-live-search="true">
                                <option disabled selected>Choose one...</option>
                                @foreach($repositories as $repository)
                                <option value="{{$repository->id}}">{{$repository->name}}</option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <h6>Components</h6>
                        <table class="table table-bordered" id="componentsTable">
                            <thead>
                                <tr>
                                    <th style="width: 5%;">Type</th>
                                    <th style="width: 20%;">Model</th>
                                    <th style="width: 15%;">Unit Cost</th>
                                    <th>Units</th>
                                    <th># Retrieved by us</th>
                                    <th># Taken by Residents</th>
                                    <th># Damaged</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="7">Select an energy system to view components.</td></tr>
                            </tbody>
                        </table>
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

    function getEnergySystem() {
        
        var community_id = $(this).val();
        $.ajax({
            url: "/mg-incident/get_system_by_community/" +  community_id,
            method: 'GET',
            success: function(data) {

                var select = $('#energySystemSelected'); 

                select.html(data.html);
                select.selectpicker('refresh');
            }
        });
    }


    $(document).on('change', '#communitySelected', getEnergySystem);

    $(document).on('change', '#energySystemSelected', function () {

        var system_id = $(this).val();

        if (!system_id) return;

        // First check if this system was already returned
        $.ajax({
            url: '/energy-system-returned/check/' + system_id,
            method: 'GET',
            success: function(response) {

                if (response.exists) {

                    Swal.fire({
                        icon: 'warning',
                        title: 'This energy system was already returned',
                        text: 'Would you like to edit the existing returned record instead?',
                        showCancelButton: true,
                        confirmButtonText: 'Go to Edit',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {

                        if (result.isConfirmed) {
                            window.location.href =
                                '/energy-system-returned/' + response.id + '/edit';
                        } else {

                            $('#energySystemSelected').val('');
                            $('#energySystemSelected').selectpicker('refresh');

                            $('#componentsTable tbody').html(
                                '<tr><td colspan="7">Select an energy system to view components.</td></tr>'
                            );
                        }
                    });

                    return;
                }

                // Load components if it doesn't exist
                $.ajax({
                    url: '/energy-system-returned/components/' + system_id,
                    method: 'GET',
                    success: function(data) {
                        $('#componentsTable tbody').html(data.html);
                    }
                });

            }
        });

    });


    $('#energySystemReturnedForm').on('submit', function (event) {

        var communityValue = $('#communitySelected').val();
        var energyValue = $('#energySystemSelected').val();
        var reasonValue = $('#reasonSelected').val();

        if (communityValue == null) {

            $('#community_id_error').html('Please select a community first!'); 
            return false;
        } else  if (communityValue != null) {

            $('#community_id_error').empty();
        }

        if (energyValue == null) {

            $('#energy_system_id_error').html('Please select a system name!'); 
            return false;
        } else  if (energyValue != null) {

            $('#energy_system_id_error').empty();
        }

        if (reasonValue == null) {

            $('#returned_system_reason_id_error').html('Please select a reason!'); 
            return false;
        } else  if (reasonValue != null) {

            $('#returned_system_reason_id_error').empty();
        }

        $(this).addClass('was-validated');  
        $('#energy_system_id_error').empty();
        $('#community_id_error').empty();
        $('#returned_system_reason_id_error').empty();
        this.submit();
    });


    $(document).ready(function () {

        $('.component-row').each(function () {
            $(this).find('.row-input').prop('disabled', true);
            $(this).css('opacity', '0.5');
        });
    });

    $(document).on('change', '.row-toggle', function () {

        let row = $(this).closest('tr');
        let inputs = row.find('.row-input');

        if ($(this).is(':checked')) {
            inputs.prop('disabled', false);
            row.css('opacity', '1');
        } else {
            inputs.prop('disabled', true);
            row.css('opacity', '0.5');
        }
    });

    // Validate the number of units
    $(document).on('input', '#componentsTable input[name^="retrieved"], #componentsTable input[name^="taken"], #componentsTable input[name^="damaged"]', function () {
       
        var row = $(this).closest('tr');
        var componentId = row.find('input.row-toggle').val();
        var units = parseInt(row.find('input[name^="unit"]').val()) || 0;

        var retrieved = parseInt(row.find('input[name^="retrieved"]').val()) || 0;
        var taken = parseInt(row.find('input[name^="taken"]').val()) || 0;
        var damaged = parseInt(row.find('input[name^="damaged"]').val()) || 0;

        // Only validate if user typed anything
        if (retrieved > 0 || taken > 0 || damaged > 0) {
            $.ajax({
                url: '/validate-component-numbers',
                method: 'get',
                data: {
                    _token: '{{ csrf_token() }}',
                    component_id: componentId,
                    units: units,
                    retrieved: retrieved,
                    taken: taken,
                    damaged: damaged
                },
                success: function(response) {
                    if (!response.valid) {
                        // Combine all error messages
                        var message = response.messages.join('\n');

                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid input',
                            text: message
                        });

                        // Optional: Reset fields to prevent invalid numbers
                        if (retrieved > units) row.find('input[name^="retrieved"]').val(units);
                        if (taken > units) row.find('input[name^="taken"]').val(units);
                        if (damaged > units) row.find('input[name^="damaged"]').val(units);

                        // Optional: If sum exceeds units, scale down proportionally
                        if ((retrieved + taken + damaged) > units) {
                            var total = retrieved + taken + damaged;
                            row.find('input[name^="retrieved"]').val(Math.min(retrieved, units));
                            row.find('input[name^="taken"]').val(Math.min(taken, units - retrieved));
                            row.find('input[name^="damaged"]').val(Math.min(damaged, units - retrieved - taken));
                        }
                    }
                }
            });
        }
    });

</script>

@endsection

 

