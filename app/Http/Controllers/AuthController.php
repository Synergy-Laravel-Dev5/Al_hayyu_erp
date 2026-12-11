<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|min:3',
        ]);

        $email = strtolower(trim($request->input('email')));
        $password = $request->input('password');

        // 1. Try Web Guard (User Model)
        $user = User::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();

        // Auto-provision admin if database wasn't seeded on live server
        if (!$user && in_array($email, ['admin@gmail.com', 'admin@alafuw.com', 'admin@al-afuw.com'])) {
            $user = User::create([
                'name' => 'Admin User',
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 'active',
            ]);

            try {
                $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
                $permissions = \Spatie\Permission\Models\Permission::all();
                if ($permissions->count() > 0) {
                    $adminRole->syncPermissions($permissions);
                }
                $user->assignRole($adminRole);
            } catch (\Exception $e) {
                // Ignore role assignment if roles table isn't migrated yet
            }
        }

        if ($user) {
            $isValid = Hash::check($password, $user->password);

            // If not matched, check if account user has this password
            if (!$isValid) {
                $accCheck = \App\Models\AccountUser::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();
                if ($accCheck && Hash::check($password, $accCheck->password)) {
                    $isValid = true;
                    $user->password = Hash::make($password);
                    $user->save();
                }
            }

            if ($isValid) {
                if ($user->company_id) {
                    // Company user under web guard
                    if (Auth::guard('web')->check() && !Auth::guard('web')->user()->company_id) {
                        Auth::guard('web')->logout();
                    }
                    if ($user->company) {
                        $compLogin = \App\Models\CompanyLogin::where('company_id', $user->company_id)->first();
                        if ($compLogin) {
                            Auth::guard('company')->login($compLogin, $request->boolean('remember'));
                        }
                        $accUser = \App\Services\LedgerSyncService::findOrCreateAccountUserForCompany($user->company, $email, $password);
                        if ($accUser) {
                            Auth::guard('account')->login($accUser, $request->boolean('remember'));
                        }
                    }
                } else {
                    // Admin user under web guard
                    if (Auth::guard('company')->check()) {
                        Auth::guard('company')->logout();
                    }
                    $accUser = \App\Models\AccountUser::where('role_id', 1)->where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();
                    if ($accUser) {
                        Auth::guard('account')->login($accUser, $request->boolean('remember'));
                    }
                }

                Auth::guard('web')->login($user, $request->boolean('remember'));
                $request->session()->regenerate();
                logUserActivity('User Logged In', 'Web Login successful from IP ' . $request->ip());

                return redirect()->route('dashboard')
                    ->with('success', 'Login successful!');
            }
        }

        // 2. Try Company Login Guard (CompanyLogin / Company Model)
        $compLogin = \App\Models\CompanyLogin::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();
        if ($compLogin && Hash::check($password, $compLogin->password)) {
            // Purge web admin session
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
            }
            Auth::guard('company')->login($compLogin, $request->boolean('remember'));
            if ($compLogin->company) {
                $accUser = \App\Services\LedgerSyncService::findOrCreateAccountUserForCompany($compLogin->company, $email, $password);
                if ($accUser) {
                    Auth::guard('account')->login($accUser, $request->boolean('remember'));
                }
            }
            $request->session()->regenerate();
            logUserActivity('Company Logged In', 'Company Login successful from IP ' . $request->ip());

            return redirect()->route('dashboard')
                ->with('success', 'Login successful!');
        }

        // 3. Try Account User Guard (AccountUser Model)
        $accountUser = \App\Models\AccountUser::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();
        if ($accountUser && Hash::check($password, $accountUser->password)) {
            if ((int)$accountUser->role_id === 2) {
                if (Auth::guard('web')->check()) {
                    Auth::guard('web')->logout();
                }
                $compLogin = \App\Services\LedgerSyncService::findOrCreateCompanyLoginForAccountUser($accountUser);
                if ($compLogin) {
                    Auth::guard('company')->login($compLogin, $request->boolean('remember'));
                }
            } elseif ((int)$accountUser->role_id === 1) {
                if (Auth::guard('company')->check()) {
                    Auth::guard('company')->logout();
                }
                $webUser = \App\Models\User::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();
                if ($webUser) {
                    Auth::guard('web')->login($webUser, $request->boolean('remember'));
                }
            }

            Auth::guard('account')->login($accountUser, $request->boolean('remember'));
            $request->session()->regenerate();
            logUserActivity('Account User Logged In', 'Account User Login successful from IP ' . $request->ip());

            return redirect()->route('account.dashboard')
                ->with('success', 'Login successful!');
        }

        // 4. Try App Panel User Guard (AppPanel User Model)
        $appUser = \App\Models\AppPanel\User::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->first();
        if ($appUser && Hash::check($password, $appUser->password)) {
            Auth::guard('app_user')->login($appUser, $request->boolean('remember'));
            $request->session()->regenerate();
            logUserActivity('App User Logged In', 'App User Login successful from IP ' . $request->ip());

            return redirect()->route('app.dashboard')
                ->with('success', 'Login successful!');
        }

        // Standard Attempt Fallback
        if (Auth::guard('web')->attempt(['email' => $email, 'password' => $password], $request->boolean('remember'))) {
            $request->session()->regenerate();
            logUserActivity('User Logged In', 'Web Login successful from IP ' . $request->ip());

            return redirect()->route('dashboard')
                ->with('success', 'Login successful!');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Invalid email or password.',
            ]);
    }
    public function logout(Request $request)
    {
        if (Auth::guard('web')->check()) {
            logUserActivity('User Logged Out', 'Web user logged out');
            Auth::guard('web')->logout();
        }

        if (Auth::guard('company')->check()) {
            logUserActivity('Company Logged Out', 'Company user logged out');
            Auth::guard('company')->logout();
        }

        if (Auth::guard('account')->check()) {
            Auth::guard('account')->logout();
        }

        if (Auth::guard('app_user')->check()) {
            Auth::guard('app_user')->logout();
        }

        if (Auth::guard('tsl')->check()) {
            Auth::guard('tsl')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'You have been logged out successfully.');
    }

    public function changePassword()
    {
        return view('change-password');
    }

    public function changePasswordPost(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:4|confirmed',
        ]);

        $user = Auth::guard('web')->user() ?? Auth::guard('account')->user() ?? Auth::guard('company')->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $newHash = Hash::make($request->new_password);
        $user->password = $newHash;
        $user->save();

        $email = strtolower(trim($user->email));

        // Sync admin password across User and AccountUser
        if ($user instanceof \App\Models\User || (isset($user->role_id) && $user->role_id == 1)) {
            \App\Models\User::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->update(['password' => $newHash]);
            \App\Models\AccountUser::where('role_id', 1)->where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->update(['password' => $newHash]);
        }

        // Sync company password across CompanyLogin and AccountUser
        if ($user instanceof \App\Models\CompanyLogin || (isset($user->role_id) && $user->role_id == 2)) {
            \App\Models\CompanyLogin::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->update(['password' => $newHash]);
            \App\Models\AccountUser::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->update(['password' => $newHash]);
        }

        logUserActivity('Password Changed', 'User password changed successfully');

        return back()->with('success', 'Password changed successfully!');
    }
}
