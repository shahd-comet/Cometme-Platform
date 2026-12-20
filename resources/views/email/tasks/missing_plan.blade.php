<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#333;line-height:1.5">
    <h2 style="margin-bottom:8px">Hi {{ $employeeName }},</h2>
    <p>
        There are no tasks on your plan for the week of
        <strong>{{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }}</strong>.
    </p>
    <p>Please take a few minutes to add what you are working on this week.</p>
    <p>
        <a href="{{ $url }}" style="display:inline-block;background:#2f6f5e;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">
            Add my tasks
        </a>
    </p>
    <p style="color:#888;font-size:12px">This reminder is sent automatically once a week to anyone with an empty plan.</p>
</div>
