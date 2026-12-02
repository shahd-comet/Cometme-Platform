@php
    $s = $trackerSummary;

    $sev    = fn ($pct) => is_null($pct) ? 'secondary' : ($pct >= 50 ? 'danger' : ($pct >= 20 ? 'warning' : 'success'));
    $count  = fn ($stat) => is_null($stat['count']) ? '—' : number_format($stat['count']);
    $pctTxt = fn ($stat) => is_null($stat['pct']) ? '—' : number_format($stat['pct'], 1) . '%';

    $overdueCards = [
        ['key' => 'uss', 'title' => 'USS upload overdue', 'icon' => 'fa-upload',
         'hint' => 'No upload in the last ' . $s['rules']['uss_days'] . ' days, or never uploaded'],
        ['key' => 'water', 'title' => 'Water sampling overdue', 'icon' => 'fa-tint',
         'hint' => 'No sample in the last ' . $s['rules']['monitoring_days'] . ' days, or none recorded'],
        ['key' => 'questionnaire', 'title' => '3-month questionnaire overdue', 'icon' => 'fa-clipboard-list',
         'hint' => 'Not submitted ' . $s['rules']['questionnaire_months'] . ' months after installation'],
    ];

    $missingItems = [
        ['key' => 'water',  'label' => 'No water sampling',                            'icon' => 'fa-tint'],
        ['key' => 'uss',    'label' => 'No USS upload',                                'icon' => 'fa-upload'],
        ['key' => 'survey', 'label' => 'No monitoring survey (3-month questionnaire)', 'icon' => 'fa-clipboard-list'],
        ['key' => 'any',    'label' => 'Missing at least one of the three',            'icon' => 'fa-exclamation-circle'],
        ['key' => 'all',    'label' => 'Missing all three',                            'icon' => 'fa-times-circle'],
    ];

    // Water quality thresholds (entered by the user, sent to the controller via GET)
    $wl        = $s['water_limits'];
    $limitKeys = \App\Services\AgricultureTrackerSummaryService::LIMIT_KEYS;
    $limitFields = [
        ['ph_min',        'pH minimum',                  '0.1', 'Samples below this fail'],
        ['ph_max',        'pH maximum',                  '0.1', 'Samples above this fail'],
        ['ec_max',        'EC maximum',                  'any', 'Same unit as your recorded EC values'],
        ['tds_max',       'TDS maximum (mg/L)',          'any', 'Samples above this fail'],
        ['colony_max',    'Colony maximum (CFU/100 mL)', 'any', '0 = none allowed'],
        ['turbidity_max', 'Turbidity maximum (NTU)',     'any', 'Samples above this fail'],
    ];
    $customLimits = collect($limitKeys)->contains(fn ($k) => request()->filled($k));
@endphp

<style>
    .ag-sum-card { border: 1px solid rgba(67, 89, 113, .12); border-radius: .75rem; height: 100%; }
    .ag-sum-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center;
                   justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
    .ag-sum-number { font-size: 2rem; font-weight: 700; line-height: 1.1; }
    .ag-sum-section { font-size: .75rem; letter-spacing: .08em; text-transform: uppercase;
                      color: #8592a3; font-weight: 600; margin: 1.75rem 0 .75rem; }
    .ag-sum-progress { height: 8px; border-radius: 6px; }
    .ag-sum-table-wrap { max-height: 420px; overflow: auto; }
    .ag-sum-table-wrap thead th { position: sticky; top: 0; background: #f5f5f9; z-index: 1; }
    .ag-sum-chart { position: relative; height: 260px; }
    details.ag-sum-details > summary::-webkit-details-marker { display: none; }
</style>

<div class="tab-pane fade show active" id="summary" role="tabpanel">

    {{-- Header + cohort filter --}}
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h5 class="mb-1">Agriculture Monitoring Summary</h5>
            <small class="text-muted">
                As of {{ $s['as_of']->format('d M Y') }} · Cohort: <strong>{{ $s['cohort'] }}</strong>
            </small>
        </div>

        <form method="GET" action="{{ url('agriculture-analysis') }}" class="d-flex flex-wrap align-items-end gap-2">
            {{-- keep the water thresholds (and any other params) when changing the cohort --}}
            @foreach (request()->except(['summary_from', 'summary_to', '_token']) as $k => $v)
                @if (is_scalar($v))
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
            <div>
                <label class="form-label small mb-1 mt-0">Cohort from</label>
                <input type="date" name="summary_from" value="{{ request('summary_from') }}"
                       class="form-control form-control-sm">
            </div>
            <div>
                <label class="form-label small mb-1 mt-0">Cohort to</label>
                <input type="date" name="summary_to" value="{{ request('summary_to') }}"
                       class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-filter me-1"></i> Apply
            </button>
            @if ($s['filtered'])
                <a href="{{ url('agriculture-analysis') . '?' . http_build_query(request()->except(['summary_from', 'summary_to'])) }}"
                   class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
        </form>
    </div>

    @if (!$s['uss_available'])
        <div class="alert alert-warning d-flex align-items-center" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            The USS survey service could not be reached, so USS indicators are hidden and are not counted below.
        </div>
    @endif

    {{-- Overview --}}
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card ag-sum-card"><div class="card-body d-flex align-items-center gap-3">
                <div class="ag-sum-icon bg-label-primary"><i class="fas fa-home"></i></div>
                <div>
                    <div class="text-muted small">Households tracked</div>
                    <div class="ag-sum-number">{{ number_format($s['total']) }}</div>
                </div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card ag-sum-card"><div class="card-body d-flex align-items-center gap-3">
                <div class="ag-sum-icon bg-label-info"><i class="fas fa-vial"></i></div>
                <div>
                    <div class="text-muted small">Water samples recorded</div>
                    <div class="ag-sum-number">{{ number_format($s['water_samples']['recorded']) }}</div>
                </div>
            </div></div>
        </div>
        <div class="col-md-4">
            @php $needs = $s['water_samples']['action_needed']; @endphp
            <div class="card ag-sum-card"><div class="card-body d-flex align-items-center gap-3">
                <div class="ag-sum-icon bg-label-{{ $needs > 0 ? 'danger' : 'success' }}">
                    <i class="fas {{ $needs > 0 ? 'fa-exclamation-triangle' : 'fa-check-circle' }}"></i>
                </div>
                <div>
                    <div class="text-muted small">Water samples needing action</div>
                    <div class="ag-sum-number">{{ number_format($needs) }}</div>
                </div>
            </div></div>
        </div>
    </div>

    {{-- Water quality thresholds (entered by the user) --}}
    <details class="card ag-sum-card ag-sum-details mt-3" {{ $errors->any() ? 'open' : '' }}>
        <summary class="card-body d-flex justify-content-between align-items-center" style="cursor:pointer; list-style:none;">
            <span class="fw-semibold">
                <i class="fas fa-sliders-h text-primary me-2"></i>Water quality thresholds
                @if ($customLimits)
                    <span class="badge bg-label-primary ms-1">Custom</span>
                @endif
                <small class="text-muted fw-normal ms-2">
                    pH {{ $wl['ph_min'] + 0 }}–{{ $wl['ph_max'] + 0 }} · EC ≤ {{ $wl['ec_max'] + 0 }} ·
                    TDS ≤ {{ $wl['tds_max'] + 0 }} · Colony ≤ {{ $wl['colony_max'] + 0 }} ·
                    Turbidity ≤ {{ $wl['turbidity_max'] + 0 }}
                </small>
            </span>
            <span class="text-primary small">Edit</span>
        </summary>

        <div class="card-body border-top pt-3">
            <form method="GET" action="{{ url('agriculture-analysis') }}">
                {{-- keep the cohort filter and any other params --}}
                @foreach (request()->except(array_merge($limitKeys, ['_token'])) as $k => $v)
                    @if (is_scalar($v))
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach

                @if ($errors->any())
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-3">
                    @foreach ($limitFields as [$name, $label, $step, $help])
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label small mb-1 mt-0" for="wl_{{ $name }}">{{ $label }}</label>
                            <input type="number" step="{{ $step }}" min="0" required
                                   id="wl_{{ $name }}" name="{{ $name }}"
                                   value="{{ old($name, $wl[$name] + 0) }}"
                                   class="form-control form-control-sm @error($name) is-invalid @enderror">
                            <small class="text-muted">{{ $help }}</small>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-check me-1"></i> Apply thresholds
                    </button>
                    @if ($customLimits)
                        <a href="{{ url('agriculture-analysis') . '?' . http_build_query(request()->except($limitKeys)) }}"
                           class="btn btn-outline-secondary btn-sm">Reset to defaults</a>
                    @endif
                    <small class="text-muted ms-md-2">
                        Used for "Water samples needing action". Values are not saved; they apply to this page view only.
                    </small>
                </div>
            </form>
        </div>
    </details>

    {{-- Overdue follow-ups --}}
    <div class="ag-sum-section">Overdue follow-ups</div>
    <div class="row g-3">
        @foreach ($overdueCards as $c)
            @php $st = $s['overdue'][$c['key']]; $color = $sev($st['pct']); @endphp
            <div class="col-md-4">
                <div class="card ag-sum-card"><div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="ag-sum-icon bg-label-{{ $color }}"><i class="fas {{ $c['icon'] }}"></i></div>
                        <span class="badge bg-label-{{ $color }}">{{ $pctTxt($st) }}</span>
                    </div>
                    <div class="text-muted small">{{ $c['title'] }}</div>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <span class="ag-sum-number">{{ $count($st) }}</span>
                        <span class="text-muted small">of {{ number_format($s['total']) }} households</span>
                    </div>
                    <div class="progress ag-sum-progress mb-2">
                        <div class="progress-bar bg-{{ $color }}" role="progressbar"
                             style="width: {{ $st['pct'] ?? 0 }}%"></div>
                    </div>
                    <small class="text-muted">{{ $c['hint'] }}</small>
                </div></div>
            </div>
        @endforeach
    </div>

    {{-- Households missing data --}}
    <div class="ag-sum-section">Households missing data</div>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card ag-sum-card"><div class="card-body">
                @foreach ($missingItems as $item)
                    @php $st = $s['missing'][$item['key']]; $color = $sev($st['pct']); @endphp
                    <div class="{{ $loop->last ? '' : 'mb-4' }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold">
                                <i class="fas {{ $item['icon'] }} text-{{ $color }} me-2"></i>{{ $item['label'] }}
                            </span>
                            <span>
                                <strong>{{ $count($st) }}</strong>
                                <span class="badge bg-label-{{ $color }} ms-2">{{ $pctTxt($st) }}</span>
                            </span>
                        </div>
                        <div class="progress ag-sum-progress">
                            <div class="progress-bar bg-{{ $color }}" role="progressbar"
                                 style="width: {{ $st['pct'] ?? 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div></div>
        </div>

        <div class="col-lg-5">
            <div class="card ag-sum-card"><div class="card-body">
                <div class="fw-semibold mb-3">Data completeness</div>
                @if ($s['total'] > 0)
                    <div class="ag-sum-chart"><canvas id="agSumCompletenessChart"></canvas></div>
                @else
                    <div class="text-center text-muted py-5">No households in this cohort.</div>
                @endif
            </div></div>
        </div>
    </div>

    {{-- Follow-up list --}}
    <div class="ag-sum-section">Follow-up list</div>
    <div class="card ag-sum-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="mb-0">
                Households missing data
                <span class="badge bg-label-{{ count($s['follow_up']) ? 'danger' : 'success' }} ms-2">
                    {{ count($s['follow_up']) }}
                </span>
            </h6>
            @if (count($s['follow_up']))
                <input type="search" id="agSumSearch" class="form-control form-control-sm"
                       style="max-width: 240px" placeholder="Search household or community…">
            @endif
        </div>

        @if (count($s['follow_up']))
            <div class="ag-sum-table-wrap">
                <table class="table table-hover align-middle mb-0" id="agSumTable">
                    <thead>
                        <tr>
                            <th>Household</th>
                            <th>Community</th>
                            <th class="text-center">Water sampling</th>
                            <th class="text-center">USS upload</th>
                            <th class="text-center">Monitoring survey</th>
                            <th class="text-center">Missing</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($s['follow_up'] as $r)
                            <tr>
                                <td>
                                    <a href="{{ url('agriculture-user/' . $r['holder_id']) }}" target="_blank">
                                        {{ $r['name'] }}
                                    </a>
                                </td>
                                <td>{{ $r['community'] }}</td>
                                @foreach (['water', 'uss', 'survey'] as $key)
                                    <td class="text-center">
                                        @if ($key === 'uss' && !$s['uss_available'])
                                            <span class="badge bg-label-secondary">—</span>
                                        @elseif ($r[$key])
                                            <span class="badge bg-label-danger">Missing</span>
                                        @else
                                            <span class="badge bg-label-success">OK</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center">
                                    <span class="badge bg-{{ $r['missing_count'] >= 3 ? 'danger' : ($r['missing_count'] == 2 ? 'warning' : 'secondary') }}">
                                        {{ $r['missing_count'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="card-body text-center py-5">
                <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                <div class="text-muted">Every household has water sampling, a USS upload and a monitoring survey.</div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Data completeness doughnut
    const chartEl = document.getElementById('agSumCompletenessChart');
    if (chartEl && typeof Chart !== 'undefined') {
        new Chart(chartEl, {
            type: 'doughnut',
            data: {
                labels: ['Complete', 'Missing 1 item', 'Missing 2 items', 'Missing 3 items'],
                datasets: [{
                    data: @json(array_values($s['distribution'])),
                    backgroundColor: ['#71dd37', '#ffab00', '#fd7e14', '#ff3e1d'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // Follow-up list search
    const search = document.getElementById('agSumSearch');
    if (search) {
        search.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('#agSumTable tbody tr').forEach(function (tr) {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
});
</script>