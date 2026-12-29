{{--
    Edit windows shared by the installed-camera edit and details pages. Include it outside any <form>.
    - Installed camera models: rows of #communityCameraTable (tr.communityCameraTypesRow with data-* attributes)
      get edit and delete.
    - Added cameras: draws #cameraAdditionsTable from $cameraAdditionRows; add, edit and delete save at once.
    Needs: $cameraCommunity, $cameraAdditionRows, $additionDonors, $cameras, $nvrCameras, $canEdit.
--}}

@if($canEdit)
{{-- Edit one installed camera model --}}
<div class="modal fade" id="editCameraModal" tabindex="-1" aria-labelledby="editCameraModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCameraModalLabel">Edit installed camera</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCameraForm" class="emx-form">
                <div class="modal-body">
                    <input type="hidden" id="editCameraId" />
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="editCameraNumber"># of cameras</label>
                            <input type="number" class="form-control" id="editCameraNumber" min="0" required />
                        </div>
                        <div class="col-md-6">
                            <label for="editCameraSdCard">SD card number</label>
                            <input type="text" class="form-control" id="editCameraSdCard" />
                        </div>
                        <div class="col-md-6">
                            <label for="editCameraBase">Camera base number</label>
                            <input type="text" class="form-control" id="editCameraBase" />
                        </div>
                        <div class="col-md-6">
                            <label for="editCameraCable">Internet cable (m)</label>
                            <input type="number" step="0.1" min="0" class="form-control" id="editCameraCable" />
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Add / edit one camera addition --}}
<div class="modal fade" id="cameraAdditionModal" tabindex="-1" aria-labelledby="cameraAdditionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cameraAdditionModalLabel">Added cameras</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="cameraAdditionForm" class="emx-form">
                <div class="modal-body">
                    <input type="hidden" id="additionId" />
                    <input type="hidden" id="additionCompoundId" />
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="additionDate">Date of addition</label>
                            <input type="date" class="form-control" id="additionDate" required />
                        </div>
                        <div class="col-md-6">
                            <label for="additionCameraId">Camera model</label>
                            <select class="form-select" id="additionCameraId" required>
                                <option value="" disabled selected>Choose one...</option>
                                @foreach($cameras as $camera)
                                    <option value="{{ $camera->id }}">{{ $camera->model }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="additionNumber"># of cameras</label>
                            <input type="number" class="form-control" id="additionNumber" min="0" required />
                        </div>
                        <div class="col-md-6">
                            <label for="additionSdCard">SD card number</label>
                            <input type="number" class="form-control" id="additionSdCard" />
                        </div>
                        <div class="col-md-6">
                            <label for="additionNvrId">NVR model (optional)</label>
                            <select class="form-select" id="additionNvrId">
                                <option value="">None</option>
                                @foreach($nvrCameras as $nvrCamera)
                                    <option value="{{ $nvrCamera->id }}">{{ $nvrCamera->model }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="additionNvrNumber"># of NVRs</label>
                            <input type="number" class="form-control" id="additionNvrNumber" min="0" />
                        </div>
                        <div class="col-12">
                            <label for="additionDonorIds">Donors</label>
                            <select class="selectpicker form-control" id="additionDonorIds"
                                multiple data-live-search="true" title="Choose donors...">
                                @foreach($additionDonors as $donor)
                                    <option value="{{ $donor->id }}">{{ $donor->donor_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="additionNotes">Notes</label>
                            <textarea class="form-control" id="additionNotes" rows="3" style="resize: vertical"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
$(function () {

    var canEdit = @json((bool) $canEdit);
    var csrfToken = '{{ csrf_token() }}';

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    // Confirm, call a delete route, then run onDone
    function confirmDelete(title, url, method, id, onDone) {
        Swal.fire({
            icon: 'warning', title: title,
            showDenyButton: true, confirmButtonText: 'Confirm'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: url, type: method,
                data: {id: id, _token: csrfToken},
                success: function (response) {
                    if (response.success == 1) {
                        Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'});
                        onDone();
                    } else {
                        Swal.fire({icon: 'error', title: response.msg || 'Delete failed'});
                    }
                }
            });
        });
    }

    // ---- Installed camera models ----
    if (canEdit) {
        $('#communityCameraTable').on('click', '.updateCommunityCamera', function () {
            var $tr = $(this).closest('tr');
            $('#editCameraId').val($tr.attr('data-id'));
            $('#editCameraNumber').val($tr.attr('data-number'));
            $('#editCameraSdCard').val($tr.attr('data-sd-card'));
            $('#editCameraBase').val($tr.attr('data-camera-base'));
            $('#editCameraCable').val($tr.attr('data-internet-cable-number'));
            $('#editCameraModal').modal('show');
        });

        $('#editCameraForm').on('submit', function (e) {
            e.preventDefault();
            var $submit = $(this).find('button[type="submit"]');
            var data = {
                id: $('#editCameraId').val(),
                number: $('#editCameraNumber').val(),
                sd_card_number: $('#editCameraSdCard').val(),
                camera_base_number: $('#editCameraBase').val(),
                internet_cable_number: $('#editCameraCable').val(),
                _token: csrfToken
            };

            $submit.prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: "{{ route('updateCommunityCamera') }}",
                data: data,
                success: function (response) {
                    if (response.success != 1) {
                        Swal.fire({icon: 'error', title: response.msg || 'Update failed'});
                        return;
                    }
                    var $row = $('#communityCameraTable tr[data-id="' + data.id + '"]');
                    $row.attr({
                        'data-number': data.number,
                        'data-sd-card': data.sd_card_number,
                        'data-camera-base': data.camera_base_number,
                        'data-internet-cable-number': data.internet_cable_number
                    });
                    $row.find('.js-number').text(data.number);
                    $row.find('.js-sd').text(data.sd_card_number || '-');
                    $row.find('.js-base').text(data.camera_base_number || '-');
                    $row.find('.js-cable').text(data.internet_cable_number || '-');

                    $('#editCameraModal').modal('hide');
                    Swal.fire({icon: 'success', title: response.msg || 'Camera updated', confirmButtonText: 'Okay!'});
                },
                error: function () {
                    Swal.fire({icon: 'error', title: 'Server error'});
                },
                complete: function () {
                    $submit.prop('disabled', false);
                }
            });
        });

        $('#communityCameraTable').on('click', '.deleteCommunityCamera', function () {
            var $row = $(this).closest('tr');
            confirmDelete('Are you sure you want to delete this installed camera?',
                "{{ route('deleteCommunityCamera') }}", 'get', $(this).data('id'), function () {
                    $row.fadeOut(600, function () { $row.remove(); });
                });
        });
    }

    // ---- Added cameras (camera_community_additions) ----
    var additionRows = @json($cameraAdditionRows);
    var cameraCommunityId = {{ $cameraCommunity->id }};
    var installationCompoundId = @json($cameraCommunity->compound_id);

    function renderAdditionRows() {
        additionRows.sort(function (a, b) {
            return String(b.date_of_addition || '').localeCompare(String(a.date_of_addition || ''));
        });

        var html = '';
        additionRows.forEach(function (row) {
            var nvr = row.nvr_model
                ? escapeHtml(row.nvr_model) + ' / ' + escapeHtml(row.number_of_nvr || 0)
                : '-';
            html += '<tr>' +
                '<td class="text-nowrap">' + escapeHtml(row.date_of_addition) + '</td>' +
                '<td>' + escapeHtml(row.camera_model || '-') + '</td>' +
                '<td>' + escapeHtml(row.number_of_cameras) + '</td>' +
                '<td>' + escapeHtml(row.sd_card_number || '-') + '</td>' +
                '<td>' + nvr + '</td>' +
                '<td>' + (row.donor_names.length
                    ? row.donor_names.map(function (n) { return '<span class="badge bg-label-primary me-1">' + escapeHtml(n) + '</span>'; }).join('')
                    : '<span class="text-muted">None</span>') + '</td>' +
                '<td>' + escapeHtml(row.notes || '') + '</td>' +
                (canEdit
                    ? '<td class="text-end text-nowrap">' +
                        '<a class="btn btn-sm editCameraAddition" data-id="' + row.id + '" title="Edit"><i class="fa fa-pen text-info"></i></a>' +
                        '<a class="btn btn-sm deleteCameraAddition" data-id="' + row.id + '" title="Delete"><i class="fa fa-trash text-danger"></i></a>' +
                      '</td>'
                    : '') +
            '</tr>';
        });

        $('#cameraAdditionsTable tbody').html(html);
        $('#cameraAdditionsTable').toggle(additionRows.length > 0);
        $('#noCameraAdditions').toggle(additionRows.length === 0);
    }

    renderAdditionRows();

    if (!canEdit) return;

    function openAdditionModal(row) {
        $('#cameraAdditionModalLabel').text(row ? 'Edit added cameras' : 'Add cameras');
        $('#additionId').val(row ? row.id : '');
        $('#additionCompoundId').val(row ? (row.compound_id || '') : (installationCompoundId || ''));
        $('#additionDate').val(row ? row.date_of_addition : '');
        $('#additionCameraId').val(row && row.camera_id ? String(row.camera_id) : '');
        $('#additionNumber').val(row ? row.number_of_cameras : '');
        $('#additionSdCard').val(row && row.sd_card_number != null ? row.sd_card_number : '');
        $('#additionNvrId').val(row && row.nvr_camera_id ? String(row.nvr_camera_id) : '');
        $('#additionNvrNumber').val(row && row.number_of_nvr ? row.number_of_nvr : '');
        $('#additionNotes').val(row && row.notes ? row.notes : '');
        $('#additionDonorIds').selectpicker('val', row ? row.donor_ids.map(String) : []);

        $('#cameraAdditionModal').modal('show');
    }

    $('#addCameraAdditionButton').on('click', function () {
        openAdditionModal(null);
    });

    $('#cameraAdditionsTable').on('click', '.editCameraAddition', function () {
        var id = $(this).data('id');
        var row = additionRows.find(function (r) { return r.id == id; });
        if (row) openAdditionModal(row);
    });

    $('#cameraAdditionForm').on('submit', function (e) {
        e.preventDefault();
        var $submit = $(this).find('button[type="submit"]');
        var id = $('#additionId').val();
        var isNew = !id;

        var data = {
            _token: csrfToken,
            _method: isNew ? 'POST' : 'PUT',
            camera_community_id: cameraCommunityId,
            compound_id: $('#additionCompoundId').val(),
            date_of_addition: $('#additionDate').val(),
            camera_id: $('#additionCameraId').val(),
            number_of_cameras: $('#additionNumber').val(),
            sd_card_number: $('#additionSdCard').val(),
            nvr_camera_id: $('#additionNvrId').val(),
            number_of_nvr: $('#additionNvrNumber').val(),
            notes: $('#additionNotes').val(),
            donor_ids: $('#additionDonorIds').val() || []
        };

        $submit.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: isNew ? "{{ route('camera-additions.store') }}" : "{{ url('camera-additions') }}/" + id,
            data: data,
            dataType: 'json',
            success: function (response) {
                if (response.success != 1) {
                    Swal.fire({icon: 'error', title: response.msg || 'Save failed'});
                    return;
                }

                var saved = response.addition;
                var index = additionRows.findIndex(function (r) { return r.id == saved.id; });
                if (index === -1) additionRows.push(saved); else additionRows[index] = saved;
                renderAdditionRows();

                $('#cameraAdditionModal').modal('hide');
                Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'});
            },
            error: function (xhr) {
                var errors = xhr.responseJSON && xhr.responseJSON.errors;
                var text = errors
                    ? Object.values(errors).map(function (m) { return m[0]; }).join('\n')
                    : 'Server error';
                Swal.fire({icon: 'error', title: 'Could not save', text: text});
            },
            complete: function () {
                $submit.prop('disabled', false);
            }
        });
    });

    $('#cameraAdditionsTable').on('click', '.deleteCameraAddition', function () {
        var id = $(this).data('id');
        confirmDelete('Are you sure you want to delete these added cameras?',
            "{{ route('camera-additions.destroy') }}", 'POST', id, function () {
                additionRows = additionRows.filter(function (r) { return r.id != id; });
                renderAdditionRows();
            });
    });
});
</script>
