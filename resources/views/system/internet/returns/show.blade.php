@extends('layouts/layoutMaster')

@section('title', 'Returned Internet System Detail')

@include('layouts.all')

@section('content')

<div class="container py-4">
    <h4>Return #{{ $ret->id }}</h4>

    <div class="card mb-3">
        <div class="card-body">
            <p><strong>System:</strong> {{ optional($ret->internetSystem)->system_name ?? ('#'.$ret->internet_system_id) }}</p>
            <p><strong>Community:</strong> {{ optional(optional($ret->internetSystemCommunity)->community)->english_name ?? '' }}</p>
            <p><strong>Recorded By:</strong> {{ optional($ret->user)->name ?? $ret->returned_by }}</p>
            <p><strong>Return Date:</strong> {{ \Carbon\Carbon::parse($ret->return_date)->toDateString() }}</p>
            <p><strong>Notes:</strong> {{ $ret->notes }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5>Returned Components ({{ $ret->items->count() }})</h5>
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Component</th>
                        <th>Quantity</th>
                        <th>Retrieved By Us</th>
                        <th>Taken By Residents</th>
                        <th>Damaged</th>
                        <th>Notes/Serial</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ret->items as $it)
                        <tr>
                            <td>{{ $it->component_type }}</td>
                            <td>
                                @php
                                    $comp = $it->component;
                                    $displayName = '';
                                    if ($comp) {
                                        // If the return item points to a NetworkCabinetComponent, prefer its label
                                        if ($comp instanceof \App\Models\NetworkCabinetComponent) {
                                            $displayName = $comp->label ?? (
                                                optional($comp->component)->name ?? optional($comp->component)->model ?? ('#'.$it->component_id)
                                            );
                                        } else {
                                            $displayName = $comp->name ?? $comp->model ?? ('#'.$it->component_id);
                                        }
                                    } else {
                                        $displayName = $it->component_serial ?: ($it->component_id ? ('#'.$it->component_id) : '');
                                    }
                                @endphp
                                {{ $displayName }}
                            </td>
                            <td>{{ $it->quantity ?? ($it->units ?? 0) }}</td>
                            <td>{{ $it->number_of_retrieved_by_us ?? 0 }}</td>
                            <td>{{ $it->number_of_taken_by_residents ?? 0 }}</td>
                            <td>{{ $it->number_of_damaged ?? 0 }}</td>
                            <td>{{ $it->notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('internet.returns.index') }}" class="btn btn-link">Back to list</a>
    </div>
</div>

@endsection
