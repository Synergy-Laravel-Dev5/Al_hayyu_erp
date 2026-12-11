<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index()
    {
        $query = Vehicle::with('company');
        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }
        $vehicles = $query->latest()->get();
        $trashCount = Vehicle::onlyTrashed()->count();

        return view('vehicle.index', compact('vehicles', 'trashCount'));
    }

    public function show($id)
    {
        $vehicle = Vehicle::with('company')->findOrFail($id);
        return view('vehicle.show', compact('vehicle'));
    }

    public function create()
    {
        $companies = Company::orderBy('company_name')->get();
        return view('vehicle.create', compact('companies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'company_id'    => 'nullable|exists:companies,id',
            'vehicle_type'  => 'nullable|string|max:255',
            'brand_name'    => 'nullable|string|max:255',
            'model_year'    => 'nullable|string|max:255',
            'plate_number'  => 'nullable|string|max:255',
            'supplier_name' => 'nullable|string|max:255',
            'capacity'      => 'nullable|integer|min:1',
            'status'        => 'nullable|in:active,inactive',
        ]);

        $companyId = isCompanyUser() ? getAuthCompanyId() : ($request->company_id ?: null);

        $data = $request->only([
            'vehicle_type',
            'brand_name',
            'model_year',
            'plate_number',
            'supplier_name',
            'capacity',
            'status',
        ]);
        $data['company_id'] = $companyId;

        $vehicle = Vehicle::create($data);

        $compName = $companyId ? (Company::find($companyId)->company_name ?? 'Company') : 'Admin';

        logUserActivity('Vehicle Created', "Vehicle: {$vehicle->vehicle_type} - {$vehicle->brand_name} | Added by: {$compName}", $vehicle->id, 'Vehicle', $companyId);

        if ($companyId) {
            sendAppNotification(
                'New Vehicle Added by Company',
                "Company '{$compName}' added Vehicle '{$vehicle->vehicle_type}' ({$vehicle->brand_name}).",
                route('vehicle.show', $vehicle->id),
                'info',
                'mdi-truck',
                true // for_admin
            );
        }

        return redirect()->route('vehicle.index')->with('success', 'Vehicle added successfully.');
    }

    public function edit($id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $companies = Company::orderBy('company_name')->get();
        return view('vehicle.edit', compact('vehicle', 'companies'));
    }

    public function update(Request $request, $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        $request->validate([
            'company_id'    => 'nullable|exists:companies,id',
            'vehicle_type'  => 'nullable|string|max:255',
            'brand_name'    => 'nullable|string|max:255',
            'model_year'    => 'nullable|string|max:255',
            'plate_number'  => 'nullable|string|max:255',
            'supplier_name' => 'nullable|string|max:255',
            'capacity'      => 'nullable|integer|min:1',
            'status'        => 'nullable|in:active,inactive',
        ]);

        $companyId = isCompanyUser() ? getAuthCompanyId() : ($request->company_id ?: null);

        $data = $request->only([
            'vehicle_type',
            'brand_name',
            'model_year',
            'plate_number',
            'supplier_name',
            'capacity',
            'status',
        ]);
        $data['company_id'] = $companyId;

        $vehicle->update($data);

        logUserActivity('Vehicle Updated', 'Type: ' . $vehicle->vehicle_type . ' | Brand: ' . $vehicle->brand_name, $vehicle->id, 'Vehicle');

        return redirect()->route('vehicle.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy($id)
    {
        $vehicle = Vehicle::findOrFail($id);

        logUserActivity('Vehicle Deleted', 'Type: ' . $vehicle->vehicle_type . ' | Brand: ' . $vehicle->brand_name, $vehicle->id, 'Vehicle');

        $vehicle->delete();

        return redirect()->route('vehicle.index')->with('success', 'Vehicle moved to trash successfully.');
    }

    public function trash()
    {
        $vehicles = Vehicle::onlyTrashed()->latest()->get();
        return view('vehicle.trash', compact('vehicles'));
    }

    public function restore($id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        $vehicle->restore();

        logUserActivity('Vehicle Restored', 'Type: ' . $vehicle->vehicle_type . ' | Brand: ' . $vehicle->brand_name, $vehicle->id, 'Vehicle');

        return redirect()->route('vehicle.index')->with('success', 'Vehicle restored successfully.');
    }
}
