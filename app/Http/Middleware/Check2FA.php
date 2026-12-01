<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Check2FA
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('user')->user();

        if (!$user) {
            return redirect('login');
        }

        if (
            (string) $request->session()->get('user_2fa', '')
            !== (string) $user->id
        ) {
            return redirect()->route('2fa.index');
        }

        return $next($request);
    }
}