<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#333;line-height:1.5">
    <h2 style="margin-bottom:8px">Employees without tasks</h2>
    <p>
        For the week of <strong>{{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }}</strong>,
        these {{ $missing->count() }} employee(s) still have no tasks on their plan:
    </p>
    <ul>
        @foreach($missing as $u)
            <li>{{ $u->name }}@if($u->role) <span style="color:#888">({{ $u->role }})</span>@endif</li>
        @endforeach
    </ul>
    <p>
        <a href="{{ $url }}" style="display:inline-block;background:#2f6f5e;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">
            Open team tasks
        </a>
    </p>
</div>
