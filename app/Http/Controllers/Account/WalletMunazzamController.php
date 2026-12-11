<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AgentTransaction;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class WalletMunazzamController extends Controller
{


    public function show(Request $request)
    {
        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $query = AgentTransaction::where('account_id', 4)
            ->with(['agent', 'account', 'hajjSeason'])
            ->orderBy('transaction_date', 'desc');

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

         if (Auth::guard('account')->user()->role_id == 2) {
            $query->where('user_id', Auth::guard('account')->id());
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

         $hgoNames = $transactions->map(fn($item) => $item->agent->name ?? null)
            ->unique()
            ->filter()
            ->sort()
            ->values();

        return view('account.wallet_munazzam.index', compact('transactions', 'hgoNames', 'uniqueAgents'));
    }

    public function create()
    {
        $agents = AccountUser::where('role_id', 2)->get();

        $accountCondition = function($q) {
            $q->where('from_account', 4)
              ->orWhere(function($sub) {
                  $sub->where('account_id', 4)->whereNull('from_account');
              });
        };

        foreach ($agents as $agent) {
            $txs = AgentTransaction::where('user_id', $agent->id)
                ->where($accountCondition)
                ->where('pop', 0)
                ->get();
            $bal = 0;
            foreach ($txs as $tx) {
                if ($tx->transaction_type == 'Debit') $bal += (float)$tx->amount;
                elseif ($tx->transaction_type == 'Credit') $bal -= (float)$tx->amount;
            }
            $agent->ewallet_balance = round($bal, 2);
        }

        $accounts = Account::orderBy('name')->get();
        $account = Account::find(4);
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        return view('account.wallet_munazzam.create', compact('agents', 'account', 'accounts', 'seasons', 'selectedSeasonId'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'credit_agent_id'  => 'required|exists:account_users,id',  // Sender
            'debit_agent_id'   => 'required|exists:account_users,id',  // Receiver
            'amount'           => 'required|numeric|min:0.01',
            'roe'              => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
        ]);

        // Logged-in user
        $loggedInUser = Auth::guard('account')->user();

        $senderId   = $request->credit_agent_id;   // Sender agent
        $receiverId = $request->debit_agent_id;    // Receiver agent
        $sarAmount  = (float) str_replace(',', '', (string)$request->amount);
        $roe        = $request->roe;

        $accountCondition = function($q) {
            $q->where('from_account', 4)
              ->orWhere(function($sub) {
                  $sub->where('account_id', 4)->whereNull('from_account');
              });
        };

        $transactions = AgentTransaction::where('user_id', $senderId)
            ->where($accountCondition)
            ->where('pop', 0)
            ->get();

        $currentBalance = 0;
        foreach ($transactions as $tx) {
            if ($tx->transaction_type == 'Debit') {
                $currentBalance += (float) $tx->amount;
            } elseif ($tx->transaction_type == 'Credit') {
                $currentBalance -= (float) $tx->amount;
            }
        }
        $currentBalance = round($currentBalance, 2);

        // Balance check
        if ($currentBalance < $sarAmount) {
            return back()->withInput()->with(
                'error',
                "❌ Insufficient balance in sender's E-Wallet! Available: " . number_format($currentBalance, 2) . " SAR"
            );
        }

       try {
    DB::beginTransaction();

    $fileName = null;

    // File Upload (if provided)
    if ($request->hasFile('file')) {
        $file = $request->file('file');
        $fileName = time() . '.' . $file->getClientOriginalExtension();

        try {
            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            $file->move($targetDir, $fileName);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to upload the file: ' . $e->getMessage());
        }
    }

    $seasonId = $request->filled('hajj_season_id') 
        ? $request->hajj_season_id 
        : (session('selected_hajj_season_id') 
            ?: (\App\Models\HajjSeason::where('is_active', 1)->first()->id 
                ?? \App\Models\HajjSeason::orderBy('year', 'desc')->first()->id 
                ?? null));

    $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
    $accountId = $request->input('account_id', 4);

    // Sender transaction (money going OUT)
    $senderTxn = new AgentTransaction();
    $senderTxn->transaction_date = $txDate;
    $senderTxn->hajj_season_id = $seasonId;
    $senderTxn->user_id = $senderId;
    $senderTxn->account_id = $accountId;
    $senderTxn->from_account = $accountId;
    $senderTxn->currency = 'SAR';
    $senderTxn->transaction_type = 'Credit'; // Debit outward
    $senderTxn->amount = $sarAmount;
    $senderTxn->roe = $roe;
    $senderTxn->reason = $request->reason ?: "Transferred to User ID: {$receiverId}";
    $senderTxn->munazzam_usd = ($loggedInUser->role_id == 2) ? 0 : null;
    $senderTxn->pop = ($loggedInUser->role_id == 2) ? 1 : 0;
    if ($fileName) {
        $senderTxn->image = $fileName;
    }
    $senderTxn->save();

    // Receiver transaction (money coming IN)
    $receiverTxn = new AgentTransaction();
    $receiverTxn->transaction_date = $txDate;
    $receiverTxn->hajj_season_id = $seasonId;
    $receiverTxn->transaction_id = $senderTxn->id;
    $receiverTxn->user_id = $receiverId;
    $receiverTxn->account_id = $accountId;
    $receiverTxn->from_account = $accountId;
    $receiverTxn->currency = 'SAR';
    $receiverTxn->transaction_type = 'Debit'; // paisa aaya
    $receiverTxn->amount = $sarAmount;
    $receiverTxn->roe = $roe;
    $receiverTxn->reason = $request->reason ?: "Received from User ID: {$senderId}";
    $receiverTxn->munazzam_usd = ($loggedInUser->role_id == 2) ? 0 : null;
    $receiverTxn->pop = ($loggedInUser->role_id == 2) ? 1 : 0;
    if ($fileName) {
        $receiverTxn->image = $fileName;
    }
    $receiverTxn->save();

    DB::commit();

    UserActivityController::log('Create', "Created E-Wallet to E-Wallet transfer ({$sarAmount} SAR from User ID {$senderId} to User ID {$receiverId})");

    // 🧮 New Balance (after transfer)
    $newBalance = $currentBalance - $sarAmount;

    return to_route('account.wallet_munazzam.show')->with(
        'success',
        "✅ E-Wallet transfer completed successfully! Sender's new balance: {$newBalance} SAR"
    );
} catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', '❌ Transaction failed: ' . $e->getMessage());
        }
    }


    public function edit($id)
    {
        $transaction = AgentTransaction::findOrFail($id); // Get the transaction
        $agents = AccountUser::where('role_id', 2)->get();       // Get all agents
        $accounts = Account::orderBy('name')->get();
        $account = Account::find(4);                     // Fetch account details
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();

        return view('account.wallet_munazzam.edit', compact('transaction', 'agents', 'account', 'accounts', 'seasons'));
    }

    public function update(Request $request, $id)
    {
        try {
            // Delete the existing record
            $deleteRecord = AgentTransaction::find($id)->delete();

            $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');

            // Create a new USD transaction record
            $record = new AgentTransaction();
            $record->transaction_date = $txDate;
            $record->user_id = $request->credit_agent_id;
            $record->account_id = 2;
            $record->currency = 'USD';
            $record->munazzam_usd = 1;
            $record->munazzam_roe = $request->roe;
            $record->tax = 0;
            $record->transaction_type = 'Credit';
            $record->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
            // $record->reason = 'Munazzam USD Convert To PKR';
            $record->amount = $request->amount;
            $record->roe = 1;
            $record->save();

            // Create a new PKR transaction record
            $pkrrecord = new AgentTransaction();
            $pkrrecord->transaction_date = $txDate;
            $pkrrecord->user_id = $request->credit_agent_id;
            $pkrrecord->account_id = 1;
            $pkrrecord->munazzam_usd = 1;
            $pkrrecord->munazzam_id = $record->id;
            $pkrrecord->currency = 'PKR';
            $pkrrecord->transaction_type = 'Debit';
            $record->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
            // $pkrrecord->reason = 'Munazzam USD Convert To PKR';
            $pkrrecord->amount = $request->amount;
            $pkrrecord->roe = $request->roe;
            $pkrrecord->save();

            UserActivityController::log('Update', "Updated E-Wallet Munazzam transaction ID #{$id}");

            // Return success message
            return to_route('account.wallet_munazzam.show')->with('success', "Transaction Created Successfully");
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
        return to_route('account.wallet_munazzam.show')->with('success', 'Transaction deleted successfully!');
    }
}
