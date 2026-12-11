<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\MealType;
use Illuminate\Http\Request;

class MealTypeController extends Controller
{
    public function index()
    {
        $mealTypes = MealType::latest()->get();
        return view('app_panel.meal_type.index', compact('mealTypes'));
    }

    public function create()
    {
        return view('app_panel.meal_type.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        MealType::create($data);

        return redirect()->route('app.meal-type.index')->with('success', 'Meal type created successfully.');
    }

    public function edit($id)
    {
        $mealType = MealType::findOrFail($id);
        return view('app_panel.meal_type.edit', compact('mealType'));
    }

    public function update(Request $request, $id)
    {
        $mealType = MealType::findOrFail($id);

        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $mealType->update($data);

        return redirect()->route('app.meal-type.index')->with('success', 'Meal type updated successfully.');
    }

    public function destroy($id)
    {
        MealType::findOrFail($id)->delete();
        return back()->with('success', 'Meal type moved to trash.');
    }

    public function trash()
    {
        $mealTypes = MealType::onlyTrashed()->latest()->get();
        return view('app_panel.meal_type.trash', compact('mealTypes'));
    }

    public function restore($id)
    {
        MealType::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'Meal type restored successfully.');
    }
}
