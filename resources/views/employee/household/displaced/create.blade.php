<style>
    #createDisplacedHousehold label { display: block; margin-top: 0; margin-bottom: .35rem; font-weight: 500; }
    #createDisplacedHousehold .dhx-group { border: 1px solid rgba(133,146,163,.3); border-radius: .5rem; padding: 1rem; margin-bottom: 1rem; }
    #createDisplacedHousehold .dhx-group-old { border-left: 4px solid #ffab00; }
    #createDisplacedHousehold .dhx-group-new { border-left: 4px solid #71dd37; }
    #createDisplacedHousehold .dhx-group-title { display: flex; align-items: center; gap: .5rem; margin-bottom: .75rem; font-weight: 600; }
    #createDisplacedHousehold .dhx-error { color: #ff3e1d; font-size: .8rem; margin-top: .25rem; }
</style>

<div id="createDisplacedHousehold" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        {{-- The form IS the modal-content. Wrapping header/body/footer in a form inside
             .modal-content breaks the scrollable layout and hides the footer (Save button). --}}
        <form method="POST" enctype="multipart/form-data" id="displacedHouseholdForm"
            class="modal-content" action="{{ url('displaced-household') }}" novalidate>
            @csrf

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Add displaced families</h5>
                        <small class="text-muted">Pick the community they left, then who moved and where to.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">

                    {{-- Where from --}}
                    <div class="dhx-group dhx-group-old">
                        <div class="dhx-group-title">
                            <span class="badge bg-label-warning p-1"><i class="bx bx-home-alt"></i></span>
                            Where they left
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label>Old community</label>
                                <select class="selectpicker form-control" required data-live-search="true"
                                    id="communityDisplaced" name="old_community_id">
                                    <option value="" disabled selected>Choose one...</option>
                                    @foreach($communities as $community)
                                        <option value="{{ $community->id }}">{{ $community->english_name }}</option>
                                    @endforeach
                                </select>
                                <div id="old_community_id_error" class="dhx-error"></div>
                            </div>
                            <div class="col-md-6">
                                <label>Displaced households</label>
                                <select name="households[]" multiple id="selectedHousehold"
                                    class="selectpicker form-control" data-live-search="true"
                                    title="Choose a community first"></select>
                                <div class="form-text">
                                    "All households" marks the whole community as displaced.
                                </div>
                                <div id="households_error" class="dhx-error"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Where to --}}
                    <div class="dhx-group dhx-group-new">
                        <div class="dhx-group-title">
                            <span class="badge bg-label-success p-1"><i class="bx bx-map-pin"></i></span>
                            Where they went
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label>New community</label>
                                <select class="selectpicker form-control" data-live-search="true"
                                    name="new_community_id" id="newCommunityCreate">
                                    <option value="" disabled selected>Choose one...</option>
                                    @foreach($communities as $community)
                                        <option value="{{ $community->id }}"
                                            data-sub-region="{{ $community->sub_region_id }}">
                                            {{ $community->english_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Area</label>
                                <select name="area" class="form-select" required>
                                    <option value="" disabled selected>Choose one...</option>
                                    <option value="A">Area A</option>
                                    <option value="B">Area B</option>
                                    <option value="C">Area C</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Region</label>
                                <select class="selectpicker form-control" data-live-search="true"
                                    name="sub_region_id" id="subRegionCreate">
                                    <option value="" disabled selected>Choose one...</option>
                                    @foreach($subRegions as $subRegion)
                                        <option value="{{ $subRegion->id }}">{{ $subRegion->english_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Displacement --}}
                    <div class="dhx-group">
                        <div class="dhx-group-title">
                            <span class="badge bg-label-danger p-1"><i class="bx bx-error"></i></span>
                            Displacement
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label>Date of displacement</label>
                                <input type="date" name="displacement_date" class="form-control"
                                    max="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label>System retrieved</label>
                                <select class="form-select" name="system_retrieved" required>
                                    <option value="" selected>Not set</option>
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                    <option value="Destroyed">Destroyed</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label>Household status</label>
                                <select class="selectpicker form-control" data-live-search="true"
                                    name="displaced_household_status_id" required>
                                    <option value="" disabled selected>Choose one...</option>
                                    @foreach($displacedStatuses as $displacedStatus)
                                        <option value="{{ $displacedStatus->id }}">{{ $displacedStatus->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label>Notes</label>
                                <textarea name="notes" class="form-control" style="resize: vertical" rows="3"
                                    placeholder="Anything the team should know"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="displacedSaveButton">Save</button>
                </div>
        </form>
    </div>
</div>

<script>
    $(function () {
        var $community = $('#communityDisplaced');
        var $households = $('#selectedHousehold');

        // Load the households of the chosen community
        $(document).on('change', '#communityDisplaced', function () {
            $.ajax({
                url: "/displaced-household/get_household_by_community/" + $(this).val(),
                type: 'GET',
                dataType: 'json',
                success: function (response) {
                    $households.html(response.html);
                    // "Choose One..." is a single-select placeholder; in a multiple select it shows up as a selection.
                    $households.find('option[disabled]').remove();
                    $households.selectpicker('refresh');
                },
                error: function () {
                    $('#households_error').text('Could not load the households. Try again.');
                }
            });
        });

        // "All households" can't be combined with individual households
        $households.on('changed.bs.select', function () {
            var values = $households.val() || [];
            if (values.indexOf('all') !== -1 && values.length > 1) {
                $households.selectpicker('val', ['all']);
            }
        });

        $('#displacedHouseholdForm').on('submit', function (event) {
            var valid = true;
            var communityValue = $community.val();
            var householdValue = $households.val();

            $('#old_community_id_error, #households_error').empty();

            if (!communityValue) {
                $('#old_community_id_error').text('Select the old community.');
                valid = false;
            }

            if (!householdValue || householdValue.length === 0) {
                $('#households_error').text('Select at least one household.');
                valid = false;
            }

            // Native checks for the other required fields
            if (!this.checkValidity()) {
                this.reportValidity();
                valid = false;
            }

            if (!valid) {
                event.preventDefault();
                return;
            }

            // Stops double clicks from creating the same displacement twice
            $('#displacedSaveButton').prop('disabled', true).text('Saving...');
        });

        // Start clean every time the modal opens
        $('#createDisplacedHousehold').on('hidden.bs.modal', function () {
            $('#displacedHouseholdForm')[0].reset();
            $households.html('').selectpicker('refresh');
            $('.selectpicker').selectpicker('refresh');
            $('#newCommunityCreate, #subRegionCreate').selectpicker('refresh');
            $('#old_community_id_error, #households_error').empty();
            $('#displacedSaveButton').prop('disabled', false).text('Save');
        });

        // Automatically select the region based on the new community.
        $('#newCommunityCreate').on('changed.bs.select change', function () {

            var subRegionId = $(this).find('option:selected').data('sub-region') || '';

            $('#subRegionCreate').selectpicker('val', String(subRegionId));
        });
    });
</script>