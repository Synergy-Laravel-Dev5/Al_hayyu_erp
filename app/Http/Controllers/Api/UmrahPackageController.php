<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\UmrahPackage;
use Illuminate\Http\Request;

class UmrahPackageController extends Controller
{
    /**
     * Get all active Umrah Packages.
     */
    public function index(Request $request)
    {
        $query = UmrahPackage::where('status', 'active');

        $query->with('hgo');

        $user = \App\Http\Middleware\AppUserApiAuthMiddleware::resolveUser($request);

        if ($user && $user->hgo_id) {
            $query->where('hgo_id', $user->hgo_id);
        } elseif ($request->filled('hgo_id')) {
            $query->where('hgo_id', $request->hgo_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('subtitle', 'like', "%{$search}%");
            });
        }

        $packages = $query->latest()->get()->map(function ($pkg) {
            return $this->formatPackage($pkg);
        });

        return response()->json([
            'success'  => true,
            'count'    => $packages->count(),
            'packages' => $packages,
            'data'     => $packages,
        ]);
    }

    /**
     * Get details of single Umrah Package.
     */
    public function show($id, Request $request)
    {
        $pkg = UmrahPackage::find($id);

        if (!$pkg) {
            return response()->json([
                'success' => false,
                'message' => 'Umrah package not found.'
            ], 404);
        }

        $user = \App\Http\Middleware\AppUserApiAuthMiddleware::resolveUser($request);
        if ($user && $user->hgo_id && $pkg->hgo_id && (int)$pkg->hgo_id !== (int)$user->hgo_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. This package does not belong to your company.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'package' => $this->formatPackage($pkg),
            'data'    => $this->formatPackage($pkg),
        ]);
    }

    protected function formatPackage($pkg)
    {
        $imageUrl = null;
        if ($pkg->image) {
            $imageUrl = str_starts_with($pkg->image, 'http') ? $pkg->image : asset('assets/images/packages/umrah/' . $pkg->image);
        }

                $hgoData = null;
        if ($pkg->hgo) {
            $hgoData = [
                'id'           => $pkg->hgo->id,
                'name'         => $pkg->hgo->name,
                'company_name' => $pkg->hgo->company_name,
                'email'        => $pkg->hgo->email,
            ];
        }

        return [
            'hgo' => $hgoData,

            'id'                     => $pkg->id,
            'title'                  => $pkg->title,
            'subtitle'               => $pkg->subtitle,
            'makkah_hotel_name'      => $pkg->makkah_hotel_name,
            'makkah_hotel_distance'  => $pkg->makkah_hotel_distance,
            'madinah_hotel_name'     => $pkg->madinah_hotel_name,
            'madinah_hotel_distance' => $pkg->madinah_hotel_distance,
            'travel_date_from'       => $pkg->travel_date_from,
            'travel_date_to'         => $pkg->travel_date_to,
            'price_sharing'          => (float) $pkg->price_sharing,
            'price_triple'           => (float) $pkg->price_triple,
            'price_double'           => (float) $pkg->price_double,
            'durations'              => $pkg->durations,
            'features'               => $pkg->features,
            'requirements'           => is_array($pkg->requirements) ? $pkg->requirements : json_decode($pkg->requirements ?? '[]', true),
            'description'            => $pkg->description,
            'image'                  => $pkg->image,
            'image_url'              => $imageUrl,
            'status'                 => $pkg->status,
        ];
    }
}

