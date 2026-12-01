


<form id="SamplingForm" method="POST" action="{{ $samplingStoreUrl ?? url('agriculture-sampling/store/' . $holder->id) }}">
    @csrf
    
    <div class="table-responsive">
        <table  id="samplingTableData" class="table table-bordered table-sm text-center feeding-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Ph</th>
                    <th>EC/ms</th>
                    <th>TDS/ppm</th>
                    <th>turbidity /NTU</th>
                    <th>colony</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        <input type="date" name="date[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <input type="number" step="0.01" name="ph[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <input type="number" step="0.01" name="ec[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <input type="number" step="0.01" name="tds[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <input type="number" step="0.01" name="turbidity[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <input type="number" step="0.01" name="colony[]" class="form-control form-control-sm">
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <button type="submit" class="btn btn-success">
        Save Sampling
    </button>
</form>
<hr>

<h5>Saved Samplings</h5>

<div class="table-responsive">
    <table id="samplingTable" class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Date</th>
                <th>Ph</th>
                <th>EC/ms</th>
                <th>TDS/ppm</th>
                <th>turbidity /NTU</th>
                <th>colony</th>
                <th>Options</th>
            </tr>
        </thead>
        <tbody>
            @foreach($holder->waterQualities as $quality)
            <tr id="sampling-row-{{ $quality->id }}">
                <td>{{ $quality->date }}</td>
                <td>{{ $quality->ph }}</td>
                <td>{{ $quality->ec }}</td>
                <td>{{ $quality->tds }}</td>
                <td>{{ $quality->turbidity }}</td>
                <td>{{ $quality->colony }}</td>
                <td>
                    <a href="#"
                    class="text-primary me-2"
                    onclick="editSampling({{ $quality->id }}); return false;">
                        <i class="fa-solid fa-pen"></i>
                    </a>

                    <a href="#"
                    class="text-danger"
                    onclick="deleteSampling({{ $quality->id }}); return false;">
                        <i class="fa-solid fa-trash"></i>
                    </a>
                </td>
            </tr>
        @endforeach
        </tbody>

            
        </table>
    </div>
    <div id="samplingPagination" class="d-flex justify-content-between align-items-center mt-2">
    <span id="samplingPageInfo" class="text-muted small"></span>

    <div>
        <button type="button"
                class="btn btn-sm btn-outline-secondary"
                id="samplingPrevBtn">
            Prev
        </button>

        <button type="button"
                class="btn btn-sm btn-outline-secondary"
                id="samplingNextBtn">
            Next
        </button>
    </div>
</div>


<hr>




</div>
