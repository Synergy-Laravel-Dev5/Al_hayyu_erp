<?php

namespace App\Http\Controllers;

use App\Models\AccountClient;
use App\Models\Client;
use App\Models\Company;
use App\Models\Package;
use App\Services\LedgerSyncService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clientsQuery = Client::with(['package', 'company']);
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $clientsQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhereHas('bookings', function ($bq) use ($companyId) {
                        $bq->where('company_id', $companyId);
                    });
            });
            $trashCount = Client::onlyTrashed()->where('company_id', $companyId)->count();
        } else {
            $trashCount = Client::onlyTrashed()->count();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $clientsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('cnic', 'like', '%' . $search . '%')
                    ->orWhere('passport_number', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('company_name', 'like', '%' . $search . '%');
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $clients = $clientsQuery->latest()->paginate($perPage)->withQueryString();

        return view('client.index', compact('clients', 'trashCount'));
    }

    public function create()
    {
        if (isCompanyUser()) {
            $packages = Package::where('company_id', getAuthCompanyId())
                ->orWhereHas('companies', fn($q) => $q->where('companies.id', getAuthCompanyId()))
                ->get();
            $companies = Company::where('id', getAuthCompanyId())->get();
        } else {
            $packages = Package::all();
            $companies = Company::orderBy('company_name')->get();
        }
        return view('client.create', compact('packages', 'companies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'type'            => 'required|in:client,vendor,customer',
            'company_id'      => 'nullable|exists:companies,id',
            'company_name'    => 'nullable|string|max:255',
            'package_id'      => 'nullable|exists:packages,id',
            'phone'           => 'nullable|string|max:20',
            'cnic'            => 'nullable|string|unique:clients,cnic',
            'passport_number' => 'nullable|string|unique:clients,passport_number',
        ], [
            'name.required'           => 'Client name is required.',
            'type.required'           => 'Please select a client type.',
            'package_id.exists'       => 'Selected package is invalid.',
            'cnic.unique'             => 'This CNIC is already registered with another client.',
            'passport_number.unique'  => 'This Passport Number is already registered with another client.',
        ]);

        $companyId = isCompanyUser() ? getAuthCompanyId() : $request->input('company_id');
        $company = $companyId ? Company::find($companyId) : null;

        $data = $request->only([
            'name',
            'company_name',
            'passport_number',
            'cnic',
            'phone',
            'type',
            'package_id',
            'status',
        ]);
        $data['company_id'] = $companyId;
        if ($company && empty($data['company_name'])) {
            $data['company_name'] = $company->company_name;
        }
        $data['status'] = $data['status'] ?? 'active';

        $client = Client::create($data);

        LedgerSyncService::syncMainClientToAccountClient($client);

        logUserActivity('Client Created', 'Name: ' . $client->name . ' | Type: ' . $client->type, $client->id, 'Client');

        return redirect()->route('client.index')->with('success', 'Client added successfully.');
    }

    private function authorizeClientAccess(Client $client): void
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $hasAccess = ((int) $client->company_id === (int) $companyId)
                || $client->bookings()->where('company_id', $companyId)->exists();
            if (!$hasAccess) {
                abort(403, 'Unauthorized access to this client.');
            }
        }
    }

    public function edit($id)
    {
        $client = Client::findOrFail($id);
        $this->authorizeClientAccess($client);

        if (isCompanyUser()) {
            $packages = Package::where('company_id', getAuthCompanyId())
                ->orWhereHas('companies', fn($q) => $q->where('companies.id', getAuthCompanyId()))
                ->get();
            $companies = Company::where('id', getAuthCompanyId())->get();
        } else {
            $packages = Package::all();
            $companies = Company::orderBy('company_name')->get();
        }
        return view('client.edit', compact('client', 'packages', 'companies'));
    }

    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        $this->authorizeClientAccess($client);

        $request->validate([
            'name'            => 'required|string|max:255',
            'type'            => 'required|in:client,vendor,customer',
            'company_id'      => 'nullable|exists:companies,id',
            'package_id'      => 'nullable|exists:packages,id',
            'company_name'    => 'nullable|string|max:255',
            'phone'           => 'nullable|string|max:20',
            'cnic'            => ['nullable', 'string', Rule::unique('clients', 'cnic')->ignore($client->id)],
            'passport_number' => ['nullable', 'string', Rule::unique('clients', 'passport_number')->ignore($client->id)],
        ], [
            'name.required'           => 'Client name is required.',
            'type.required'           => 'Please select a client type.',
            'package_id.exists'       => 'Selected package is invalid.',
            'cnic.unique'             => 'This CNIC is already registered with another client.',
            'passport_number.unique'  => 'This Passport Number is already registered with another client.',
        ]);

        $companyId = isCompanyUser() ? getAuthCompanyId() : ($request->input('company_id') ?? $client->company_id);
        $company = $companyId ? Company::find($companyId) : null;

        $data = $request->only([
            'name',
            'company_name',
            'passport_number',
            'cnic',
            'phone',
            'type',
            'package_id',
            'status',
        ]);
        $data['company_id'] = $companyId;
        if ($company && empty($data['company_name'])) {
            $data['company_name'] = $company->company_name;
        }

        $client->update($data);

        LedgerSyncService::syncMainClientToAccountClient($client);

        logUserActivity('Client Updated', 'Name: ' . $client->name . ' | Type: ' . $client->type, $client->id, 'Client');

        return redirect()->route('client.index')->with('success', 'Client updated.');
    }

    public function destroy($id)
    {
        $client = Client::findOrFail($id);
        $this->authorizeClientAccess($client);

        logUserActivity('Client Deleted', 'Name: ' . $client->name . ' | Type: ' . $client->type, $client->id, 'Client');

        if ($client->account_client_id) {
            AccountClient::where('id', $client->account_client_id)->delete();
        }
        $client->delete();

        return redirect()->route('client.index')->with('success', 'Moved to trash.');
    }

    public function trash()
    {
        $query = Client::onlyTrashed();
        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }
        $clients = $query->latest()->get();
        return view('client.trash', compact('clients'));
    }

    public function restore($id)
    {
        $client = Client::onlyTrashed()->findOrFail($id);
        $this->authorizeClientAccess($client);
        $client->restore();
        if ($client->account_client_id) {
            AccountClient::onlyTrashed()->where('id', $client->account_client_id)->restore();
        }

        logUserActivity('Client Restored', 'Name: ' . $client->name . ' | Type: ' . $client->type, $client->id, 'Client');

        return redirect()->route('client.trash')->with('success', 'Client restored.');
    }
}
