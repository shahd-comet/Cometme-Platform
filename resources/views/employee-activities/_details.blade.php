{{-- "Show details" table of one activity. Loaded when the reader opens it. --}}
<table class="table table-sm mb-0 mt-2">
    @if(count($item['snapshot']))
        @foreach($item['snapshot'] as $row)
            <tr><th>{{ $row['label'] }}</th><td>{{ $row['value'] }}</td></tr>
        @endforeach
    @else
        <thead><tr><th></th><th>Before</th><th>After</th></tr></thead>
        @foreach($item['changes'] as $change)
            <tr><th>{{ $change['label'] }}</th><td class="act-old">{{ $change['old'] }}</td><td class="act-new">{{ $change['new'] }}</td></tr>
        @endforeach
    @endif
</table>
