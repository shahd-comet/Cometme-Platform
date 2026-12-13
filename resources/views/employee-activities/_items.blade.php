{{-- One block of timeline items. Used on page load and by "Load more". --}}
@php($lastDay = null)
@foreach($items as $item)
    @if($item['day'] !== $lastDay)
        @php($lastDay = $item['day'])
        <li class="act-day" data-day="{{ $item['day'] }}">{{ $item['day_label'] }}</li>
    @endif
    <li class="act-item act-{{ $item['color'] }}">
        <span class="act-icon" title="{{ $item['action_label'] }}"><i class="bx {{ $item['icon'] }}"></i></span>
        <div class="act-body">
            <div class="act-sentence">
                <strong>{{ $item['actor'] }}</strong>
                <span class="act-verb">{{ $item['verb'] }}</span>
                @if($item['subject_label']){{ $item['subject_label'] }}@endif
                @if($item['record_name'])
                    @if($item['record_url'])
                        <a href="{{ $item['record_url'] }}" target="_blank" rel="noopener" class="act-record">{{ $item['record_name'] }}</a>
                    @else
                        <span class="act-record">{{ $item['record_name'] }}</span>
                    @endif
                @endif
                @if($item['source'])
                    <span class="badge rounded-pill act-source">{{ $item['source'] }}</span>
                @endif
            </div>

            @if($item['action'] === 'update' && !count($item['changes']))
                <div class="act-changes fst-italic">Saved without any real change</div>
            @elseif(count($item['summary']))
                <div class="act-changes">
                    @foreach($item['summary'] as $change)
                        <span class="act-change">
                            {{ $change['label'] }}:
                            <span class="act-old">{{ \Illuminate\Support\Str::limit($change['old'], 40) }}</span>
                            <i class="bx bx-right-arrow-alt"></i>
                            <span class="act-new">{{ \Illuminate\Support\Str::limit($change['new'], 40) }}</span>
                        </span>
                    @endforeach
                    @if(count($item['changes']) > count($item['summary']))
                        <span class="text-muted">+{{ count($item['changes']) - count($item['summary']) }} more</span>
                    @endif
                </div>
            @endif

            @php($detailCount = count($item['changes']) > count($item['summary']) ? count($item['changes']) : count($item['snapshot']))
            @if($detailCount)
                <details class="act-details" @if($item['details_url']) data-url="{{ $item['details_url'] }}" @endif>
                    <summary>{{ count($item['snapshot']) ? 'Show details' : 'Show all changes' }} ({{ $detailCount }})</summary>
                    <div class="act-details-body">
                        @if($item['details_url'])
                            <div class="text-muted small mt-2">Loading…</div>
                        @else
                            @include('employee-activities._details', ['item' => $item])
                        @endif
                    </div>
                </details>
            @endif
        </div>
        <div class="act-meta">
            <div class="act-time" title="{{ $item['full_time'] }}">{{ $item['ago'] ?? $item['time'] }}</div>
            <div class="act-section">{{ $item['section'] }}</div>
        </div>
    </li>
@endforeach
