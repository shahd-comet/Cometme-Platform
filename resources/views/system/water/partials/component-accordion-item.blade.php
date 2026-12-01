@php $subtotal = $items->sum(fn ($i) => ($i->cost ?? 0) * ($i->units ?? 0)); @endphp
<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#{{ $id }}">
            <span class="me-auto">{{ $label }} <small class="text-muted">· {{ $items->count() }} items</small></span>
            <span class="me-3 fw-semibold">{{ number_format($subtotal, 2) }} ₪</span>
        </button>
    </h2>
    <div id="{{ $id }}" class="accordion-collapse collapse" data-bs-parent="#{{ $parent }}">
        <div class="accordion-body">
            @include('system.water.partials.component-table', ['items' => $items])
        </div>
    </div>
</div>