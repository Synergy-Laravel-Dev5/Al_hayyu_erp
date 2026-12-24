<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientController extends Controller
{
    /**
     * Display a listing of clients.
     */
    public function index(Request $request)
    {
        $user = Auth::guard('account')->user();

        $query = AccountClient::with('agent')->orderBy('id', 'desc');
        if ($user->role_id == 2) {
            $query->where('agent_id', $user->id);
            $agents = AccountUser::where('id', $user->id)->get();
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('cnic', 'like', '%' . $search . '%')
                    ->orWhere('passport_no', 'like', '%' . $search . '%')
                    ->orWhere('application_no', 'like', '%' . $search . '%')
                    ->orWhere('receipt_no', 'like', '%' . $search . '%')
                    ->orWhere('phone_number', 'like', '%' . $search . '%')
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $clients = $query->paginate($perPage)->withQueryString();

        return view('account.client.index', compact('clients', 'agents'));
    }

    /**
     * Show the form for creating a new client.
     */
    public function create()
    {
        $user = Auth::guard('account')->user();

        if ($user->role_id == 2) {
            $agents = AccountUser::where('id', $user->id)->get();
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
        }

        return view('account.client.create', compact('agents'));
    }

    /**
     * Store a newly created client.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'agent_id' => 'required|exists:account_users,id',
            'cnic' => 'nullable|string|max:50',
            'application_no' => 'required|string|max:100',
            'receipt_no' => 'nullable|string|max:100',
            'hgomis_app_no' => 'nullable|string|max:100',
            'passport_no' => 'required|string|max:100',
            'package_amount' => 'nullable|numeric|min:0',
            'mora_percentage' => 'nullable|numeric|min:0|max:100',
            'mora_guarantee' => 'nullable|numeric|min:0',
            'gender' => 'nullable|string|in:male,female,other',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|in:pakistani,overseas',
            'phone_number' => 'nullable|string',
            'whatsapp_number' => 'nullable|string',
            'package_category' => 'nullable|string',
            'package_duration' => 'nullable|string|max:50',
            'package_days' => 'nullable|string|max:50',
            'package_name' => 'nullable|string|max:255',
            'departure_from' => 'nullable|string|max:255',
            'arrival_from' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
            'payment_plan' => 'required|string|max:100',
        ]);

        $packageAmount = $request->package_amount ?? 0;
        $isExempt = $request->has('mora_exempt') && ($request->mora_exempt == '1' || $request->mora_exempt == 'on');
        // Fetch selected HGO/Agent's mora percentage (fixed by Admin)
        $agent = AccountUser::find($request->agent_id);
        $moraPercentage = $agent ? (float)($agent->mora_percentage ?? 5.00) : 5.00;
        $moraGuarantee = round(($packageAmount * $moraPercentage) / 100, 2);

        $client = AccountClient::create([
            'agent_id' => $request->agent_id,
            'name' => $request->name,
            'cnic' => $request->cnic,
            'application_no' => $request->application_no,
            'receipt_no' => null,
            'hgomis_app_no' => null,
            'passport_no' => $request->passport_no,
            'package_amount' => $packageAmount,
            'mora_percentage' => $moraPercentage,
            'mora_guarantee' => $moraGuarantee,
            'refund_amount' => 0,
            'balance' => $packageAmount,
            'gender' => $request->gender,
            'city' => $request->city,
            'province' => $request->province,
            'nationality' => $request->nationality,
            'phone_number' => $request->phone_number,
            'whatsapp_number' => $request->whatsapp_number,
            'package_category' => $request->package_category,
            'package_duration' => $request->package_duration,
            'package_days' => $request->package_days,
            'package_name' => $request->package_name,
            'departure_from' => $request->departure_from,
            'arrival_from' => $request->arrival_from,
            'remarks' => $request->remarks,
            'payment_plan' => $request->payment_plan,
        ]);

        UserActivityController::log('Create', "Created client '{$client->name}' (ID: {$client->id}, App No: {$client->application_no})");

        \App\Services\LedgerSyncService::syncAccountClientToMainClient($client);

        return redirect()->route('account.clients.index')->with('success', 'Client created successfully!');
    }

    /**
     * Show the form for editing the specified client.
     */
    public function edit($id)
    {
        $client = AccountClient::findOrFail($id);
        $user = Auth::guard('account')->user();

        if ($user->role_id == 2) {
            $agents = AccountUser::where('id', $user->id)->get();
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
        }

        return view('account.client.edit', compact('client', 'agents'));
    }

    /**
     * Update the specified client.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'agent_id' => 'required|exists:account_users,id',
            'cnic' => 'nullable|string|max:50',
            'application_no' => 'required|string|max:100',
            'receipt_no' => 'nullable|string|max:100',
            'hgomis_app_no' => 'nullable|string|max:100',
            'passport_no' => 'required|string|max:100',
            'package_amount' => 'nullable|numeric|min:0',
            'mora_percentage' => 'nullable|numeric|min:0|max:100',
            'mora_guarantee' => 'nullable|numeric|min:0',
            'gender' => 'nullable|string|in:male,female,other',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|in:pakistani,overseas',
            'phone_number' => 'nullable|string',
            'whatsapp_number' => 'nullable|string',
            'package_category' => 'nullable|string',
            'package_duration' => 'nullable|string|max:50',
            'package_days' => 'nullable|string|max:50',
            'package_name' => 'nullable|string|max:255',
            'departure_from' => 'nullable|string|max:255',
            'arrival_from' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
            'payment_plan' => 'required|string|max:100',
        ]);

        $packageAmount = $request->package_amount ?? 0;

        // Fetch selected HGO/Agent's mora percentage (fixed by Admin)
        $agent = AccountUser::find($request->agent_id);
        $moraPercentage = $agent ? (float)($agent->mora_percentage ?? 5.00) : 5.00;
        $moraGuarantee = round(($packageAmount * $moraPercentage) / 100, 2);

        $client = AccountClient::findOrFail($id);
        $client->update([
            'agent_id' => $request->agent_id,
            'name' => $request->name,
            'cnic' => $request->cnic,
            'application_no' => $request->application_no,
            'receipt_no' => null,
            'hgomis_app_no' => null,
            'passport_no' => $request->passport_no,
            'package_amount' => $packageAmount,
            'mora_percentage' => $moraPercentage,
            'mora_guarantee' => $moraGuarantee,
            'gender' => $request->gender,
            'city' => $request->city,
            'province' => $request->province,
            'nationality' => $request->nationality,
            'phone_number' => $request->phone_number,
            'whatsapp_number' => $request->whatsapp_number,
            'package_category' => $request->package_category,
            'package_duration' => $request->package_duration,
            'package_days' => $request->package_days,
            'package_name' => $request->package_name,
            'departure_from' => $request->departure_from,
            'arrival_from' => $request->arrival_from,
            'remarks' => $request->remarks,
            'payment_plan' => $request->payment_plan,
        ]);

        UserActivityController::log('Update', "Updated client '{$client->name}' (ID: {$client->id})");

        \App\Services\LedgerSyncService::syncAccountClientToMainClient($client);

        return redirect()->route('account.clients.index')->with('success', 'Client updated successfully!');
    }

    /**
     * Remove the specified client.
     */
    public function destroy($id)
    {
        $client = AccountClient::findOrFail($id);
        $name = $client->name;
        \App\Models\Client::where('account_client_id', $client->id)->delete();
        $client->delete();

        UserActivityController::log('Delete', "Soft-deleted client '{$name}' (ID: {$id})");

        return redirect()->route('account.clients.index')->with('success', 'Client soft-deleted successfully!');
    }

    /**
     * Display a listing of soft-deleted clients.
     */
    public function trash()
    {
        $user = Auth::guard('account')->user();

        if ($user->role_id == 2) {
            $clients = AccountClient::onlyTrashed()->with('agent')->where('agent_id', $user->id)->orderBy('deleted_at', 'desc')->get();
        } else {
            $clients = AccountClient::onlyTrashed()->with('agent')->orderBy('deleted_at', 'desc')->get();
        }

        return view('account.client.trash', compact('clients'));
    }

    /**
     * Restore the specified soft-deleted client.
     */
    public function restore($id)
    {
        $client = AccountClient::onlyTrashed()->findOrFail($id);
        $client->restore();
        \App\Models\Client::onlyTrashed()->where('account_client_id', $client->id)->restore();

        UserActivityController::log('Restore', "Restored client '{$client->name}' (ID: {$id})");

        return redirect()->route('account.clients.trash')->with('success', 'Client restored successfully!');
    }

    /**
     * Permanently delete the specified soft-deleted client.
     */
    public function forceDelete($id)
    {
        $client = AccountClient::onlyTrashed()->findOrFail($id);
        $name = $client->name;
        $client->forceDelete();

        UserActivityController::log('Delete', "Permanently deleted client '{$name}' (ID: {$id})");

        return redirect()->route('account.clients.trash')->with('success', 'Client permanently deleted!');
    }

    public function getClientsByAgent($agentId)
    {
        if ($agentId == 0) {
            $clients = AccountClient::orderBy('name', 'asc')->get(['id', 'name']);
        } else {
            $clients = AccountClient::where('agent_id', $agentId)->orderBy('name', 'asc')->get(['id', 'name']);
        }
        return response()->json($clients);
    }
}
