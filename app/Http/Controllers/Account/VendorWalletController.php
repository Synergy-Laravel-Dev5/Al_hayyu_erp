<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Account;
use App\Models\AgentTransaction;
use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\VendorType;
use App\Models\VendorWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class VendorWalletController extends Controller
{
    public function index()
    {
    //    return $this->xyz();
       $vendors = $this->xyz();
       return view('account.vendor_wallet.index', compact('vendors'));

    }

    private function xyz()
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;
        $query = VendorWallet::where('pop', 0)->with(['vendorType', 'vendors', 'account', 'agent', 'user', 'hajjSeason']);

        if ($roleId == 2) {
            $query->where('agent_id', $userId);
        }

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        return $query->get();
    }

    public function create()
    {
        $agents = AccountUser::where('role_id', 2)->get();
        $vendors = Vendor::get();
        $data = Account::where('name', 'E WALLET')->first() ?? Account::find(4);
        $accounts = Account::orderBy('name')->get();
        $vendortypes = VendorType::get();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::where('id', $selectedSeasonId)->get();
        if ($seasons->isEmpty()) {
            $seasons = \App\Models\HajjSeason::where('is_active', true)->get();
        }

        $lastTransaction = VendorWallet::where('reference_no', 'LIKE', 'AG-VW-%')
        ->orderBy('id', 'desc')
        ->first();

        if ($lastTransaction && $lastTransaction->reference_no) {
            preg_match('/\d+$/', $lastTransaction->reference_no, $matches);
            $nextNumber = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
        } else {
            $nextNumber = 1;
        }

        $newReference = 'AG-VW-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
       return view('account.vendor_wallet.create', compact('agents', 'vendors', 'vendortypes', 'data', 'accounts', 'newReference', 'seasons', 'selectedSeasonId'));

    }

    public function store(Request $request)
    {
        // dd($request->all());
        // Validate the request
        // $request->validate([
        //     'transaction_date' => 'required|date',
        //     'agent_id' => 'required|integer',
        //     'vendor_type_id' => 'required|integer',
        //     'vendor_id' => 'required|integer',
        //     'amount' => 'required|numeric',
        //     'reason' => 'nullable|string',
        //     'reference_no' => 'required|string|unique:agent_transactions,reference_no',
        // ]);

        try {

            DB::beginTransaction();
            $transactionAmountInPKR =  $request->amount;

        //     $user = AccountUser::find($request->agent_id);
        //     if ($user && $user->vendor_payment == 0) {
        //     $totalDebitInSAR = AgentTransaction::where('user_id', $request->agent_id)
        //     ->where('from_account', 4)
        //         ->where('transaction_type', 'Debit')
        //         ->sum(DB::raw('amount + tax'));

        //     $totalCreditInPKR = AgentTransaction::where('user_id', $request->agent_id)
        //         ->where('from_account', 4)
        //         ->where('transaction_type', 'Credit')
        //         ->sum(DB::raw('amount + tax'));

        //     $agentBalanceInPKR = $totalDebitInSAR - $totalCreditInPKR;

        //     if ($transactionAmountInPKR > $agentBalanceInPKR) {
        //         return back()->with('error', 'Credit amount (' . number_format($transactionAmountInPKR, 2) . ')  cannot be greater than the available balance (' . number_format($agentBalanceInPKR, 2) . ')  for this Account ( ' . 'E Wallet  Account'. ').');
        //     }
        // }

            $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
            $seasonId = $request->filled('hajj_season_id')
                ? $request->hajj_season_id
                : (session('selected_hajj_season_id')
                    ?: (\App\Models\HajjSeason::where('is_active', 1)->first()->id
                        ?? \App\Models\HajjSeason::orderBy('year', 'desc')->first()->id
                        ?? null));

            $toAccountId = $request->input('to_account_id', $request->input('to_account', 4));

            // Save VendorWallet data
            $data = new VendorWallet();
            $data->date = $txDate;
            $data->hajj_season_id = $seasonId;
            $data->agent_id = $request->agent_id;
            $data->type_id = $request->vendor_type_id;
            $data->vendor_id = $request->vendor_id;
            $data->reference_no = $request->reference_no;
            if (Auth::guard('account')->user()->role_id == 2) {
                $data->pop = 1;
            } else {
                $data->pop = 0;
            }

            $data->to_account_id = $toAccountId;
            $data->amount = $request->amount;
            $data->reason = $request->reason;
            if ($request->file('file')) {
                $file = $request->file('file');
                $fileName = time() . '.' . $file->getClientOriginalExtension();
                $targetDir = public_path('assets/agent_transactions');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0777, true);
                }
                $file->move($targetDir, $fileName);
                $data->image = $fileName;
            }
            $data->tax = $request->tax;
            $data->remittance_tax = $request->remittence_tax;
            $data->third_party = $request->third_tax;
            $data->save();

            $creditdata = new AgentTransaction();
            $creditdata->transaction_date = $txDate;
            $creditdata->hajj_season_id = $seasonId;
            $creditdata->user_id = $request->agent_id;
            $creditdata->vendor_id  = $data->id;
            $creditdata->from_account = $toAccountId;
            $creditdata->amount = $request->amount;
            $creditdata->tax = $request->tax;
            $creditdata->remittance_tax = $request->remittence_tax;
            $creditdata->third_party = $request->third_tax;
            $creditdata->reason = $request->reason;
            if (Auth::guard('account')->user()->role_id == 2) {
                $creditdata->pop = 1;
            } else {
                $creditdata->pop = 0;
            }

            $creditdata->transaction_type = 'Credit';
            $creditdata->currency = 'SAR';
            $creditdata->roe = 1;
            $creditdata->image = $fileName ?? '';
            $creditdata->save();


            if ($request->tax) {
                $banktax = new AgentTransaction();
                $banktax->hajj_season_id = $seasonId;
                $banktax->amount = $request->tax;
                $banktax->user_id = $request->agent_id;
                $banktax->vendor_id = $data->id;
                $banktax->roe = 1;
                $banktax->from_account = $toAccountId;
                $banktax->transaction_type = 'Credit';
                $banktax->reason = 'E Wallet  - Bank Charges';
                $banktax->transaction_date = $txDate;
                $banktax->currency = 'SAR';
                $banktax->reference_no = $request->refrence;
                $banktax->image = $fileName??'';
                if (Auth::guard('account')->user()->role_id == 2) {
                    $banktax->pop = 1;
                } else {
                    $banktax->pop = 0;
                }
                $banktax->save();
            }
            if ($request->remittence_tax) {
                $remitencetax = new AgentTransaction();
                $remitencetax->amount = $request->remittence_tax;
                $remitencetax->user_id = $request->agent_id;
                $remitencetax->vendor_id = $data->id;
                $remitencetax->roe = 1;
                $remitencetax->from_account = $toAccountId;
                $remitencetax->transaction_type = 'Credit';
                $remitencetax->reason = 'E Wallet - Remittence Tax';
                $remitencetax->transaction_date = $request->transaction_date;
                $remitencetax->currency = 'SAR';
                $remitencetax->reference_no = $request->refrence;
                $remitencetax->image = $fileName?? '';
                if (Auth::guard('account')->user()->role_id == 2) {
                    $remitencetax->pop = 1;
                } else {
                    $remitencetax->pop = 0;
                }
                $remitencetax->save();
            }
            if ($request->third_tax) {
                $third_tax = new AgentTransaction();
                $third_tax->amount = $request->third_tax;
                $third_tax->user_id = $request->agent_id;
                $third_tax->vendor_id = $data->id;
                $third_tax->roe = 1;
                $third_tax->from_account = $toAccountId;
                $third_tax->transaction_type = 'Credit';
                $third_tax->reason = 'E Wallet -  Third Party';
                $third_tax->transaction_date = $request->transaction_date;
                $third_tax->currency = 'SAR';
                $third_tax->reference_no = $request->refrence;
                $third_tax->image = $fileName ?? '';
                if (Auth::guard('account')->user()->role_id == 2) {
                    $third_tax->pop = 1;
                } else {
                    $third_tax->pop = 0;
                }
                $third_tax->save();
            }
            DB::commit();

            UserActivityController::log('Create', "Created Vendor Wallet payment (Ref No: {$request->reference_no}, Amount: {$request->amount} SAR)");

            return redirect()->route('account.vendor_wallet.index');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withError($e->getMessage())->withInput();
        }
    }



   public function getVendorsByType($typeId)
    {
        $vendors = Vendor::where('type_id', $typeId)->get();

        return response()->json($vendors);
    }

    public function edit($id)
    {
        $data = AgentTransaction::find($id);
        $wallet = VendorWallet::find($id);
        $agents = AccountUser::get();
        $accounts = Account::orderBy('name')->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        return view('account.vendor_wallet.edit', compact('wallet', 'data', 'agents', 'accounts', 'seasons'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'transaction_date' => 'required|date',
            'amount' => 'required|numeric',
            'reason' => 'required|string',
        ]);
        $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
        $seasonId = $request->filled('hajj_season_id')
            ? $request->hajj_season_id
            : ($data->hajj_season_id ?? session('selected_hajj_season_id'));

        $data->date = $txDate;
        $data->hajj_season_id = $seasonId;
        $data->agent_id = $request->agent_id;
        $data->amount = $request->amount;
        $data->reason = $request->reason;
        $data->reference_no = $request->reference_no;


        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '.' . $file->getClientOriginalExtension();
            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            $file->move($targetDir, $fileName);
            $data->image = $fileName;
        }
        $data->tax = $request->tax;
        $data->remittance_tax = $request->remittence_tax;
        $data->third_party = $request->third_tax;
        $data->save();

        $agent = AgentTransaction::where('vendor_id', $id)->first();
        if ($agent) {
            $agent->amount = $request->amount;
            $agent->reason = $request->reason;
            $agent->transaction_date = $txDate;
            $agent->user_id = $request->agent_id;
            $agent->reference_no = $request->reference_no;
            $agent->save();
        }

        if ($request->tax) {
            $banktax = AgentTransaction::where('vendor_id', $data->id)
                ->where('reason', 'E Wallet  - Bank Charges')
                ->first();

            if ($banktax) {
                $banktax->transaction_date = $txDate;
                $banktax->reference_no = $request->reference_no;
                $banktax->image = $fileName ?? '';
                $banktax->amount = $request->tax;
                $banktax->save();
            } else {
                $banktax = new AgentTransaction();
                $banktax->amount = $request->tax;
                $banktax->user_id = $request->agent_id;
                $banktax->vendor_id = $data->id;
                $banktax->roe = 1;
                $banktax->from_account = 4;
                $banktax->transaction_type = 'Credit';
                $banktax->reason = 'E Wallet  - Bank Charges';
                $banktax->transaction_date = $txDate;
                $banktax->currency = 'SAR';
                $banktax->reference_no = $request->reference_no;
                $banktax->image = $fileName ?? '';
                $banktax->save();
            }
        }

        if($request->remittence_tax) {
            $remittence_tax = AgentTransaction::where('vendor_id', $data->id)
            ->where('reason', 'E Wallet - Remittence Tax')
            ->first();

            if($remittence_tax) {
                $remittence_tax->transaction_date = $txDate;
                $remittence_tax->reference_no = $request->reference_no;
                $remittence_tax->image = $fileName ?? '';
                $remittence_tax->amount = $request->remittence_tax;
                $remittence_tax->save();
            } else{
                $remitencetax = new AgentTransaction();
                $remitencetax->amount = $request->remittence_tax;
                $remitencetax->user_id = $request->agent_id;
                $remitencetax->vendor_id = $data->id;
                $remitencetax->roe = 1;
                $remitencetax->from_account = 4;
                $remitencetax->transaction_type = 'Credit';
                $remitencetax->reason = 'E Wallet - Remittence Tax';
                $remitencetax->transaction_date = $txDate;
                $remitencetax->currency = 'SAR';
                $remitencetax->reference_no = $request->refrence;
                $remitencetax->image = $fileName?? '';

                $remitencetax->save();
            }
        }
        if($request->third_tax) {
            $third_tax = AgentTransaction::where('vendor_id', $data->id)
            ->where('reason', 'E Wallet -  Third Party')
            ->first();

            if($third_tax) {
                $third_tax->transaction_date = $txDate;
                $third_tax->reference_no = $request->reference_no;
                $third_tax->image = $fileName ?? '';
                $third_tax->amount = $request->third_tax;
                $third_tax->save();
            } else {
                $third_tax = new AgentTransaction();
                $third_tax->amount = $request->third_tax;
                $third_tax->user_id = $request->agent_id;
                $third_tax->vendor_id = $data->id;
                $third_tax->roe = 1;
                $third_tax->from_account = 4;
                $third_tax->transaction_type = 'Credit';
                $third_tax->reason = 'E Wallet -  Third Party';
                $third_tax->transaction_date = $txDate;
                $third_tax->currency = 'SAR';
                $third_tax->reference_no = $request->refrence;
                $third_tax->image = $fileName ?? '';
                if (Auth::guard('account')->user()->role_id == 2) {
                    $third_tax->pop = 1;
                } else {
                    $third_tax->pop = 0;
                }
                $third_tax->save();
            }
        }




        UserActivityController::log('Update', "Updated Vendor Wallet payment ID #{$id} (Ref No: {$request->reference_no})");

        return redirect()->route('account.vendor_wallet.index')->with('success', 'Wallet updated successfully!');
    }

    public function delete($id)
    {
        try {

            // dd('ds');
            $vendorWallet = VendorWallet::find($id);
            $refNo = $vendorWallet->reference_no ?? $id;
            AgentTransaction::where('vendor_id', $vendorWallet->id)->delete();
            $vendorWallet->delete();

            UserActivityController::log('Delete', "Deleted Vendor Wallet payment ID #{$id} (Ref No: {$refNo})");

            return redirect()->route('account.vendor_wallet.index')->with('success', 'Vendor Wallet and related transactions deleted successfully.');
        } catch (\Exception $e) {
            return back()->withError('Error deleting the record: ' . $e->getMessage());
        }
    }

    public function getFilteredRecords(Request $request)
{
    $query = \App\Models\VendorWallet::query();

    $startDate = $request->start_date ?? null;
    $endDate = $request->end_date ?? now();
    $vendorIds = $request->vendor_id ?? [];
    $vendorTypeId = $request->vendor_type_id ?? null;
    $agentIds = $request->agent_id ?? [];

    if (!empty($agentIds) && !in_array(0, $agentIds)) {
        $query->whereIn('agent_id', $agentIds);
    }

    if ($vendorTypeId && $vendorTypeId != 0) {
        $query->where('type_id', $vendorTypeId);
    }

    if (!empty($vendorIds) && !in_array(0, $vendorIds)) {
        $query->whereIn('vendor_id', $vendorIds);
    }

    if ($startDate) {
        $query->whereDate('date', '>=', $startDate);
    }

    if ($endDate) {
        $query->whereDate('date', '<=', $endDate);
    }

    $query->orderBy('date', 'asc');
    $records = $query->get();

    $agentName = 'All Agents';
    $accountNo = '';
    $vendorName = 'All Vendors';
    $vendorType = 'All Vendor Types';

    if (!empty($agentIds) && !in_array(0, $agentIds) && $records->isNotEmpty()) {
        $agents = \App\Models\AccountUser::whereIn('id', $agentIds)->get();
        $agentName = $agents->pluck('name')->implode(', ');
        $accountNo = $agents->pluck('account_no')->implode(', ');
    }

    if (!empty($vendorIds)) {
        $vendors = \App\Models\Vendor::whereIn('id', $vendorIds)->get();
        $vendorName = $vendors->pluck('name')->implode(', ');
    }

    if ($vendorTypeId && $vendorTypeId != 0) {
        $vendorTypeData = \App\Models\VendorType::find($vendorTypeId);
        $vendorType = $vendorTypeData->vendor_type ?? 'N/A';
    }

    $uniqueAgents = \App\Models\VendorWallet::distinct('agent_id')
        ->with('user')
        ->get()
        ->pluck('user')
        ->unique('id');

    $uniqueVendors = \App\Models\VendorWallet::distinct('vendor_id')
        ->with('vendors')
        ->get()
        ->pluck('vendors')
        ->unique('id');

    $totalCreditvendor = \App\Models\VendorWallet::where(function ($q) use ($request, $agentIds, $vendorIds) {
        if (!empty($agentIds) && !in_array(0, $agentIds)) {
            $q->whereIn('agent_id', $agentIds);
        }
        if ($request->vendor_type_id && $request->vendor_type_id != 0) {
            $q->where('type_id', $request->vendor_type_id);
        }
        if (!empty($vendorIds)) {
            $q->whereIn('vendor_id', $vendorIds);
        }
    })
        ->where('to_account_id', 4)
        ->where('date', '<', $startDate)
        ->sum('amount');

    $balanceCF = $totalCreditvendor;

    return view('account.vendor_ledger.create', compact(
        'records', 'agentName', 'accountNo', 'vendorName', 'vendorType',
        'uniqueAgents', 'uniqueVendors', 'startDate', 'endDate',
        'vendorIds', 'vendorTypeId', 'balanceCF'
    ));
}


}
