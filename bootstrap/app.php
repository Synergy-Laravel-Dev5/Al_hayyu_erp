<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'api/*',
            '*/api/*',
            'public/*',
            'app-panel/api/*',
            'public/api/*',
            'public/app-panel/api/*',
            'forgot-password',
            'forgotPassword',
            'reset-password',
            'resetPassword',
            'verify-otp',
            'verifyOtp',
            'resend-otp',
            'resendOtp',
            'login',
            'register',
            'google-login',
            'googleLogin',
        ]);

        $middleware->alias([
            'account.auth' => \App\Http\Middleware\AccountAuthMiddleware::class,
            'account.admin' => \App\Http\Middleware\AccountAdminMiddleware::class,
            'account.agent' => \App\Http\Middleware\AccountAgentMiddleware::class,
            'app.auth' => \App\Http\Middleware\AppPanelAuthMiddleware::class,
            'tsl.auth' => \App\Http\Middleware\AppPanelAuthMiddleware::class,
            'hgo.api.auth' => \App\Http\Middleware\HgoApiAuthMiddleware::class,
            'auth:sanctum' => \App\Http\Middleware\AppUserApiAuthMiddleware::class,
            'app.api.auth' => \App\Http\Middleware\AppUserApiAuthMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            $postMax = ini_get('post_max_size');
            $msg = "The uploaded file(s) or form data is too large for the server (Current server limit: post_max_size = {$postMax}). Please upload smaller or compressed files.";

            if ($request->expectsJson() || $request->is('api/*') || $request->is('*/api/*') || $request->is('public/api/*') || $request->is('public/app-panel/api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 413);
            }

            return redirect()->back()
                ->withInput($request->except([
                    'flight_attachment', 'payment_proof', 'proof', 'attachment', 'documents_upload',
                    'mashaer_voucher', 'hotel_voucher', 'transport_ticket', 'visa_attachment'
                ]))
                ->with('error', $msg);
        });

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('*/api/*') || $request->is('public/api/*') || $request->is('public/app-panel/api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session or CSRF token mismatch.'
                ], 419);
            }
            if ($request->is('account*') || $request->is('public/account*')) {
                return redirect()->route('account.login')->with('error', 'Session expired. Please login again.');
            }
            if ($request->is('app-panel*') || $request->is('app*') || $request->is('public/app-panel*')) {
                return redirect()->route('app.login')->with('error', 'Session expired. Please login again.');
            }
            return redirect()->route('login')->with('error', 'Session expired. Please login again.');
        });
    })->create();
