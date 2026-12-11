<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index()
    {
        $packages = Package::latest()->get();
        return view('app_panel.package.index', compact('packages'));
    }

    public function create()
    {
        return view('app_panel.package.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'                   => 'required|in:hajj,umrah',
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
            'requirements'           => 'nullable|string',
            'description'            => 'nullable|string',
            'image'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'                 => 'required|in:active,inactive',
        ]);

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $data['image'] = $filename;
        }

        Package::create($data);

        return redirect()->route('app.package.index')->with('success', 'Package created successfully.');
    }

    public function edit($id)
    {
        $package = Package::findOrFail($id);
        return view('app_panel.package.edit', compact('package'));
    }

    public function update(Request $request, $id)
    {
        $package = Package::findOrFail($id);

        $data = $request->validate([
            'type'                   => 'required|in:hajj,umrah',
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
            'requirements'           => 'nullable|string',
            'description'            => 'nullable|string',
            'image'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status'                 => 'required|in:active,inactive',
        ]);

        if ($request->hasFile('image')) {
            $destDir = public_path('assets/images/packages');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            if ($package->image) {
                $oldPath = public_path('assets/images/packages/' . $package->image);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $data['image'] = $filename;
        }

        $package->update($data);

        return redirect()->route('app.package.index')->with('success', 'Package updated successfully.');
    }

    public function destroy($id)
    {
        Package::findOrFail($id)->delete();
        return back()->with('success', 'Package moved to trash.');
    }

    public function trash()
    {
        $packages = Package::onlyTrashed()->latest()->get();
        return view('app_panel.package.trash', compact('packages'));
    }

    public function restore($id)
    {
        Package::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'Package restored successfully.');
    }
}
