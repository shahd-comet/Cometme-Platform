{{-- resources/views/system/water/partials/component-table.blade.php --}}
<table class="table ws-table">
    <thead>
        <tr>
            <th>Model</th>
            <th>Brand</th>
            <th class="text-end">Units</th>
            <th class="text-end">Cost / unit</th>
            <th class="text-end">Line total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
            <tr>
                <td class="fw-semibold">{{ $item->model }}</td>
                <td>{{ $item->brand ?? '-' }}</td>
                <td class="text-end">{{ $item->units }}</td>
                <td class="text-end">{{ number_format($item->cost ?? 0, 2) }} ₪</td>
                <td class="text-end">
                    {{ number_format(($item->cost ?? 0) * ($item->units ?? 0), 2) }} ₪
                </td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2">Total</td>
            <td class="text-end">{{ $items->sum('units') }}</td>
            <td></td>
            <td class="text-end">
                {{ number_format($items->sum(fn ($i) => ($i->cost ?? 0) * ($i->units ?? 0)), 2) }} ₪
            </td>
        </tr>
    </tfoot>
</table>