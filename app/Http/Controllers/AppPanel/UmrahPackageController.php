<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Hotel;
use App\Models\AppPanel\UmrahPackage;
use App\Models\AppPanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UmrahPackageController extends Controller
{
    public function index()
    {
        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo()) {
            $packages = UmrahPackage::where('hgo_id', $user->id)->with('hgo')->latest()->get();
        } else {
            $packages = UmrahPackage::with('hgo')->latest()->get();
        }
        return view('app_panel.umrah_package.index', compact('packages', 'user'));
    }

    public function create()
    {
        $user          = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $hgos          = User::whereIn('user_type', ['hgo', 'company'])->orderBy('name')->get();
        $makkahHotels  = Hotel::whereRaw('LOWER(city) = ?', ['makkah'])->where('status', 'active')->get();
        $madinahHotels = Hotel::whereRaw('LOWER(city) = ?', ['madinah'])->where('status', 'active')->get();

        return view('app_panel.umrah_package.create', compact('makkahHotels', 'madinahHotels', 'hgos', 'user'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'                  => 'required|string|max:255',
            'subtitle'               => 'nullable|string|max:255',
            'makkah_hotel_name'      => 'nullable|string|max:255',
            'makkah_hotel_distance'  => 'nullable|string|max:255',
            'madinah_hotel_name'     => 'nullable|string|max:255',
            'madinah_hotel_distance' => 'nullable|string|max:255',
            'travel_date_from'       => 'nullable|date',
            'travel_date_to'         => 'nullable|date|after_or_equal:travel_date_from',
            'price_sharing'          => 'nullable|numeric',
            'price_triple'           => 'nullable|numeric',
            'price_double'           => 'nullable|numeric',
            'features'               => 'nullable|string',
            'requirements'           => 'nullable|array',
            'requirements.*'         => 'nullable|string|max:255',
            'description'            => 'nullable|string',
            'durations'              => 'nullable|array',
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
            $destDir = public_path('assets/images/packages/umrah');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $data['image'] = $filename;
        }

        $data['requirements'] = array_values(array_filter($data['requirements'] ?? []));

        UmrahPackage::create($data);

        return redirect()->route('app.umrah-package.index')->with('success', 'Umrah package created successfully.');
    }

    public function edit($id)
    {
        $user          = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package       = UmrahPackage::findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized to edit this package.');
        }

        $hgos          = User::whereIn('user_type', ['hgo', 'company'])->orderBy('name')->get();
        $makkahHotels  = Hotel::whereRaw('LOWER(city) = ?', ['makkah'])->where('status', 'active')->get();
        $madinahHotels = Hotel::whereRaw('LOWER(city) = ?', ['madinah'])->where('status', 'active')->get();

        return view('app_panel.umrah_package.edit', compact('package', 'makkahHotels', 'madinahHotels', 'hgos', 'user') + ['umrahPackage' => $package]);
    }

    public function update(Request $request, $id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = UmrahPackage::findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized to update this package.');
        }

        $data = $request->validate([
            'title'                  => 'required|string|max:255',
            'subtitle'               => 'nullable|string|max:255',
            'makkah_hotel_name'      => 'nullable|string|max:255',
            'makkah_hotel_distance'  => 'nullable|string|max:255',
            'madinah_hotel_name'     => 'nullable|string|max:255',
            'madinah_hotel_distance' => 'nullable|string|max:255',
            'travel_date_from'       => 'nullable|date',
            'travel_date_to'         => 'nullable|date|after_or_equal:travel_date_from',
            'price_sharing'          => 'nullable|numeric',
            'price_triple'           => 'nullable|numeric',
            'price_double'           => 'nullable|numeric',
            'features'               => 'nullable|string',
            'requirements'           => 'nullable|array',
            'requirements.*'         => 'nullable|string|max:255',
            'description'            => 'nullable|string',
            'durations'              => 'nullable|array',
            'image'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'                 => 'required|in:active,inactive',
            'hgo_id'                 => 'nullable|exists:al_afuw_users,id',
        ]);

        if (!$user || !$user->isHgo()) {
            $data['hgo_id'] = $request->hgo_id ?: null;
        }

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages/umrah');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            if ($package->image) {
                $oldPath = public_path('assets/images/packages/umrah/' . $package->image);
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

        return redirect()->route('app.umrah-package.index')->with('success', 'Umrah package updated successfully.');
    }

    public function destroy($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = UmrahPackage::findOrFail($id);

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
            $packages = UmrahPackage::onlyTrashed()->where('hgo_id', $user->id)->latest()->get();
        } else {
            $packages = UmrahPackage::onlyTrashed()->with('hgo')->latest()->get();
        }
        return view('app_panel.umrah_package.trash', compact('packages', 'user'));
    }

    public function restore($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = UmrahPackage::onlyTrashed()->findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized.');
        }

        $package->restore();
        return back()->with('success', 'Package restored successfully.');
    }
}

