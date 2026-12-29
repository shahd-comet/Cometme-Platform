{{-- Added cameras (camera_community_additions). Rows are drawn by partials/edit-windows from $cameraAdditionRows. --}}
<div class="card mb-4 emx-added" id="added-cameras">
    <div class="card-body">
        <div class="emx-head">
            <div class="emx-title">
                <span class="badge bg-label-success p-2"><i class="bx bx-plus-circle fs-5"></i></span>
                <h5 class="mb-0">Added cameras</h5>
            </div>
            @if($canEdit)
                <button type="button" class="btn btn-sm btn-outline-success" id="addCameraAdditionButton">
                    <i class="bx bx-plus me-1"></i> Add cameras
                </button>
            @endif
        </div>
        <p class="form-text mt-0">
            Cameras added after the installation. Each addition has its own donors.
            @if($canEdit) Changes here are saved as soon as you save them in their window. @endif
        </p>

        <div class="table-responsive">
            <table id="cameraAdditionsTable" class="table table-sm table-striped emx-table mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Camera model</th>
                        <th># of cameras</th>
                        <th>SD card</th>
                        <th>NVR</th>
                        <th>Donors</th>
                        <th>Notes</th>
                        @if($canEdit)<th></th>@endif
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <p id="noCameraAdditions" class="text-muted mb-0" style="display:none">No added cameras yet.</p>
    </div>
</div>
