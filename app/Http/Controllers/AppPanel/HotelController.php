<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Hotel;
use App\Models\AppPanel\HotelImage;
use App\Models\AppPanel\City;
use Illuminate\Http\Request;

class HotelController extends Controller
{
    public function index()
    {
        $hotels = Hotel::with('images')->latest()->get();
        return view('app_panel.hotel.index', compact('hotels'));
    }

    public function create()
    {
        $cities = City::where('status', 'active')->get();
        return view('app_panel.hotel.create', compact('cities'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'city'        => 'required|string|max:255',
            'distance'    => 'nullable|string|max:255',
            'star_rating' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:active,inactive',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery.*'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $hotel = new Hotel();
        $hotel->name = $request->name;
        $hotel->city = $request->city;
        $hotel->distance = $request->distance;
        $hotel->star_rating = $request->star_rating;
        $hotel->description = $request->description;
        $hotel->status = $request->status;

        $destDir = public_path('assets/images/hotels');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_main_' . $file->getClientOriginalName();
            $file->move($destDir, $filename);
            $hotel->image = $filename;
        }

        $hotel->save();

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $gFile) {
                $gFilename = time() . '_gal_' . $gFile->getClientOriginalName();
                $gFile->move($destDir, $gFilename);
                HotelImage::create([
                    'hotel_id' => $hotel->id,
                    'image'    => $gFilename,
                ]);
            }
        }

        return redirect()->route('app.hotel.index')->with('success', 'Hotel created successfully.');
    }

    public function edit($id)
    {
        $hotel = Hotel::with('images')->findOrFail($id);
        $cities = City::where('status', 'active')->get();
        return view('app_panel.hotel.edit', compact('hotel', 'cities'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'city'        => 'required|string|max:255',
            'distance'    => 'nullable|string|max:255',
            'star_rating' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:active,inactive',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery.*'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $hotel = Hotel::findOrFail($id);
        $hotel->name = $request->name;
        $hotel->city = $request->city;
        $hotel->distance = $request->distance;
        $hotel->star_rating = $request->star_rating;
        $hotel->description = $request->description;
        $hotel->status = $request->status;

        $destDir = public_path('assets/images/hotels');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_main_' . $file->getClientOriginalName();
            $file->move($destDir, $filename);
            $hotel->image = $filename;
        }

        $hotel->save();

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $gFile) {
                $gFilename = time() . '_gal_' . $gFile->getClientOriginalName();
                $gFile->move($destDir, $gFilename);
                HotelImage::create([
                    'hotel_id' => $hotel->id,
                    'image'    => $gFilename,
                ]);
            }
        }

        return redirect()->route('app.hotel.index')->with('success', 'Hotel updated successfully.');
    }

    public function destroy($id)
    {
        $hotel = Hotel::findOrFail($id);
        $hotel->delete();

        return redirect()->route('app.hotel.index')->with('success', 'Hotel deleted successfully.');
    }

    public function destroyImage($id)
    {
        $img = HotelImage::findOrFail($id);
        $img->delete();

        return response()->json(['status' => true, 'message' => 'Image removed']);
    }
}
