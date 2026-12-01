@php
    $pricingModal = true;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Internet System')

@include('layouts.all')

<style>
    label,
    input {
        display: block;
    }

    label,
    table {
        margin-top: 20px;
    }

    .location-fields {
        display: none;
    }
</style>

@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Add </span> New Internet System
</h4>

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">

            <form method="POST"
                  action="{{ url('internet-system') }}"
                  id="internetSystemForm"
                  enctype="multipart/form-data">

                @csrf

                <div class="row">
                    <h6>General Details</h6>
                </div>

                {{-- Location Type --}}
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Installation Location Type
                            </label>

                            <select name="location_type"
                                    id="locationTypeSelected"
                                    class="selectpicker form-control"
                                    required>
                                <option value="" disabled selected>Choose one...</option>
                                <option value="community">Community</option>
                                <option value="town">Town</option>
                            </select>
                        </fieldset>

                        <div id="location_type_error" class="text-danger"></div>
                    </div>
                </div>

                {{-- Community and Compound --}}
                <div class="row location-fields" id="communityLocationFields">

                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">Community</label>

                            <select class="selectpicker form-control"
                                    name="community_id"
                                    data-live-search="true"
                                    id="communitySelected">
                                <option value="" disabled selected>Choose one...</option>

                                @foreach($communities as $community)
                                    <option value="{{ $community->id }}">
                                        {{ $community->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>

                        <div id="community_id_error" class="text-danger"></div>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">Compound</label>

                            <select class="selectpicker form-control"
                                    name="compound_id"
                                    data-live-search="true"
                                    id="compoundSelected"
                                    disabled>
                                <option value="">Choose one...</option>
                            </select>
                        </fieldset>
                    </div>

                </div>

                {{-- Town --}}
                <div class="row location-fields" id="townLocationFields">

                    <div class="col-xl-4 col-lg-4 col-md-4">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">Town</label>

                            <select class="selectpicker form-control"
                                    name="town_id"
                                    data-live-search="true"
                                    id="townSelected">
                                <option value="" disabled selected>Choose one...</option>

                                @foreach($towns as $town)
                                    <option value="{{ $town->id }}">
                                        {{ $town->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </fieldset>

                        <div id="town_id_error" class="text-danger"></div>
                    </div>

                </div>

                <div class="row">

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">
                                Internet System Type
                            </label>

                            <select name="internet_system_type_id[]"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    multiple
                                    id="internetSystemTypeSelected">

                                @foreach($internetSystemTypes as $internetSystemType)
                                    <option value="{{ $internetSystemType->id }}">
                                        {{ $internetSystemType->name }}
                                    </option>
                                @endforeach

                            </select>
                        </fieldset>

                        <div id="internet_system_type_id_error" class="text-danger"></div>
                    </div>

                </div>

                <div class="row">

                    <div class="col-xl-8 col-lg-8 col-md-8 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">Name</label>

                            <input type="text"
                                   name="system_name"
                                   id="systemInternetName"
                                   class="form-control"
                                   required>
                        </fieldset>
                    </div>

                    <div class="col-xl-4 col-lg-4 col-md-4 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">Start Year</label>

                            <input type="number"
                                   name="start_year"
                                   class="form-control"
                                   required>
                        </fieldset>
                    </div>

                </div>

                <div class="row">
                    <div class="col-xl-12 col-lg-12 col-md-12 mb-1">
                        <fieldset class="form-group">
                            <label class="col-md-12 control-label">Notes</label>

                            <textarea name="notes"
                                      class="form-control"
                                      style="resize: none"
                                      cols="20"
                                      rows="2"></textarea>
                        </fieldset>
                    </div>
                </div>

                <div class="row" style="margin-top: 20px">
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

        /*
         * Change location type
         */
        $('#locationTypeSelected').on('change', function () {
            let locationType = $(this).val();

            clearLocationErrors();

            if (locationType === 'community') {

                $('#communityLocationFields').show();
                $('#townLocationFields').hide();

                $('#communitySelected').prop('disabled', false);
                $('#compoundSelected').prop('disabled', true);

                $('#townSelected')
                    .prop('disabled', true)
                    .val('');

                $('#systemInternetName').val('');

            } else if (locationType === 'town') {

                $('#communityLocationFields').hide();
                $('#townLocationFields').show();

                $('#communitySelected')
                    .prop('disabled', true)
                    .val('');

                $('#compoundSelected')
                    .prop('disabled', true)
                    .html('<option value="">Choose one...</option>')
                    .val('');

                $('#townSelected').prop('disabled', false);

                $('#systemInternetName').val('');
            }

            $('.selectpicker').selectpicker('refresh');
        });


        /*
         * Get compounds based on selected community
         */
        $(document).on('change', '#communitySelected', function () {

            let communityId = $(this).val();
            let communityName = $('#communitySelected option:selected').text().trim();
            $('#systemInternetName').val(
                communityName + ' Internet System'
            );

            $('#community_id_error').empty();

            $('#compoundSelected')
                .prop('disabled', true)
                .html('<option value="">Loading...</option>');

            $('.selectpicker').selectpicker('refresh');

            $.ajax({
                url: "{{ url('/community-compound/get_by_community') }}/" + communityId,
                method: 'GET',

                success: function (data) {
                    $('#compoundSelected')
                        .prop('disabled', false)
                        .html(data.htmlCompounds);

                    $('.selectpicker').selectpicker('refresh');
                },

                error: function () {
                    $('#compoundSelected')
                        .prop('disabled', true)
                        .html('<option value="">No compounds found</option>');

                    $('.selectpicker').selectpicker('refresh');
                }
            });
        });


        /*
         * Change system name based on compound
         */
        $(document).on('change', '#compoundSelected', function () {

            let compoundId = $(this).val();
            let compoundName = $('#compoundSelected option:selected').text().trim();
            let communityName = $('#communitySelected option:selected').text().trim();

            if (compoundId && compoundName !== 'Choose one...') {
                $('#systemInternetName').val(
                    compoundName + ' Internet System'
                );
            } else {
                $('#systemInternetName').val(
                    communityName + ' Internet System'
                );
            }
        });


        /*
         * Change system name based on town
         */
        $(document).on('change', '#townSelected', function () {

            let townName = $('#townSelected option:selected').text().trim();

            $('#systemInternetName').val(
                townName + ' Town Internet System'
            );

            $('#town_id_error').empty();
        });


        /*
         * Form validation
         */
        $('#internetSystemForm').on('submit', function (event) {

            event.preventDefault();

            let locationType = $('#locationTypeSelected').val();
            let communityValue = $('#communitySelected').val();
            let townValue = $('#townSelected').val();
            let internetTypeValue = $('#internetSystemTypeSelected').val();

            let isValid = true;

            clearLocationErrors();
            $('#internet_system_type_id_error').empty();

            if (!locationType) {
                $('#location_type_error').html(
                    'Please select an installation location type!'
                );

                isValid = false;
            }

            if (locationType === 'community' && !communityValue) {
                $('#community_id_error').html(
                    'Please select a community!'
                );

                isValid = false;
            }

            if (locationType === 'town' && !townValue) {
                $('#town_id_error').html(
                    'Please select a town!'
                );

                isValid = false;
            }

            if (!internetTypeValue || internetTypeValue.length === 0) {
                $('#internet_system_type_id_error').html(
                    'Please select at least one type!'
                );

                isValid = false;
            }

            if (!isValid) {
                return false;
            }

            $(this).addClass('was-validated');

            this.submit();
        });


        function clearLocationErrors() {
            $('#location_type_error').empty();
            $('#community_id_error').empty();
            $('#town_id_error').empty();
        }

    });
</script>

@endsection
