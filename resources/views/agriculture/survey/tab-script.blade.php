<script>
(function () {
function initializeSurvey(root, rows) {
    const byId = id => root.querySelector('#' + id);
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
    const statContainer = byId('surveyStats');
    if (statContainer) stats.forEach(([label, value]) => {
        const column = document.createElement('div');
        column.className = 'col-sm-6 col-lg';
        const card = document.createElement('div'); card.className = 'card h-100';
        const body = document.createElement('div'); body.className = 'card-body';
        const name = document.createElement('div'); name.className = 'text-muted'; name.textContent = label;
        const number = document.createElement('div'); number.className = 'survey-stat'; number.textContent = value.toLocaleString();
        body.append(name, number); card.append(body); column.append(card); statContainer.append(column);
    });
    root.querySelectorAll('[data-days]').forEach(button => button.addEventListener('click', function () {
        const end = new Date();
        const start = new Date(); start.setDate(start.getDate() - Number(button.dataset.days) + 1);
        const dateValue = date => date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
        byId('surveyFrom').value = dateValue(start);
        byId('surveyTo').value = dateValue(end);
        byId('surveyFilters').requestSubmit();
    }));
    if (!rows.length) return;
    const table = byId('surveyTable');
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
    byId('surveyTable').addEventListener('click', function (event) {
        const button = event.target.closest('[data-row]');
        if (!button) return;
        const selected = rows[Number(button.dataset.row)];
        const history = rows.filter(row => identity(row) === identity(selected));
        byId('surveyFarmerTitle').textContent = selected.farmer_name || 'Farmer responses';
        byId('surveyFarmerNote').textContent = 'Responses within the current filters.' + (selected.comet_id ? '' : ' Grouped by farmer name and community because Comet ID is missing.');
        const body = byId('surveyFarmerRows'); body.replaceChildren();
        history.forEach(row => {
            const tr = document.createElement('tr');
            [row.survey_date, row.milk_amount_arabic || row.milk_amount, row.sheep_added, row.sheep_removed, row.sheep_weight].forEach(value => {
                const td = document.createElement('td'); td.textContent = value === null || value === '' ? '—' : value; tr.append(td);
            });
            body.append(tr);
        });
        $('#surveyFarmerModal').modal('show');
});
    if (typeof window.Chart === 'undefined') {
        root.querySelectorAll('.survey-chart').forEach(element => element.textContent = 'Charts could not load. Survey responses remain available below.');
        return;
    }
    const colors = ['#2f7d4f', '#82b366', '#e0b43a', '#e08a3a', '#cf4a3a', '#718096'];
    const categories = [...new Set(rows.map(row => row.milk_amount || row.milk_amount_arabic || 'Unspecified'))];
    const category = row => row.milk_amount || row.milk_amount_arabic || 'Unspecified';
    const label = key => { const row = rows.find(row => category(row) === key); return row.milk_amount_arabic || key; };
    const options = {responsive: true, maintainAspectRatio: false, scales: {y: {beginAtZero: true, ticks: {precision: 0}}}};
    new window.Chart(byId('milkDistribution'), {type: 'bar', data: {labels: categories.map(label), datasets: [{label: 'Responses', data: categories.map(key => rows.filter(row => category(row) === key).length), backgroundColor: colors}]}, options: {...options, plugins: {legend: {display: false}}}});
    const communities = [...new Set(rows.map(row => row.community_name || 'Unspecified'))];
    byId('movementWrap').style.minWidth = Math.max(600, communities.length * 100) + 'px';
    new window.Chart(byId('sheepMovement'), {type: 'bar', data: {labels: communities, datasets: ['sheep_added', 'sheep_removed'].map((field, index) => ({label: index === 0 ? 'Added' : 'Removed', data: communities.map(name => rows.filter(row => (row.community_name || 'Unspecified') === name).reduce((total, row) => total + (numeric(row[field]) ?? 0), 0)), backgroundColor: index === 0 ? '#2f7d4f' : '#cf4a3a'}))}, options});
    const dates = [...new Set(rows.map(row => (row.survey_date || '').slice(0, 10)).filter(Boolean))].sort();
    byId('trendWrap').style.minWidth = Math.max(600, dates.length * 45) + 'px';
    new window.Chart(byId('milkTrend'), {type: 'bar', data: {labels: dates, datasets: categories.map((key, index) => ({label: label(key), data: dates.map(date => rows.filter(row => (row.survey_date || '').slice(0, 10) === date && category(row) === key).length), backgroundColor: colors[index % colors.length]}))}, options: {...options, scales: {x: {stacked: true}, y: {stacked: true, beginAtZero: true, ticks: {precision: 0}}}}});
}

const root = document.getElementById('farmerSurveyDashboard');
if (!root) return;
const pane = root.closest('.tab-pane');
const status = root.querySelector('[data-survey-status]');
const content = root.querySelector('[data-survey-content]');
const endpoint = root.dataset.endpoint;
let loaded = false;
let request = null;
let chartLoader;

function loadChart() {
    if (window.Chart) return Promise.resolve();
    if (!chartLoader) chartLoader = new Promise(resolve => {
        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';
        script.onload = script.onerror = resolve;
        document.head.append(script);
    });
    return chartLoader;
}

async function loadSurvey(parameters = new URLSearchParams()) {
    if (request) request.abort();
    const current = new AbortController();
    request = current;
    status.textContent = 'Loading survey results…';
    const url = new URL(endpoint, window.location.href);
    url.search = parameters.toString();
    url.searchParams.set('embedded', '1');
    try {
        const response = await fetch(url, {signal: current.signal, headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
        if (!response.ok) {
            if (response.status === 422) {
                const error = await response.json();
                throw new Error(error.message || 'Check the selected filters.');
            }
            throw new Error('Unable to load survey results. Please try again.');
        }
        const result = await response.json();
        await loadChart();
        if (current.signal.aborted) return;
        content.querySelectorAll('canvas').forEach(canvas => window.Chart?.getChart?.(canvas)?.destroy());
        content.innerHTML = result.html;
        initializeSurvey(content, result.rows);
        loaded = true;
        status.textContent = '';
    } catch (error) {
        if (current.signal.aborted) return;
        status.textContent = error.message || 'Unable to load survey results. Please try again.';
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'btn btn-link btn-sm';
        retry.textContent = 'Retry';
        retry.addEventListener('click', () => loadSurvey(parameters), {once: true});
        status.append(retry);
    } finally {
        if (request === current) request = null;
    }
}

root.addEventListener('submit', event => {
    if (event.target.id !== 'surveyFilters') return;
    if (event.submitter?.getAttribute('formaction')) return;
    event.preventDefault();
    loadSurvey(new URLSearchParams(new FormData(event.target)));
});

root.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link || !content.contains(link)) return;
    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin || url.pathname !== new URL(endpoint, window.location.href).pathname) return;
    event.preventDefault();
    loadSurvey(url.searchParams);
});

function openSurvey() {
    if (!loaded && !request) loadSurvey();
    else content.querySelectorAll('canvas').forEach(canvas => window.Chart?.getChart?.(canvas)?.resize());
}

document.addEventListener('shown.bs.tab', () => {
    if (pane.classList.contains('active')) openSurvey();
});
if (pane.classList.contains('active')) openSurvey();
})();
</script>
