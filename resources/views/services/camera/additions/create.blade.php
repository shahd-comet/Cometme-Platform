<style>

    label, input, select, textarea {

        display: block;

        width: 100%;

    }



    label, table {

        margin-top: 20px;

    }



    .form-table th, .form-table td {

        vertical-align: middle;

    }

</style>



<div id="createAddition" class="modal fade" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h1 class="modal-title fs-5">Add New Camera Addition</h1>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>



            <form method="POST" action="{{ route('camera-additions.store') }}">

                @csrf

                <div class="modal-body">

                    <table class="table table-bordered form-table">

                        <tr>

                            <th>Camera Community</th>

                            <td>

                                <select id="camera_community_id" name="camera_community_id" class="form-select" required>

                                    <option value="" selected disabled>Select Camera Community</option>

                                    @foreach($cameraCommunities as $cc)
    @php
        if ($cc->community_id) {
            $locationType = 'community';
        } elseif ($cc->repository_id) {
            $locationType = 'repository';
        } elseif ($cc->town_id) {
            $locationType = 'town';
        } elseif ($cc->greenhouse_id) {
            $locationType = 'greenhouse';
        } elseif ($cc->energy_system_id) {
            $locationType = 'energy_system';
        } else {
            $locationType = 'unknown';
        }
    @endphp

    <option
        value="{{ $cc->id }}"
        data-type="{{ $locationType }}"
        data-community="{{ $cc->community_id ?? '' }}"
        data-compound="{{ $cc->compound_id ?? '' }}"
    >
        @if($locationType === 'community')

            Community:
            {{ optional($cc->community)->english_name }}

            @if($cc->compound)
                - {{ $cc->compound->english_name }}
            @endif

        @elseif($locationType === 'repository')

            Repository:
            {{ optional($cc->repository)->name }}

        @elseif($locationType === 'town')

            Town:
            {{ optional($cc->town)->english_name }}

        @elseif($locationType === 'greenhouse')

            Green House:
            {{ $cc->greenhouse_name ?? 'N/A' }}

        @elseif($locationType === 'energy_system')

            Energy Room:
            {{ $cc->energy_system_name ?? 'N/A' }}

        @else

            Unknown Location

        @endif
    </option>
@endforeach
                                </select>

                            </td>

                        </tr>

                        <tr id="compound_row">

                            <th>Compound</th>

                            <td>

                                <select id="compound_id_select" name="compound_id" class="form-select">

                                    <option value="" selected disabled>Choose Compound...</option>

                                    @foreach($compounds as $compound)

                                        <option value="{{$compound->id}}" data-community="{{ $compound->community_id }}">

                                            {{$compound->english_name}}

                                        </option>

                                    @endforeach

                                </select>

                                <span id="compound_name_display" style="display:none;"></span>

                            </td>

                        </tr>



                        <tr>

                            <th>Date of Addition</th>

                            <td><input type="date" id="date_of_addition" name="date_of_addition" class="form-control" required></td>

                        </tr>



                        <tr>

                            <th>Number of Cameras</th>

                            <td><input type="number" id="number_of_cameras" name="number_of_cameras" class="form-control" min="0" required></td>

                        </tr>



                        <tr>

                            <th>SD Card Number</th>

                            <td><input type="number" id="sd_card_number" name="sd_card_number" class="form-control" placeholder="Enter SD Card Number"></td>

                        </tr>



                        <tr>

                            <th>Camera Type</th>

                            <td>

                                <select id="camera_id" name="camera_id" class="form-select" required>

                                    <option value="" selected disabled>Select Camera Type</option>

                                    @foreach($cameras as $camera)

                                        <option value="{{ $camera->id }}">{{ $camera->model }}</option>

                                    @endforeach

                                </select>

                            </td>

                        </tr>



                        <tr>

                            <th>NVR Camera (optional)</th>

                            <td>

                                <select id="nvr_camera_id" name="nvr_camera_id" class="form-select">

                                    <option value="" selected>None</option>

                                    @foreach($nvrs as $nvr)

                                        <option value="{{ $nvr->id }}">{{ $nvr->model }}</option>

                                    @endforeach

                                </select>

                            </td>

                        </tr>



                        <tr>

                            <th>Number of NVRs</th>

                            <td><input type="number" id="number_of_nvr" name="number_of_nvr" class="form-control" min="0"></td>

                        </tr>



                        <tr>

                            <th>Notes (optional)</th>

                            <td><textarea id="notes" name="notes" class="form-control" rows="3"></textarea></td>

                        </tr>

                        <tr>

                            <th>Donors (optional)</th>

                            <td>

                                <select id="donor_ids" name="donor_ids[]" class="form-select" multiple>

                                    @foreach($donors as $donor)

                                        <option value="{{ $donor->id }}">{{ $donor->donor_name }}</option>

                                    @endforeach

                                </select>

                                <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple donors</small>

                            </td>

                        </tr>

                    </table>

                </div>



                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

                    <button type="submit" class="btn btn-primary">Save Addition</button>

                </div>

            </form>

        </div>

    </div>

</div>



<script>
document.addEventListener('DOMContentLoaded', function () {
    const locationSelect =
        document.getElementById('camera_community_id');

    const compoundRow =
        document.getElementById('compound_row');

    const compoundSelect =
        document.getElementById('compound_id_select');

    function updateLocationFields() {
        const selectedOption =
            locationSelect.options[locationSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            compoundRow.style.display = 'none';
            compoundSelect.value = '';
            compoundSelect.disabled = true;
            return;
        }

        const locationType =
            selectedOption.getAttribute('data-type');

        const communityId =
            selectedOption.getAttribute('data-community');

        const selectedCompoundId =
            selectedOption.getAttribute('data-compound');

        if (locationType !== 'community') {
            compoundRow.style.display = 'none';
            compoundSelect.value = '';
            compoundSelect.disabled = true;
            return;
        }

        let hasCompounds = false;

        Array.from(compoundSelect.options).forEach(function (option) {
            if (!option.value) {
                option.style.display = '';
                return;
            }

            const belongsToCommunity =
                option.getAttribute('data-community') === communityId;

            option.style.display =
                belongsToCommunity ? '' : 'none';

            if (belongsToCommunity) {
                hasCompounds = true;
            }
        });

        if (!hasCompounds) {
            compoundRow.style.display = 'none';
            compoundSelect.value = '';
            compoundSelect.disabled = true;
            return;
        }

        compoundRow.style.display = '';
        compoundSelect.disabled = false;

        if (selectedCompoundId) {
            compoundSelect.value = selectedCompoundId;
        } else {
            compoundSelect.value = '';
        }
    }

    locationSelect.addEventListener(
        'change',
        updateLocationFields
    );

    updateLocationFields();
});
</script>

