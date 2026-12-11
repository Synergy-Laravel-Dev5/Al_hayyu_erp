<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;
use Illuminate\Support\Facades\Auth;
use App\Models\Account;
use App\Models\Expense;
use Illuminate\Http\Request;
use App\Models\AgentTransaction;
use App\Models\ExpenseTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;


class ExpenseTransactionController extends Controller
{
    public function show(Request $request)
    {
        $user = Auth::guard('account')->user();
        $uniqueAgents = AccountUser::where('role_id', 2)->get();

        $query = ExpenseTransaction::query()->with(['expense', 'account', 'hajjSeason', 'agent']);
        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'like', '%' . $request->reference_no . '%');
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->to_date);
        }

        if ($request->filled('agent_id')) {
            $query->where('agent_id', $request->agent_id);
        }

        $expenses = $query->orderBy('transaction_date', 'desc')->get();
        $accounts = Account::get();
        $agents = AccountUser::where('role_id', 2)->get();
        return view('account.expense_transaction.index', compact('user', 'expenses', 'accounts', 'agents', 'uniqueAgents'));
    }
    public function create()
    {
        $accounts = Account::orderBy('name')->get();
        $expenseTransaction = new ExpenseTransaction();
        $agents = AccountUser::where('role_id', 2)->get();
        $expenses = Expense::get();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::where('id', $selectedSeasonId)->get();
        if ($seasons->isEmpty()) {
            $seasons = \App\Models\HajjSeason::where('is_active', true)->get();
        }
        $lastTransaction = ExpenseTransaction::where('reference_no', 'LIKE', 'AG-EXP-%')
        ->orderBy('id', 'desc')
        ->first();

        if ($lastTransaction && $lastTransaction->reference_no) {
            preg_match('/\d+$/', $lastTransaction->reference_no, $matches);
            $nextNumber = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
        } else {
            $nextNumber = 1;
        }

        $newReference = 'AG-EXP-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        return view('account.expense_transaction.create', compact( 'accounts', 'agents','newReference','expenses', 'seasons', 'selectedSeasonId'));
    }

public function store(Request $request)
{
    $request->validate([
        'reference_no' => 'required|string|unique:expense_transactions',
        'amount' => 'required|numeric',
        'transaction_date' => 'required|date',
        'payment_type' => 'required|string',
        'account_id' => 'required_if:payment_type,accounts',
        'agent_id.*' => 'required_if:payment_type,accounts|exists:account_users,id',
        'agent_amount.*' => 'required_if:payment_type,accounts|numeric|min:0.01',
    ]);

    try {
        DB::beginTransaction();

        // File Upload
        $fileName = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('assets/expense'), $fileName);
        }

        // Save Expense Transaction
        $expenseTransaction = new ExpenseTransaction();
        $expenseTransaction->transaction_date = $request->transaction_date;
        $expenseTransaction->hajj_season_id = $request->hajj_season_id ?? session('selected_hajj_season_id');
        $expenseTransaction->payment_type = $request->payment_type;
        $expenseTransaction->account_id = $request->account_id;
        $expenseTransaction->cheque_no = $request->cheque_no;
        $expenseTransaction->expense_id = $request->expense_id;
        $expenseTransaction->currency = $request->currency ?? 'PKR';
        $expenseTransaction->amount = $request->amount;
        $expenseTransaction->transaction_type = 'Credit';
        $expenseTransaction->reference_no = $request->reference_no;
        $expenseTransaction->description = $request->reason;
        $expenseTransaction->image = $fileName;
        $expenseTransaction->save();

        // Loop through agents
        $agentIds = $request->agent_id;
        $amounts = $request->agent_amount;
        $accountId = $request->account_id;

        foreach ($agentIds as $index => $agentId) {
            $agentAmount = (float) str_replace(',', '', $amounts[$index]);

            // Get agent balance from API
            $apiUrl = route('account.get.agent.balance', ['userId' => $agentId, 'accountId' => $accountId]);
            $response = Http::get($apiUrl);

            if ($response->successful()) {
                $balance = (float) $response->json('data.balance') ?? 0;

                $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
                $agentTransaction = new AgentTransaction();
                $agentTransaction->expense_id = $expenseTransaction->id;
                $agentTransaction->hajj_season_id = $request->hajj_season_id ?? session('selected_hajj_season_id');
                $agentTransaction->reference_no = $request->reference_no;
                $agentTransaction->transaction_date = $txDate;
                $agentTransaction->reason = $request->reason;
                $agentTransaction->pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
                $agentTransaction->image = $fileName;
                $agentTransaction->account_id = $accountId;
                $agentTransaction->user_id = $agentId;
                $agentTransaction->currency = 'PKR';
                $agentTransaction->roe = 1;

if ($balance >= $agentAmount) {
    // Sufficient balance – Credit with positive amount
    $agentTransaction->amount = abs($agentAmount);
    $agentTransaction->transaction_type = 'Credit';
} else {
    // Insufficient balance – Debit with negative amount
    $agentTransaction->amount =  -abs($agentAmount); 
    $agentTransaction->transaction_type = 'Debit';
}


                $agentTransaction->save();
            } else {
                throw new \Exception("Failed to fetch agent balance for ID {$agentId}.");
            }
        }

        DB::commit();

        UserActivityController::log('Create', "Created Expense Transaction (Ref No: {$request->reference_no}, Amount: {$request->amount})");

        return redirect()->route('account.expense_transaction.show')->with('success', 'Expense created successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Expense Store Error: ' . $e->getMessage());
        return back()->with('error', 'Error: ' . $e->getMessage());
    }
}
    public function destroy($id)
{
    try {
        $expenseTransaction = ExpenseTransaction::findOrFail($id);
        $refNo = $expenseTransaction->reference_no ?? $id;

        // Delete related agent transactions
        AgentTransaction::where('expense_id', $expenseTransaction->id)->delete();

        // Delete proof of payment file if exists
        if ($expenseTransaction->image && file_exists(public_path('assets/expense/' . $expenseTransaction->image))) {
            unlink(public_path('assets/expense/' . $expenseTransaction->image));
        }

        // Delete the expense transaction
        $expenseTransaction->delete();

        UserActivityController::log('Delete', "Deleted Expense Transaction ID #{$id} (Ref No: {$refNo})");

        return redirect()->route('account.expense_transaction.show')->with('success', 'Expense and related transactions deleted successfully.');
    } catch (\Exception $e) {
        \Log::error('Delete Expense Error: ' . $e->getMessage());
        return redirect()->back()->with('error', 'Something went wrong. ' . $e->getMessage());
    }
}



// public function store(Request $request)
// {
//     $request->validate([
//         'reference_no' => 'required|string|unique:expense_transactions',
//         'amount' => 'required|numeric',
//         'transaction_date' => 'required|date',
//         'payment_type' => 'required|string',
//         'account_id' => 'required_if:payment_type,accounts',
//         'agent_id.*' => 'required_if:payment_type,accounts|exists:account_users,id',
//         'agent_amount.*' => 'required_if:payment_type,accounts|numeric|min:0.01',
//     ]);

//     try {
//         DB::beginTransaction();

//         // File Upload
//         $fileName = null;
//         if ($request->hasFile('file')) {
//             $file = $request->file('file');
//             $fileName = time() . '.' . $file->getClientOriginalExtension();
//             $file->move(public_path('assets/expense'), $fileName);
//         }

//         // Save Expense
//         $expenseTransaction = new ExpenseTransaction();
//         $expenseTransaction->transaction_date = $request->transaction_date;
//         $expenseTransaction->payment_type = $request->payment_type;
//         $expenseTransaction->account_id = $request->account_id;
//         $expenseTransaction->cheque_no = $request->cheque_no;
//         $expenseTransaction->expense_id = $request->expense_id;
//         $expenseTransaction->currency = $request->currency ?? 'PKR';
//         $expenseTransaction->amount = $request->amount;
//         $expenseTransaction->transaction_type = 'Credit';
//         $expenseTransaction->reference_no = $request->reference_no;
//         $expenseTransaction->description = $request->reason;
//         $expenseTransaction->image = $fileName;
//         $expenseTransaction->save();

//         // Loop through agents
//         $agentIds = $request->agent_id;
//         $amounts = $request->agent_amount;
//         $accountId = $request->account_id;

//         foreach ($agentIds as $index => $agentId) {
//             $agentAmount = (float)str_replace(',', '', $amounts[$index]);

//             // Get API URL for balance
//                 $apiUrl = route('account.get.agent.balance', ['userId' => $agentId, 'accountId' => $accountId]);
//                 $response = Http::get($apiUrl);

//                 // dd([
//                 //     'url' => $apiUrl,
//                 //     'status' => $response->status(),
//                 //     'body' => $response->body(),
//                 //     'json' => $response->json(),
//                 // ]);



//             if ($response->successful()) {
//                 $balance = (float) $response->json('data.balance') ?? 0;

//                 if ($agentAmount > $balance) {
//                     $agentName = AccountUser::find($agentId)?->name ?? 'Unknown';
//                     throw new \Exception("Insufficient balance for agent {$agentName}.");
//                 }

//                 // Save agent transaction
//                 $agentTransaction = new AgentTransaction();
//                 $agentTransaction->amount = $agentAmount;
//                 $agentTransaction->expense_id = $expenseTransaction->id;
//                 $agentTransaction->reference_no = $request->reference_no;
//                 $agentTransaction->transaction_type = 'Credit';
//                 $agentTransaction->transaction_date = $request->transaction_date;
//                 $agentTransaction->reason = $request->reason;
//                 $agentTransaction->pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
//                 $agentTransaction->image = $fileName;
//                 $agentTransaction->account_id = $accountId;
//                 $agentTransaction->user_id = $agentId;
//                 $agentTransaction->currency = 'PKR';
//                 $agentTransaction->roe = 1;
//                 $agentTransaction->save();

//             } else {
//                 throw new \Exception("Failed to fetch agent balance for ID {$agentId}.");
//             }
//         }

//         DB::commit();
//         return redirect()->route('account.expense_transaction.show')->with('success', 'Expense created successfully.');

//     } catch (\Exception $e) {
//         DB::rollBack();
//         \Log::error('Expense Store Error: ' . $e->getMessage());
//         return back()->with('error', 'Error: ' . $e->getMessage());
//     }
// }



// public function store(Request $request)
    // {
    //     $request->validate([
    //         'cheque_no' => 'nullable|string|unique:expense_transactions',
    //         'amount' => 'required|numeric',
    //         'reference_no' => 'required|string|unique:expense_transactions',
    //         'reason' => 'nullable|string',
    //         'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    //     ]);

    //     try {
    //         $fileName = null;
    //         $expenseTransaction = new ExpenseTransaction();
    //         $expenseTransaction->transaction_date = $request->transaction_date;
    //         $expenseTransaction->payment_type = $request->payment_type;
    //         $expenseTransaction->account_id = $request->account_id;
    //         $expenseTransaction->agent_id = $request->agent_id;
    //         $expenseTransaction->cheque_no = $request->cheque_no;
    //         $expenseTransaction->expense_id = $request->expense_id;
    //         $expenseTransaction->currency = $request->currency;
    //         $expenseTransaction->amount = $request->amount;
    //         $expenseTransaction->transaction_type = $request->transaction_type;
    //         $expenseTransaction->reference_no = $request->reference_no;
    //         $expenseTransaction->description = $request->reason;

    //         if ($request->file('file')) {
    //             $file = $request->file('file');
    //             $fileName = time() . '.' . $file->getClientOriginalExtension();
    //             $file->move(public_path('assets/expense'), $fileName);
    //             $expenseTransaction->image = $fileName;
    //         }

    //         $expenseTransaction->save();

    //         if ($request->payment_type == 'accounts') {
    //             $agentTransaction = new AgentTransaction();
    //             $agentTransaction->amount = $request->amount;
    //             $agentTransaction->expense_id = $expenseTransaction->id;
    //             $agentTransaction->reference_no = $request->reference_no;
    //             $agentTransaction->remittance_tax = 0;
    //             $agentTransaction->third_party = 0;
    //             $agentTransaction->tax = 0;
    //             $agentTransaction->transaction_type = 'Credit'; // override anyway
    //             $agentTransaction->transaction_date = $request->transaction_date;
    //             $agentTransaction->reason = $request->reason;
    //             $agentTransaction->pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
    //             $agentTransaction->image = $fileName;
    //             $agentTransaction->account_id = $request->account_id;
    //             $agentTransaction->user_id = $request->agent_id;

    //             $agentTransaction->save();
    //         }

    //         return redirect()->route('account.expense_transaction.show')->with('success', 'Expense Transaction created successfully.');
    //     } catch (\Exception $e) {
    //         \Log::error('Expense Store Error: ' . $e->getMessage());
    //         return redirect()->back()->with('error', 'Something went wrong. ' . $e->getMessage());
    //     }
    // }


    public function edit($id)
    {
        $expenseTransaction = ExpenseTransaction::find($id);
        if ($expenseTransaction) {
            $accounts = Account::get();
            $agents = AccountUser::where('role_id', 2)->get();
            $expenses = Expense::get();
            return view('account.expense_transaction.edit', compact('expenseTransaction', 'accounts', 'agents', 'expenses'));
        } else {
            return redirect()->back()->with('error', 'Expense Transaction not found.');
        }
    }

    public function update(Request $request,$id)
    {
        $deletedTransaction = ExpenseTransaction::find($id)->delete();
        $request->validate([
            'amount' => 'required|numeric',
            'reference_no' => 'required|string|unique:expense_transactions,reference_no,' . $id,
        ]);

        try {
            $fileName = null;
            $expenseTransaction = new ExpenseTransaction();
            $expenseTransaction->transaction_date = $request->transaction_date;
            $expenseTransaction->payment_type = $request->payment_type;
            $expenseTransaction->account_id = $request->account_id;
            $expenseTransaction->agent_id = $request->agent_id;
            $expenseTransaction->cheque_no = $request->cheque_no;
            $expenseTransaction->expense_id = $request->expense_id;
            $expenseTransaction->currency = $request->currency;
            $expenseTransaction->amount = $request->amount;
            $expenseTransaction->transaction_type = $request->transaction_type;
            $expenseTransaction->reference_no = $request->reference_no;
            $expenseTransaction->description = $request->reason;

            if ($request->file('file')) {
                $file = $request->file('file');
                $fileName = time() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('assets/expense'), $fileName);
                $expenseTransaction->image = $fileName;
            }

            $expenseTransaction->save();

            if ($request->payment_type == 'accounts') {
                $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
                $agentTransaction = new AgentTransaction();
                $agentTransaction->amount = $request->amount;
                $agentTransaction->expense_id = $expenseTransaction->id;
                $agentTransaction->reference_no = $request->reference_no;
                $agentTransaction->remittance_tax = 0;
                $agentTransaction->third_party = 0;
                $agentTransaction->tax = 0;
                $agentTransaction->transaction_type = 'Credit'; // override anyway
                $agentTransaction->transaction_date = $txDate;
                $agentTransaction->reason = $request->reason;
                $agentTransaction->pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
                $agentTransaction->image = $fileName;
                $agentTransaction->account_id = $request->account_id;
                $agentTransaction->user_id = $request->agent_id;

                $agentTransaction->save();
            }

            return redirect()->route('account.expense_transaction.show')->with('success', 'Expense Transaction created successfully.');
        } catch (\Exception $e) {
            \Log::error('Expense Store Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Something went wrong. ' . $e->getMessage());
        }
}


    // public function destroy($id)
    // {
    //     $expenseTransaction = ExpenseTransaction::find($id);
    //     if ($expenseTransaction) {
    //         $expenseTransaction->delete();
    //         return redirect()->back()->with('success', 'Expense Transaction deleted successfully.');
    //     } else {
    //         return redirect()->back()->with('error', 'Expense Transaction not found.');
    //     }
    // }



    public function detail($id)
{
    $expenseTransaction = ExpenseTransaction::with('agent', 'account', 'expense')->findOrFail($id);

    // All related agent transactions by expense_id
    $agentTransactions = AgentTransaction::with('user', 'account')
        ->where('expense_id', $id)
        ->get();

    return view('account.expense_transaction.detail', compact('expenseTransaction', 'agentTransactions'));
}


}
