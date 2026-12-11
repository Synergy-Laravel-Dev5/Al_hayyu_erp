<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use App\Models\VendorType;
class VendortypeController extends Controller
{
    public function index()
    {
        $vendortypes = Vendortype::all();
        return view('account.vendor_type.index', compact('vendortypes'));
    }

    public function store(Request $request)
    {
        $vendortype = new Vendortype();
        $vendortype->vendor_type = $request->name;
        $vendortype->save();

        UserActivityController::log('Create', "Created Vendor Type '{$vendortype->vendor_type}' (ID: {$vendortype->id})");

        return redirect()->back()->with('success', 'Vendor Type Create Succesfully');
    }

    public function edit($id)
    {
        $vendortype = Vendortype::find($id);
        return view('account.vendor_type.edit', compact('vendortype'));
    }

    public function update(Request $request, $id)
    {
        $vendortype = Vendortype::find($id);
        $vendortype->vendor_type = $request->name;
        $vendortype->save();

        UserActivityController::log('Update', "Updated Vendor Type '{$vendortype->vendor_type}' (ID: {$vendortype->id})");

        return redirect()->route('account.vendortype.index')->with('success', 'Vendor Type Update Succesfully');
    }

    public function delete($id)
    {
        $vendortype = Vendortype::find($id);
        if ($vendortype) {
            $name = $vendortype->vendor_type;
            $vendortype->delete();
            UserActivityController::log('Delete', "Deleted Vendor Type '{$name}' (ID: {$id})");
        }
        return redirect()->route('account.vendortype.index')->with('success', 'Vendor Type Delete Succesfully');
    }
}
