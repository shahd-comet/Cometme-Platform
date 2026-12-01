<style>
    .sampling-chart { position: relative; height: 460px; }
    .sampling-tabs { display: flex; gap: .5rem; flex-wrap: wrap; }
    .sampling-stat { font-size: 2rem; font-weight: 700; }
</style>
<div id="waterSamplingAnalysis">
@if($errors->any())
<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="card mb-4"><div class="card-body">
    <form method="GET" action="{{ url('agriculture-analysis') }}">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="water-communityFilter">Community</label>
                <select name="community_id" id="water-communityFilter" class="form-select">
                    <option value="">All communities</option>
                    @foreach($communities as $community)
                    <option value="{{ $community->id }}" @selected((string)($filters['community_id'] ?? '') === (string)$community->id)>{{ $community->english_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><label class="form-label" for="water-holderFilter">Holder</label>
                <select name="holder_id" id="water-holderFilter" class="form-select">
                    <option value="">All holders</option>
                    @foreach($holders as $holder)
                    <option value="{{ $holder->id }}" data-community="{{ $holder->community_id }}" @selected((string)($filters['holder_id'] ?? '') === (string)$holder->id)>{{ $holder->household?->english_name ?? 'Unknown holder' }} — {{ $holder->community?->english_name ?? 'Unknown community' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><label class="form-label" for="water-fromDate">From date</label><input id="water-fromDate" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label" for="water-toDate">To date</label><input id="water-toDate" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label" for="water-analysisMode">Analysis basis</label><select name="mode" id="water-analysisMode" class="form-select"><option value="latest" @selected($mode === 'latest')>Latest test per holder within selected period</option><option value="all" @selected($mode === 'all')>All tests within selected period</option></select></div>
            <div class="col-md-6 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Apply Filters</button><a class="btn btn-outline-secondary" href="{{ url('agriculture-analysis') }}">Clear Filters</a></div>
        </div>
    </form>
</div></div>
<div class="row g-3 mb-4">
    @foreach(['Tests included' => $rows->count(), 'Holders tested' => $rows->pluck('holder_id')->unique()->count(), 'Communities' => $groups->count()] as $label => $count)
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">{{ $label }}</div><div class="sampling-stat">{{ $count }}</div></div></div></div>
    @endforeach
</div>
<div class="alert alert-info">{{ $mode === 'latest' ? 'Each holder contributes one latest test within the selected period. Tests on the same date are resolved using the highest record ID.' : 'Every test within the selected period contributes to the averages; holders with more tests contribute more readings.' }} Missing values are excluded separately for each metric.</div>
@if($rows->isEmpty())
<div class="card mb-4"><div class="card-body text-center">No sampling results match these filters.</div></div>
@else
<div class="card mb-4"><div class="card-body">
    <div id="water-samplingTabs" class="sampling-tabs mb-3"><button type="button" class="btn btn-primary" data-group="comparison">Compare Communities</button>
        @foreach($groups as $index => $group)<button type="button" class="btn btn-outline-primary" data-group="{{ $index }}">{{ $group['name'] }}</button>@endforeach
    </div>
    <div id="water-chartPagination" class="d-flex align-items-center gap-2 mb-3"><button id="water-chartPrevious" type="button" class="btn btn-outline-primary btn-sm">Previous</button><span id="water-chartPageInfo" class="text-muted"></span><button id="water-chartNext" type="button" class="btn btn-outline-primary btn-sm">Next</button></div>
    <h5 id="water-samplingChartTitle">Compare Communities</h5>
    <p class="text-muted" id="water-samplingChartNote">Average of each metric; hover to see the number of readings.</p>
    <div id="water-samplingChartError" class="alert alert-warning d-none">Charts could not load. Results remain available in the table below.</div>
    <div class="row g-3">
        @foreach(['ph' => 'pH', 'ec' => 'EC', 'tds' => 'TDS', 'colony' => 'Colony', 'turbidity' => 'Turbidity'] as $key => $label)
        <div class="col-lg-6"><div class="card border"><div class="card-body"><h6>{{ $label }}</h6><div class="sampling-chart"><canvas id="water-sampling-chart-{{ $key }}" role="img" aria-label="{{ $label }} sampling chart"></canvas></div></div></div></div>
        @endforeach
    </div>
</div></div>
@endif
<div class="card"><div class="card-header"><h5 class="mb-0">Sampling Results</h5></div><div class="card-body"><div class="table-responsive">
<table id="water-samplingAnalysisTable" class="table table-striped"><thead><tr><th>Holder</th><th>Community</th><th>Date</th><th>pH</th><th>EC</th><th>TDS</th><th>Colony</th><th>Turbidity</th></tr></thead><tbody>
@foreach($rows as $row)
<tr><td>{{ $row['holder'] }}</td><td>{{ $row['community'] }}</td><td>{{ $row['date'] }}</td>@foreach(['ph','ec','tds','colony','turbidity'] as $metric)<td>{{ $row[$metric] ?? '—' }}</td>@endforeach</tr>
@endforeach
</tbody></table>
</div></div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const groups = {{ Illuminate\Support\Js::from($groups) }};
    const community = document.getElementById('water-communityFilter');
    const holder = document.getElementById('water-holderFilter');
    function filterHolders() {
        Array.from(holder.options).forEach(function (option) {
            const unavailable = !!option.value && !!community.value && option.dataset.community !== community.value;
            option.hidden = unavailable;
            option.disabled = unavailable;
            if (unavailable && option.selected) holder.value = '';
        });
    }
    community.addEventListener('change', filterHolders);
    filterHolders();
const resultsTable = document.getElementById('water-samplingAnalysisTable');

if (resultsTable) {
    if (
        window.jQuery &&
        jQuery.fn.dataTable &&
        jQuery.fn.dataTable.isDataTable(resultsTable)
    ) {
        jQuery(resultsTable).DataTable().destroy();
    }

    const resultRows = Array.from(resultsTable.tBodies[0].rows);
    let resultsPage = 1;
    let resultsPageSize = 10;

    const controls = document.createElement('div');
    controls.className =
        'd-flex justify-content-between align-items-center flex-wrap gap-3 mt-3';

    controls.innerHTML = `
        <div class="d-flex align-items-center gap-2">
            <span>Show</span>
            <select class="form-select form-select-sm"
                    style="width:80px"
                    aria-label="Results per page">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span>results</span>
        </div>
        <span class="results-page-info text-muted small"></span>
        <nav aria-label="Sampling results pages">
            <ul class="pagination pagination-sm mb-0"></ul>
        </nav>
    `;

    resultsTable.closest('.table-responsive').after(controls);

    const pageInfo = controls.querySelector('.results-page-info');
    const pageButtons = controls.querySelector('.pagination');

    function addResultsPageButton(label, page, disabled, active = false) {
        const item = document.createElement('li');
        item.className =
            'page-item' +
            (disabled ? ' disabled' : '') +
            (active ? ' active' : '');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'page-link';
        button.textContent = label;
        button.disabled = disabled;

        if (active) {
            button.setAttribute('aria-current', 'page');
        }

        button.addEventListener('click', function () {
            resultsPage = page;
            renderResultsPage();
        });

        item.appendChild(button);
        pageButtons.appendChild(item);
    }

    function renderResultsPage() {
        const total = resultRows.length;
        const pageCount = Math.max(1, Math.ceil(total / resultsPageSize));

        resultsPage = Math.min(resultsPage, pageCount);

        const start = (resultsPage - 1) * resultsPageSize;
        const end = Math.min(start + resultsPageSize, total);

        resultRows.forEach(function (row, index) {
            row.style.display =
                index >= start && index < end ? '' : 'none';
        });

        pageInfo.textContent = total
            ? `Showing ${start + 1}–${end} of ${total} results`
            : 'No results';

        pageButtons.replaceChildren();

        addResultsPageButton(
            'Previous',
            resultsPage - 1,
            resultsPage === 1
        );

        let previousVisiblePage = 0;

        for (let page = 1; page <= pageCount; page++) {
            if (
                page !== 1 &&
                page !== pageCount &&
                Math.abs(page - resultsPage) > 1
            ) {
                continue;
            }

            if (previousVisiblePage && page - previousVisiblePage > 1) {
                addResultsPageButton('…', resultsPage, true);
            }

            addResultsPageButton(
                String(page),
                page,
                page === resultsPage,
                page === resultsPage
            );

            previousVisiblePage = page;
        }

        addResultsPageButton(
            'Next',
            resultsPage + 1,
            resultsPage === pageCount
        );
    }

    controls.querySelector('select').addEventListener('change', function () {
        resultsPageSize = Number(this.value);
        resultsPage = 1;
        renderResultsPage();
    });

    renderResultsPage();
}
    if (!groups.length) return;
    if (typeof Chart === 'undefined') {
        document.getElementById('water-samplingChartError').classList.remove('d-none');
        return;
    }
    const metrics = ['ph','ec','tds','colony','turbidity'];
    const colors = ['#0e7c86','#c98a4b','#8a5cb0','#2563eb','#c1443c'];
    const charts = {};
    let activeGroup = 'comparison';
    let chartPage = 0;
    const chartPageSize = 10;
    function render(selected) {
        activeGroup = selected;
        const comparison = selected === 'comparison';
        const group = comparison ? null : groups[Number(selected)];
        document.getElementById('water-samplingChartTitle').textContent = comparison ? 'Compare Communities' : group.name;
        document.getElementById('water-samplingChartNote').textContent = comparison ? 'Average of each metric; hover to see the number of readings.' : 'Each bar represents one included test. Missing readings have no bar.';
        const records = comparison ? groups : group.rows;
        const pages = Math.max(1, Math.ceil(records.length / chartPageSize));
        chartPage = Math.min(chartPage, pages - 1);
        const visible = records.slice(chartPage * chartPageSize, (chartPage + 1) * chartPageSize);
        document.getElementById('water-chartPageInfo').textContent = 'Page ' + (chartPage + 1) + ' of ' + pages + ' · ' + records.length + (comparison ? ' communities' : ' tests');
        document.getElementById('water-chartPrevious').disabled = chartPage === 0;
        document.getElementById('water-chartNext').disabled = chartPage >= pages - 1;
        metrics.forEach(function (metric, index) {
            if (charts[metric]) charts[metric].destroy();
            const labels = comparison ? visible.map(g => g.name) : visible.map(r => [r.holder, r.date]);
            const values = comparison ? visible.map(g => g.averages[metric]) : visible.map(r => r[metric]);
            charts[metric] = new Chart(document.getElementById('water-sampling-chart-' + metric), {
                type: 'bar',
                data: {labels: labels, datasets: [{label: metric === 'ph' ? 'pH' : metric.toUpperCase(), data: values, backgroundColor: comparison ? visible.map((g,i) => colors[(chartPage * chartPageSize + i) % colors.length]) : colors[index], borderRadius: 5, maxBarThickness: 45}]},
                options: {indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}, tooltip: {callbacks: {label: function (context) {
                    return context.dataset.label + ': ' + context.parsed.x + (comparison ? ' (n=' + visible[context.dataIndex].counts[metric] + ')' : '');
                }}}}, scales: {x: {beginAtZero: true}, y: {ticks: {autoSkip: false, font: {size: 11}}}}}
            });
        });
    }
    document.getElementById('water-samplingTabs').addEventListener('click', function (event) {
        const button = event.target.closest('button[data-group]');
        if (!button) return;
        this.querySelectorAll('button').forEach(b => {b.classList.remove('btn-primary'); b.classList.add('btn-outline-primary');});
        button.classList.remove('btn-outline-primary'); button.classList.add('btn-primary');
        chartPage = 0;
        render(button.dataset.group);
    });
    document.getElementById('water-chartPrevious').addEventListener('click', function () { if (chartPage > 0) { chartPage--; render(activeGroup); } });
    document.getElementById('water-chartNext').addEventListener('click', function () { chartPage++; render(activeGroup); });
    render('comparison');
    document.addEventListener('shown.bs.tab', function () {
        const pane = document.getElementById('waterSamplingAnalysis').closest('.tab-pane');
        if (pane && pane.classList.contains('active')) {
            Object.values(charts).forEach(chart => chart.resize());
        }
    });
});
</script>
