@php $pricingModal = true; @endphp

@extends('layouts/layoutMaster')
@section('title', 'Workshops')
@include('layouts.all')

@section('content')
<style>
    .ws-card { border: 0; border-radius: 14px; box-shadow: 0 2px 14px rgba(0,0,0,.06); }
    .ws-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3; }
    #allWorkshopTable tbody td { vertical-align: middle; }
    #allWorkshopTable tbody a { cursor: pointer; margin: 0 .3rem; font-size: 1.05rem; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><span class="text-muted fw-light">All /</span> Workshops</h4>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#importPanel">
            <i class="fa-solid fa-upload me-1"></i> Import
        </button>
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#exportPanel">
            <i class="fa-solid fa-file-excel me-1"></i> Export
        </button>
    </div>
</div>

@foreach(['message', 'success', 'import_summary'] as $key)
    @if(session($key))<div class="alert alert-info">{{ session($key) }}</div>@endif
@endforeach
@foreach(['import_errors' => 'danger', 'import_warnings' => 'warning'] as $key => $color)
    @if(session($key))
        <div class="alert alert-{{ $color }}" style="max-height:220px;overflow:auto">
            <ul class="mb-0">@foreach(session($key) as $line)<li>{{ $line }}</li>@endforeach</ul>
        </div>
    @endif
@endforeach

<div class="collapse {{ $errors->has('excel_file') ? 'show' : '' }}" id="importPanel">
    <div class="card ws-card mb-3">
        <form class="card-body" method="POST" action="{{ route('all-workshop.import') }}"
              enctype="multipart/form-data" id="importForm">
            @csrf
            <label class="ws-label" for="excel_file">Kobo export (.xlsx or .xls, up to 10 MB)</label>
            <div class="input-group">
                <input type="file" name="excel_file" id="excel_file" class="form-control" accept=".xlsx,.xls" required>
                <button class="btn btn-success" type="submit" id="importButton">Process</button>
            </div>
            @error('excel_file')<div class="text-danger mt-2">{{ $message }}</div>@enderror
        </form>
    </div>
</div>

<div class="collapse" id="exportPanel">
    <div class="card ws-card mb-3">
        <form class="card-body row g-3" method="POST" action="{{ route('all-workshop.export') }}">
            @csrf
            <div class="col-md-4"><label class="ws-label">Date from</label><input type="date" name="date_from" class="form-control"></div>
            <div class="col-md-4"><label class="ws-label">Date to</label><input type="date" name="date_to" class="form-control"></div>
            @foreach([['community_id', 'Community', $communities, 'english_name'], ['town_id', 'Town', $towns, 'english_name'],
                ['workshop_type_id', 'Workshop type', $workshopTypes, 'english_name'], ['lead_by', 'Lead by', $users, 'name']] as [$field, $label, $items, $column])
                <div class="col-md-4">
                    <label class="ws-label">{{ $label }}</label>
                    <select name="{{ $field }}[]" class="selectpicker form-control" multiple data-live-search="true" title="All">
                        @foreach($items as $item)<option value="{{ $item->id }}">{{ $item->{$column} }}</option>@endforeach
                    </select>
                </div>
            @endforeach
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-success" type="submit">Download Excel</button>
                <button class="btn btn-label-secondary" type="reset" id="clearExport">Clear</button>
            </div>
        </form>
    </div>
</div>

<div class="card ws-card mb-3">
    <div class="card-body row g-3">
        <div class="col-md-4">
            <label class="ws-label">Search</label>
            <input type="search" id="wsSearch" class="form-control" placeholder="Community or workshop type">
        </div>
        <div class="col-md-4">
            <label class="ws-label">Community</label>
            <select id="filterByCommunity" class="selectpicker form-control ws-filter" data-live-search="true">
                <option value="">All</option>
                @foreach($communities as $community)<option value="{{ $community->id }}">{{ $community->english_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="ws-label">Town</label>
            <select id="filterByTown" class="selectpicker form-control ws-filter" data-live-search="true">
                <option value="">All</option>
                @foreach($towns as $town)<option value="{{ $town->id }}">{{ $town->english_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="ws-label">Workshop type</label>
            <select id="filterByWorkshopType" class="selectpicker form-control ws-filter" data-live-search="true">
                <option value="">All</option>
                @foreach($workshopTypes as $type)<option value="{{ $type->id }}">{{ $type->english_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="ws-label">Coverage</label>
            <select id="filterByCoverage" class="selectpicker form-control ws-filter">
                <option value="">All</option>
                <option value="single_community">Single Community</option>
                <option value="multiple_communities">Multiple Communities</option>
                <option value="single_town">Single Town</option>
                <option value="multiple_towns">Multiple Towns</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="ws-label">Date from</label>
            <input type="date" id="filterByDate" class="form-control ws-filter">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="button" class="btn btn-label-secondary w-100" id="clearFilters">Clear</button>
        </div>
    </div>
</div>

<div class="card ws-card">
    <div class="card-body table-responsive">
        <table id="allWorkshopTable" class="table table-hover w-100">
            <thead><tr>
                <th>Coverage</th><th>Community / Town</th><th>Households</th><th>Type</th>
                <th>Date</th><th>Lead by</th><th class="text-center">Options</th>
            </tr></thead>
        </table>
    </div>
</div>

<div class="modal fade" id="householdsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Households</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body"><ul class="list-group" id="householdsList"></ul></div>
    </div></div>
</div>

@include('workshop.show')

<script>
$(function () {
    const esc = v => $('<div>').text(v ?? '').html();
    const badges = {'Single Community': 'primary', 'Single Town': 'info',
        'Multiple Communities': 'success', 'Multiple Towns': 'warning'};

    const initial = new URLSearchParams(location.search).get('filterByCommunity');
    if (initial) $('#filterByCommunity').val(initial).selectpicker('refresh');

    const table = $('#allWorkshopTable').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        dom: 'rt<"d-flex flex-wrap justify-content-between align-items-center mt-3"lip>',
        ajax: {
            url: "{{ route('all-workshop.index') }}",
            data: d => Object.assign(d, {
                search: $('#wsSearch').val(),
                community_filter: $('#filterByCommunity').val(),
                town_filter: $('#filterByTown').val(),
                coverage_filter: $('#filterByCoverage').val(),
                type_filter: $('#filterByWorkshopType').val(),
                date_filter: $('#filterByDate').val()
            })
        },
        columns: [
            {data: 'workshop_coverage', render: v =>
                `<span class="badge bg-label-${badges[v] || 'secondary'}">${v || 'Unknown'}</span>`},
            {data: null, render: (d, t, row) => {
                const places = [row.community_name, row.town_name, row.multiple_community_names,
                    row.multiple_town_names].filter(Boolean).join(', ');
                return (places || '—') + (row.compound ? `<br><small class="text-muted">${row.compound}</small>` : '');
            }},
            {data: 'is_household'},
            {data: 'workshop_type'},
            {data: 'date'},
            {data: 'lead_user_name', render: (v, t, row) =>
                v + (row.co_trainer ? `<br><small class="text-muted">with ${row.co_trainer}</small>` : '')},
            {data: 'action', className: 'text-center'}
        ]
    });

    let timer;
    $('#wsSearch').on('input', () => { clearTimeout(timer); timer = setTimeout(() => table.ajax.reload(), 350); });
    $('.ws-filter').filter('select, input').on('change', () => table.ajax.reload());

    $('#clearFilters').on('click', () => {
        $('#wsSearch, #filterByDate').val('');
        $('select.ws-filter').val('').selectpicker('refresh');
        table.ajax.reload();
    });

    $('#clearExport').on('click', () => setTimeout(() => $('#exportPanel .selectpicker').selectpicker('refresh')));

    $('#importForm').on('submit', () => $('#importButton').prop('disabled', true).text('Importing…'));

    $(document).on('click', '.view-households', function (e) {
        e.preventDefault();
        const items = String($(this).data('households')).split('||');
        $('#householdsList').empty().append(items.map(n => $('<li class="list-group-item">').text(n)));
        $('#householdsModal').modal('show');
    });

    $('#allWorkshopTable').on('click', '.updateAllWorkshops', function () {
        location.href = "{{ url('all-workshop') }}/" + $(this).data('id') + '/edit';
    });

    $('#allWorkshopTable').on('click', '.viewAllWorkshops', function () {
        $.getJSON("{{ url('all-workshop') }}/" + $(this).data('id'), function (r) {
            const w = r.allWorkshop;
            const names = list => (list || []).map(x => esc(x.english_name || x.name)).join('<br>');
            const single = r.community || r.town;
            const many = r.communities.length ? r.communities : r.towns;
            const title = single ? single.english_name : many.map(x => x.english_name).join(', ');
            const fields = {
                allWorkshopModalTitle: esc(title),
                communityOrTown: r.community || r.communities.length ? 'Community' : 'Town',
                workshopCommunity: single ? esc(single.english_name) : names(many),
                workshopType: esc(r.workshopType?.english_name),
                workshopAgricultureType: esc(r.agricultureType?.english_name),
                workshopLeadBy: esc(r.leadBy?.name),
                workshopCoTrainers: names(r.coTrainers),
                workshopHousehold: esc(r.household?.english_name),
                workshopDate: esc(w.date), workshopPlace: esc(w.workshop_place),
                workshopHours: esc(w.number_of_hours), workshopMale: esc(w.number_of_male),
                workshopFemale: esc(w.number_of_female), workshopAdult: esc(w.number_of_youth),
                workshopLawyer: esc(w.lawyer), workshopNotes: esc(w.notes), workshopStories: esc(w.stories)
            };
            Object.entries(fields).forEach(([id, html]) => $('#' + id).html(html || '—'));

            const photos = r.workshopCommunityPhotos.map(p => $('<img class="img-thumbnail me-2 mb-2">')
                .attr({src: "{{ url('workshops') }}/" + p.name, alt: 'Workshop photo'}).css('max-width', '250px'));
            $('#workshopPhotos').empty().append(photos.length ? photos : 'No photos available.');
        });
    });
});
</script>
@endsection