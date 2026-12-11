<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AppPanelAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('app_user')->check() && !Auth::guard('tsl')->check()) {
            return redirect()->route('app.login')->with('error', 'Please login to access the App Panel.');
        }

        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();

        if ($user && $user->role !== 'admin' && !$user->isHgo()) {
            Auth::guard('app_user')->logout();
            Auth::guard('tsl')->logout();
            return redirect()->route('app.login')->with('error', 'You are not authorized to access this panel.');
        }

        return $next($request);
    }
}
