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



<div id="createReplacement" class="modal fade" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h1 class="modal-title fs-5">Add New Camera Replacement</h1>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>



            <form method="POST" action="{{ route('replacement.store') }}">

                @csrf

                <div class="modal-body">

                    <table class="table table-bordered form-table">

                    <tr>
                        <th>Camera Location</th>

                        <td>
                            <select
                                id="replacement_camera_community_id"
                                name="camera_community_id"
                                class="form-select"
                                required
                            >
                                <option value="" selected disabled>
                                    Select Camera Location
                                </option>

                                @foreach($cameraCommunities as $cc)
                                    @php
                                        if ($cc->community_id) {
                                            $locationType = 'community';

                                            $locationName =
                                                'Community: ' .
                                                optional($cc->community)->english_name;

                                            if ($cc->compound) {
                                                $locationName .=
                                                    ' - ' .
                                                    $cc->compound->english_name;
                                            }
                                        } elseif ($cc->repository_id) {
                                            $locationType = 'repository';

                                            $locationName =
                                                'Repository: ' .
                                                optional($cc->repository)->name;
                                        } elseif ($cc->town_id) {
                                            $locationType = 'town';

                                            $locationName =
                                                'Town: ' .
                                                optional($cc->town)->english_name;
                                        } elseif ($cc->greenhouse_id) {
                                            $locationType = 'greenhouse';

                                            $locationName =
                                                'Green House: ' .
                                                ($cc->greenhouse_name ?? 'N/A');
                                        } elseif ($cc->energy_system_id) {
                                            $locationType = 'energy_system';

                                            $locationName =
                                                'Energy Room: ' .
                                                ($cc->energy_system_name ?? 'N/A');
                                        } else {
                                            $locationType = 'unknown';
                                            $locationName = 'Unknown Location';
                                        }
                                    @endphp

                                    <option
                                        value="{{ $cc->id }}"
                                        data-type="{{ $locationType }}"
                                        data-community="{{ $cc->community_id ?? '' }}"
                                        data-compound="{{ $cc->compound_id ?? '' }}"
                                    >
                                        {{ $locationName }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr id="replacement_compound_row" style="display: none;">
                        <th>Compound</th>

                        <td>
                            <select
                                id="replacement_compound_id"
                                name="compound_id"
                                class="form-select"
                                disabled
                            >
                                <option value="" selected>
                                    Choose Compound...
                                </option>

                                @foreach($compounds as $compound)
                                    <option
                                        value="{{ $compound->id }}"
                                        data-community="{{ $compound->community_id }}"
                                    >
                                        {{ $compound->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>



                        <tr>

                            <th>Date of Replacement</th>

                            <td><input type="date" id="date_of_replacement" name="date_of_replacement" class="form-control" required></td>

                        </tr>



                        <tr>

                            <th>Number of Damaged Cameras</th>

                            <td><input type="number" id="damaged_camera_count" name="damaged_camera_count" class="form-control" min="0" required></td>

                        </tr>



                        <tr>

                            <th>Number of New Cameras</th>

                            <td><input type="number" id="new_camera_count" name="new_camera_count" class="form-control" min="0" required></td>

                        </tr>



                        <tr>

                            <th>Number of Damaged SD Cards</th>

                            <td><input type="number" id="damaged_sd_card_count" name="damaged_sd_card_count" class="form-control" min="0" placeholder="Enter number of damaged SD cards"></td>

                        </tr>



                        <tr>

                            <th>Number of New SD Cards</th>

                            <td><input type="number" id="new_sd_card_count" name="new_sd_card_count" class="form-control" min="0" placeholder="Enter number of new SD cards"></td>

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

                                    @foreach($nvrCameras as $nvr)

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

                            <th>Incident Type</th>

                            <td>

                                <select id="camera_replacement_incident_id" name="camera_replacement_incident_id" class="form-select">

                                    <option value="" selected disabled>Select Incident Type</option>

                                    @foreach($cameraReplacementIncidents as $incident)

                                        <option value="{{ $incident->id }}">{{ $incident->english_name }}</option>

                                    @endforeach

                                </select>

                            </td>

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

                    <button type="submit" class="btn btn-primary">Save Replacement</button>

                </div>

            </form>

        </div>

    </div>

</div>



<script>
document.addEventListener('DOMContentLoaded', function () {
    const locationSelect = document.getElementById(
        'replacement_camera_community_id'
    );

    const compoundRow = document.getElementById(
        'replacement_compound_row'
    );

    const compoundSelect = document.getElementById(
        'replacement_compound_id'
    );

    if (!locationSelect || !compoundRow || !compoundSelect) {
        return;
    }

    function updateReplacementLocation() {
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
                option.getAttribute('data-community') ===
                communityId;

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
        updateReplacementLocation
    );

    updateReplacementLocation();
});
</script>

