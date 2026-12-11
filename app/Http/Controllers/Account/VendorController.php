<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\VendorType;

class VendorController extends Controller
{
    public function index()
    {
        $vendors =  Vendor::get();
        return view('account.vendor.index', compact('vendors'));
    }

    public function create()
    {
        $types = VendorType::get();
        return view('account.vendor.create', compact('types'));
    }

    public function store(Request $request)
    {

        $data = new Vendor();
        $data->name = $request->name;
        $data->type_id = $request->vendor_type;
        $data->save();

        UserActivityController::log('Create', "Created Vendor '{$data->name}' (ID: {$data->id})");

        return redirect()->route('account.vendor.index')->with('success', 'Vendor created successfully.');
    }

    public function delete($id)
    {
        $data = Vendor::find($id);
        if ($data) {
            $name = $data->name;
            $data->delete();
            UserActivityController::log('Delete', "Deleted Vendor '{$name}' (ID: {$id})");
        }
        return redirect()->route('account.vendor.index')->with('success', 'Vendor deleted successfully.');
    }

    public function edit($id)
    {
        $data = Vendor::find($id);
        $types = VendorType::get();
        return view('account.vendor.edit', compact('data', 'types'));

    }

    public function update(Request $request,$id)
    {
        $data = Vendor::find($id);
        $data->name = $request->name;
        $data->type_id = $request->vendor_type;
        $data->save();

        UserActivityController::log('Update', "Updated Vendor '{$data->name}' (ID: {$data->id})");

        return redirect()->route('account.vendor.index')->with('success', 'Vendor Updated successfully.');

    }

}
