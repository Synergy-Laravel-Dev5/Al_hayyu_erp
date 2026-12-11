<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\User;
use Illuminate\Http\Request;

class HgoController extends Controller
{
    /**
     * Get a list of all active HGOs (Package Owners).
     */
    public function index(Request $request)
    {
        $user = \App\Http\Middleware\AppUserApiAuthMiddleware::resolveUser($request);

        $query = User::whereIn('user_type', ['hgo', 'company'])
                     ->where('status', 'active');

        if ($user && $user->hgo_id) {
            $query->where('id', $user->hgo_id);
        } elseif ($request->filled('id')) {
            $query->where('id', $request->id);
        }

        $hgos = $query->orderBy('company_name')
                      ->orderBy('name')
                      ->get()
                      ->map(function ($hgo) {
                          return $this->formatHgo($hgo);
                      });

        return response()->json([
            'success' => true,
            'count'   => $hgos->count(),
            'hgos'    => $hgos,
            'data'    => $hgos,
        ]);
    }

    /**
     * Get single HGO details.
     */
    public function show($id, Request $request)
    {
        $user = \App\Http\Middleware\AppUserApiAuthMiddleware::resolveUser($request);

        if ($user && $user->hgo_id && (int)$id !== (int)$user->hgo_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You can only view your assigned company.'
            ], 403);
        }

        $hgo = User::whereIn('user_type', ['hgo', 'company'])
                    ->where('status', 'active')
                    ->find($id);

        if (!$hgo) {
            return response()->json([
                'success' => false,
                'message' => 'HGO not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'hgo'     => $this->formatHgo($hgo),
            'data'    => $this->formatHgo($hgo),
        ]);
    }

    /**
     * Format HGO resource with full image URLs.
     */
    protected function formatHgo(User $hgo)
    {
        return [
            'id'                  => $hgo->id,
            'name'                => $hgo->name,
            'company_name'        => $hgo->company_name ?? $hgo->name,
            'email'               => $hgo->email,
            'phone'               => $hgo->phone,
            'user_type'           => $hgo->user_type,
            'logo'                => $hgo->logo,
            'logo_url'            => $hgo->logo_url,
            'profile_picture_url' => $hgo->profile_picture_url,
            'status'              => $hgo->status,
            'hajj_packages_count' => $hgo->hajjPackages()->where('status', 'active')->count(),
            'umrah_packages_count'=> $hgo->umrahPackages()->where('status', 'active')->count(),
        ];
    }
}

