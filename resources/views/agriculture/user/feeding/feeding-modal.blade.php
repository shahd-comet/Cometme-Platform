<style>
tr.total-row {
    --bs-table-bg: #2f6f1f !important;
    --bs-table-color: #ffffff !important;
    --bs-table-striped-bg: #2f6f1f !important;
    --bs-table-striped-color: #ffffff !important;
}

tr.total-row td {
    background-color: #2f6f1f !important;
    color: #ffffff !important;
    font-weight: bold !important;
}
</style>

<form id="feedingForm" method="POST" action="{{ route('agriculture-feeding.store', $holder->id) }}">
    @csrf

    <div class="table-responsive">
        <table class="table table-bordered table-sm text-center feeding-table">
            <thead>
                <tr>
                    <th>animal_type</th>
                    <th>Animal #</th>
                    <th>feed_item</th>
                    <th>amount</th>
                    <th>amount_unit</th>
                    <th>protein</th>
                    <th>calcium</th>
                    <th>phosphorus</th>
                    <th>sodium</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        <select name="animal_type_id[]" class="form-select form-select-sm">
                            @foreach($animalTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->english_name }}</option>
                            @endforeach
                        </select>
                    </td>

                    <td>
                        <input type="number" name="animal_number[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <select name="feed_item_id[]" class="form-select form-select-sm">
                            @foreach($feedItems as $item)
                                <option value="{{ $item->id }}">{{ $item->english_name }}</option>
                            @endforeach
                        </select>
                    </td>

                    <td>
                        <input type="number" step="0.01" name="amount[]" class="form-control form-control-sm">
                    </td>

                    <td>
                        <select name="amount_unit_id[]" class="form-select form-select-sm">
                            @foreach($amountUnits as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </td>

                    <td><input type="number" step="0.0001" name="protein[]" class="form-control form-control-sm"></td>
                    <td><input type="number" step="0.0001" name="calcium[]" class="form-control form-control-sm"></td>
                    <td><input type="number" step="0.0001" name="phosphorus[]" class="form-control form-control-sm"></td>
                    <td><input type="number" step="0.0001" name="sodium[]" class="form-control form-control-sm"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <button type="submit" class="btn btn-success">
        Save Feeding
    </button>
</form>

<hr>

<h5>Saved Feedings</h5>

<select id="animalTypesTemplate" class="d-none">
    @foreach($animalTypes as $type)
        <option value="{{ $type->id }}">{{ $type->english_name }}</option>
    @endforeach
</select>

<select id="feedItemsTemplate" class="d-none">
    @foreach($feedItems as $item)
        <option value="{{ $item->id }}">{{ $item->english_name }}</option>
    @endforeach
</select>

<select id="amountUnitsTemplate" class="d-none">
    @foreach($amountUnits as $unit)
        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
    @endforeach
</select>

<div class="table-responsive">
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Animal Type</th>
                <th>Animal #</th>
                <th>Feed Item</th>
                <th>Amount</th>
                <th>Unit</th>
                <th>Protein</th>
                <th>Calcium</th>
                <th>Phosphorus</th>
                <th>Sodium</th>
                <th>Notes</th>
                <th>Options</th>
            </tr>
        </thead>

        <tbody>
            @forelse($feedings as $animalTypeId => $rows)
                @foreach($rows as $feeding)
                    <tr id="feeding-row-{{ $feeding->id }}"
                        data-animal-type-id="{{ $feeding->animal_type_id }}"
                        data-feed-item-id="{{ $feeding->feed_item_id }}"
                        data-amount-unit-id="{{ $feeding->amount_unit_id }}">
                        
                        <td>{{ $feeding->animalType->english_name ?? '-' }}</td>
                        <td>{{ $feeding->animal_number ?? '-' }}</td>
                        <td>{{ $feeding->feedItem->english_name ?? '-' }}</td>
                        <td>{{ $feeding->amount }}</td>
                        <td>{{ $feeding->amountUnit->name ?? '-' }}</td>
                        <td>{{ $feeding->protein }}</td>
                        <td>{{ $feeding->calcium }}</td>
                        <td>{{ $feeding->phosphorus }}</td>
                        <td>{{ $feeding->sodium }}</td>
                        <td>
                            <a href="#"
                               class="text-primary me-2"
                               onclick="editFeeding({{ $feeding->id }}); return false;">
                                <i class="fa-solid fa-pen"></i>
                            </a>

                            <a href="#"
                               class="text-danger"
                               onclick="deleteFeeding({{ $feeding->id }}); return false;">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach

                <tr class="total-row">
                    <td colspan="3">Total</td>
                    <td colspan="2">{{ $rows->sum('amount') }}</td>
                    <td>{{ $rows->sum('protein') }}</td>
                    <td>{{ $rows->sum('calcium') }}</td>
                    <td>{{ $rows->sum('phosphorus') }}</td>
                    <td>{{ $rows->sum('sodium') }}</td>
                    <td></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="11">No feeding records found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>