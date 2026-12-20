<?php

namespace App\Http\Middleware;

use App\Services\TaskProgressService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTaskAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(app(TaskProgressService::class)->isAdmin(Auth::guard('user')->user()), 403);

        return $next($request);
    }
}
