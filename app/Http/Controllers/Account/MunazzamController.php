<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Http\Middleware\AgentMiddleware;
use App\Models\AgentTransaction;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class MunazzamController extends Controller
{
    public function show(Request $request)
    {
        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $query = AgentTransaction::where('account_id', 2)
            ->where('munazzam_usd', 1)
            ->orderBy('transaction_date', 'desc');

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        // Reference filter
        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'like', '%' . $request->reference_no . '%');
        }

        // Date filter
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->to_date);
        }

        // Agent filter
        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        $transactions = $query->get();
        return view('account.munazzam.index', compact('transactions', 'uniqueAgents'));
    }


    public function create()
    {
        $agents = AccountUser::where('role_id', 2)->get();
        $account = Account::find(2);
        $accounts = Account::orderBy('name')->get();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        return view('account.munazzam.create', compact('agents', 'account', 'accounts', 'seasons', 'selectedSeasonId'));
    }

public function store(Request $request)
{
    $request->validate([
        'credit_agent_id' => 'required', 
        'amount' => 'required|numeric|min:0.01', 
        'roe' => 'required|numeric|min:0.01',
    ]);

    try {
        $seasonId = $request->filled('hajj_season_id') 
            ? $request->hajj_season_id 
            : (session('selected_hajj_season_id') 
                ?: (\App\Models\HajjSeason::where('is_active', 1)->first()->id 
                    ?? \App\Models\HajjSeason::orderBy('year', 'desc')->first()->id 
                    ?? null));

        // USD -> PKR conversion
        $transactionAmountInPKR = $request->amount * $request->roe;

        // Total Debit in PKR
        $totalDebitInPKR = AgentTransaction::where('user_id', $request->credit_agent_id)
            ->where('transaction_type', 'Debit')
            ->where('pop', 0)
            ->whereNull('from_account')
            ->where('account_id', 2)
            ->sum(DB::raw('(amount * roe) - tax - remittance_tax - third_party'));

        // Total Credit in PKR
        $totalCreditInPKR = AgentTransaction::where('user_id', $request->credit_agent_id)
            ->where('transaction_type', 'Credit')
            ->where('pop', 0)
            ->whereNull('from_account')
            ->where('account_id', 2)
            ->sum(DB::raw('(amount * roe) - tax - remittance_tax - third_party'));

        // Available Balance in PKR (calculated for reference, non-blocking)
        $agentBalanceInPKR = $totalDebitInPKR - $totalCreditInPKR;

        $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');

        // USD Transaction Record
        $record = new AgentTransaction();
        $record->transaction_date = $txDate;
        $record->hajj_season_id = $seasonId;
        $record->user_id = $request->credit_agent_id;
        $record->account_id = 2;
        $record->currency = 'USD';
        $record->munazzam_usd = 1;
        $record->munazzam_roe = $request->roe;
        $record->tax = 0;
        $record->transaction_type = 'Credit';
        $record->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
        $record->amount = $request->amount; // USD
        $record->roe = 1;
        $record->bank_id = $request->bank_id;
        $record->pop = (Auth::guard('account')->user()->role_id == 2) ? 1 : 0;
        $record->save();

        // PKR Transaction Record
        $pkrrecord = new AgentTransaction();
        $pkrrecord->transaction_date = $txDate;
        $pkrrecord->hajj_season_id = $seasonId;
        $pkrrecord->user_id = $request->credit_agent_id;
        $pkrrecord->account_id = 1;
        $pkrrecord->munazzam_usd = 1;
        $pkrrecord->munazzam_id = $record->id;
        $pkrrecord->currency = 'PKR';
        $pkrrecord->transaction_type = 'Debit';
        $pkrrecord->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
        $pkrrecord->amount = $transactionAmountInPKR; // PKR amount
        $pkrrecord->roe = $request->roe;
        $pkrrecord->bank_id = $request->bank_id;
        $pkrrecord->pop = (Auth::guard('account')->user()->role_id == 2) ? 1 : 0;
        $pkrrecord->save();

        UserActivityController::log('Create', "Created Munazzam USD Convert transaction (Amount: {$request->amount} USD, Agent ID: {$request->credit_agent_id})");

        return to_route('account.munazzam.show')->with('success', "Transaction Created Successfully");
    } catch (\Exception $e) {
        return redirect()->back()->with('error', "Failed to create transaction: " . $e->getMessage());
    }
}


    public function edit($id)
    {
        $transaction = AgentTransaction::findOrFail($id); // Get the transaction
        $agents = AccountUser::where('role_id', 2)->get();       // Get all agents
        $account = Account::find(2);                     // Fetch account details
        $accounts = Account::orderBy('name')->get();
        $selectedSeasonId = $transaction->hajj_season_id ?? session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();

        return view('account.munazzam.edit', compact('transaction', 'agents', 'account', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function update(Request $request, $id)
{
    try {
        $seasonId = $request->filled('hajj_season_id') 
            ? $request->hajj_season_id 
            : (session('selected_hajj_season_id') 
                ?: (\App\Models\HajjSeason::where('is_active', 1)->first()->id 
                    ?? \App\Models\HajjSeason::orderBy('year', 'desc')->first()->id 
                    ?? null));

        // Delete the existing record
        $deleteRecord = AgentTransaction::find($id)->delete();

        $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');

        // Create a new USD transaction record
        $record = new AgentTransaction();
        $record->transaction_date = $txDate;
        $record->hajj_season_id = $seasonId;
        $record->user_id = $request->credit_agent_id;
        $record->account_id = 2;
        $record->currency = 'USD';
        $record->munazzam_usd = 1;
        $record->munazzam_roe = $request->roe;
        $record->tax = 0;
        $record->transaction_type = 'Credit';
        $record->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
        $record->amount = $request->amount;
        $record->roe = 1;
        $record->bank_id = $request->bank_id;
        $record->pop = (Auth::guard('account')->user()->role_id == 2) ? 1 : 0;
        $record->save();

        // Create a new PKR transaction record
        $pkrrecord = new AgentTransaction();
        $pkrrecord->transaction_date = $txDate;
        $pkrrecord->hajj_season_id = $seasonId;
        $pkrrecord->user_id = $request->credit_agent_id;
        $pkrrecord->account_id = 1;
        $pkrrecord->munazzam_usd = 1;
        $pkrrecord->munazzam_id = $record->id;
        $pkrrecord->currency = 'PKR';
        $pkrrecord->transaction_type = 'Debit';
        $pkrrecord->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
        $pkrrecord->amount = $request->amount * $request->roe;
        $pkrrecord->roe = $request->roe;
        $pkrrecord->bank_id = $request->bank_id;
        $pkrrecord->pop = (Auth::guard('account')->user()->role_id == 2) ? 1 : 0;
        $pkrrecord->save();

        UserActivityController::log('Update', "Updated Munazzam transaction ID #{$id} (Agent ID: {$request->credit_agent_id}, Amount: {$request->amount} USD)");

        // Return success message
        return to_route('account.munazzam.show')->with('success', "Transaction Created Successfully");
    } catch (\Exception $e) {
        // Log the exception (optional, recommended for debugging)
        \Log::error('Transaction update failed: ' . $e->getMessage());

        // Return with an error message
        return back()->with('error', "An error occurred while updating the transaction. Please try again.");
    }
}

    public function destroy(Request $request, $id)
    {
        $data = AgentTransaction::find($id)->delete();
        return to_route('account.munazzam.show')->with('success', 'Transaction deleted successfully!');
    }

}
