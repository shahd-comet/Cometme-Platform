<?php

namespace App\Http\Controllers;

use App\Models\UserCode;
use App\Services\EmployeeActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFAController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:user');
    }

    public function index(Request $request)
    {
        $user = Auth::guard('user')->user();

        if (
            (string) $request->session()->get('user_2fa', '')
            === (string) $user->id
        ) {
            return redirect()->route('home');
        }

        return view('auth.2fa');
    }

    public function store(
        Request $request,
        EmployeeActivityLogger $logger
    ) {
        $user = Auth::guard('user')->user();

        // Avoid recording another login for an already verified session.
        if (
            (string) $request->session()->get('user_2fa', '')
            === (string) $user->id
        ) {
            return redirect()->route('home');
        }

        $request->validate([
            'code' => ['required', 'digits:4'],
        ]);

        $find = UserCode::where('user_id', $user->id)
            ->where('code', $request->input('code'))
            ->where('updated_at', '>=', now()->subMinutes(2))
            ->first();

        if (!$find) {
            return back()->with(
                'error',
                'The verification code is incorrect or has expired.'
            );
        }

        // Write the activity before marking this session as verified.
        $logger->authentication($user, 'login');

        // Consume the successful code.
        $find->delete();

        $request->session()->regenerate();
        $request->session()->put('user_2fa', $user->id);

        return redirect()->route('home');
    }

    public function resend(Request $request)
    {
        $user = Auth::guard('user')->user();

        if (
            (string) $request->session()->get('user_2fa', '')
            === (string) $user->id
        ) {
            return redirect()->route('home');
        }

        $user->generateCode();

        return back()->with(
            'success',
            'We sent you a code on your email.'
        );
    }
}