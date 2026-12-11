<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\HajjPackage;
use App\Models\AppPanel\Hotel;
use App\Models\AppPanel\MealType;
use App\Models\AppPanel\TransportationRoute;
use App\Models\AppPanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HajjPackageController extends Controller
{
    public function index()
    {
        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo()) {
            $packages = HajjPackage::where('hgo_id', $user->id)->with('hgo')->latest()->get();
        } else {
            $packages = HajjPackage::with('hgo')->latest()->get();
        }
        return view('app_panel.hajj_package.index', compact('packages', 'user'));
    }

    public function create()
    {
        $user                 = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $hgos                 = User::whereIn('user_type', ['hgo', 'company'])->orderBy('name')->get();
        $makkahHotels         = Hotel::whereRaw('LOWER(city) = ?', ['makkah'])->where('status', 'active')->get();
        $madinahHotels        = Hotel::whereRaw('LOWER(city) = ?', ['madinah'])->where('status', 'active')->get();
        $aziziaHotels         = Hotel::whereRaw('LOWER(city) = ?', ['azizia'])->where('status', 'active')->get();
        $mealTypes            = MealType::where('status', 'active')->get();
        $transportationRoutes = TransportationRoute::where('status', 'active')->get();

        return view('app_panel.hajj_package.create', compact('makkahHotels', 'madinahHotels', 'aziziaHotels', 'mealTypes', 'transportationRoutes', 'hgos', 'user'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'                  => 'required|string|max:255',
            'subtitle'               => 'nullable|string|max:255',
            'maktab_category'        => 'nullable|string|max:255',
            'zone'                   => 'nullable|string|max:255',
            'no_of_days'             => 'nullable|string|max:255',
            
            'makkah_hotel_name'      => 'nullable|string|max:255',
            'makkah_hotel_distance'  => 'nullable|string|max:255',
            'makkah_hotel_period'    => 'nullable|string|max:255',
            'makkah_hotel_meal_plan' => 'nullable|string|max:255',
            'makkah_hotel_category'  => 'nullable|string|max:255',
            
            'madinah_hotel_name'     => 'nullable|string|max:255',
            'madinah_hotel_distance' => 'nullable|string|max:255',
            'madinah_hotel_period'   => 'nullable|string|max:255',
            'madinah_hotel_meal_plan'=> 'nullable|string|max:255',
            'madinah_hotel_category' => 'nullable|string|max:255',
            
            'azizia_hotel_name'      => 'nullable|string|max:255',
            'azizia_hotel_distance'  => 'nullable|string|max:255',
            'azizia_hotel_period'    => 'nullable|string|max:255',
            'azizia_hotel_meal_plan' => 'nullable|string|max:255',
            'azizia_hotel_category'  => 'nullable|string|max:255',
            
            'travel_date_from'       => 'nullable|date',
            'travel_date_to'         => 'nullable|date|after_or_equal:travel_date_from',
            'price_sharing'          => 'nullable|numeric',
            'price_triple'           => 'nullable|numeric',
            'price_double'           => 'nullable|numeric',

            'upgrade_makkah_3n_double'  => 'nullable|numeric',
            'upgrade_makkah_3n_triple'  => 'nullable|numeric',
            'upgrade_makkah_3n_quad'    => 'nullable|numeric',
            'upgrade_makkah_8n_double'  => 'nullable|numeric',
            'upgrade_makkah_8n_triple'  => 'nullable|numeric',
            'upgrade_makkah_8n_quad'    => 'nullable|numeric',
            'upgrade_madinah_3n_double' => 'nullable|numeric',
            'upgrade_madinah_3n_triple' => 'nullable|numeric',
            'upgrade_madinah_3n_quad'   => 'nullable|numeric',
            'upgrade_azizia_double'     => 'nullable|numeric',
            'upgrade_azizia_triple'     => 'nullable|numeric',
            'upgrade_azizia_quad'       => 'nullable|numeric',
            
            'qurbani'                => 'nullable|string|max:255',
            'airline_ticket'         => 'nullable|string|max:255',
            'ziarat'                 => 'nullable|string|max:255',
            'hajj_visa'              => 'nullable|string|max:255',
            'training_session'       => 'nullable|string|max:255',
            'gifts'                  => 'nullable|string|max:255',
            'personal_assistance'    => 'nullable|string|max:255',
            'mufti'                  => 'nullable|string|max:255',

            'transportation_route'   => 'nullable|string|max:255',
            'trans_jeddah_makkah'    => 'nullable|string|max:255',
            'trans_makkah_madinah'   => 'nullable|string|max:255',
            'trans_madinah_makkah'   => 'nullable|string|max:255',
            'trans_makkah_jeddah'    => 'nullable|string|max:255',
            'trans_madinah_madinah'  => 'nullable|string|max:255',
            'trans_madinah_jeddah'   => 'nullable|string|max:255',
            
            'features'               => 'nullable|string',
            'requirements'           => 'nullable|array',
            'requirements.*'         => 'nullable|string|max:255',
            'description'            => 'nullable|string',
            
            'image'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'                 => 'required|in:active,inactive',
            'hgo_id'                 => 'nullable|exists:al_afuw_users,id',
        ]);

        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo()) {
            $data['hgo_id'] = $user->id;
        } else {
            $data['hgo_id'] = $request->hgo_id ?: null;
        }

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages/hajj');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $data['image'] = $filename;
        }

        $data['requirements'] = array_values(array_filter($data['requirements'] ?? []));

        HajjPackage::create($data);

        return redirect()->route('app.hajj-package.index')->with('success', 'Hajj package created successfully.');
    }

    public function edit($id)
    {
        $user                 = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package              = HajjPackage::findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized to edit this package.');
        }

        $hgos                 = User::whereIn('user_type', ['hgo', 'company'])->orderBy('name')->get();
        $makkahHotels         = Hotel::whereRaw('LOWER(city) = ?', ['makkah'])->where('status', 'active')->get();
        $madinahHotels        = Hotel::whereRaw('LOWER(city) = ?', ['madinah'])->where('status', 'active')->get();
        $aziziaHotels         = Hotel::whereRaw('LOWER(city) = ?', ['azizia'])->where('status', 'active')->get();
        $mealTypes            = MealType::where('status', 'active')->get();
        $transportationRoutes = TransportationRoute::where('status', 'active')->get();

        return view('app_panel.hajj_package.edit', compact('package', 'makkahHotels', 'madinahHotels', 'aziziaHotels', 'mealTypes', 'transportationRoutes', 'hgos', 'user'));
    }

    public function update(Request $request, $id)
    {
        $package = HajjPackage::findOrFail($id);

        $data = $request->validate([
            'title'                  => 'required|string|max:255',
            'subtitle'               => 'nullable|string|max:255',
            'maktab_category'        => 'nullable|string|max:255',
            'zone'                   => 'nullable|string|max:255',
            'no_of_days'             => 'nullable|string|max:255',
            
            'makkah_hotel_name'      => 'nullable|string|max:255',
            'makkah_hotel_distance'  => 'nullable|string|max:255',
            'makkah_hotel_period'    => 'nullable|string|max:255',
            'makkah_hotel_meal_plan' => 'nullable|string|max:255',
            'makkah_hotel_category'  => 'nullable|string|max:255',
            
            'madinah_hotel_name'     => 'nullable|string|max:255',
            'madinah_hotel_distance' => 'nullable|string|max:255',
            'madinah_hotel_period'   => 'nullable|string|max:255',
            'madinah_hotel_meal_plan'=> 'nullable|string|max:255',
            'madinah_hotel_category' => 'nullable|string|max:255',
            
            'azizia_hotel_name'      => 'nullable|string|max:255',
            'azizia_hotel_distance'  => 'nullable|string|max:255',
            'azizia_hotel_period'    => 'nullable|string|max:255',
            'azizia_hotel_meal_plan' => 'nullable|string|max:255',
            'azizia_hotel_category'  => 'nullable|string|max:255',
            
            'travel_date_from'       => 'nullable|date',
            'travel_date_to'         => 'nullable|date|after_or_equal:travel_date_from',
            'price_sharing'          => 'nullable|numeric',
            'price_triple'           => 'nullable|numeric',
            'price_double'           => 'nullable|numeric',

            'upgrade_makkah_3n_double'  => 'nullable|numeric',
            'upgrade_makkah_3n_triple'  => 'nullable|numeric',
            'upgrade_makkah_3n_quad'    => 'nullable|numeric',
            'upgrade_makkah_8n_double'  => 'nullable|numeric',
            'upgrade_makkah_8n_triple'  => 'nullable|numeric',
            'upgrade_makkah_8n_quad'    => 'nullable|numeric',
            'upgrade_madinah_3n_double' => 'nullable|numeric',
            'upgrade_madinah_3n_triple' => 'nullable|numeric',
            'upgrade_madinah_3n_quad'   => 'nullable|numeric',
            'upgrade_azizia_double'     => 'nullable|numeric',
            'upgrade_azizia_triple'     => 'nullable|numeric',
            'upgrade_azizia_quad'       => 'nullable|numeric',
            
            'qurbani'                => 'nullable|string|max:255',
            'airline_ticket'         => 'nullable|string|max:255',
            'ziarat'                 => 'nullable|string|max:255',
            'hajj_visa'              => 'nullable|string|max:255',
            'training_session'       => 'nullable|string|max:255',
            'gifts'                  => 'nullable|string|max:255',
            'personal_assistance'    => 'nullable|string|max:255',
            'mufti'                  => 'nullable|string|max:255',

            'transportation_route'   => 'nullable|string|max:255',
            'trans_jeddah_makkah'    => 'nullable|string|max:255',
            'trans_makkah_madinah'   => 'nullable|string|max:255',
            'trans_madinah_makkah'   => 'nullable|string|max:255',
            'trans_makkah_jeddah'    => 'nullable|string|max:255',
            'trans_madinah_madinah'  => 'nullable|string|max:255',
            'trans_madinah_jeddah'   => 'nullable|string|max:255',
            
            'features'               => 'nullable|string',
            'requirements'           => 'nullable|array',
            'requirements.*'         => 'nullable|string|max:255',
            'description'            => 'nullable|string',
            
            'image'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'                 => 'required|in:active,inactive',
            'hgo_id'                 => 'nullable|exists:al_afuw_users,id',
        ]);

        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized to update this package.');
        }

        if (!$user || !$user->isHgo()) {
            $data['hgo_id'] = $request->hgo_id ?: null;
        }

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages/hajj');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            if ($package->image) {
                $oldPath = public_path('assets/images/packages/hajj/' . $package->image);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $data['image'] = $filename;
        }

        $data['requirements'] = array_values(array_filter($data['requirements'] ?? []));

        $package->update($data);

        return redirect()->route('app.hajj-package.index')->with('success', 'Hajj package updated successfully.');
    }

    public function destroy($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = HajjPackage::findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized.');
        }

        $package->delete();
        return back()->with('success', 'Package moved to trash.');
    }

    public function trash()
    {
        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo()) {
            $packages = HajjPackage::onlyTrashed()->where('hgo_id', $user->id)->latest()->get();
        } else {
            $packages = HajjPackage::onlyTrashed()->with('hgo')->latest()->get();
        }
        return view('app_panel.hajj_package.trash', compact('packages', 'user'));
    }

    public function restore($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = HajjPackage::onlyTrashed()->findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized.');
        }

        $package->restore();
        return back()->with('success', 'Package restored successfully.');
    }
}
