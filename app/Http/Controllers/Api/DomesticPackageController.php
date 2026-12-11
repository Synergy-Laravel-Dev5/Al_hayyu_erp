<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\DomesticPackage;
use Illuminate\Http\Request;

class DomesticPackageController extends Controller
{
    /**
     * Get all active Domestic Packages.
     */
    public function index(Request $request)
    {
        $query = DomesticPackage::where('status', 'active');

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
                  ->orWhere('departure_city', 'like', "%{$search}%")
                  ->orWhere('destination_city', 'like', "%{$search}%");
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
     * Get single Domestic Package.
     */
    public function show($id, Request $request)
    {
        $pkg = DomesticPackage::find($id);

        if (!$pkg) {
            return response()->json([
                'success' => false,
                'message' => 'Domestic package not found.'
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
            $imageUrl = str_starts_with($pkg->image, 'http') ? $pkg->image : asset('assets/images/packages/domestic/' . $pkg->image);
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

            'id'               => $pkg->id,
            'title'            => $pkg->title,
            'subtitle'         => $pkg->subtitle,
            'departure_city'   => $pkg->departure_city,
            'destination_city' => $pkg->destination_city,
            'hotel_name'       => $pkg->hotel_name,
            'hotel_rating'     => $pkg->hotel_rating,
            'duration_days'    => $pkg->duration_days,
            'travel_date_from' => $pkg->travel_date_from,
            'travel_date_to'   => $pkg->travel_date_to,
            'price_per_person' => (float) $pkg->price_per_person,
            'features'         => $pkg->features,
            'requirements'     => is_array($pkg->requirements) ? $pkg->requirements : json_decode($pkg->requirements ?? '[]', true),
            'description'      => $pkg->description,
            'image'            => $pkg->image,
            'image_url'        => $imageUrl,
            'status'           => $pkg->status,
        ];
    }
}

