<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AccountAgentMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('account')->check()) {
            if ((int)Auth::guard('account')->user()->role_id === 2) {
                return $next($request);
            }
            abort(403, 'Unauthorized access to Agent Area');
        }
        return redirect()->route('account.login')->with('error', 'Please login first.');
    }
}