<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AccountAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('account')->check()) {
            return redirect()->route('account.login')->with('error', 'Please login to access the Accounts Panel.');
        }

        $user = Auth::guard('account')->user();
        if (isset($user->status) && (int)$user->status === 0) {
            Auth::guard('account')->logout();
            session()->forget(['selected_hajj_season_id', 'selected_hajj_season_name', 'selected_hajj_season_year']);
            return redirect()->route('account.login')->with('error', 'Your account has been deactivated. Please contact the system administrator.');
        }

        return $next($request);
    }
}