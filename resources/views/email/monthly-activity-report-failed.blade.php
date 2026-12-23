The employee activity report for {{ $month }} could not be finished.

What went wrong:
{!! $reason !!}

@if(count($uploaded))
Already in Dropbox:
@foreach($uploaded as $file)
- {!! $file !!}
@endforeach

@endif
Nothing was archived: every activity is still on the Employee Activities page.

To try again, on the server run:
php artisan employee-activities:monthly-report --month={{ $month }}
