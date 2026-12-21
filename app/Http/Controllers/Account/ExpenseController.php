<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Expense;
use App\Models\ExpenseTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function show()
    {
        $expenses = Expense::all();
        return view('account.expense.index', compact('expenses'));
    }
    public function create()
    {
        return view('account.expense.create');
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:expenses',
           
        ]);
        $expense = new Expense();
        $expense->name = $request->name;
        $expense->save();

        UserActivityController::log('Create', "Created Expense Head '{$expense->name}' (ID: {$expense->id})");

        return redirect()->route('account.expense.show')->with('success', 'Expense created successfully.');
    }
    public function edit($id)
    {
        $expense = Expense::find($id);
        return view('account.expense.edit', compact('expense'));
    }
    public function update(Request $request, $id)
    {
       $expense = Expense::find($id);
        $expense->name = $request->name;
        $expense->save();

        UserActivityController::log('Update', "Updated Expense Head '{$expense->name}' (ID: {$expense->id})");

        return redirect()->route('account.expense.show')->with('success', 'Expense updated successfully.');
    }
    public function destroy($id)
    {
        $expense = Expense::find($id);
        if ($expense) {
            $name = $expense->name;
            $expense->delete();
            UserActivityController::log('Delete', "Deleted Expense Head '{$name}' (ID: {$id})");
        }
        return redirect()->route('account.expense.show')->with('success', 'Expense deleted successfully.');
    }

    public function ledeger()
    {
        $user = Auth::guard('account')->user();
        $expenses = Expense::all();
        $accounts = Account::orderBy('name')->get();
        if ($user->role_id == 2) {
            $uniqueAgents = AccountUser::where('id', $user->id)
            ->where('pop', 0)
            ->get();
        } else {
            $uniqueAgents = AccountUser::where('role_id', 2)
            ->get();
        }
        return view('account.expense.ledger', compact('expenses', 'uniqueAgents', 'accounts'));
    }

    public function getFilteredRecords(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date') ?? now()->format('Y-m-d');
        $account_id = $request->input('account_id');
        $agentID = $request->input('agent_id');

        if($request->payment_type == 'accounts') {
            $transactionsQuery = ExpenseTransaction::where('account_id', $account_id)
        ->whereBetween('transaction_date', [$startDate, $endDate])
        // ->where('agent_id', $agentID)
        ->orderBy('transaction_date', 'asc');

        if ($agentID != 0) {
            $transactionsQuery->where('agent_id', $agentID);
        }

        $transactions = $transactionsQuery->get();


        $openBalanceQuery = ExpenseTransaction::where('transaction_date', '<', $startDate)
        ->where('agent_id', $agentID)
        ->orderBy('transaction_date', 'asc');

        if ($agentID != 0) {
            $openBalanceQuery->where('agent_id', $agentID);
        }

        $openBalance = $openBalanceQuery->sum('amount');


        } else {
            $transactionsQuery = ExpenseTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date', 'asc')
            ->where(function($query) {
                $query->whereNull('agent_id')->orWhere('agent_id', 0);
            });
            $transactions = $transactionsQuery->get();


            $openBalance = ExpenseTransaction::where('transaction_date', '<', $startDate)
            ->where(function($query) {
                $query->whereNull('agent_id')->orWhere('agent_id', 0);
            })
            ->orderBy('transaction_date', 'asc')
            ->sum('amount');

        }
        $agentName = null;
        if ($agentID) {
            $agent = AccountUser::find($agentID); 
            $agentName = $agent ? $agent->name : null;
        }

        return view('account.agent_transactions.view_expense', compact('transactions', 'startDate', 'endDate', 'agentName','account_id','openBalance'));

    }
}
