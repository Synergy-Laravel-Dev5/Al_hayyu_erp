<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\HajjPackage;
use Illuminate\Http\Request;

class HajjPackageController extends Controller
{
    /**
     * Get all active Hajj Packages.
     */
    public function index(Request $request)
    {
        $query = HajjPackage::where('status', 'active');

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
                  ->orWhere('subtitle', 'like', "%{$search}%")
                  ->orWhere('maktab_category', 'like', "%{$search}%")
                  ->orWhere('zone', 'like', "%{$search}%");
            });
        }

        $packages = $query->latest()->get()->map(function ($pkg) {
            return $this->formatPackage($pkg);
        });

        return response()->json([
            'success'  => true,
            'count'    => $packages->count(),
            'packages' => $packages,
            'data'     => $packages, // Compatibility with data wrapper
        ]);
    }

    /**
     * Get details of single Hajj Package.
     */
    public function show($id, Request $request)
    {
        $pkg = HajjPackage::find($id);

        if (!$pkg) {
            return response()->json([
                'success' => false,
                'message' => 'Hajj package not found.'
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
            $imageUrl = str_starts_with($pkg->image, 'http') ? $pkg->image : asset('assets/images/packages/hajj/' . $pkg->image);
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

            'id'                       => $pkg->id,
            'title'                    => $pkg->title,
            'subtitle'                 => $pkg->subtitle,
            'maktab_category'          => $pkg->maktab_category,
            'zone'                     => $pkg->zone,
            'no_of_days'               => $pkg->no_of_days,
            'image'                    => $pkg->image,
            'image_url'                => $imageUrl,
            'price_sharing'            => (float) $pkg->price_sharing,
            'price_triple'             => (float) $pkg->price_triple,
            'price_double'             => (float) $pkg->price_double,
            'travel_date_from'         => $pkg->travel_date_from,
            'travel_date_to'           => $pkg->travel_date_to,
            
            'makkah_hotel' => [
                'name'      => $pkg->makkah_hotel_name,
                'distance'  => $pkg->makkah_hotel_distance,
                'period'    => $pkg->makkah_hotel_period,
                'meal_plan' => $pkg->makkah_hotel_meal_plan,
                'category'  => $pkg->makkah_hotel_category,
            ],
            'madinah_hotel' => [
                'name'      => $pkg->madinah_hotel_name,
                'distance'  => $pkg->madinah_hotel_distance,
                'period'    => $pkg->madinah_hotel_period,
                'meal_plan' => $pkg->madinah_hotel_meal_plan,
                'category'  => $pkg->madinah_hotel_category,
            ],
            'azizia_hotel' => [
                'name'      => $pkg->azizia_hotel_name,
                'distance'  => $pkg->azizia_hotel_distance,
                'period'    => $pkg->azizia_hotel_period,
                'meal_plan' => $pkg->azizia_hotel_meal_plan,
                'category'  => $pkg->azizia_hotel_category,
            ],

            'upgrades' => [
                'makkah_3n_double'  => (float) $pkg->upgrade_makkah_3n_double,
                'makkah_3n_triple'  => (float) $pkg->upgrade_makkah_3n_triple,
                'makkah_3n_quad'    => (float) $pkg->upgrade_makkah_3n_quad,
                'makkah_8n_double'  => (float) $pkg->upgrade_makkah_8n_double,
                'makkah_8n_triple'  => (float) $pkg->upgrade_makkah_8n_triple,
                'makkah_8n_quad'    => (float) $pkg->upgrade_makkah_8n_quad,
                'madinah_3n_double' => (float) $pkg->upgrade_madinah_3n_double,
                'madinah_3n_triple' => (float) $pkg->upgrade_madinah_3n_triple,
                'madinah_3n_quad'   => (float) $pkg->upgrade_madinah_3n_quad,
                'azizia_double'     => (float) $pkg->upgrade_azizia_double,
                'azizia_triple'     => (float) $pkg->upgrade_azizia_triple,
                'azizia_quad'       => (float) $pkg->upgrade_azizia_quad,
            ],

            'inclusions' => [
                'qurbani'             => $pkg->qurbani,
                'airline_ticket'      => $pkg->airline_ticket,
                'ziarat'              => $pkg->ziarat,
                'hajj_visa'           => $pkg->hajj_visa,
                'training_session'    => $pkg->training_session,
                'gifts'               => $pkg->gifts,
                'personal_assistance' => $pkg->personal_assistance,
                'mufti'               => $pkg->mufti,
            ],

            'transportation' => [
                'route'           => $pkg->transportation_route,
                'jeddah_makkah'   => $pkg->trans_jeddah_makkah,
                'makkah_madinah'  => $pkg->trans_makkah_madinah,
                'madinah_makkah'  => $pkg->trans_madinah_makkah,
                'makkah_jeddah'   => $pkg->trans_makkah_jeddah,
                'madinah_madinah' => $pkg->trans_madinah_madinah,
                'madinah_jeddah'  => $pkg->trans_madinah_jeddah,
            ],

            'features'     => $pkg->features,
            'requirements' => is_array($pkg->requirements) ? $pkg->requirements : json_decode($pkg->requirements ?? '[]', true),
            'description'  => $pkg->description,
            'status'       => $pkg->status,
        ];
    }
}

