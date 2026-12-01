<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-md-6">
            <div>
                <small class="text-muted">System</small>
                <div class="h6">{{ $payload['system'] ?? '' }}</div>
            </div>
        </div>
        <div class="col-md-6 text-right">
            <small class="text-muted">Community</small>
            <div class="h6">{{ $payload['community'] ?? '' }}</div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <small class="text-muted">Date Returned</small>
            <div class="h6">{{ $payload['date'] ?? '' }}</div>
        </div>
        <div class="col-md-8">
            <small class="text-muted">Notes</small>
            <div class="">{{ $payload['notes'] ?? '' }}</div>
        </div>
    </div>

    <div class="mb-2"><strong>Returned Components</strong></div>

    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead>
                <tr class="bg-danger text-white">
                    <th>Type (Model)</th>
                    <th class="text-center">Total Units</th>
                    <th class="text-center">Unit</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Total Cost</th>
                    <th class="text-center">Retrieved by Us</th>
                    <th class="text-center">Taken by Residents</th>
                    <th class="text-center">Damaged</th>
                </tr>
            </thead>
            <tbody>
            @php $totalUnits = 0; $totalCost = 0; @endphp
            @forelse($payload['items'] as $it)
                @php
                    $units = $it['units'] ?? $it['quantity'] ?? 0;
                    $unitCost = $it['unit_cost'] ?? 0;
                    $rowTotal = ($unitCost * $units);
                    $totalUnits += (float)$units;
                    $totalCost += (float)$rowTotal;
                @endphp
                <tr>
                    <td>{{ $it['component_name'] ?? '' }}</td>
                    <td class="text-center">{{ $units }}</td>
                    <td class="text-center">{{ $it['unit'] ?? '' }}</td>
                    <td class="text-end">{{ $unitCost ? number_format($unitCost,0) : '' }}</td>
                    <td class="text-end">{{ $rowTotal ? number_format($rowTotal,0) : '' }}</td>
                    <td class="text-center">{{ $it['number_of_retrieved_by_us'] ?? '' }}</td>
                    <td class="text-center">{{ $it['number_of_taken_by_residents'] ?? '' }}</td>
                    <td class="text-center">{{ $it['number_of_damaged'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">No components</td>
                </tr>
            @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th>TOTAL</th>
                    <th class="text-center">{{ $totalUnits }}</th>
                    <th></th>
                    <th class="text-end"></th>
                    <th class="text-end">{{ $totalCost ? number_format($totalCost,0) : '' }}</th>
                    <th colspan="3"></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>