<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function report(Throwable $exception) // <-- USE Throwable HERE
    {
        parent::report($exception);
    }
    public function render($request, Throwable $exception) // AND HERE
    {
        // Expired/invalid CSRF token (form left open past the session lifetime, or the
        // session changed in another tab): send the user back to the form with a fresh
        // token instead of the bare "419 Page Expired" page.
        if ($exception instanceof \Illuminate\Session\TokenMismatchException && !$request->expectsJson()) {
            $message = 'Your session expired. Please try again.';

            if ($request->is('login') || $request->is('login/*') || $request->is('2fa*')) {
                return redirect()->route('login')
                    ->withInput($request->except($this->dontFlash))
                    ->with('message', $message);
            }

            return redirect()->back()
                ->withInput($request->except(array_merge($this->dontFlash, ['_token', '_method'])))
                ->with('warning', $message);
        }

        return parent::render($request, $exception);
    }
}
