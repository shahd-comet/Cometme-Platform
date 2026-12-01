@extends('layouts/layoutMaster')
@section('title', 'Agriculture Survey Results')
@section('vendor-style')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
@endsection
@section('vendor-script')
<script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
@endsection
@section('page-style')
<style>
.survey-stat{font-size:2rem;font-weight:700}.survey-chart{height:310px;position:relative}.survey-scroll{overflow-x:auto}.survey-chart-wide{min-width:600px}.survey-name{white-space:normal;text-align:start}
</style>
@endsection
@section('content')
<h4 class="py-3 breadcrumb-wrapper mb-4"><span class="text-muted fw-light">Agriculture / </span>Survey Results</h4>
@if($errors->any())
<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if(session('survey_error'))<div class="alert alert-danger">{{ session('survey_error') }}</div>@endif
@if($loadError)<div class="alert alert-danger">{{ $loadError }} <a href="{{ route('agriculture-survey.index', $filters) }}">Retry</a></div>@endif
<div class="card mb-4"><div class="card-body">
<form action="{{ route('agriculture-survey.index') }}" method="GET" id="surveyFilters">
<div class="row g-3">
<div class="col-md-3"><label for="surveyCommunity" class="form-label">Community</label><select id="surveyCommunity" name="community" class="form-select"><option value="">All communities</option>
@foreach($communities as $community)<option value="{{ $community }}" @selected($filters['community'] === $community)>{{ $community }}</option>@endforeach
</select></div>
<div class="col-md-3"><label for="surveySearch" class="form-label">Farmer / Comet ID / Meter</label><input id="surveySearch" name="search" class="form-control" value="{{ $filters['search'] }}"></div>
<div class="col-md-3"><label for="surveyFrom" class="form-label">From date</label><input id="surveyFrom" name="from_date" type="date" class="form-control" value="{{ $filters['from_date'] }}"></div>
<div class="col-md-3"><label for="surveyTo" class="form-label">To date</label><input id="surveyTo" name="to_date" type="date" class="form-control" value="{{ $filters['to_date'] }}"></div>
<div class="col-12 d-flex gap-2 flex-wrap">
<button type="submit" class="btn btn-primary">Apply Filters</button><a href="{{ route('agriculture-survey.index') }}" class="btn btn-outline-secondary">Clear Filters</a>
<button class="btn btn-outline-primary" type="submit" formaction="{{ route('agriculture-survey.export') }}" @disabled($loadError !== null || $rows->isEmpty())>Export Excel</button>
<button type="button" class="btn btn-outline-secondary" data-days="7">Last 7 days</button><button type="button" class="btn btn-outline-secondary" data-days="30">Last 30 days</button>
</div></div></form>
@if($serverTime)<div class="text-muted small mt-3">Source updated at {{ $serverTime }}</div>@endif
</div></div>
@if(!$loadError)
<div class="row g-3 mb-4" id="surveyStats"></div>
@if($rows->isEmpty())<div class="card"><div class="card-body text-center">No survey results match these filters.</div></div>
@else
<div class="row g-4 mb-4">
<div class="col-lg-6"><div class="card"><div class="card-body"><h5>Milk amount ratings</h5><div class="survey-chart"><canvas id="milkDistribution"></canvas></div></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-body"><h5>Sheep movement by community</h5><div class="survey-scroll"><div class="survey-chart survey-chart-wide" id="movementWrap"><canvas id="sheepMovement"></canvas></div></div></div></div></div>
<div class="col-12"><div class="card"><div class="card-body"><h5>Milk amount ratings over time</h5><div class="survey-scroll"><div class="survey-chart survey-chart-wide" id="trendWrap"><canvas id="milkTrend"></canvas></div></div></div></div></div>
</div>
<div class="card"><div class="card-header"><h5 class="mb-0">Survey responses</h5></div><div class="card-body"><div class="table-responsive">
<table class="table table-striped" id="surveyTable"><thead><tr><th>Farmer</th><th>Community</th><th>Survey date</th><th>Milk amount rating</th><th>Sheep added</th><th>Sheep removed</th><th>Weight (kg)</th></tr></thead><tbody>
@foreach($rows as $row)
<tr><td><button type="button" class="btn btn-link p-0 survey-name" data-row="{{ $loop->index }}">{{ $row['farmer_name'] }}</button></td><td>{{ $row['community_name'] }}</td><td>{{ $row['survey_date'] }}</td><td>{{ ucwords(str_replace('_', ' ', $row['milk_amount'] ?: 'Unspecified')) }}</td><td>{{ $row['sheep_added'] ?? '—' }}</td><td>{{ $row['sheep_removed'] ?? '—' }}</td><td>{{ $row['sheep_weight'] ?? '—' }}</td></tr>
@endforeach
</tbody></table></div></div></div>
@endif
@endif
<div class="modal fade" id="surveyFarmerModal" tabindex="-1" aria-labelledby="surveyFarmerTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="surveyFarmerTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><p class="text-muted" id="surveyFarmerNote"></p><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Milk amount rating</th><th>Sheep added</th><th>Sheep removed</th><th>Weight (kg)</th></tr></thead><tbody id="surveyFarmerRows"></tbody></table></div></div></div></div></div>
@endsection
@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = {{ Illuminate\Support\Js::from($rows->values()) }};
    const identity = row => row.comet_id ? 'id:' + row.comet_id : JSON.stringify([row.subscriber_name_arabic, row.community_name_arabic]);
    const numeric = value => value !== null && value !== '' && Number.isFinite(Number(value)) && Number(value) >= 0 ? Number(value) : null;
    const sum = field => rows.reduce((total, row) => total + (numeric(row[field]) ?? 0), 0);
    const stats = [
        ['Responses', rows.length],
        ['Farmers', new Set(rows.map(identity)).size],
        ['Communities', new Set(rows.map(row => row.community_name).filter(Boolean)).size],
        ['Sheep added', sum('sheep_added')],
        ['Sheep removed', sum('sheep_removed')]
    ];
    const statContainer = document.getElementById('surveyStats');
    if (statContainer) stats.forEach(([label, value]) => {
        const column = document.createElement('div');
        column.className = 'col-sm-6 col-lg';
        const card = document.createElement('div'); card.className = 'card h-100';
        const body = document.createElement('div'); body.className = 'card-body';
        const name = document.createElement('div'); name.className = 'text-muted'; name.textContent = label;
        const number = document.createElement('div'); number.className = 'survey-stat'; number.textContent = value.toLocaleString();
        body.append(name, number); card.append(body); column.append(card); statContainer.append(column);
    });
    document.querySelectorAll('[data-days]').forEach(button => button.addEventListener('click', function () {
        const end = new Date();
        const start = new Date(); start.setDate(start.getDate() - Number(button.dataset.days) + 1);
        const dateValue = date => date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
        document.getElementById('surveyFrom').value = dateValue(start);
        document.getElementById('surveyTo').value = dateValue(end);
        document.getElementById('surveyFilters').requestSubmit();
    }));
    if (!rows.length) return;
    const table = document.getElementById('surveyTable');
    const tableRows = Array.from(table.tBodies[0].rows);
    let page = 1;

    const pagination = document.createElement('div');
    pagination.className = 'd-flex align-items-center justify-content-between flex-wrap gap-3 mt-3';
    const sizeLabel = document.createElement('label');
    sizeLabel.className = 'd-flex align-items-center gap-2';
    sizeLabel.textContent = 'Rows per page';
    const sizeSelect = document.createElement('select');
    sizeSelect.className = 'form-select form-select-sm w-auto';
    [10, 25, 50, 100].forEach(size => {
        const option = document.createElement('option');
        option.value = size;
        option.textContent = size;
        sizeSelect.append(option);
    });
    sizeLabel.append(sizeSelect);
    const summary = document.createElement('span');
    summary.className = 'text-muted small';
    summary.setAttribute('aria-live', 'polite');
    const navigation = document.createElement('nav');
    navigation.setAttribute('aria-label', 'Survey responses pages');
    const previous = document.createElement('button');
    previous.type = 'button';
    previous.className = 'btn btn-sm btn-outline-primary';
    previous.textContent = 'Previous';
    const pageLabel = document.createElement('span');
    pageLabel.className = 'mx-3 small';
    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'btn btn-sm btn-outline-primary';
    next.textContent = 'Next';
    navigation.append(previous, pageLabel, next);
    pagination.append(sizeLabel, summary, navigation);
    table.closest('.table-responsive').after(pagination);

    function renderPage() {
        const size = Number(sizeSelect.value);
        const pages = Math.max(1, Math.ceil(tableRows.length / size));
        page = Math.min(page, pages);
        const start = (page - 1) * size;
        tableRows.forEach((row, index) => {
            row.hidden = index < start || index >= start + size;
        });
        summary.textContent = 'Showing ' + (start + 1) + '–' +
            Math.min(start + size, tableRows.length) + ' of ' + tableRows.length;
        pageLabel.textContent = 'Page ' + page + ' of ' + pages;
        previous.disabled = page === 1;
        next.disabled = page === pages;
    }

    previous.addEventListener('click', () => { page -= 1; renderPage(); });
    next.addEventListener('click', () => { page += 1; renderPage(); });
    sizeSelect.addEventListener('change', () => { page = 1; renderPage(); });
    renderPage();
    document.getElementById('surveyTable').addEventListener('click', function (event) {
        const button = event.target.closest('[data-row]');
        if (!button) return;
        const selected = rows[Number(button.dataset.row)];
        const history = rows.filter(row => identity(row) === identity(selected));
        document.getElementById('surveyFarmerTitle').textContent = selected.farmer_name || 'Farmer responses';
        document.getElementById('surveyFarmerNote').textContent = 'Responses within the current filters.' + (selected.comet_id ? '' : ' Grouped by farmer name and community because Comet ID is missing.');
        const body = document.getElementById('surveyFarmerRows'); body.replaceChildren();
        history.forEach(row => {
            const tr = document.createElement('tr');
            [row.survey_date, row.milk_amount_arabic || row.milk_amount, row.sheep_added, row.sheep_removed, row.sheep_weight].forEach(value => {
                const td = document.createElement('td'); td.textContent = value === null || value === '' ? '—' : value; tr.append(td);
            });
            body.append(tr);
        });
        bootstrap.Modal.getOrCreateInstance(document.getElementById('surveyFarmerModal')).show();
    });
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.survey-chart').forEach(element => element.textContent = 'Charts could not load. Survey responses remain available below.');
        return;
    }
    const colors = ['#2f7d4f', '#82b366', '#e0b43a', '#e08a3a', '#cf4a3a', '#718096'];
    const categories = [...new Set(rows.map(row => row.milk_amount || row.milk_amount_arabic || 'Unspecified'))];
    const category = row => row.milk_amount || row.milk_amount_arabic || 'Unspecified';
    const label = key => { const row = rows.find(row => category(row) === key); return row.milk_amount_arabic || key; };
    const options = {responsive: true, maintainAspectRatio: false, scales: {y: {beginAtZero: true, ticks: {precision: 0}}}};
    new Chart(document.getElementById('milkDistribution'), {type: 'bar', data: {labels: categories.map(label), datasets: [{label: 'Responses', data: categories.map(key => rows.filter(row => category(row) === key).length), backgroundColor: colors}]}, options: {...options, plugins: {legend: {display: false}}}});
    const communities = [...new Set(rows.map(row => row.community_name || 'Unspecified'))];
    document.getElementById('movementWrap').style.minWidth = Math.max(600, communities.length * 100) + 'px';
    new Chart(document.getElementById('sheepMovement'), {type: 'bar', data: {labels: communities, datasets: ['sheep_added', 'sheep_removed'].map((field, index) => ({label: index === 0 ? 'Added' : 'Removed', data: communities.map(name => rows.filter(row => (row.community_name || 'Unspecified') === name).reduce((total, row) => total + (numeric(row[field]) ?? 0), 0)), backgroundColor: index === 0 ? '#2f7d4f' : '#cf4a3a'}))}, options});
    const dates = [...new Set(rows.map(row => (row.survey_date || '').slice(0, 10)).filter(Boolean))].sort();
    document.getElementById('trendWrap').style.minWidth = Math.max(600, dates.length * 45) + 'px';
    new Chart(document.getElementById('milkTrend'), {type: 'bar', data: {labels: dates, datasets: categories.map((key, index) => ({label: label(key), data: dates.map(date => rows.filter(row => (row.survey_date || '').slice(0, 10) === date && category(row) === key).length), backgroundColor: colors[index % colors.length]}))}, options: {...options, scales: {x: {stacked: true}, y: {stacked: true, beginAtZero: true, ticks: {precision: 0}}}}});
});
</script>
@endsection
