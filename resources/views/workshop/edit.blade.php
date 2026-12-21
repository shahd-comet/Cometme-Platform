@extends('layouts/layoutMaster')
@section('title', 'Edit workshop')
@include('layouts.all')

@section('content')
@php
    $w = $workshopCommunity;
    $isIndividual = $w->household_id || $w->workshop_individual_type_id;
    $places = count($communities) ? $communities : $towns;
    $title = count($places) ? $places->pluck('english_name')->join(', ')
        : optional($w->Community)->english_name ?? optional($w->Town)->english_name;
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-1">{{ $title }}</h4>
        <span class="badge bg-label-primary">{{ $workshopType->english_name }}</span>
        <span class="badge bg-label-secondary">{{ $isIndividual ? 'Individual' : 'Group' }}</span>
        @if($w->compound_id)<span class="badge bg-label-info">{{ optional($w->Compound)->english_name }}</span>@endif
    </div>
    <a href="{{ url('all-workshop') }}" class="btn btn-label-secondary">Back</a>
</div>

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('all-workshop.update', $w->id) }}" enctype="multipart/form-data">
    @csrf
    @method('PATCH')

    <div class="card mb-3"><h5 class="card-header">Details</h5><div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">Date</label>
            <input type="date" name="date" class="form-control" value="{{ old('date', substr($w->date, 0, 10)) }}" required></div>
        <div class="col-md-4"><label class="form-label">Hours</label>
            <input type="number" step="any" min="0" name="number_of_hours" class="form-control" value="{{ old('number_of_hours', $w->number_of_hours) }}"></div>
        <div class="col-md-4"><label class="form-label">Place</label>
            <input type="text" name="workshop_place" class="form-control" value="{{ old('workshop_place', $w->workshop_place) }}"></div>
        <div class="col-md-4"><label class="form-label">Lead by</label>
            <select name="lead_by" class="selectpicker form-control" data-live-search="true">
                @foreach($users as $user)<option value="{{ $user->id }}" {{ $user->id == $w->lead_by ? 'selected' : '' }}>{{ $user->name }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label">Lawyer</label>
            <input type="text" name="lawyer" class="form-control" value="{{ old('lawyer', $w->lawyer) }}"></div>
        @if($isIndividual || stripos($workshopType->english_name, 'agriculture') !== false)
            <div class="col-md-6"><label class="form-label">Agriculture type</label>
                <select name="workshop_individual_type_id" class="selectpicker form-control">
                    <option value="">None</option>
                    @foreach($workshopIndividualTypes as $t)<option value="{{ $t->id }}" {{ $t->id == $w->workshop_individual_type_id ? 'selected' : '' }}>{{ $t->english_name }}</option>@endforeach
                </select></div>
            <div class="col-md-6"><label class="form-label">Individual household</label>
                <select name="household_id" class="selectpicker form-control" data-live-search="true">
                    <option value="">None</option>
                    @foreach($households as $h)<option value="{{ $h->id }}" {{ $h->id == $w->household_id ? 'selected' : '' }}>{{ $h->english_name }} ({{ $h->comet_id }})</option>@endforeach
                </select></div>
        @endif
    </div></div>

    <div class="card mb-3"><h5 class="card-header">Attendance</h5><div class="card-body row g-3">
        @foreach(['male' => 'Male', 'female' => 'Female', 'youth' => 'Youth'] as $key => $label)
            <div class="col-md-3"><label class="form-label">{{ $label }}</label>
                <input type="number" min="0" name="number_of_{{ $key }}" class="form-control count" value="{{ old('number_of_'.$key, $w->{'number_of_'.$key} ?? 0) }}"></div>
        @endforeach
        <div class="col-md-3"><label class="form-label">Total</label><input id="total" class="form-control" readonly></div>
    </div></div>

    <div class="card mb-3"><h5 class="card-header">Co-trainers and locations</h5><div class="card-body row g-3">
        <div class="col-md-6">
            <ul class="list-group mb-2">
                @foreach($workshopCommunityCoTrainers as $c)
                    <li class="list-group-item d-flex justify-content-between">{{ $c->name }}
                        <button type="button" class="btn btn-sm text-danger remove" data-url="{{ route('deleteWorkshopCommunityCoTrainer') }}" data-id="{{ $c->id }}"><i class="fa fa-trash"></i></button></li>
                @endforeach
            </ul>
            <label class="form-label">Add co-trainers</label>
            <select name="more_co_trainers[]" class="selectpicker form-control" multiple data-live-search="true">
                @foreach($coTrainers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select>
        </div>
        @foreach([['more_communities', $communities, $allCommunities, 'communities'], ['more_towns', $towns, $allTowns, 'towns']] as [$field, $current, $all, $label])
            @if(count($current))
                <div class="col-md-6">
                    <ul class="list-group mb-2">
                        @foreach($current as $place)
                            <li class="list-group-item d-flex justify-content-between">{{ $place->english_name }}
                                <button type="button" class="btn btn-sm text-danger remove" data-url="{{ route('deleteWorkshopCommunity') }}" data-id="{{ $place->id }}"><i class="fa fa-trash"></i></button></li>
                        @endforeach
                    </ul>
                    <label class="form-label">Add {{ $label }}</label>
                    <select name="{{ $field }}[]" class="selectpicker form-control" multiple data-live-search="true">
                        @foreach($all as $item)<option value="{{ $item->id }}">{{ $item->english_name }}</option>@endforeach
                    </select>
                </div>
            @endif
        @endforeach
    </div></div>

    <div class="card mb-3"><h5 class="card-header">Notes and photos</h5><div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">Notes</label>
            <textarea name="notes" rows="6" class="form-control">{{ old('notes', trim($w->notes ?? '')) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Feedback</label>
            <textarea name="stories" rows="6" class="form-control">{{ old('stories', trim($w->stories ?? '')) }}</textarea></div>
        <div class="col-12 d-flex flex-wrap gap-3">
            @foreach($workshopCommunityPhotos as $photo)
                <div class="text-center">
                    <img src="{{ url('workshops/'.$photo->name) }}" class="img-thumbnail" style="max-height:180px" alt="Workshop photo"><br>
                    <button type="button" class="btn btn-sm text-danger remove" data-url="{{ route('deleteWorkshopPhoto') }}" data-id="{{ $photo->id }}">Delete</button>
                </div>
            @endforeach
        </div>
        <div class="col-12"><label class="form-label">Add photos (JPG, PNG or GIF)</label>
            <input type="file" name="more_photos[]" class="form-control" accept="image/png,image/jpeg,image/gif" multiple></div>
    </div></div>

    <button type="submit" class="btn btn-primary mb-4">Save changes</button>
</form>

<script>
$(function () {
    const sum = () => $('#total').val($('.count').toArray().reduce((t, e) => t + Number(e.value), 0));
    $('.count').on('input', sum);
    sum();

    $('.remove').on('click', function () {
        const button = $(this);
        Swal.fire({icon: 'warning', title: 'Delete this item?', showCancelButton: true}).then(result => {
            if (!result.isConfirmed) return;
            $.get(button.data('url'), {id: button.data('id')}, r => {
                if (r.success == 1) button.parent().remove();
            });
        });
    });
});
</script>
@endsection