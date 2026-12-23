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




    public function request(Request $request)
    {
        $query = AgentTransaction::where('pop', 1)
            ->whereNull('transaction_id')
            ->whereNull('from_account')
            ->with(['agent', 'account', 'client', 'bank'])
            ->orderBy('transaction_date', 'desc');

        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'like', '%' . $request->reference_no . '%');
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        }

        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->bank_id);
        }

        $uniqueAgents = AgentTransaction::where('pop', 1)
            ->whereNull('transaction_id')
            ->whereNull('from_account')
            ->with('agent')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $banks = \App\Models\Bank::all();
        $requestData = $query->get();

        return view('account.vendor_ledger.request', [
            'request' => $requestData,
            'uniqueAgents' => $uniqueAgents,
            'banks' => $banks
        ]);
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

    $transaction->pop = 1;
    $transaction->remarks = '❌ Rejected: ' . $request->remarks;
    if ($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit') {
        $transaction->refund_status = 'Rejected';
    }
    $transaction->save();

    if ($transaction->client_id && !($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit')) {
        $amountInPKR = $transaction->currency === 'USD' ? ($transaction->amount * $transaction->roe) : $transaction->amount;
        $payment = AccountClientPayment::where('client_id', $transaction->client_id)
            ->where(function ($q) use ($transaction, $amountInPKR) {
                $q->where('deposit_amount', $transaction->amount)
                  ->orWhere('deposit_amount', $amountInPKR)
                  ->orWhere('deposit_amount', abs($transaction->amount));
            })
            ->whereDate('deposit_date', $transaction->transaction_date)
            ->first();

        if ($payment) {
            $payment->update(['pop' => 1]);
            $payment->delete();
        }
    }

    return redirect()->back()->with('success', 'Transaction rejected successfully with remarks.');
}

public function processing(Request $request, $id)
{
    $transaction = AgentTransaction::findOrFail($id);

    if (!($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit')) {
        return back()->with('error', 'Only refund requests can be set to processing.');
    }

    $transaction->refund_status = 'Processing';
    if ($request->filled('remarks')) {
        $transaction->remarks = $request->remarks;
    }
    $transaction->save();

    if ($transaction->client_id) {
        UserActivityController::log(
            'Refund Processing',
            "Refund request #{$transaction->id} for client ID {$transaction->client_id} moved to Processing by Admin"
        );
    }

    return redirect()->back()->with('success', 'Refund request status updated to Processing.');
}

public function approveRefund(Request $request, $id)
{
    $request->validate([
        'reason' => 'required|string|max:1000',
        'remarks' => 'nullable|string|max:1000',
        'file' => 'required|file|mimes:jpg,png,pdf,jpeg|max:5120',
    ], [
        'file.required' => 'Proof of refund / slip is required to approve the refund.',
        'reason.required' => 'Refund approval reason is required.',
    ]);

    $transaction = AgentTransaction::with('client')->findOrFail($id);

    if (!($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit')) {
        return back()->with('error', 'Invalid refund transaction.');
    }

    $client = $transaction->client;
    if (!$client) {
        return back()->with('error', 'Associated client not found.');
    }

    if ((int)$client->is_refunded === 1) {
        return back()->with('error', 'This client has already been marked as refunded.');
    }

    DB::beginTransaction();
    try {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            $file->move($targetDir, $fileName);
            $transaction->image = $fileName;
        }

        $transaction->pop = 0;
        $transaction->refund_status = 'Approved';
        $transaction->reason = $request->reason;
        if ($request->filled('remarks')) {
            $transaction->remarks = $request->remarks;
        }
        $transaction->save();

        $totalDeposits = (float) (AgentTransaction::where('client_id', $client->id)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->where('transaction_type', 'Debit')
            ->sum(DB::raw('amount * roe')) ?? 0);

        $refundAmount = abs((float) $transaction->amount);
        $roe = (float) ($transaction->roe ?? 1);
        $refundInPkr = $transaction->currency === 'USD' ? ($refundAmount * $roe) : $refundAmount;

        AccountClientPayment::where('client_id', $client->id)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->update(['is_refunded' => 1]);

        AgentTransaction::where('client_id', $client->id)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->where('transaction_type', 'Debit')
            ->update(['is_refunded' => 1]);

        $currentRefund = (float) ($client->refund_amount ?? 0);
        $newRefundTotal = $currentRefund + $refundInPkr;

        $packageAmount = (float) ($client->package_amount ?? 0);
        $facility = \App\Models\AdditionalFacility::where('client_id', $client->id)->orderBy('id', 'desc')->first();
        $facilityAmount = $facility ? (float) $facility->amount : 0.0;
        $totalPackageAmount = $packageAmount + $facilityAmount;

        $remainingDeposits = max(0, $totalDeposits - $refundInPkr);
        $newBalance = max(0, $totalPackageAmount - $remainingDeposits);

        $client->update([
            'refund_amount' => $newRefundTotal,
            'balance' => $newBalance,
            'payment_plan' => 'Refunded',
            'is_refunded' => 1,
        ]);

        UserActivityController::log(
            'Refund Approved',
            "Approved refund for client '{$client->name}' (ID: {$client->id}) | Amount: {$refundAmount} {$transaction->currency} | Reason: {$request->reason}"
        );

        DB::commit();
        return redirect()->back()->with('success', "Refund of {$transaction->currency} " . number_format($refundAmount, 2) . " approved successfully for {$client->name}!");
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Refund approval failed: ' . $e->getMessage());
    }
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

    if ($transaction->client_id) {
        $amountInPKR = $transaction->currency === 'USD' ? ($transaction->amount * $transaction->roe) : $transaction->amount;
        $payment = AccountClientPayment::where('client_id', $transaction->client_id)
            ->where(function ($q) use ($transaction, $amountInPKR) {
                $q->where('deposit_amount', $transaction->amount)
                  ->orWhere('deposit_amount', $amountInPKR)
                  ->orWhere('deposit_amount', abs($transaction->amount));
            })
            ->whereDate('deposit_date', $transaction->transaction_date)
            ->where('pop', 1)
            ->first();

        if (!$payment) {
            $payment = AccountClientPayment::where('client_id', $transaction->client_id)
                ->whereDate('deposit_date', $transaction->transaction_date)
                ->latest()
                ->first();
        }

        if ($payment) {
            $payment->update(['pop' => 0]);
        }
    }

    return redirect()->back()->with('success', 'Transaction accepted successfully with remarks.');
}

public function updateTransactionDate(Request $request, $id)
{
    if ((int) Auth::guard('account')->user()->role_id !== 1) {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }
        abort(403, 'Unauthorized action.');
    }

    $validated = $request->validate([
        'transaction_date' => 'required|date',
    ]);

    $transaction = AgentTransaction::findOrFail($id);

    if ((int) $transaction->pop !== 1 || !empty($transaction->remarks)) {
        $message = 'Only pending or refund requests can have their date updated.';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }
        return back()->with('error', $message);
    }

    $oldDate = $transaction->transaction_date
        ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d')
        : null;
    $newDate = \Carbon\Carbon::parse($validated['transaction_date'])->format('Y-m-d');

    $transaction->transaction_date = $newDate;
    $transaction->save();

    AgentTransaction::where('transaction_id', $transaction->id)
        ->update(['transaction_date' => $newDate]);

    if ($transaction->client_id && $oldDate) {
        $amountInPKR = $transaction->currency === 'USD'
            ? ($transaction->amount * $transaction->roe)
            : $transaction->amount;

        $payment = AccountClientPayment::where('client_id', $transaction->client_id)
            ->where(function ($q) use ($transaction, $amountInPKR) {
                $q->where('deposit_amount', $transaction->amount)
                  ->orWhere('deposit_amount', $amountInPKR)
                  ->orWhere('deposit_amount', abs($transaction->amount));
            })
            ->whereDate('deposit_date', $oldDate)
            ->first();

        if ($payment) {
            $payment->update(['deposit_date' => $newDate]);
        }
    }

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'message' => 'Transaction date updated successfully.',
            'transaction_date' => $newDate,
        ]);
    }

    return redirect()->back()->with('success', 'Transaction date updated successfully.');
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
