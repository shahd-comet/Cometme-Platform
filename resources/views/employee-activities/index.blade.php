@extends('layouts/layoutMaster')

@section('title', 'Employee Activities')

@include('layouts.all')

@section('content')
<style>
    .activity-dashboard .activity-heading { margin-bottom: 1.25rem; }
    .activity-dashboard .activity-value { white-space: pre-wrap; overflow-wrap: anywhere; max-width: 36rem; margin: 0; }
    .activity-dashboard .activity-detail { min-width: 18rem; }
    .activity-dashboard summary { cursor: pointer; color: #566a7f; font-weight: 600; }
    .activity-dashboard .activity-number { font-size: 1.8rem; font-weight: 700; }
    .activity-dashboard .table td { vertical-align: top; }
    .activity-dashboard .badge { white-space: normal; }
</style>

<div class="activity-dashboard">
    <div class="activity-heading">
        <h4 class="mb-1">Employee Activities</h4>
        <p class="text-muted mb-0">Select an employee to review their recorded activities and data changes.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('employee-activities.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="activity-from" class="form-label">From</label>
                    <input id="activity-from" name="from" type="date" class="form-control" value="{{ $filters['from'] }}" required>
                </div>
                <div class="col-md-3">
                    <label for="activity-to" class="form-label">To</label>
                    <input id="activity-to" name="to" type="date" class="form-control" value="{{ $filters['to'] }}" required>
                </div>
                <div class="col-md-3">
                    <label for="activity-employee" class="form-label">Employee</label>
                    <select id="activity-employee" name="employee" class="form-select">
                        <option value="">All employees and system activities</option>
                        <option value="system" @selected(($filters['employee'] ?? '') === 'system')>System / unattributed</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->user_id }}" @selected((string) ($filters['employee'] ?? '') === (string) $employee->user_id)>
                                {{ $employee->employee_name ?: 'Unnamed employee' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="activity-section" class="form-label">Section</label>
                    <select id="activity-section" name="section" class="form-select">
                        <option value="">All sections</option>
                        @foreach($sections as $section)
                            <option value="{{ $section }}" @selected(($filters['section'] ?? '') === $section)>{{ $sectionLabels[$section] ?? ucwords(str_replace('_', ' ', $section)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="activity-action" class="form-label">Action</label>
                    <select id="activity-action" name="action" class="form-select">
                        <option value="">All actions</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $actionLabels[$action] ?? ucfirst($action) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="activity-source" class="form-label">Source</label>
                    <select id="activity-source" name="source" class="form-select">
                        <option value="">All sources</option>
                        @foreach($sources as $source)
                            <option value="{{ $source }}" @selected(($filters['source'] ?? '') === $source)>{{ $sourceLabels[$source] ?? ucfirst($source) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="activity-per-page" class="form-label">Activities per page</label>
                    <select id="activity-per-page" name="per_page" class="form-select">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected((int) $filters['per_page'] === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                    <a href="{{ route('employee-activities.index') }}" class="btn btn-outline-secondary">Reset to last 7 days</a>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted">{{ $filters['from'] }} — {{ $filters['to'] }} · All totals below follow the selected filters. Times use Palestine ({{ $displayTimezone }}).</p>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">Total activities</div><div class="activity-number">{{ number_format($totalActivities) }}</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">Employees with recorded activity</div><div class="activity-number">{{ number_format($activeEmployees) }}</div></div></div></div>
        @foreach($actionLabels as $action => $label)
            <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">{{ $label }}</div><div class="activity-number">{{ number_format((int) ($actionCounts[$action] ?? 0)) }}</div></div></div></div>
        @endforeach
    </div>

    <div class="card mb-4">
        <h5 class="card-header">Activity by employee</h5>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Employee</th><th>Total</th>@foreach($actionLabels as $label)<th>{{ $label }}</th>@endforeach<th>Latest activity (Palestine)</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse($employeeSummary as $summary)
                        <tr>
                            <td>{{ $summary->user_id === null ? 'System / unattributed' : ($employeeNames[$summary->user_id] ?? 'Unnamed employee') }}</td>
                            <td><strong>{{ number_format($summary->total) }}</strong></td>
                            @foreach($actionLabels as $action => $label)
                                <td>{{ number_format((int) $summary->{$action . '_count'}) }}</td>
                            @endforeach
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($summary->latest_activity_at, $storageTimezone)->setTimezone($displayTimezone)->format('Y-m-d H:i:s') }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('employee-activities.index', array_merge(\Illuminate\Support\Arr::except(request()->query(), ['page', 'employee_page']), ['employee' => $summary->user_id === null ? 'system' : $summary->user_id])) }}#employee-history">View activities</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($actionLabels) + 4 }}" class="text-center text-muted py-4">No activities match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $employeeSummary->links('pagination::bootstrap-4') }}</div>
    </div>

    @if($selectedEmployee)
    <div class="card" id="employee-history">
        <div class="card-header">
            <h5 class="mb-2">Activities — {{ $selectedEmployeeName }}</h5>
            <a href="{{ route('employee-activities.index', \Illuminate\Support\Arr::except(request()->query(), ['employee', 'page', 'employee_page'])) }}" class="btn btn-sm btn-outline-secondary">Back to all employees</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Date and time</th><th>Employee</th><th>Section</th><th>Action</th><th>Record</th><th>Source</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse($activities as $activity)
                        @php
                            $old = $activity->old_values ?? [];
                            $old = is_array($old) ? $old : (json_decode($old, true) ?: []);
                            $old = is_array($old) ? $old : [];
                            $new = $activity->new_values ?? [];
                            $new = is_array($new) ? $new : (json_decode($new, true) ?: []);
                            $new = is_array($new) ? $new : [];
                            $fields = array_unique(array_merge(array_keys($old), array_keys($new)));
                            $colors = ['login' => 'info', 'logout' => 'secondary', 'create' => 'success', 'update' => 'primary', 'archive' => 'warning', 'restore' => 'success', 'delete' => 'danger'];
                            $formatValue = static function ($value) {
                                if ($value === null) return '(empty / null)';
                                if ($value === '') return '(empty text)';
                                if (is_bool($value)) return $value ? 'Yes' : 'No';
                                if (is_array($value)) return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                                return (string) $value;
                            };
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ $activity->getRawOriginal('created_at') ? \Carbon\Carbon::parse($activity->getRawOriginal('created_at'), $storageTimezone)->setTimezone($displayTimezone)->format('Y-m-d H:i:s') : '—' }}</td>
                            <td>{{ $activity->employee_name ?: ($activity->user_id === null ? 'System / unattributed' : 'Unnamed employee') }}</td>
                            <td>{{ $sectionLabels[$activity->section] ?? ucwords(str_replace('_', ' ', $activity->section)) }}</td>
                            <td><span class="badge bg-label-{{ $colors[$activity->action] ?? 'secondary' }}">{{ $actionLabels[$activity->action] ?? ucfirst($activity->action) }}</span></td>
                            <td>{{ $activity->subject_name ?: '—' }}</td>
                            <td>{{ $sourceLabels[$activity->source] ?? $activity->source }}</td>
                            <td class="activity-detail">
                                <details>
                                    <summary>View details{{ count($fields) ? ' (' . count($fields) . ' fields)' : '' }}</summary>
                                    <div class="mt-2">
                                        <p class="mb-2">{{ $activity->description }}</p>
                                        @if(count($fields))
                                            <table class="table table-sm table-bordered mb-2">
                                                <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                                                <tbody>
                                                    @foreach($fields as $field)
                                                        <tr>
                                                            <td>{{ ucwords(str_replace('_', ' ', $field)) }}</td>
                                                            <td><div class="activity-value">{{ array_key_exists($field, $old) ? $formatValue($old[$field]) : '—' }}</div></td>
                                                            <td><div class="activity-value">{{ array_key_exists($field, $new) ? $formatValue($new[$field]) : '—' }}</div></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        @else
                                            <p class="text-muted mb-0">No data fields changed in this activity.</p>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No activities match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">
            <p class="text-muted mb-2">Showing {{ $activities->firstItem() ?? 0 }}–{{ $activities->lastItem() ?? 0 }} of {{ number_format($activities->total()) }} activities.</p>
            {{ $activities->links('pagination::bootstrap-4') }}
        </div>
    </div>
    @else
        <div class="alert alert-info">Choose “View activities” beside an employee to see their history. System / unattributed records are listed separately.</div>
    @endif
</div>
@endsection
