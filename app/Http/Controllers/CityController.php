<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    public function index(Request $request)
    {
        $query = City::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            });
        }

        $cities = $query->orderBy('name', 'asc')->paginate(20);

        return view('city.index', compact('cities'));
    }

    public function create()
    {
        return view('city.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => [
                'required',
                'string',
                'max:150',
                Rule::unique('al_afuw_cities', 'name')->whereNull('deleted_at'),
            ],
            'country' => 'nullable|string|max:150',
            'status'  => 'nullable|in:active,inactive',
        ], [
            'name.unique' => 'This city is already registered in the system.',
        ]);

        $city = City::create([
            'name'    => trim($request->name),
            'country' => $request->filled('country') ? trim($request->country) : 'Saudi Arabia',
            'status'  => $request->status ?: 'active',
        ]);

        logUserActivity('City Created', "City: {$city->name} ({$city->country})", $city->id, 'City');

        return redirect()->route('city.index')->with('success', "City '{$city->name}' added successfully.");
    }

    public function edit($id)
    {
        $city = City::findOrFail($id);
        return view('city.edit', compact('city'));
    }

    public function update(Request $request, $id)
    {
        $city = City::findOrFail($id);

        $request->validate([
            'name'    => [
                'required',
                'string',
                'max:150',
                Rule::unique('al_afuw_cities', 'name')->ignore($city->id)->whereNull('deleted_at'),
            ],
            'country' => 'nullable|string|max:150',
            'status'  => 'nullable|in:active,inactive',
        ], [
            'name.unique' => 'This city is already registered in the system.',
        ]);

        $city->update([
            'name'    => trim($request->name),
            'country' => $request->filled('country') ? trim($request->country) : 'Saudi Arabia',
            'status'  => $request->status ?: 'active',
        ]);

        logUserActivity('City Updated', "City: {$city->name} ({$city->country})", $city->id, 'City');

        return redirect()->route('city.index')->with('success', "City '{$city->name}' updated successfully.");
    }

    public function destroy($id)
    {
        $city = City::findOrFail($id);
        $cityName = $city->name;
        $city->delete();

        logUserActivity('City Deleted', "City: {$cityName}", $id, 'City');

        return redirect()->route('city.index')->with('success', "City '{$cityName}' deleted successfully.");
    }
}
