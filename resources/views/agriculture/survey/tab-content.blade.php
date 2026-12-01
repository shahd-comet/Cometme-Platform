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
