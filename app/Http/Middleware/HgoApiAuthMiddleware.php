<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AccountUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class HgoApiAuthMiddleware
{
    /**
     * Handle an incoming request for HGO API.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check Bearer Token first
        $token = $request->bearerToken();

        // Fallback to X-Auth-Token header or query/body parameter
        if (!$token) {
            $token = $request->header('X-Auth-Token') ?: $request->input('token');
        }

        if ($token) {
            try {
                $payload = json_decode(Crypt::decryptString($token), true);

                if (!is_array($payload) || empty($payload['user_id'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid authentication token structure.'
                    ], 401);
                }

                // Check token expiration if set
                if (isset($payload['expires_at']) && time() > $payload['expires_at']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Authentication token has expired. Please login again.'
                    ], 401);
                }

                $user = AccountUser::find($payload['user_id']);

                if (!$user) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User account not found.'
                    ], 401);
                }

                if (isset($user->status) && (int)$user->status === 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your account has been deactivated. Please contact administrator.'
                    ], 403);
                }

                // Bind authenticated user to account guard and request
                Auth::guard('account')->setUser($user);
                $request->setUserResolver(function () use ($user) {
                    return $user;
                });

                return $next($request);

            } catch (DecryptException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or malformed authentication token.'
                ], 401);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication error: ' . $e->getMessage()
                ], 401);
            }
        }

        // Check if user is already authenticated via session guard (web fallback)
        if (Auth::guard('account')->check()) {
            $user = Auth::guard('account')->user();
            if (isset($user->status) && (int)$user->status === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been deactivated.'
                ], 403);
            }
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Please provide a valid Bearer token in the Authorization header.'
        ], 401);
    }
}
