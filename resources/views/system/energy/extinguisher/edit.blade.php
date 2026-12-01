@extends('layouts/layoutMaster')

@section('title', 'edit fire installation')

@include('layouts.all')

<style>
    label, input {
        display: block;
    }

    label, table {
        margin-top: 20px;
    } 

</style>

@php

$type1 = $fireInstallation->installationTypes[0] ?? null;
$type2 = $fireInstallation->installationTypes[1] ?? null;

$teamIds = $fireInstallation
            ->installationTeam
            ->pluck('user_id')
            ->toArray();

@endphp

@section('content')
<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Edit </span> 
        {{$fireInstallation->EnergySystem->name ?? $fireInstallation->Repository->name}}
    <span class="text-muted fw-light">Fire Extinguisher Information </span> 
</h4> 

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{route('fire-extinguisher.update', $fireInstallation->id)}}"
             enctype="multipart/form-data" >
                @csrf
                @method('PATCH')
                <div class="row">
                    <h6>General Details</h6> 
                </div>
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Repository / Energy System</label>
                            <select class="selectpicker form-control" name="location_id" 
                                data-live-search="true" id="location_id">
                                <option selected disabled>
                                   {{ $fireInstallation->EnergySystem->name ?? 
                                    $fireInstallation->Repository->name}}
                                </option>
                            </select>
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Installation Date </label>
                            <input type="date" class="form-control" name="installation_date" 
                                value="{{$fireInstallation->installation_date}}">
                        </fieldset>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Total Quantity</label>
                            <input type="number" class="form-control" name="quantity" 
                                value="{{$fireInstallation->quantity}}" id="totalQuantity" disabled>
                        </fieldset>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                        <fieldset class="form-group">
                            <label class='col-md-12 control-label'>Notes</label>
                            <textarea name="notes" class="form-control" 
                                style="resize:none" cols="20" rows="2">
                                {{$fireInstallation->notes}}
                            </textarea>
                        </fieldset>
                    </div>
                </div>

                <hr>
                <div class="row" style="margin-top:10px">
                    <h6> Fire Extinguisher Types</h6>
                </div>

                <table class="table">
                    <tbody id="typesTable">
                        @foreach($fireInstallation->installationTypes as $type)
                            <tr>
                                <td> {{$type->EnergyFireExtinguisher->model}} </td>
                                <td>
                                    <input  type="number" class="form-control qty" name="old_quantities[{{$type->id}}]"
                                    value="{{$type->quantity}}">
                                </td>
                                <td>  
                                    <button type="button" class="btn delete-type" data-id="{{$type->id}}">
                                        <i class="fa fa-trash text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h6>Add New Types</h6>

                <table class="table">
                    <tbody id="newTypes"></tbody>
                </table>

                <button type="button" class="btn btn-secondary" id="addType">
                    + Add Type
                </button>


                <hr>
                <div class="row" style="margin-top:10px">
                    <h6>Installed By (Team)</h6>
                </div>

                <table class="table">
                    <tbody id="teamTable">
                        @foreach($fireInstallation->installationTeam as $team)
                            <tr>
                                <td> {{$team->User->name}} </td>
                                <td>
                                    <button type="button" class="btn delete-team" data-id="{{$team->id}}">
                                    <i class="fa fa-trash text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h6>Add New Team Members</h6>
                <select name="new_teams[]" class="selectpicker form-control" multiple data-live-search="true">
                    @foreach($users as $user)
                        <option value="{{$user->id}}">{{$user->name}}</option>
                    @endforeach
                </select>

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


    function updateTotal() {

        let total = 0;
        $('.qty').each(function(){

            total += Number($(this).val()) || 0;
        });
        $('.newQty').each(function(){

            total += Number($(this).val()) || 0;
        });
        $('#totalQuantity').val(total);
    }

    $(document).on('change keyup','.qty,.newQty', function() {

        updateTotal();
    });


    $('#addType').click(function() {

        let row = `<tr><td><select name="new_types[]"class="form-control">@foreach($extinguishers as $ext)<option value="{{$ext->id}}">
        {{$ext->model}}</option>@endforeach</select></td><td><input type="number" name="new_quantities[]" class="form-control newQty"
        value="1" min="1"</td><td><button type="button" class="btn removeRow"> <i class="fa fa-trash text-danger"></i></button>
        </td></tr>`;

        $('#newTypes').append(row);
    });

    $(document).on('click', '.removeRow', function() {

        $(this).closest('tr').remove();
        updateTotal();
    });

    updateTotal();

    // This code for deleting user
    $(document).on('click', '.delete-team',function(){

        let id = $(this).data('id');
        let row = $(this).closest('tr');

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this user?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: '/fire-installation-team/' + id,
                    type:'DELETE',
                    data:{
                        _token:'{{csrf_token()}}'
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {

                                row.remove();
                            });
                        } else {

                            alert("Invalid ID.");
                        }
                    }
                });
            } else if (result.isDenied) {

                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

    // This code for deleting type
    $(document).on('click', '.delete-type',function(){

        let id = $(this).data('id');
        let row = $(this).closest('tr');

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this type?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: '/fire-installation-type/' + id,
                    type:'DELETE',
                    data:{
                        _token:'{{csrf_token()}}'
                    },
                    success: function(response) {
                        if(response.success == 1) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg,
                                showDenyButton: false,
                                showCancelButton: false,
                                confirmButtonText: 'Okay!'
                            }).then((result) => {

                                row.remove();
                            });
                        } else {

                            alert("Invalid ID.");
                        }
                    }
                });
            } else if (result.isDenied) {

                Swal.fire('Changes are not saved', '', 'info')
            }
        });
    });

</script>
@endsection