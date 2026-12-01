@php
    $energySystemStatuses = $energySystemStatuses
        ?? \Illuminate\Support\Facades\DB::table('energy_system_statuses')
            ->orderBy('id', 'ASC')
            ->get();
    $energySystems = $energySystems
        ?? \Illuminate\Support\Facades\DB::table('energy_systems')->orderBy('id')->get();
@endphp
<template id="miscHouseholdConfirmationTemplate">
    <div class="misc-household-confirmation" style="text-align:left;">
        <p>Would You Like to Start With:</p>
        <div style="margin-top:8px;">
            <label style="display:block; margin-bottom:6px;"><input type="radio" name="meterOption" value="meter" checked> &nbsp;Meter</label>
            <label style="display:block;"><input type="radio" name="meterOption" value="no_meter"> &nbsp;No meter</label>
        </div>
        <div id="energySystemStatusWrapper" style="margin-top:16px;">
            <label for="energySystemStatus" style="display:block; margin-bottom:6px;">
                Energy System Status
            </label>
            <select id="energySystemStatus" class="form-control" style="width:100%;">
                <option value="">Choose one...</option>
                @foreach($energySystemStatuses as $energySystemStatus)
                    <option value="{{ $energySystemStatus->id }}">
                        {{ $energySystemStatus->name ?? $energySystemStatus->status }}
                    </option>
                @endforeach
            </select>
        </div>
        <div id="energySystemWrapper" style="margin-top:16px;">
            <label for="energySystem" style="display:block; margin-bottom:6px;">Energy System</label>
            <select id="energySystem" class="form-control" style="width:100%;">
                @forelse($energySystems as $energySystem)
                    @if($loop->first)
                        <option value="">Choose one...</option>
                    @endif
                    <option value="{{ $energySystem->id }}">
                        {{ $energySystem->name ?? $energySystem->system ?? $energySystem->energy_system ?? ('System #' . $energySystem->id) }}
                    </option>
                @empty
                    <option value="">No energy systems available</option>
                @endforelse
            </select>
        </div>
    </div>
</template>
<script type="text/javascript">
    $(function () {
        // Named routes / URLs used by handlers
        var deleteHouseholdUrl = "{{ route('deleteEnergyRequest') }}";
        var moveMISCHouseholdUrl = "{{ route('moveMISCHousehold') }}";
        var moveMISCPublicUrl = "{{ route('moveMISCPublic') }}";
        var backMISCHouseholdUrl = "{{ route('backMISCHousehold') }}";
        var backMISCPublicUrl = "{{ route('backMISCPublic') }}";
        var notesMISCHouseholdUrl = "{{ route('notesMISCHousehold') }}";
        var notesMISCPublicUrl = "{{ route('notesMISCPublic') }}";
        function redrawAllTables() {
            var tables = ['.data-table-initial-households', '.data-table-ac-households', '.data-table-requested-households', '.data-table-confirmed-households', '.data-table-ac-completed-households', '.data-table-served-households', '.data-table-progress-households', '.data-table-misc-households'];
            tables.forEach(function(selector) {
                if ($.fn.DataTable.isDataTable(selector)) {
                    $(selector).DataTable().draw(false);
                }
            });
        }
        function getResourceBaseFromTable(tableId) {
            switch(tableId) {
                case 'initialHouseholdsTable': return 'initial-household';
                case 'acHouseholdsTable': return 'household';
                case 'requestedHouseholdsTable': return 'requested-household';
                case 'confirmedHouseholdsTable': return 'misc-household';
                case 'acCompletedHouseholdsTable': return 'progress-household';
                case 'servedHouseholdsTable': return 'served-household';
                case 'progressHouseholdsTable': return 'progress-household';
                default: return 'household';
            }
        }
        // Edit / Update handlers: open edit page for the correct resource
        $(document).on('click', '.updateHousehold, .updateAcHousehold', function() {
            var id = $(this).data('id');
            var tableId = $(this).closest('table').attr('id');
            var base = getResourceBaseFromTable(tableId);
            // request editpage then open edit route
            $.ajax({
                url: base + '/' + id + '/editpage',
                type: 'get',
                dataType: 'json',
                success: function(response) {
                    window.open('/' + base + '/' + id + '/edit', '_self');
                },
                error: function() {
                    // fallback to household editpage
                    $.ajax({
                        url: 'household/' + id + '/editpage',
                        type: 'get',
                        dataType: 'json',
                        success: function(response) {
                            window.open('/household/' + id + '/edit', '_self');
                        }
                    });
                }
            });
        });
        // Details modal handler (uses household show endpoint)
        $(document).on('click', '.detailsHouseholdButton', function() {
            var id = $(this).data('id');
            $.ajax({
                url: 'household/' + id,
                type: 'get',
                dataType: 'json',
                success: function(response) {
                    // clear and populate modal fields (same IDs as other household detail blades)
                    $('#householdModalTitle').html(response['household'].english_name || '');
                    $('#englishNameHousehold').html(response['household'].english_name || '');
                    $('#arabicNameHousehold').html(response['household'].arabic_name || '');
                    $('#communityHousehold').html((response['community'] && response['community'].english_name) || '');
                    if(response['profession']) $('#professionHousehold').html(response['profession'].profession_name);
                    $('#numberOfMaleHousehold').html(response['household'].number_of_male || '');
                    $('#numberOfFemaleHousehold').html(response['household'].number_of_female || '');
                    $('#numberOfChildrenHousehold').html(response['household'].number_of_children || '');
                    $('#numberOfAdultsHousehold').html(response['household'].number_of_adults || '');
                    $('#phoneNumberHousehold').html(response['household'].phone_number || '');
                    $('#energyServiceHousehold').html(response['household'].energy_service || '');
                    $('#energyMeterHousehold').html(response['household'].energy_meter || '');
                    $('#waterServiceHousehold').html(response['household'].water_service || '');
                    $('#energyStatusHousehold').html((response['status'] && response['status'].status) || '');
                    $('#numberOfCistern').html('');
                    if(response['cistern']) {
                        $('#numberOfCistern').html(response['cistern'].number_of_cisterns || '');
                        $('#volumeCistern').html(response['cistern'].volume_of_cisterns || '');
                        $('#depthCistern').html(response['cistern'].depth_of_cisterns || '');
                        $('#sharedCistern').html(response['cistern'].shared_cisterns || '');
                        $('#distanceCistern').html(response['cistern'].distance_from_house || '');
                    }
                    $('#herdSize').html(response['household'].size_of_herd || '');
                    $('#numberOfStructures').html('');
                    if(response['structure']) {
                        $('#numberOfStructures').html(response['structure'].number_of_structures || '');
                        $('#numberOfkitchens').html(response['structure'].number_of_kitchens || '');
                        $('#numberOfShelters').html(response['structure'].number_of_animal_shelters || '');
                    }
                    if(response['communityHousehold']) {
                        $('#izbih').html(response['communityHousehold'].is_there_izbih || '');
                        $('#houseInTown').html(response['communityHousehold'].is_there_house_in_town || '');
                        $('#howLong').html(response['communityHousehold'].how_long || '');
                        $('#lengthOfStay').html(response['communityHousehold'].length_of_stay || '');
                    }
                    $('#energySourceHousehold').html(response['household'].electricity_source || '');
                    $('#energySourceSharedHousehold').html(response['household'].electricity_source_shared || '');
                    $('#notesHousehold').html(response['household'].notes || '');
                }
            });
        });
        // Delete handlers
        // Delete handlers
$(document).on('click', '.deleteHousehold, .deleteAcHousehold', function() {
    var id = $(this).data('id');
    var tableId = $(this).closest('table').attr('id');
    // Requested tab delete
    if (tableId === 'requestedHouseholdsTable') {
        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to remove this requested household?',
            input: 'textarea',
            inputPlaceholder: 'Enter delete reason...',
            inputValidator: (value) => {
                if (!value || value.trim() === '') {
                    return 'Reason is required!';
                }
            },
            showCancelButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: "{{ route('deleteEnergyRequest') }}",
                type: 'get',
                data: {
                    id: id,
                    reason: result.value
                },
                success: function(response) {
                    if (response.success == 1) {
                        Swal.fire({
                            icon: 'success',
                            title: response.msg,
                            confirmButtonText: 'Okay!'
                        }).then(() => {
                            if ($.fn.DataTable.isDataTable('#requestedHouseholdsTable')) {
                                $('#requestedHouseholdsTable').DataTable().ajax.reload(null, false);
                            }
                            if ($.fn.DataTable.isDataTable('#energyDeletedRequestTable')) {
                                $('#energyDeletedRequestTable').DataTable().ajax.reload(null, false);
                            }
                        });
                    } else {
                        Swal.fire('Error', response.msg || 'Invalid ID.', 'error');
                    }
                }
            });
        });
        return;
    }
    // Other tabs delete
    Swal.fire({
        icon: 'warning',
        title: 'Are you sure you want to delete this household?',
        showDenyButton: true,
        confirmButtonText: 'Confirm'
    }).then((result) => {
        if(result.isConfirmed) {
            $.ajax({
                url: deleteHouseholdUrl,
                type: 'get',
                data: {
                    id: id,
                    reason: 'No reason provided'
                },
                success: function(response) {
                    if(response.success == 1) {
                        Swal.fire({
                            icon: 'success',
                            title: response.msg,
                            confirmButtonText: 'Okay!'
                        }).then(() => {
                            redrawAllTables();
                        });
                    } else {
                        alert('Invalid ID.');
                    }
                }
            });
        }
    });
});
        // MISC actions: move, back, notes for households and publics
        $(document).on('change', '.misc-household-confirmation input[name="meterOption"]', function () {
            var confirmation = $(this).closest('.misc-household-confirmation');
            var withMeter = this.value === 'meter';

            confirmation.find('#energySystemStatusWrapper, #energySystemWrapper').toggle(withMeter);
            if (!withMeter) {
                confirmation.find('#energySystemStatus, #energySystem').val('');
            }
        });

        $(document).on('click', '.moveMISCHousehold', function() {
            var id = $(this).data('id');
            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to start working?',
                html: document.getElementById('miscHouseholdConfirmationTemplate').innerHTML,
                showDenyButton: true,
                confirmButtonText: 'Confirm',
                preConfirm: function() {
                    var el = document.querySelector('input[name="meterOption"]:checked');
                    var meterChoice = el ? el.value : null;
                    var energySystemStatusId = document.getElementById('energySystemStatus').value;
                    var energySystemId = document.getElementById('energySystem').value;
                    if (meterChoice === 'meter' && !energySystemStatusId) {
                        Swal.showValidationMessage('Please choose the Energy System Status.');
                        return false;
                    }
                    if (meterChoice === 'meter' && !energySystemId) {
                        Swal.showValidationMessage('Please choose the Energy System.');
                        return false;
                    }
                    return {
                        meter_option: meterChoice,
                        energy_system_status_id: meterChoice === 'meter'
                            ? energySystemStatusId
                            : null,
                        energy_system_id: meterChoice === 'meter' ? energySystemId : null
                    };
                }
            }).then((result) => {
                if(result.isConfirmed) {
                    var selectedValues = result.value || {};
                    $.ajax({
                        url: moveMISCHouseholdUrl,
                        type: 'get',
                        data: {
                            id: id,
                            meter_option: selectedValues.meter_option || '',
                            energy_system_status_id: selectedValues.energy_system_status_id || null,
                            energy_system_id: selectedValues.energy_system_id || null
                        },
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(() => redrawAllTables());
                            }
                        }
                    });
                }
            });
        });
        $(document).on('click', '.moveMISCPublic', function() {
            var id = $(this).data('id');
            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to start working?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: moveMISCPublicUrl,
                        type: 'get',
                        data: {id: id},
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(() => redrawAllTables());
                            }
                        }
                    });
                }
            });
        });
        $(document).on('click', '.backMISCHousehold', function() {
            var id = $(this).data('id');
            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to back this to requested list?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: backMISCHouseholdUrl,
                        type: 'get',
                        data: {id: id},
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(() => redrawAllTables());
                            }
                        }
                    });
                }
            });
        });
        $(document).on('click', '.backMISCPublic', function() {
            var id = $(this).data('id');
            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to back this to requested list?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: backMISCPublicUrl,
                        type: 'get',
                        data: {id: id},
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(() => redrawAllTables());
                            }
                        }
                    });
                }
            });
        });
        // Notes (Swal textarea)
        $(document).on('click', '.notesMISCHousehold', function () {
            var id = $(this).data('id');
            var currentRow = $(this).closest('tr');
            var table = $(currentRow).closest('table');
            var existingNote = '';
            try { existingNote = table.DataTable().row(currentRow).data().confirmation_notes || ''; } catch(e) {}
            Swal.fire({
                title: 'Edit Note',
                input: 'textarea',
                inputValue: existingNote,
                inputPlaceholder: 'Type your note here...',
                showCancelButton: true,
                confirmButtonText: 'Save Note'
            }).then((result) => {
                if (result.isConfirmed) {
                    var note = result.value;
                    if (!note || note.trim() === "") {
                        Swal.fire('Note cannot be empty.', '', 'error');
                        return;
                    }
                    $.ajax({
                        url: notesMISCHouseholdUrl,
                        type: 'GET',
                        data: { id: id, note: note },
                        success: function (response) {
                            if (response.success == 1) {
                                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(() => redrawAllTables());
                            } else {
                                Swal.fire('Failed to save note.', '', 'error');
                            }
                        },
                        error: function () { Swal.fire('Server error. Please try again.', '', 'error'); }
                    });
                }
            });
        });
        $(document).on('click', '.notesMISCPublic', function () {
            var id = $(this).data('id');
            var currentRow = $(this).closest('tr');
            var table = $(currentRow).closest('table');
            var existingNote = '';
            try { existingNote = table.DataTable().row(currentRow).data().confirmation_notes || ''; } catch(e) {}
            Swal.fire({
                title: 'Edit Note',
                input: 'textarea',
                inputValue: existingNote,
                inputPlaceholder: 'Type your note here...',
                showCancelButton: true,
                confirmButtonText: 'Save Note'
            }).then((result) => {
                if (result.isConfirmed) {
                    var note = result.value;
                    if (!note || note.trim() === "") {
                        Swal.fire('Note cannot be empty.', '', 'error');
                        return;
                    }
                    $.ajax({
                        url: notesMISCPublicUrl,
                        type: 'GET',
                        data: { id: id, note: note },
                        success: function (response) {
                            if (response.success == 1) {
                                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(() => redrawAllTables());
                            } else {
                                Swal.fire('Failed to save note.', '', 'error');
                            }
                        },
                        error: function () { Swal.fire('Server error. Please try again.', '', 'error'); }
                    });
                }
            });
        });
    });
</script>
