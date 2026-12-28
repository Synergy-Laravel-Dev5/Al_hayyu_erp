<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AgentTransaction;
use App\Models\Account;
use App\Models\HajjSeason;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class PkrMunazzamController extends Controller
{
    public function show(Request $request)
    {
        $uniqueAgents = AccountUser::where('role_id', 2)->orderBy('name', 'asc')->get();

        $query = AgentTransaction::where('account_id', 1)
            ->where('munazzam_usd', null)
            ->with(['agent', 'account', 'hajjSeason'])
            ->orderBy('transaction_date', 'desc');

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        // Role-based filtering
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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', '%' . $search . '%')
                    ->orWhere('reason', 'like', '%' . $search . '%')
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $hgoNames = $uniqueAgents->pluck('name')->filter()->unique()->sort()->values();

        $transactions = $query->paginate($perPage)->withQueryString();

        return view('account.pkr_munazzam.index', compact('transactions', 'hgoNames', 'uniqueAgents'));
    }

    public function create()
    {
        $agents = AccountUser::where('role_id', 2)->orderBy('name', 'asc')->get();
        $account = Account::find(1);
        $accounts = Account::orderBy('name')->get();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        return view('account.pkr_munazzam.create', compact('agents', 'account', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'credit_agent_id'  => 'required|exists:account_users,id',  // Sender
            'debit_agent_id'   => 'required|exists:account_users,id',  // Receiver
            'amount'           => 'required|numeric|min:0.01',
            'roe'              => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'hajj_season_id'   => 'nullable|exists:hajj_seasons,id',
        ]);

        $loggedInUser = Auth::guard('account')->user();

        $senderId   = $request->credit_agent_id;   // Sender
        $receiverId = $request->debit_agent_id;    // Receiver
        $pkrAmount  = $request->amount;
        $roe        = $request->roe;
        $seasonId   = $request->hajj_season_id ?? session('selected_hajj_season_id');
        $accountId  = $request->input('account_id', 1);

        $senderTxns = AgentTransaction::where('user_id', $senderId)
            ->where('account_id', $accountId)
            ->whereNull('munazzam_usd')
            ->when($seasonId, function($q) use ($seasonId) {
                return $q->where('hajj_season_id', $seasonId);
            })
            ->get();

        $pkrAmount = (float) str_replace(',', '', (string)$request->amount);
        $currentBalance = (float) $senderTxns->where('transaction_type', 'Debit')->sum('amount') 
                        - (float) $senderTxns->where('transaction_type', 'Credit')->sum('amount');
        $currentBalance = round($currentBalance, 2);

        if ($currentBalance < $pkrAmount && $loggedInUser->role_id == 2) {
            return back()->withInput()->with(
                'error',
                "❌ Insufficient balance in sender's PKR! Available: " . number_format($currentBalance, 2) . " PKR"
            );
        }

        try {
            DB::beginTransaction();

            $fileName = null;

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $fileName = time() . '.' . $file->getClientOriginalExtension();

                try {
                    $uploadDir = public_path('assets/agent_transactions');
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $file->move($uploadDir, $fileName);
                } catch (\Exception $e) {
                    return back()->with('error', 'Failed to upload the file: ' . $e->getMessage());
                }
            }

            // Sender transaction (Credit / Out)
            $senderTxn = new AgentTransaction();
            $senderTxn->transaction_date = $request->transaction_date;
            $senderTxn->user_id = $senderId;
            $senderTxn->account_id = $accountId;
            $senderTxn->hajj_season_id = $seasonId;
            $senderTxn->from_account = null;
            $senderTxn->currency = 'PKR';
            $senderTxn->transaction_type = 'Credit';
            $senderTxn->amount = $pkrAmount;
            $senderTxn->roe = $roe;
            $senderTxn->reason = $request->reason ?: "Transferred to HGO ID: {$receiverId}";
            $senderTxn->munazzam_usd = ($loggedInUser->role_id == 1) ? null : 0;
            $senderTxn->pop = ($loggedInUser->role_id == 2) ? 1 : 0;
            if ($fileName) {
                $senderTxn->image = $fileName;
            }
            $senderTxn->save();

            // Receiver transaction (Debit / In)
            $receiverTxn = new AgentTransaction();
            $receiverTxn->transaction_date = $request->transaction_date;
            $receiverTxn->transaction_id = $senderTxn->id;
            $receiverTxn->user_id = $receiverId;
            $receiverTxn->account_id = $accountId;
            $receiverTxn->hajj_season_id = $seasonId;
            $receiverTxn->from_account = null;
            $receiverTxn->currency = 'PKR';
            $receiverTxn->transaction_type = 'Debit';
            $receiverTxn->amount = $pkrAmount;
            $receiverTxn->roe = $roe;
            $receiverTxn->reason = $request->reason ?: "Received from HGO ID: {$senderId}";
            $receiverTxn->munazzam_usd = ($loggedInUser->role_id == 1) ? null : 0;
            $receiverTxn->pop = ($loggedInUser->role_id == 2) ? 1 : 0;
            if ($fileName) {
                $receiverTxn->image = $fileName;
            }
            $receiverTxn->save();

            DB::commit();

            $newBalance = $currentBalance - $pkrAmount;

            return redirect()->route('account.pkr_munazzam.show')->with(
                'success',
                "✅ PKR transfer completed successfully! Sender's balance: " . number_format($newBalance, 2) . " PKR"
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', '❌ Transaction failed: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $transaction = AgentTransaction::with(['agent', 'account'])->findOrFail($id);
        $agents = AccountUser::where('role_id', 2)->orderBy('name', 'asc')->get();
        $accounts = Account::orderBy('name')->get();
        $account = Account::find(1);
        return view('account.pkr_munazzam.edit', compact('transaction', 'agents', 'account', 'accounts'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'transaction_date' => 'required|date',
            'amount'           => 'required|numeric|min:0.01',
            'roe'              => 'required|numeric|min:0.01',
        ]);

        $transaction = AgentTransaction::findOrFail($id);
        $transaction->transaction_date = $request->transaction_date;
        $transaction->amount = $request->amount;
        $transaction->roe = $request->roe;
        if ($request->filled('reason')) {
            $transaction->reason = $request->reason;
        }
        $transaction->save();

        return redirect()->route('account.pkr_munazzam.show')->with('success', 'Transaction updated successfully!');
    }

    public function destroy($id)
    {
        AgentTransaction::findOrFail($id)->delete();
        return redirect()->route('account.pkr_munazzam.show')->with('success', 'Transaction deleted successfully!');
    }
}
