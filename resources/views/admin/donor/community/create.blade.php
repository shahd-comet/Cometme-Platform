<style>
    label,
    input,
    select {
        display: block;
        width: 100%;
    }

    label,
    table {
        margin-top: 20px;
    }
</style>

<div id="createCommunityDonor" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h1 class="modal-title fs-5">
                    Create New Community / Compound / Town Donor
                </h1>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close">
                </button>
            </div>

            <form
                method="POST"
                enctype="multipart/form-data"
                id="communityDonorForm"
                action="{{ url('community-donor') }}">

                @csrf

                <div class="modal-body">
                    <div class="row">

                        {{-- Location validation --}}
                        <div class="col-12">
                            <div id="community_compound_error" class="text-danger"></div>
                        </div>

                        {{-- Location Type --}}
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">
                                    Location Type
                                </label>

                                <select
                                    name="location_type"
                                    class="selectpicker form-control"
                                    id="selectedLocationType"
                                    required>

                                    <option value="" disabled selected>
                                        Choose one...
                                    </option>

                                    <option value="community">
                                        Community / Compound
                                    </option>

                                    <option value="town">
                                        Town
                                    </option>
                                </select>
                            </fieldset>

                            <div id="location_type_error" class="text-danger"></div>
                        </div>

                        {{-- Community --}}
                        <div
                            class="col-xl-6 col-lg-6 col-md-6 community-location-fields"
                            style="display: none;">

                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">
                                    Community
                                </label>

                                <select
                                    name="community_id"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    id="selectedCommunity">

                                    <option value="" disabled selected>
                                        Choose one...
                                    </option>

                                    @foreach($communities as $community)
                                        <option value="{{ $community->id }}">
                                            {{ $community->english_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>
                        </div>

                        {{-- Compound --}}
                        <div
                            class="col-xl-6 col-lg-6 col-md-6 community-location-fields"
                            style="display: none;">

                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">
                                    Compound
                                </label>

                                <select
                                    name="compound_id"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    id="selectedCompound"
                                    disabled>

                                    <option value="" disabled selected>
                                        Choose one...
                                    </option>
                                </select>
                            </fieldset>
                        </div>

                        {{-- Town --}}
                        <div
                            class="col-xl-6 col-lg-6 col-md-6 town-location-field"
                            style="display: none;">

                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">
                                    Town
                                </label>

                                <select
                                    name="town_id"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    id="selectedTown">

                                    <option value="" disabled selected>
                                        Choose one...
                                    </option>

                                    @foreach($towns as $town)
                                        <option value="{{ $town->id }}">
                                            {{ $town->english_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>
                        </div>

                        {{-- Service --}}
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">
                                    Service Type
                                </label>

                                <select
                                    name="service_id"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    id="serviceSelected">

                                    <option value="" disabled selected>
                                        Choose one...
                                    </option>

                                    @foreach($services as $service)
                                        <option value="{{ $service->id }}">
                                            {{ $service->service_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>

                            <div id="service_id_error" class="text-danger"></div>
                        </div>

                        {{-- Donors --}}
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class="col-md-12 control-label">
                                    Donor
                                </label>

                                <select
                                    name="donor_id[]"
                                    class="selectpicker form-control"
                                    data-live-search="true"
                                    multiple
                                    id="donorsSelected">

                                    @foreach($donors as $donor)
                                        <option value="{{ $donor->id }}">
                                            {{ $donor->donor_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </fieldset>

                            <div id="donor_id_error" class="text-danger"></div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Save changes
                    </button>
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
        $('#selectedLocationType').on('change', function () {
            const locationType = $(this).val();

            $('#community_compound_error').empty();
            $('#location_type_error').empty();

            if (locationType === 'community') {
                $('.community-location-fields').show();
                $('.town-location-field').hide();

                $('#selectedTown').val('');
                $('#selectedTown').selectpicker('refresh');
            }

            if (locationType === 'town') {
                $('.community-location-fields').hide();
                $('.town-location-field').show();

                $('#selectedCommunity').val('');
                $('#selectedCommunity').selectpicker('refresh');

                $('#selectedCompound')
                    .html('<option value="" disabled selected>Choose one...</option>')
                    .prop('disabled', true);

                $('#selectedCompound').selectpicker('refresh');
            }
        });


        /*
         * Load compounds based on selected community
         */
        $(document).on('change', '#selectedCommunity', function () {
            const communityId = $(this).val();

            if (!communityId) {
                return;
            }

            $.ajax({
                url: "{{ url('community-compound/get_by_community') }}/" + communityId,
                method: 'GET',

                success: function (data) {
                    const compoundSelect = $('#selectedCompound');

                    compoundSelect.prop('disabled', false);
                    compoundSelect.html(data.htmlCompounds);
                    compoundSelect.selectpicker('refresh');
                },

                error: function (xhr) {
                    console.error(xhr.responseText);
                }
            });
        });


        /*
         * Validate form
         */
        $('#communityDonorForm').on('submit', function (event) {
            event.preventDefault();

            const locationType = $('#selectedLocationType').val();
            const communityValue = $('#selectedCommunity').val();
            const townValue = $('#selectedTown').val();
            const serviceValue = $('#serviceSelected').val();
            const donorValue = $('#donorsSelected').val();

            let isValid = true;

            $('#location_type_error').empty();
            $('#community_compound_error').empty();
            $('#service_id_error').empty();
            $('#donor_id_error').empty();

            if (!locationType) {
                $('#location_type_error').html(
                    'Please select a location type!'
                );

                isValid = false;
            }

            if (
                locationType === 'community' &&
                !communityValue
            ) {
                $('#community_compound_error').html(
                    'Please select a community!'
                );

                isValid = false;
            }

            if (
                locationType === 'town' &&
                !townValue
            ) {
                $('#community_compound_error').html(
                    'Please select a town!'
                );

                isValid = false;
            }

            if (!serviceValue) {
                $('#service_id_error').html(
                    'Please select a service!'
                );

                isValid = false;
            }

            if (!donorValue || donorValue.length === 0) {
                $('#donor_id_error').html(
                    'Please select at least one donor!'
                );

                isValid = false;
            }

            if (!isValid) {
                return false;
            }

            this.submit();
        });


        /*
         * Reset modal when closed
         */
        $('#createCommunityDonor').on('hidden.bs.modal', function () {
            const form = $('#communityDonorForm')[0];

            form.reset();

            $('.community-location-fields').hide();
            $('.town-location-field').hide();

            $('#selectedCompound')
                .html('<option value="" disabled selected>Choose one...</option>')
                .prop('disabled', true);

            $('.selectpicker').selectpicker('refresh');

            $('#location_type_error').empty();
            $('#community_compound_error').empty();
            $('#service_id_error').empty();
            $('#donor_id_error').empty();
        });

    });
</script>