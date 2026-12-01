@extends('layouts/layoutMaster')

@section('title', 'Removed Internet Systems')

@include('layouts.all')

@section('content')

<div class="container py-4">
    <h4 class="mb-3">Removed Internet Systems</h4>

    <div class="card">
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>System</th>
                        <th>Community</th>
                        <th>Returned By</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returns as $r)
                        <tr>
                            <td>{{ optional($r->internetSystem)->system_name ?? ('#'.$r->internet_system_id) }}</td>
                            <td>{{ optional($r->internetSystemCommunity)->community->english_name ?? (optional($r->internetSystem)->Community->english_name ?? '') }}</td>
                            <td>{{ optional($r->user)->name ?? $r->returned_by }}</td>
                            <td>{{ \Carbon\Carbon::parse($r->return_date)->toDateString() }}</td>
                            <td>{{ $r->items->count() }}</td>
                            <td><a href="{{ route('internet.returns.show', $r->id) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-3">
                {{ $returns->links() }}
            </div>
        </div>
    </div>
</div>

@endsection
