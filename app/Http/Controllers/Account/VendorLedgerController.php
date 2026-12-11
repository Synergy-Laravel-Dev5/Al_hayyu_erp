<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use App\Models\Agent;
use App\Models\VendorType;
use App\Models\Vendor;
use App\Models\VendorWallet;
use App\Models\AgentTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VendorLedgerController extends Controller
{
    public function index()
    {
        $user = Auth::guard('account')->user();
        $vendortypes = VendorType::get();
        $vendors = Vendor::get();
        if ($user->role_id == 2) {
            $uniqueAgents = AccountUser::where('id', $user->id)
            ->where('pop', 0)
            ->get();
        } else {
            $uniqueAgents = AccountUser::where('role_id', 2)
            ->get();
        }

        return view('account.vendor_ledger.index', compact('uniqueAgents', 'vendortypes', 'vendors'));
    }

    public function getFilteredRecords(Request $request)
    {
        $query = VendorWallet::query();

        // Get the filter parameters
        $startDate = $request->start_date ?? null;
        $endDate = $request->end_date ?? now();
        $vendorIds = $request->vendor_id ?? []; // multiple vendors
        $vendorTypeId = $request->vendor_type_id ?? null;
        $agentIds = $request->agent_id ?? []; // multiple agents

        // Apply filters
        if (!empty($agentIds) && !in_array(0, $agentIds)) {
            $query->whereIn('agent_id', $agentIds);
        }

        if ($vendorTypeId) {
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

        // Display values
        $agentName = 'All Agents';
        $accountNo = '';
        $vendorName = 'All Vendors';
        $vendorType = 'All Vendor Types';

        // Get Agent Names
        if (!empty($agentIds) && !in_array(0, $agentIds) && $records->isNotEmpty()) {
            $agents = AccountUser::whereIn('id', $agentIds)->get();
            $agentName = $agents->pluck('name')->implode(', ');
            $accountNo = $agents->pluck('account_no')->implode(', ');
        }

        // Get Vendor Names
        if (!empty($vendorIds)) {
            $vendors = Vendor::whereIn('id', $vendorIds)->get(); // Replace 'Vendor' with your actual model name if different
            $vendorName = $vendors->pluck('name')->implode(', ');
        }

        // Get Vendor Type Name
        if ($vendorTypeId) {
            $vendorTypeData = VendorType::find($vendorTypeId);
            $vendorType = $vendorTypeData->vendor_type ?? 'N/A';
        }

        // For dropdowns
        $uniqueAgents = VendorWallet::distinct('agent_id')
                                    ->with('user')
                                    ->get()
                                    ->pluck('user')
                                    ->unique('id');

        $uniqueVendors = VendorWallet::distinct('vendor_id')
                                     ->with('vendors')
                                     ->get()
                                     ->pluck('vendors')
                                     ->unique('id');

        // Opening balance
        $totalCreditvendor = VendorWallet::where(function ($query) use ($request, $agentIds, $vendorIds) {
            if (!empty($agentIds) && !in_array(0, $agentIds)) {
                $query->whereIn('agent_id', $agentIds);
            }
            if ($request->vendor_type_id != 0) {
                $query->where('type_id', $request->vendor_type_id);
            }
            if (!empty($vendorIds)) {
                $query->whereIn('vendor_id', $vendorIds);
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




    public function request()
    {
        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $query = AgentTransaction::where('pop', 1)
            ->whereNull('transaction_id')
            ->whereNull('from_account')
            ->with(['agent', 'account', 'client'])
            ->latest();

        if ($selectedSeason) {
            $query->where(function($q) use ($selectedSeason) {
                $q->where('hajj_season_id', $selectedSeason->id)
                  ->orWhere(function($sub) use ($selectedSeason) {
                      $sub->whereNull('hajj_season_id')
                          ->whereYear('transaction_date', $selectedSeason->year);
                  });
            });
        }

        $request = $query->get();
        return view('account.vendor_ledger.request', compact('request'));
    }

    // public function reject($id)
    //  {
    //     $lead = AgentTransaction::find($id);
    //     $lead->delete();
    //     return redirect()->back()->with('success', 'Transaction rejected successfully');
    // }

    // public function accept(Request $request, $id)
    // {
    //     $transaction = AgentTransaction::find($id);

    //     $transactionAmountInPKR = ($request->amount * $request->roe) + ($request->tax ?? 0);

    //     $totalDebitInPKR = 0;
    //     $totalCreditInPKR = 0;


    //     if ($request->account_id == 1) {
    //         $totalDebitInPKR = AgentTransaction::where('user_id', $request->agent_id)
    //             ->where('transaction_type', 'Debit')
    //             ->where('pop', 0)
    //             ->whereNull('from_account')
    //             ->where('account_id', 1)
    //             ->sum(DB::raw('(amount * roe) - tax'));

    //         $totalCreditInPKR = AgentTransaction::where('user_id', $request->agent_id)
    //             ->where('transaction_type', 'Credit')
    //             ->where('pop', 0)
    //             ->whereNull('from_account')
    //             ->where('account_id', 1)
    //             ->sum(DB::raw('(amount * roe) - tax'));
    //     } elseif ($request->account_id == 2) {
    //         $totalDebitInPKR = AgentTransaction::where('user_id', $request->agent_id)
    //             ->where('transaction_type', 'Debit')
    //             ->where('pop', 0)
    //             ->whereNull('from_account')
    //             ->where('account_id', 2)
    //             ->sum(DB::raw('(amount * roe) - tax'));

    //         $totalCreditInPKR = AgentTransaction::where('user_id', $request->agent_id)
    //             ->where('transaction_type', 'Credit')
    //             ->where('pop', 0)
    //             ->whereNull('from_account')
    //             ->where('account_id', 2)
    //             ->sum(DB::raw('(amount * roe) - tax'));
    //     }


    //             $agentBalanceInPKR = $totalDebitInPKR - $totalCreditInPKR;

    //             // dd($agentBalanceInPKR);

    //         if ($request->transaction_type === 'Credit') {
    //             if ($transactionAmountInPKR > $agentBalanceInPKR) {
    //                 // $transaction->delete();
    //                 return back()->with('error', 'Credit (' . number_format($agentBalanceInPKR, 2) . ') amount cannot be greater than the available Record Deleted');
    //             }
    //         }
    //     $transaction->pop = 0;
    //     $transaction->save();

    //     AgentTransaction::where('transaction_id', $transaction->id)
    //     ->update(['pop' => 0]);
    //     return redirect()->back()->with('success', 'Transaction accepted successfully.');
    // }


//     public function reject(Request $request, $id)
// {
//     $transaction = AgentTransaction::findOrFail($id);

//     // Save remarks before deleting
//     $transaction->remarks = $request->remarks;
//     $transaction->save();

//     $transaction->delete();

//     return redirect()->back()->with('success', 'Transaction rejected successfully with remarks.');
// }


public function reject(Request $request, $id)
{
    $transaction = AgentTransaction::findOrFail($id);

    // Save remarks, no delete
    $transaction->remarks = '❌ Rejected: ' . $request->remarks;
    $transaction->save();

    return redirect()->back()->with('success', 'Transaction rejected successfully with remarks.');
}



public function accept(Request $request, $id)
{
    $transaction = AgentTransaction::findOrFail($id);

    $transactionAmountInPKR = ($request->amount * $request->roe) + ($request->tax ?? 0);

    $totalDebitInPKR = 0;
    $totalCreditInPKR = 0;

    if ($request->account_id == 1) {
        $totalDebitInPKR = AgentTransaction::where('user_id', $request->agent_id)
            ->where('transaction_type', 'Debit')
            ->where('pop', 0)
            ->whereNull('from_account')
            ->where('account_id', 1)
            ->sum(DB::raw('(amount * roe) - tax'));

        $totalCreditInPKR = AgentTransaction::where('user_id', $request->agent_id)
            ->where('transaction_type', 'Credit')
            ->where('pop', 0)
            ->whereNull('from_account')
            ->where('account_id', 1)
            ->sum(DB::raw('(amount * roe) - tax'));
    } elseif ($request->account_id == 2) {
        $totalDebitInPKR = AgentTransaction::where('user_id', $request->agent_id)
            ->where('transaction_type', 'Debit')
            ->where('pop', 0)
            ->whereNull('from_account')
            ->where('account_id', 2)
            ->sum(DB::raw('(amount * roe) - tax'));

        $totalCreditInPKR = AgentTransaction::where('user_id', $request->agent_id)
            ->where('transaction_type', 'Credit')
            ->where('pop', 0)
            ->whereNull('from_account')
            ->where('account_id', 2)
            ->sum(DB::raw('(amount * roe) - tax'));
    } elseif ($request->account_id == 3) {
        $totalDebitInPKR = AgentTransaction::where('user_id', $request->agent_id)
            ->where('transaction_type', 'Debit')
            ->where('pop', 0)
            ->where(function($q) {
                $q->where('account_id', 3)->orWhere('from_account', 3);
            })
            ->sum('amount');

        $totalCreditInPKR = AgentTransaction::where('user_id', $request->agent_id)
            ->where('transaction_type', 'Credit')
            ->where('pop', 0)
            ->where(function($q) {
                $q->where('account_id', 3)->orWhere('from_account', 3);
            })
            ->sum('amount');
    }

    $agentBalanceInPKR = $totalDebitInPKR - $totalCreditInPKR;

    if ($request->transaction_type === 'Credit') {
        if ($transactionAmountInPKR > $agentBalanceInPKR) {
            return back()->with('error', 'Credit (' . number_format($agentBalanceInPKR, 2) . ') amount cannot be greater than the available Record Deleted');
        }
    }

    $transaction->pop = 0;
    $transaction->remarks = $request->remarks; // ✅ Save remarks
    $transaction->save();

    AgentTransaction::where('transaction_id', $transaction->id)
        ->update(['pop' => 0]);

    return redirect()->back()->with('success', 'Transaction accepted successfully with remarks.');
}


    public function walletrequest()
    {
        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $query = VendorWallet::where('pop', 1)->latest();

        if ($selectedSeason) {
            $query->where(function($q) use ($selectedSeason) {
                $q->where('hajj_season_id', $selectedSeason->id)
                  ->orWhere(function($sub) use ($selectedSeason) {
                      $sub->whereNull('hajj_season_id')
                          ->whereYear('date', $selectedSeason->year);
                  });
            });
        }

        $vendors = $query->get();
        return view('account.vendor_ledger.wallet_request', compact('vendors'));
    }

    public function walletaccept(Request $request, $id)
    {
        $transaction = VendorWallet::find($id);
        $transaction->pop = 0;
        $transaction->save();

        $agent = AgentTransaction::where('vendor_id', $transaction->id)
        ->update(['pop' => 0]);
        return redirect()->back()->with('success', 'Transaction accepted successfully.');
    }

    public function walletreject(Request $request, $id)
    {
        // Find the VendorWallet record by ID
        $wallet = VendorWallet::find($id);

        if ($wallet) {
            // Delete the VendorWallet record
            $wallet->delete();

            // Find the corresponding AgentTransaction using the transaction ID
            $agentTransaction = AgentTransaction::where('transaction_id', $id)->first();

            if ($agentTransaction) {
                // Delete the AgentTransaction record if found
                $agentTransaction->delete();
            }

            return redirect()->back()->with('success', 'Transaction rejected successfully');
        } else {
            return redirect()->back()->with('error', 'Transaction not found');
        }
    }



}
