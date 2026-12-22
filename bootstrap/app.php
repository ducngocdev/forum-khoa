<?php

use App\Http\Middleware\EnsureAccountIsNotBanned;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'not_banned' => EnsureAccountIsNotBanned::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $message = 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 429);
            }

            return back()->withInput()->withErrors(['throttle' => $message]);
        });
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            $message = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang rồi thử lại.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 419);
            }

            return response()->view('errors.419', [], 419);
        });
    })->create();
