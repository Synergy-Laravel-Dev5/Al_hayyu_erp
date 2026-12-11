<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\TransportationRoute;
use Illuminate\Http\Request;

class TransportationRouteController extends Controller
{
    public function index()
    {
        $routes = TransportationRoute::latest()->get();
        return view('app_panel.transportation_route.index', compact('routes'));
    }

    public function create()
    {
        return view('app_panel.transportation_route.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'code'   => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        TransportationRoute::create($data);

        return redirect()->route('app.transportation-route.index')->with('success', 'Transportation route created successfully.');
    }

    public function edit($id)
    {
        $route = TransportationRoute::findOrFail($id);
        return view('app_panel.transportation_route.edit', compact('route'));
    }

    public function update(Request $request, $id)
    {
        $route = TransportationRoute::findOrFail($id);

        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'code'   => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $route->update($data);

        return redirect()->route('app.transportation-route.index')->with('success', 'Transportation route updated successfully.');
    }

    public function destroy($id)
    {
        TransportationRoute::findOrFail($id)->delete();
        return back()->with('success', 'Route moved to trash.');
    }

    public function trash()
    {
        $routes = TransportationRoute::onlyTrashed()->latest()->get();
        return view('app_panel.transportation_route.trash', compact('routes'));
    }

    public function restore($id)
    {
        TransportationRoute::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'Route restored successfully.');
    }
}
