@extends('layouts/layoutMaster')

@section('title', 'edit returned energy system')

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
    <span class="text-muted fw-light">Edit </span> {{$energySystemReturned->EnergySystem->name}}
    <span class="text-muted fw-light">Returned Information </span> 
</h4> 

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{route('energy-system-returned.update', $energySystemReturned->id)}}"
             enctype="multipart/form-data" >
                @csrf
                @method('PATCH')
                <div class="row">
                    <h6>General Details</h6> 
                </div>
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Community</label>
                            <input type="text" class="form-control" disabled
                            value="{{$energySystemReturned->EnergySystem->Community->english_name}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Returned System</label>
                            <input type="text" name="name" disabled
                            class="form-control" value="{{$energySystemReturned->EnergySystem->name}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Date</label>
                            <input type="date" name="date" 
                            class="form-control" value="{{$energySystemReturned->date}}">
                        </fieldset>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Reason</label>
                            <select name="returned_system_reason_id" class="selectpicker form-control"
                                data-live-search="true">
                                <option value="{{$energySystemReturned->ReturnedSystemReason->id}}" disabled selected>
                                    {{$energySystemReturned->ReturnedSystemReason->english_name}}
                                </option>
                                @foreach($returnedReasons as $returnedReason)
                                    <option value="{{$returnedReason->id}}">
                                        {{$returnedReason->english_name}}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Reason</label>
                            <select name="repository_id" class="selectpicker form-control"
                                data-live-search="true">
                                <option value="{{$energySystemReturned->Repository->id}}" disabled selected>
                                    {{$energySystemReturned->Repository->name}}
                                </option>
                                @foreach($repositories as $repository)
                                    <option value="{{$repository->id}}">
                                        {{$repository->name}}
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
                                {{$energySystemReturned->notes}}
                            </textarea>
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
                                <tr><td colspan="7">Loading components...</td></tr>
                            </tbody>
                        </table>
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
$(document).ready(function () {

    var systemId = {{ $energySystemReturned->energy_system_id }};
    var returnedId = {{ $energySystemReturned->id }};

    $.ajax({
        url: '/energy-system-returned/components/' + systemId,
        method: 'GET',
        data: {
            returned_energy_system_id: returnedId
        },
        success: function (data) {

            $('#componentsTable tbody').html(data.html);

            initRows();
        }
    });


    function initRows() {

        $('.component-row').each(function () {

            let row = $(this);
            let checkbox = row.find('.row-toggle');
            let inputs = row.find('.row-input, input[type="number"]');

            let checked = checkbox.is(':checked');

            inputs.prop('disabled', !checked);
            row.css('opacity', checked ? '1' : '0.5');
        });
    }


    $(document).on('change', '.row-toggle', function () {

        let row = $(this).closest('tr');
        let inputs = row.find('input[type="number"], .row-input');

        if ($(this).is(':checked')) {
            inputs.prop('disabled', false);
            row.css('opacity', '1');
        } else {
            inputs.prop('disabled', true);
            row.css('opacity', '0.5');

            row.find('input[type="number"]').val(0);
        }
    });


    $(document).on('input',
        '#componentsTable input[name^="retrieved"], #componentsTable input[name^="taken"], #componentsTable input[name^="damaged"]',
        function () {

            let row = $(this).closest('tr');

            let componentId = row.find('.row-toggle').val();
            let units = parseInt(row.find('input[name^="unit"]').val()) || 0;

            let retrieved = parseInt(row.find('input[name^="retrieved"]').val()) || 0;
            let taken = parseInt(row.find('input[name^="taken"]').val()) || 0;
            let damaged = parseInt(row.find('input[name^="damaged"]').val()) || 0;

            if (retrieved > 0 || taken > 0 || damaged > 0) {

                $.ajax({
                    url: '/validate-component-numbers',
                    method: 'GET',
                    data: {
                        _token: '{{ csrf_token() }}',
                        component_id: componentId,
                        units: units,
                        retrieved: retrieved,
                        taken: taken,
                        damaged: damaged
                    },
                    success: function (response) {

                        if (!response.valid) {

                            Swal.fire({
                                icon: 'error',
                                title: 'Invalid input',
                                text: response.messages.join('\n')
                            });

                            // clamp values
                            row.find('input[name^="retrieved"]').val(Math.min(retrieved, units));
                            row.find('input[name^="taken"]').val(Math.min(taken, units));
                            row.find('input[name^="damaged"]').val(Math.min(damaged, units));
                        }
                    }
                });
            }
        });

});
</script>
@endsection