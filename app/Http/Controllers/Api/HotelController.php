<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Hotel;
use App\Models\AppPanel\City;
use Illuminate\Http\Request;

class HotelController extends Controller
{
    /**
     * List all active Hotels with search & city filter.
     */
    public function index(Request $request)
    {
        $query = Hotel::where('status', 'active')->with('images');

        if ($request->filled('city')) {
            $city = trim($request->city);
            $query->whereRaw('LOWER(city) = ?', [strtolower($city)]);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('star_rating')) {
            $query->where('star_rating', $request->star_rating);
        }

        $hotels = $query->latest()->get()->map(function ($hotel) {
            return $this->formatHotel($hotel);
        });

        return response()->json([
            'success' => true,
            'count'   => $hotels->count(),
            'hotels'  => $hotels,
            'data'    => $hotels,
        ]);
    }

    /**
     * Get unique cities with hotel counts.
     */
    public function cities()
    {
        $hotelCities = Hotel::where('status', 'active')
            ->select('city')
            ->distinct()
            ->whereNotNull('city')
            ->pluck('city');

        $allCities = City::where('status', 'active')->get();

        return response()->json([
            'success'      => true,
            'hotel_cities' => $hotelCities,
            'cities'       => $allCities,
            'data'         => $hotelCities,
        ]);
    }

    /**
     * Get single Hotel detail.
     */
    public function show($id)
    {
        $hotel = Hotel::with('images')->find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Hotel not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'hotel'   => $this->formatHotel($hotel),
            'data'    => $this->formatHotel($hotel),
        ]);
    }

    protected function formatHotel($hotel)
    {
        $mainImage = null;
        if ($hotel->image) {
            $mainImage = str_starts_with($hotel->image, 'http') ? $hotel->image : asset('uploads/hotels/' . $hotel->image);
        }

        $images = [];
        if ($hotel->images) {
            foreach ($hotel->images as $img) {
                $images[] = [
                    'id'        => $img->id,
                    'image'     => $img->image,
                    'image_url' => str_starts_with($img->image, 'http') ? $img->image : asset('uploads/hotels/' . $img->image),
                ];
            }
        }

        return [
            'id'          => $hotel->id,
            'name'        => $hotel->name,
            'city'        => $hotel->city,
            'distance'    => $hotel->distance,
            'star_rating' => $hotel->star_rating,
            'description' => $hotel->description,
            'image'       => $hotel->image,
            'image_url'   => $mainImage,
            'images'      => $images,
            'status'      => $hotel->status,
        ];
    }
}
