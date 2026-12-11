<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('app_user')->check() || Auth::guard('tsl')->check()) {
            return redirect()->route('app.dashboard');
        }
        return view('app_panel.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:3',
        ]);

        if (Auth::guard('app_user')->attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $user = Auth::guard('app_user')->user();
            if ($user->role !== 'admin' && !$user->isHgo()) {
                Auth::guard('app_user')->logout();
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => 'You are not authorized to access this panel.',
                    ]);
            }
            $request->session()->regenerate();
            return redirect()->route('app.dashboard')
                ->with('success', 'Login successful! Welcome to Al-Afuw App Panel.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Invalid email or password. Please try again.'
            ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('app_user')->logout();
        Auth::guard('tsl')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('app.login')
            ->with('success', 'You have been logged out successfully.');
    }
}
