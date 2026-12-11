<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\InternationalPackage;
use App\Models\AppPanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InternationalPackageController extends Controller
{
    public function index()
    {
        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo()) {
            $packages = InternationalPackage::where('hgo_id', $user->id)->with('hgo')->latest()->get();
        } else {
            $packages = InternationalPackage::with('hgo')->latest()->get();
        }
        return view('app_panel.international_package.index', compact('packages', 'user'));
    }

    public function create()
    {
        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $hgos = User::whereIn('user_type', ['hgo', 'company'])->orderBy('name')->get();
        return view('app_panel.international_package.create', compact('hgos', 'user'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'               => 'required|string|max:255',
            'subtitle'            => 'nullable|string|max:255',
            'departure_city'      => 'nullable|string|max:255',
            'destination_country' => 'required|string|max:255',
            'destination_city'    => 'nullable|string|max:255',
            'hotel_name'          => 'nullable|string|max:255',
            'star_rating'         => 'nullable|string|max:255',
            'visa_required'       => 'nullable|boolean',
            'duration_days'       => 'nullable|integer',
            'travel_date_from'    => 'nullable|date',
            'travel_date_to'      => 'nullable|date|after_or_equal:travel_date_from',
            'price_per_person'    => 'nullable|numeric',
            'features'            => 'nullable|string',
            'requirements'        => 'nullable|array',
            'requirements.*'      => 'nullable|string|max:255',
            'description'         => 'nullable|string',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'              => 'required|in:active,inactive',
            'hgo_id'              => 'nullable|exists:al_afuw_users,id',
        ]);

        $user = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        if ($user && $user->isHgo()) {
            $data['hgo_id'] = $user->id;
        } else {
            $data['hgo_id'] = $request->hgo_id ?: null;
        }

        $data['visa_required'] = $request->boolean('visa_required');

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages/international');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $data['image'] = $filename;
        }

        $data['requirements'] = array_values(array_filter($data['requirements'] ?? []));

        InternationalPackage::create($data);

        return redirect()->route('app.international-package.index')->with('success', 'International package created successfully.');
    }

    public function edit($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = InternationalPackage::findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized to edit this package.');
        }

        $hgos = User::whereIn('user_type', ['hgo', 'company'])->orderBy('name')->get();
        return view('app_panel.international_package.edit', compact('package', 'hgos', 'user'));
    }

    public function update(Request $request, $id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = InternationalPackage::findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized to update this package.');
        }

        $data = $request->validate([
            'title'               => 'required|string|max:255',
            'subtitle'            => 'nullable|string|max:255',
            'departure_city'      => 'nullable|string|max:255',
            'destination_country' => 'required|string|max:255',
            'destination_city'    => 'nullable|string|max:255',
            'hotel_name'          => 'nullable|string|max:255',
            'star_rating'         => 'nullable|string|max:255',
            'visa_required'       => 'nullable|boolean',
            'duration_days'       => 'nullable|integer',
            'travel_date_from'    => 'nullable|date',
            'travel_date_to'      => 'nullable|date|after_or_equal:travel_date_from',
            'price_per_person'    => 'nullable|numeric',
            'features'            => 'nullable|string',
            'requirements'        => 'nullable|array',
            'requirements.*'      => 'nullable|string|max:255',
            'description'         => 'nullable|string',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'              => 'required|in:active,inactive',
            'hgo_id'              => 'nullable|exists:al_afuw_users,id',
        ]);

        if (!$user || !$user->isHgo()) {
            $data['hgo_id'] = $request->hgo_id ?: null;
        }

        $data['visa_required'] = $request->boolean('visa_required');

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages/international');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            if ($package->image) {
                $oldPath = public_path('assets/images/packages/international/' . $package->image);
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

        return redirect()->route('app.international-package.index')->with('success', 'International package updated successfully.');
    }

    public function destroy($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = InternationalPackage::findOrFail($id);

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
            $packages = InternationalPackage::onlyTrashed()->where('hgo_id', $user->id)->latest()->get();
        } else {
            $packages = InternationalPackage::onlyTrashed()->with('hgo')->latest()->get();
        }
        return view('app_panel.international_package.trash', compact('packages', 'user'));
    }

    public function restore($id)
    {
        $user    = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
        $package = InternationalPackage::onlyTrashed()->findOrFail($id);

        if ($user && $user->isHgo() && $package->hgo_id != $user->id) {
            abort(403, 'Unauthorized.');
        }

        $package->restore();
        return back()->with('success', 'Package restored successfully.');
    }
}
