<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AppPanel\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class AppUserApiAuthMiddleware
{
    /**
     * Handle an incoming API request for Mobile App Users.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Check Bearer Token
        $token = $request->bearerToken();

        // 2. Fallback to X-Auth-Token header or query/body parameter
        if (!$token) {
            $token = $request->header('X-Auth-Token') ?: $request->input('token');
        }

        if ($token) {
            // 1. Authenticate short clean token (Format: USER_ID|RANDOM_TOKEN)
            if (str_contains($token, '|')) {
                [$userId, $plainToken] = explode('|', $token, 2);
                if (is_numeric($userId) && !empty($plainToken)) {
                    $user = User::find($userId);
                    if ($user && !empty($user->remember_token) && ($user->remember_token === $plainToken || hash_equals($user->remember_token, $plainToken))) {
                        if (isset($user->status) && $user->status === 'inactive') {
                            return response()->json([
                                'success' => false,
                                'message' => 'Your account is inactive. Please contact support.'
                            ], 403);
                        }

                        Auth::guard('app_user')->setUser($user);
                        Auth::setUser($user);
                        $request->setUserResolver(fn() => $user);
                        return $next($request);
                    }
                }
            }

            // 2. Fallback to encrypted token (Legacy compatibility)
            try {
                $payload = json_decode(Crypt::decryptString($token), true);

                if (is_array($payload) && !empty($payload['user_id'])) {
                    if (isset($payload['expires_at']) && time() > $payload['expires_at']) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Token has expired. Please login again.'
                        ], 401);
                    }

                    $user = User::find($payload['user_id']);
                    if ($user) {
                        if (isset($user->status) && $user->status === 'inactive') {
                            return response()->json([
                                'success' => false,
                                'message' => 'Your account is inactive. Please contact support.'
                            ], 403);
                        }

                        Auth::guard('app_user')->setUser($user);
                        Auth::setUser($user);
                        $request->setUserResolver(fn() => $user);
                        return $next($request);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore fallback error
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired authentication token.'
            ], 401);
        }

        // 3. Fallback to session check if available
        if (Auth::guard('app_user')->check()) {
            $user = Auth::guard('app_user')->user();
            $request->setUserResolver(function () use ($user) {
                return $user;
            });
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Please provide a valid Bearer token in the Authorization header.'
        ], 401);
    }

    /**
     * Safely resolve the currently logged in mobile app user from Request, Guard, or Bearer token without throwing 401.
     */
    public static function resolveUser(Request $request): ?User
    {
        $user = $request->user();
        if ($user instanceof User) {
            return $user;
        }

        if (Auth::guard('app_user')->check()) {
            return Auth::guard('app_user')->user();
        }

        $token = $request->bearerToken() ?: ($request->header('X-Auth-Token') ?: $request->input('token'));
        if (!$token) {
            return null;
        }

        if (str_contains($token, '|')) {
            [$userId, $plainToken] = explode('|', $token, 2);
            if (is_numeric($userId) && !empty($plainToken)) {
                $found = User::find($userId);
                if ($found && !empty($found->remember_token) && hash_equals($found->remember_token, $plainToken)) {
                    if (!isset($found->status) || $found->status !== 'inactive') {
                        return $found;
                    }
                }
            }
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true);
            if (is_array($payload) && !empty($payload['user_id'])) {
                if (!isset($payload['expires_at']) || time() <= $payload['expires_at']) {
                    $found = User::find($payload['user_id']);
                    if ($found && (!isset($found->status) || $found->status !== 'inactive')) {
                        return $found;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore fallback error
        }

        return null;
    }
}
