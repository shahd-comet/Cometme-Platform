@extends('layouts/layoutMaster')

@section('title', 'Edit Water System')

@include('layouts.all')

<style>
    label, input {
        display: block;
    }

    label {
        margin-top: 20px;
    }
</style>

@section('content')
<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Edit </span> {{ $waterSystem->name }}
    <span class="text-muted fw-light">Information </span>
</h4>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="card-content collapse show">
        <div class="card-body">
            <form method="POST" action="{{ route('water-system.update', $waterSystem->id) }}"
                  enctype="multipart/form-data">
                @csrf
                @method('PATCH')

                <div class="row">
                    <div class="col-md-4 mb-1">
                        <label>Water System Type</label>
                        <select name="water_system_type_id" class="selectpicker form-control"
                                data-live-search="true">
                            @if($waterSystem->water_system_type_id)
                                <option disabled selected>{{ $waterSystem->WaterSystemType->type }}</option>
                            @endif
                            @foreach($waterSystemTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->type }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 mb-1">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" required
                               value="{{ old('name', $waterSystem->name) }}">
                    </div>

                    <div class="col-md-4 mb-1">
                        <label>Community</label>
                        <select name="community_id" class="selectpicker form-control" data-live-search="true" required>
                            @if($waterSystem->community_id)
                                <option disabled selected>{{ $waterSystem->Community->english_name }}</option>
                            @endif
                            @foreach($communities as $community)
                                <option value="{{ $community->id }}">{{ $community->english_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-1">
                        <label>Start Year</label>
                        <input type="number" name="year" class="form-control"
                               value="{{ old('year', $waterSystem->year) }}">
                    </div>

                    <div class="col-md-4 mb-1">
                        <label>Cycle Year</label>
                        <select name="water_system_cycle_id" class="selectpicker form-control"
                                data-live-search="true" required>
                            @if($waterSystem->water_system_cycle_id)
                                <option disabled selected>{{ $waterSystem->WaterSystemCycle->name }}</option>
                            @endif
                            @foreach($waterSystemCycles as $cycle)
                                <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-1">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="4" style="resize: none;">{{ old('description', $waterSystem->description) }}</textarea>
                    </div>

                    <div class="col-md-6 mb-1">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="4" style="resize: none;">{{ old('notes', $waterSystem->notes) }}</textarea>
                    </div>
                </div>

                {{-- Installation components, grouped by type --}}
                @include('system.water.edit-components', ['catalog' => $catalog, 'items' => $items])

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ url('/water-system') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>

            </form>
        </div>
    </div>
</div>
@endsection
