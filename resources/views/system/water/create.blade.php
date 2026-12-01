@extends('layouts/layoutMaster')

@section('title', 'create water system')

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
  <span class="text-muted fw-light">Add </span> New Water System
</h4>

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{url('water-system')}}" enctype="multipart/form-data" >
                @csrf
                <div class="row"> 
                    <h6>General Details</h6> 
                </div>
                <div class="row"> 
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Water System Type</label>
                            <select name="water_system_type_id" class="selectpicker form-control"
                                    id="waterSystemTypeChange" data-live-search="true" required>
                                <option disabled selected>Choose one...</option>
                                @foreach($waterSystemTypes as $waterSystemTypes)
                                    <option value="{{$waterSystemTypes->id}}">
                                        {{$waterSystemTypes->type}}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Community</label>
                            <select class="selectpicker form-control" name="community_id" 
                                data-live-search="true" id="communityWaterSystem"
                                required >
                                <option disabled selected>Choose one...</option>
                                @foreach($communities as $community)
                                <option value="{{$community->id}}">{{$community->english_name}}</option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Compound</label>
                            <select class="selectpicker form-control" name="compound_id" 
                                data-live-search="true" id="compoundSelected">
                            </select>
                        </fieldset>
                    </div> 
                </div>

                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Name</label>
                            <input type="text" name="name" id="systemWaterName"
                            class="form-control" required>
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Start Year</label>
                            <input type="number" name="year" 
                            class="form-control">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Cycle Year</label>
                            <select class="selectpicker form-control" name="water_system_cycle_id" 
                                data-live-search="true" id="waterCycleYear"
                                required >
                                <option disabled selected>Choose one...</option>
                                @foreach($waterSystemCycles as $waterSystemCycle)
                                <option value="{{$waterSystemCycle->id}}">{{$waterSystemCycle->name}}</option>
                                @endforeach
                            </select>
                        </fieldset>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Description</label>
                            <textarea name="description" class="form-control" 
                                style="resize:none" cols="20" rows="2">
                            </textarea>
                        </fieldset>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 mb-1">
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

    $(document).on('change', '#communityWaterSystem', function () {

        community_id = $(this).val();
        updateSystemWaterName();

        $.ajax({
            url: "/community-compound/get_by_community/" + community_id,
            method: 'GET',
            success: function(data) {

                $('#compoundSelected').prop('disabled', false);
                $('#compoundSelected').html(data.htmlCompounds);
                $('.selectpicker').selectpicker('refresh');
            }
        });
    });

    $(document).on('change', '#compoundSelected', function () {
        updateSystemWaterName();
    });

    $(document).on('change', '#waterSystemTypeChange', function () {
        updateSystemWaterName();
    });

    function updateSystemWaterName() {

        var systemType = $("#waterSystemTypeChange").val();

        if(systemType == 4) {

            var compoundValue = $('#compoundSelected').val();
            var compoundName = $('#compoundSelected option:selected').text();
            var communityName = $('#communityWaterSystem option:selected').text();

            if(compoundValue && compoundValue !== "") {
                $("#systemWaterName").val(compoundName + " Network");
            } else {
                $("#systemWaterName").val(communityName + " Network");
            }

        } else {
            $("#systemWaterName").val('');
        }
    }


    $(document).on('change', '#waterSystemTypeChange', function () {

        var waterType = $(this).val();

        if(waterType == 4) $('#communityWaterSystem').disabled = false;

    });

</script>

@endsection