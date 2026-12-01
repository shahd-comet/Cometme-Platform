@extends('layouts/layoutMaster')



@section('title', 'agriculture-system')



@include('layouts.all')



@section('content')

<style>
    .greenhouse-combined-icon {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    color: #28c76f;
}

.greenhouse-combined-icon .fa-house {
    font-size: 38px;
}

.greenhouse-combined-icon .fa-leaf {
    position: absolute;
    left: 50%;
    bottom: 7px;
    transform: translateX(-50%);

    font-size: 16px;
    color: #28c76f;
    background-color:#dff9ec;
    border-radius: 50%;
    padding: 2px;
}
    #agricultureTabs .nav-link { min-height: 44px; }
    .create-record-card { max-width: 360px; min-height: 205px; }
    .create-record-card .card-body { display:flex; flex-direction:column; align-items:center; justify-content:center; }
    .create-record-icon { font-size:38px; }
    .tab-table-title { background:#e7ebef; color:#566a7f; }
    .bg-label-success {
    background-color: rgba(40, 199, 111, 0.12);
}
</style>

<meta name="csrf-token" content="{{ csrf_token() }}">

<p>

<a class="btn btn-primary" data-toggle="collapse" href="#collapseAgricultureSystemVisualData" 

    role="button" aria-expanded="false" aria-controls="collapseAgricultureSystemVisualData">

    <i class="menu-icon tf-icons bx bx-show-alt"></i>

    Visualize Data

</a>

</p> 



<div class="collapse multi-collapse mb-4" id="collapseAgricultureSystemVisualData">

<div class="container mb-4">

    <div class="row">

        <div class="col-md-6">

            <div class="card">

                <div class="card-header">

                    <h5>System By Type</h5>

                </div>

                <div class="card-body">

                    <div id="AgricultureSystemTypeChart"></div>

                </div>

            </div>

        </div>

    </div> 

</div>

</div>

<h4 class="py-3 breadcrumb-wrapper mb-4">

<span class="text-muted fw-light">All </span> Agriculture Systems

</h4>



@if(session()->has('message'))

<div class="row">

    <div class="alert alert-success">

        {{ session()->get('message') }}

    </div>

</div>

@endif
@if ($errors->any())
<div class="alert alert-danger">
<ul class="mb-0">
@foreach ($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger">
{{ session('error') }}
</div>
@endif



@php
$activeTab = request('tab', 'systems');
@endphp

<div class="container">
    <div class="card my-2">

    <div class="card-header border-bottom ">
        <ul
            class="nav nav-tabs card-header-tabs "
            id="agricultureTabs"
            role="tablist"
        >
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link {{ $activeTab === 'systems' ? 'active' : '' }}"
                    id="systems-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#systems-content"
                    type="button"
                    role="tab"
                    aria-controls="systems-content"
                    aria-selected="{{ $activeTab === 'systems' ? 'true' : 'false' }}"
                >
                    <i class="fa-solid fa-seedling me-1"></i>
                    Agriculture Systems
                </button>
            </li>

            <li class="nav-item" role="presentation">
                <button
                    class="nav-link {{ $activeTab === 'greenhouses' ? 'active' : '' }}"
                    id="greenhouses-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#greenhouses-content"
                    type="button"
                    role="tab"
                    aria-controls="greenhouses-content"
                    aria-selected="{{ $activeTab === 'greenhouses' ? 'true' : 'false' }}"
                >
                    <i class="fa-solid fa-house me-1"></i>
                    Greenhouses
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body">
        <div class="tab-content p-0">

            {{-- Agriculture Systems Tab --}}
            <div
                class="tab-pane fade {{ $activeTab === 'systems' ? 'show active' : '' }}"
                id="systems-content"
                role="tabpanel"
                aria-labelledby="systems-tab"
                
            >

<div class="d-flex align-items-center mt-4 mb-4">
    @if(
        Auth::guard('user')->user() &&
        in_array(
            Auth::guard('user')->user()->user_type_id,
            [1, 2, 14, 15]
        )
    )
        <a
            href="{{ route('agriculture-system.create') }}"
            class="btn btn-success"
        >
            <i class="fa-solid fa-plus me-1"></i>
            Create New Agriculture System
        </a>
    @endif
</div>                    <div class="card border shadow-sm">
                    <div class="card-header tab-table-title border-bottom py-3">
                        <h6 class="mb-0 fw-bold"><i class="fa-solid fa-list me-1"></i> Agriculture Systems</h6>
                    </div>
                    <div class="card-body pt-3"><div class="table-responsive">
                        <table
                            id="systemAgricultureTable"
                            class="table table-striped my-2"
                        >
                            <thead>
                                <tr>
                                    <th class="text-center">System Name</th>
                                    <th class="text-center">Azolla Type</th>
                                    <th class="text-center">Description</th>
                                    <th class="text-center">Year</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>

                        <tbody>
                            @foreach($systems as $system)
                                <tr>
                                    <td>{{ $system->name }}</td>

                                    <td class="text-center">
                                        {{ $system->azollaType?->name ?? '-' }}
                                    </td>

                                    <td>
                                        {{ Str::limit($system->description, 50) }}
                                    </td>

                                    <td class="text-center">
                                        {{ $system->installation_year ?? '-' }}
                                    </td>

                                    <td class="text-center">
                                        <a
                                            href="javascript:void(0)"
                                            class="viewAgricultureSystem"
                                            data-id="{{ $system->id }}"
                                            title="View"
                                        >
                                            <i class="fa-solid fa-eye text-info"></i>
                                        </a>

                                        @if(
                                            Auth::guard('user')->user() &&
                                            in_array(
                                                Auth::guard('user')->user()->user_type_id,
                                                [1, 2, 14, 15]
                                            )
                                        )
                                            <a
                                                href="javascript:void(0)"
                                                class="updateAgricultureSystem mx-1"
                                                data-id="{{ $system->id }}"
                                                title="Edit"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-success"></i>
                                            </a>

                                            <a
                                                href="javascript:void(0)"
                                                class="deleteAgricultureSystem"
                                                data-id="{{ $system->id }}"
                                                title="Delete"
                                            >
                                                <i class="fa-solid fa-trash text-danger"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                </div></div>
            </div>

            {{-- Greenhouses Tab --}}
            <div
                class=" tab-pane fade {{ $activeTab === 'greenhouses' ? 'show active' : '' }}"
                id="greenhouses-content"
                role="tabpanel"
                aria-labelledby="greenhouses-tab"
            >
            <div class="card border shadow-sm mt-4 mb-4">
                <div class="card-body py-4 px-4">
                    <div
                        class="d-flex flex-column flex-md-row
                            align-items-center justify-content-between gap-3"
                    >
                        <div class="d-flex align-items-center gap-3">
                            <div
                                class="d-flex align-items-center justify-content-center
                                    rounded bg-label-success"
                                style="width: 64px; height: 64px; flex-shrink: 0;"
                            >
                            <span class="greenhouse-combined-icon">
                                <i class="fa-solid fa-house"></i>
                                <i class="fa-solid fa-leaf"></i>
                            </span>
                            </div>

                            <div class="text-center text-md-start">
                                <h6 class="fw-bold mb-1">
                                    Create Greenhouse
                                </h6>

                                <p class="text-muted small mb-0">
                                    Manually create a new greenhouse record
                                </p>
                            </div>
                        </div>

                        @if(
                            Auth::guard('user')->user() &&
                            in_array(
                                Auth::guard('user')->user()->user_type_id,
                                [1, 2, 14, 15]
                            )
                        )
                            <button
                                type="button"
                                class="btn btn-success px-4"
                                data-bs-toggle="modal"
                                data-bs-target="#createGreenhouseModal"
                            >
                                <i class="fa-solid fa-plus me-1"></i>
                                Create New Greenhouse
                            </button>
                        @endif
                    </div>
                </div>
            </div>

                <div class="card border shadow-sm">
                <div class="card-header tab-table-title border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="fa-solid fa-list me-1"></i> Greenhouses</h6>
                </div>
                <div class="card-body pt-3"><div class="table-responsive">
                    <table
                        id="greenhousesTable"
                        class="table table-striped my-2"
                    >
                        <thead>
                            <tr>
                                <th>English Name</th>
                                <th>Arabic Name</th>
                                <th>Town</th>
                                <th class="text-center">Width</th>
                                <th class="text-center">Length</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($greenhouses as $greenhouse)
                                <tr>
                                    <td>{{ $greenhouse->english_name }}</td>

                                    <td>
                                        {{ $greenhouse->arabic_name ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $greenhouse->town?->english_name ?? '-' }}
                                    </td>

                                    <td class="text-center">
                                        {{ $greenhouse->width ?? '-' }}
                                    </td>

                                    <td class="text-center">
                                        {{ $greenhouse->length ?? '-' }}
                                    </td>

                                    <td class="text-center">
                                        <button
                                            type="button"
                                            class="btn btn-sm p-0 me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#greenhouseSamplingModal"
                                            data-sampling-url="{{ route('greenhouse-sampling.show', $greenhouse->id) }}"
                                            title="Sampling"
                                            aria-label="Sampling"
                                        >
                                            <i class="fa-solid fa-water text-info" aria-hidden="true"></i>
                                        </button>

                                        <button
                                            type="button"
                                            class="btn btn-sm p-0"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewGreenhouseModal{{ $greenhouse->id }}"
                                            title="View"
                                        >
                                            <i class="fa-solid fa-eye text-info"></i>
                                        </button>

                                        @if(
                                            Auth::guard('user')->user() &&
                                            in_array(
                                                Auth::guard('user')->user()->user_type_id,
                                                [1, 2, 14, 15]
                                            )
                                        )
                                            <button
                                                type="button"
                                                class="btn btn-sm p-0 mx-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editGreenhouseModal{{ $greenhouse->id }}"
                                                title="Edit"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-success"></i>
                                            </button>

                                            <button
                                                type="button"
                                                class="btn btn-sm p-0 deleteGreenhouse"
                                                data-id="{{ $greenhouse->id }}"
                                                title="Delete"
                                            >
                                                <i class="fa-solid fa-trash text-danger"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                </div></div>
            </div>

        </div>
    </div>
</div>

</div>

<div
    class="modal fade"
    id="createGreenhouseModal"
    tabindex="-1"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

        <form
            method="POST"
            action="{{ route('agriculture-system.greenhouses.store') }}"
        >
            @csrf

            <div class="modal-header">
                <h5 class="modal-title">Create New Greenhouse</h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>
            </div>

            <div class="modal-body">
                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            English Name
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="english_name"
                            class="form-control"
                            value="{{ old('english_name') }}"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Arabic Name</label>

                        <input
                            type="text"
                            name="arabic_name"
                            class="form-control"
                            value="{{ old('arabic_name') }}"
                        >
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="form-label">
                            Town
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            name="town_id"
                            class="form-select"
                            required
                        >
                            <option value="">Select Town</option>

                            @foreach($towns as $town)
                                <option
                                    value="{{ $town->id }}"
                                    {{ old('town_id') == $town->id ? 'selected' : '' }}
                                >
                                    {{ $town->english_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Width</label>

                        <input
                            type="number"
                            name="width"
                            class="form-control"
                            value="{{ old('width') }}"
                            min="0"
                            step="0.01"
                        >
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Length</label>

                        <input
                            type="number"
                            name="length"
                            class="form-control"
                            value="{{ old('length') }}"
                            min="0"
                            step="0.01"
                        >
                    </div>

                    

                </div>
            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Cancel
                </button>

                <button type="submit" class="btn btn-success">
                    <i class="fa-solid fa-save"></i>
                    Save Greenhouse
                </button>
            </div>
        </form>

    </div>
</div>

</div>

{{-- Greenhouse View/Edit Modals --}}
@foreach($greenhouses as $greenhouse)
<div class="modal fade" id="viewGreenhouseModal{{ $greenhouse->id }}" tabindex="-1" aria-hidden="true">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title">Greenhouse Details</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
<table class="table table-bordered mb-0">
<tr><th>English Name</th><td>{{ $greenhouse->english_name }}</td></tr>
<tr><th>Arabic Name</th><td>{{ $greenhouse->arabic_name ?? '-' }}</td></tr>
<tr><th>Town</th><td>{{ $greenhouse->town?->english_name ?? '-' }}</td></tr>
<tr><th>Width</th><td>{{ $greenhouse->width ?? '-' }}</td></tr>
<tr><th>Length</th><td>{{ $greenhouse->length ?? '-' }}</td></tr>
<tr><th>Height</th><td>{{ $greenhouse->height ?? '-' }}</td></tr>
</table>
</div>
</div>
</div>
</div>

<div class="modal fade" id="editGreenhouseModal{{ $greenhouse->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('agriculture-system.greenhouses.update', $greenhouse->id) }}">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Greenhouse</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">English Name <span class="text-danger">*</span></label>
                            <input type="text" name="english_name" class="form-control" value="{{ $greenhouse->english_name }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Arabic Name</label>
                            <input type="text" name="arabic_name" class="form-control" value="{{ $greenhouse->arabic_name }}">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Town <span class="text-danger">*</span></label>
                            <select name="town_id" class="form-select" required>
                                @foreach($towns as $town)
                                    <option value="{{ $town->id }}" {{ $greenhouse->town_id == $town->id ? 'selected' : '' }}>
                                        {{ $town->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Width</label>
                            <input type="number" name="width" class="form-control" value="{{ $greenhouse->width }}" min="0" step="0.01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Length</label>
                            <input type="number" name="length" class="form-control" value="{{ $greenhouse->length }}" min="0" step="0.01">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endforeach

<div class="modal fade" id="greenhouseSamplingModal" tabindex="-1"
     aria-labelledby="greenhouseSamplingTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="greenhouseSamplingTitle">Sampling</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('greenhouseSamplingModal');
        const body = modal.querySelector('.modal-body');
        let request;
        let samplingUrl;
        const samplingBaseUrl = @json(url('agriculture-sampling'));

        window.editSampling = async function (id) {
            const editLink = Array.from(body.querySelectorAll('[onclick]')).find(link => {
                const match = link.getAttribute('onclick').match(/editSampling\(\s*['"]?(\d+)['"]?\s*\)/);
                return match && match[1] === String(id);
            });
            const row = editLink?.closest('tr');
            const fields = ['date', 'ph', 'ec', 'tds', 'turbidity', 'colony'];
            if (!row || row.cells.length !== fields.length + 1 || body.querySelector('[data-sampling-editing]')) {
                return;
            }

            row.dataset.samplingEditing = 'true';
            const cells = Array.from(row.cells);
            const actions = cells[cells.length - 1];
            const originalContent = cells.map(cell => Array.from(cell.childNodes));
            const signal = request?.signal;
            const recordUrl = samplingBaseUrl + '/' + encodeURIComponent(id);
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
            };

            const message = document.createElement('small');
            message.className = 'd-block text-danger mt-1';
            const restoreRow = () => {
                cells.forEach((cell, index) => cell.replaceChildren(...originalContent[index]));
                delete row.dataset.samplingEditing;
            };

            try {
                const response = await fetch(recordUrl + '/edit', { headers, signal });
                if (!response.ok || response.redirected) {
                    throw new Error('Could not load the sampling record.');
                }
                const sample = await response.json();
                if (signal?.aborted || !body.contains(row)) return;

                const inputs = fields.map((name, index) => {
                    const input = document.createElement('input');
                    input.className = 'form-control form-control-sm';
                    input.name = name;
                    input.setAttribute('aria-label', name === 'date' ? 'Date' : name.toUpperCase());
                    input.type = name === 'date' ? 'date' : 'number';
                    input.required = name === 'date';
                    if (name !== 'date') input.step = 'any';
                    input.value = name === 'date'
                        ? String(sample.date ?? '').slice(0, 10)
                        : sample[name] ?? '';
                    cells[index].replaceChildren(input);
                    return input;
                });

                const save = document.createElement('button');
                save.type = 'button';
                save.className = 'btn btn-success btn-sm';
                save.textContent = 'Save';

                actions.replaceChildren(save, message);

                save.addEventListener('click', async () => {
                    const invalidInput = inputs.find(input => !input.checkValidity());
                    if (invalidInput) {
                        invalidInput.reportValidity();
                        return;
                    }

                    const data = Object.fromEntries(inputs.map(input => [
                        input.name, input.value === '' ? null : input.value,
                    ]));
                    save.disabled = true;
                    message.textContent = '';

                    try {
                        const update = await fetch(recordUrl, {
                            method: 'PUT',
                            headers: { ...headers, 'Content-Type': 'application/json' },
                            body: JSON.stringify(data),
                        });
                        if (!update.ok || update.redirected) {
                            throw new Error('Sampling update failed');
                        }
                    } catch {
                        message.textContent = 'Could not save the changes.';
                        save.disabled = false;
                        return;
                    }

                    if (signal?.aborted || !body.contains(row)) return;
                    restoreRow();
                    fields.forEach((name, index) => {
                        cells[index].textContent = data[name] ?? '';
                    });
                });
            } catch {
                delete row.dataset.samplingEditing;
                if (!signal?.aborted && body.contains(row)) {
                    actions.querySelector('.sampling-edit-error')?.remove();
                    message.classList.add('sampling-edit-error');
                    message.textContent = 'Could not load the sampling record.';
                    actions.append(message);
                }
            }
        };

        window.deleteSampling = async function (id) {
            const result = await Swal.fire({
                target: modal,
                heightAuto: false,
                icon: 'warning',
                title: 'Delete this sampling record?',
                showCancelButton: true,
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#dc3545',
                focusCancel: true,
            });

            if (!result.isConfirmed) {
                return;
            }

            const currentContent = body.firstElementChild;

            try {
                const response = await fetch(`${samplingBaseUrl}/${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok || response.redirected) {
                    throw new Error(`Delete failed (${response.status})`);
                }

                const html = await response.text();
                if (body.firstElementChild === currentContent) {
                    body.innerHTML = html;
                }
            } catch (error) {
                console.error(error);
                Swal.fire({
                    target: modal,
                    heightAuto: false,
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not delete the sampling record.',
                });
            }
        };

        modal.addEventListener('submit', async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !body.contains(form)) {
                return;
            }

            event.preventDefault();
            if (form.dataset.saving === 'true') {
                return;
            }

            const submitButton = event.submitter;
            const data = new FormData(form);
            form.dataset.saving = 'true';
            if (submitButton) submitButton.disabled = true;

            body.querySelector('.sampling-save-error')?.remove();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: data,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!response.ok || response.redirected) {
                    throw new Error('Sampling save failed');
                }

                const html = await response.text();
                if (body.contains(form)) {
                    body.innerHTML = html;
                }
            } catch {
                if (body.contains(form)) {
                    const error = document.createElement('div');
                    error.className = 'alert alert-danger sampling-save-error';
                    error.textContent = 'Could not save the sampling records.';
                    body.prepend(error);
                }
            } finally {
                delete form.dataset.saving;
                if (submitButton) submitButton.disabled = false;
            }
        });

        modal.addEventListener('show.bs.modal', async (event) => {
            request?.abort();
            request = new AbortController();
            const { signal } = request;

            samplingUrl = event.relatedTarget.dataset.samplingUrl;
            body.textContent = 'Loading sampling records…';

            try {
                const response = await fetch(samplingUrl, { signal });
                if (!response.ok || response.redirected) {
                    throw new Error('Sampling request failed');
                }

                const html = await response.text();
                if (!signal.aborted) {
                    body.innerHTML = html;
                }
            } catch (error) {
                if (!signal.aborted) {
                    body.textContent = 'Could not load sampling records.';
                }
            }
        });

        modal.addEventListener('hide.bs.modal', () => request?.abort());
    })();
</script>

<script type="text/javascript">

    $(function() {
        $('#greenhousesTable').DataTable({
    responsive: true,
    pageLength: 10,
    order: [[0, 'asc']],
    columnDefs: [
        { targets: [3, 4], className: 'text-center' },
        { targets: 5, orderable: false, searchable: false, className: 'text-center', width: '12%' }
    ],
    language: {
        emptyTable: 'No greenhouses found',
        zeroRecords: 'No matching greenhouses found'
    }
});

        var table = $('#systemAgricultureTable').DataTable({

            responsive: true,

            pageLength: 10,

            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],

            order: [[0, 'asc']], // Order by System Name ascending

            columnDefs: [

                { 

                    targets: 4,

                    orderable: false, 

                    searchable: false,

                    width: '12%'

                },

                {

                    targets: 0, // System Name column

                    width: '20%'

                },

                {

                    targets: 1, // Fake Meter Number column

                    width: '18%'

                },

                {

                    targets: 2, // Azolla Type column

                    width: '15%'

                },

                {

                    targets: 3, // Description column

                    width: '25%'

                },

            ],

            language: {

                processing: "Loading agriculture systems...",

                emptyTable: "No agriculture systems found",

                zeroRecords: "No matching agriculture systems found"

            },

            drawCallback: function() {

                // Initialize tooltips after table draw

                $('[data-bs-toggle="tooltip"]').tooltip();

            }

        });



        // Initialize tooltips on page load

        $('[data-bs-toggle="tooltip"]').tooltip();



        // Store table reference globally for use in delete function

        window.agricultureSystemsTable = table;

        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });

    });



    // View Agriculture System functionality

    $('#systemAgricultureTable').on('click', '.viewAgricultureSystem', function() {

        var systemAgricultureId = $(this).data('id');

        var viewButton = $(this);

        var originalHtml = viewButton.html();

        



        

        // Set loading message in modal

        $('#viewSystemAgricultureModal').modal('show');

        

        $.get('agriculture-system/' + systemAgricultureId, function(data) {

            $('#systemAgricultureHolder').html(data);

            // Restore button state

            viewButton.html(originalHtml);

            viewButton.prop('disabled', false);

        }).fail(function(xhr) {

            // Restore button state

            viewButton.html(originalHtml);

            viewButton.prop('disabled', false);

            

            let errorMessage = 'Error loading system details';

            if (xhr.responseJSON && xhr.responseJSON.message) {

                errorMessage = xhr.responseJSON.message;

            } else if (xhr.status === 404) {

                errorMessage = 'Agriculture system not found';

            } else if (xhr.status === 403) {

                errorMessage = 'You do not have permission to view this system';

            }

            

            $('#systemAgricultureHolder').html('<div class="alert alert-danger text-center"><i class="fa fa-exclamation-triangle"></i><br>' + errorMessage + '</div>');

        });

    });



    // Update Agriculture System functionality

    $('#systemAgricultureTable').on('click', '.updateAgricultureSystem', function() {

        var systemAgricultureId = $(this).data('id');

        var updateButton = $(this);

        var originalHtml = updateButton.html();

        

        // Show loading state

        updateButton.prop('disabled', true);

        

        // Check if system exists before redirecting

        $.get('agriculture-system/' + systemAgricultureId + '/edit')

            .done(function() {

                window.location.href = 'agriculture-system/' + systemAgricultureId + '/edit';

            })

            .fail(function(xhr) {

                // Restore button state

                updateButton.html(originalHtml);

                updateButton.prop('disabled', false);

                

                let errorMessage = 'Error accessing edit page';

                if (xhr.responseJSON && xhr.responseJSON.message) {

                    errorMessage = xhr.responseJSON.message;

                } else if (xhr.status === 404) {

                    errorMessage = 'Agriculture system not found';

                } else if (xhr.status === 403) {

                    errorMessage = 'You do not have permission to edit this system';

                }

                alert(errorMessage);

            });

    });



    // Delete Agriculture System functionality

    $('#systemAgricultureTable').on('click', '.deleteAgricultureSystem', function() {

        var systemAgricultureId = $(this).data('id');

        deleteSystem(systemAgricultureId);

    });



    // Refresh table functionality

    $('#refreshTable').on('click', function() {

        var refreshButton = $(this);

        var originalHtml = refreshButton.html();

        

        refreshButton.html('<i class="fa fa-spinner fa-spin"></i> Refreshing...');

        refreshButton.prop('disabled', true);

        

        // Simulate refresh by reloading the page or you can implement AJAX reload

        setTimeout(function() {

            location.reload();

        }, 500);

    });



    // Export table functionality

    $('#exportTable').on('click', function() {

        var exportButton = $(this);

        var originalHtml = exportButton.html();

        

        exportButton.html('<i class="fa fa-spinner fa-spin"></i> Exporting...');

        exportButton.prop('disabled', true);

        

        // Simple CSV export

        try {

            var table = window.agricultureSystemsTable;

            var data = table.data().toArray();

            var csv = 'System Name,Fake Meter Number,Azolla Type,Description,Year\n';

            

            data.forEach(function(row) {

                // Extract text content and clean it

                var name = $(row[0]).text() || row[0];

                var fakeMeterNumber = $(row[1]).text() || row[1];

                var azollaType = $(row[2]).text() || row[2];

                var description = $(row[3]).text() || row[3];

                var year = $(row[4]).text() || row[4];

                

                csv += '"' + name.replace(/"/g, '""') + '","' + 

                       fakeMeterNumber.replace(/"/g, '""') + '","' + 

                       azollaType.replace(/"/g, '""') + '","' + 

                       description.replace(/"/g, '""') + '","' + 

                       year.replace(/"/g, '""') + '"\n';

            });

            

            var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });

            var link = document.createElement('a');

            var url = URL.createObjectURL(blob);

            link.setAttribute('href', url);

            link.setAttribute('download', 'agriculture_systems_' + new Date().toISOString().split('T')[0] + '.csv');

            link.style.visibility = 'hidden';

            document.body.appendChild(link);

            link.click();

            document.body.removeChild(link);

            

        } catch (error) {

            alert('Error exporting data: ' + error.message);

        }

        

        // Restore button state

        setTimeout(function() {

            exportButton.html(originalHtml);

            exportButton.prop('disabled', false);

        }, 1000);

    });



    // Delete record - using SweetAlert2 like water system

    function deleteSystem(id) {

        Swal.fire({

            icon: 'warning',

            title: 'Are you sure you want to delete this system?',

            showDenyButton: true,

            confirmButtonText: 'Confirm'

        }).then((result) => {

            if(result.isConfirmed) {

                // Show loading state

                var deleteButton = $('.deleteAgricultureSystem[data-id="' + id + '"]');

                var originalHtml = deleteButton.html();

                deleteButton.html('<i class="fa fa-spinner fa-spin"></i>');

                deleteButton.prop('disabled', true);



                $.ajax({

                    url: 'agriculture-system/' + id,

                    type: 'DELETE',

                    data: { 

                        _token: '{{ csrf_token() }}',

                        _method: 'DELETE'

                    },

                    success: function(response) {

                        if(response.success == 1 || response.message) {

                            deleteButton.html(originalHtml);

                            deleteButton.prop('disabled', false);

                            

                            Swal.fire({

                                icon: 'success',

                                title: response.message || 'Agriculture system deleted successfully!',

                                showDenyButton: false,

                                showCancelButton: false,

                                confirmButtonText: 'Okay!'

                            }).then((result) => {

                                location.reload();

                            });

                        } else {

                            // Restore button state

                            deleteButton.html(originalHtml);

                            deleteButton.prop('disabled', false);

                            Swal.fire('Error', 'Failed to delete agriculture system', 'error');

                        }

                    },

                    error: function(xhr) {

                        // Restore button state

                        deleteButton.html(originalHtml);

                        deleteButton.prop('disabled', false);

                        

                        let errorMessage = 'Error deleting agriculture system';

                        if (xhr.responseJSON && xhr.responseJSON.message) {

                            errorMessage = xhr.responseJSON.message;

                        } else if (xhr.status === 404) {

                            errorMessage = 'Agriculture system not found';

                        } else if (xhr.status === 403) {

                            errorMessage = 'You do not have permission to delete this system';

                        }

                        

                        Swal.fire('Error', errorMessage, 'error');

                    }

                });

            } else if (result.isDenied) {

                Swal.fire('Changes are not saved', '', 'info');

            }

        });

    }

    $(document).on('click', '.deleteGreenhouse', function () {
        var greenhouseId = $(this).data('id');

        Swal.fire({
            icon: 'warning',
            title: 'Delete this greenhouse?',
            text: 'Are you sure you want to continue?',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: "{{ url('agriculture-system/greenhouses') }}/" + greenhouseId,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function (response) {
                    Swal.fire('Success', response.message || 'Greenhouse deleted successfully!', 'success')
                        .then(function () {
                            window.location.href = "{{ route('agriculture-system.index') }}?tab=greenhouses";
                        });
                },
                error: function (xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Error deleting greenhouse', 'error');
                }
            });
        });
    });

</script>







<!-- View System Modal -->

<div class="modal fade" id="viewSystemAgricultureModal" tabindex="-1" role="dialog" aria-labelledby="viewSystemAgricultureModalLabel" aria-hidden="true">

<div class="modal-dialog modal-lg" role="document">

    <div class="modal-content">

        <div class="modal-header">

            <h5 class="modal-title" id="viewSystemAgricultureModalLabel">Agriculture System Details</h5>

            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

        </div>

        <div class="modal-body">

            <div id="systemAgricultureHolder">

                <!-- System details will be loaded here -->

            </div>

        </div>

    </div>

</div>

</div>



@endsection