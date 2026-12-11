<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Account;
use App\Models\HajjSeason;
use App\Models\MunazzamExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MunazzamExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = MunazzamExpense::with(['user', 'bank', 'hajjSeason'])
            ->orderBy('transaction_date', 'desc');

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'like', '%' . $request->reference_no . '%');
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->to_date);
        }

        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        $expenses = $query->get();

        $uniqueAgents = AccountUser::where('role_id', 2)->orderBy('name', 'asc')->get();
        $munazzamUsers = AccountUser::where('role_id', 1)->get();

        $revenueQuery = \App\Models\AgentTransaction::where('account_id', 2)
            ->where('munazzam_usd', 1)
            ->orderBy('transaction_date', 'desc');
        $revenueTransactions = $revenueQuery->get();

        return view('account.munazzam_expenses.index', compact('expenses', 'munazzamUsers', 'revenueTransactions', 'uniqueAgents'));
    }

    public function create()
    {
        $munazzamUsers = AccountUser::where('role_id', 1)->get();
        if ($munazzamUsers->isEmpty()) {
            $munazzamUsers = AccountUser::all();
        }

        $accounts = \App\Models\Bank::all();

        $lastExp = MunazzamExpense::where('reference_no', 'LIKE', 'MNZ-EXP-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastExp && $lastExp->reference_no) {
            preg_match('/\d+$/', $lastExp->reference_no, $matches);
            $nextNum = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
        } else {
            $nextNum = 1;
        }

        $autoReference = 'MNZ-EXP-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = HajjSeason::where('id', $selectedSeasonId)->get();
        if ($seasons->isEmpty()) {
            $seasons = HajjSeason::where('is_active', true)->get();
        }
        $expenseHeads = \App\Models\MunazzamExpenseHead::all();

        return view('account.munazzam_expenses.create', compact('munazzamUsers', 'accounts', 'autoReference', 'seasons', 'expenseHeads'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'user_id' => 'required|exists:users,id',
            'account_id' => 'nullable|exists:accounts,id',
            'currency' => 'required|in:PKR,SAR',
            'amount' => 'required|numeric|min:0.01',
            'roe' => 'required|numeric|min:0',
            'reference_no' => 'required|string|max:255',
            'expense_type' => 'nullable|string|max:255',
            'reason' => 'nullable|string',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            'hajj_season_id' => 'nullable|exists:hajj_seasons,id',
        ]);

        DB::beginTransaction();
        try {
            $seasonId = $validated['hajj_season_id'] ?? session('selected_hajj_season_id');
            if (!$seasonId) {
                $activeSeason = HajjSeason::getActiveSeason();
                $seasonId = $activeSeason ? $activeSeason->id : null;
            }

            $expense = new MunazzamExpense();
            $expense->user_id = $validated['user_id'];
            $expense->account_id = $validated['bank_id'];
            $expense->hajj_season_id = $seasonId;
            $expense->currency = $validated['currency'];
            $expense->amount = $validated['amount'];
            $expense->roe = $validated['roe'];
            $expense->reference_no = $validated['reference_no'];
            $expense->transaction_date = $validated['transaction_date'];
            $expense->expense_type = $validated['expense_type'] ?? 'General Expense';
            $expense->reason = $validated['reason'] ?? null;

            if ($request->hasFile('image')) {
                $uploadDir = public_path('assets/munazzam_expenses');
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }
                $file = $request->file('image');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_mnz_' . uniqid() . '.' . $ext;
                $file->move($uploadDir, $fileName);
                $expense->image = $fileName;
            }

            $expense->save();
            DB::commit();

            UserActivityController::log('Create', "Created Munazzam Expense (Ref: {$expense->reference_no}, Amount: {$expense->amount} {$expense->currency})");

            return redirect()->route('account.munazzam-expenses.index')->with('success', 'Munazzam Expense recorded successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to store Munazzam Expense: " . $e->getMessage());
            return back()->with('error', 'Error creating expense: ' . $e->getMessage())->withInput();
        }
    }
public function edit($id)
{
    $expense = MunazzamExpense::findOrFail($id);

    $munazzamUsers = AccountUser::where('role_id', 1)->get();
    if ($munazzamUsers->isEmpty()) {
        $munazzamUsers = AccountUser::all();
    }

    $accounts = \App\Models\Bank::all();
    $selectedSeasonId = $expense->hajj_season_id ?? session('selected_hajj_season_id');

        return view('account.munazzam_expenses.edit', compact('expense', 'munazzamUsers', 'accounts', 'selectedSeasonId'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'user_id' => 'required|exists:users,id',
            'account_id' => 'nullable|exists:accounts,id',
            'currency' => 'required|in:PKR,SAR',
            'amount' => 'required|numeric|min:0.01',
            'roe' => 'required|numeric|min:0',
            'reference_no' => 'required|string|max:255',
            'expense_type' => 'nullable|string|max:255',
            'reason' => 'nullable|string',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            'hajj_season_id' => 'nullable|exists:hajj_seasons,id',
        ]);

        DB::beginTransaction();
        try {
            $expense = MunazzamExpense::findOrFail($id);
            $expense->user_id = $validated['user_id'];
            $expense->account_id = $validated['account_id'] ?? null;
            if (isset($validated['hajj_season_id'])) {
                $expense->hajj_season_id = $validated['hajj_season_id'];
            }
            $expense->currency = $validated['currency'];
            $expense->amount = $validated['amount'];
            $expense->roe = $validated['roe'];
            $expense->reference_no = $validated['reference_no'];
            $expense->transaction_date = $validated['transaction_date'];
            $expense->expense_type = $validated['expense_type'] ?? $expense->expense_type;
            $expense->reason = $validated['reason'] ?? null;

            if ($request->hasFile('image')) {
                $uploadDir = public_path('assets/munazzam_expenses');
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }
                if ($expense->image && file_exists($uploadDir . '/' . $expense->image)) {
                    @unlink($uploadDir . '/' . $expense->image);
                }
                $file = $request->file('image');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_mnz_' . uniqid() . '.' . $ext;
                $file->move($uploadDir, $fileName);
                $expense->image = $fileName;
            }

        $expense->save();
        DB::commit();

        UserActivityController::log('Update', "Updated Munazzam Expense ID #{$id} (Ref: {$expense->reference_no})");

            return redirect()->route('munazzam-expenses.index')->with('success', 'Munazzam Expense updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to update Munazzam Expense: " . $e->getMessage());
            return back()->with('error', 'Error updating expense: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            $expense = MunazzamExpense::findOrFail($id);
            $refNo = $expense->reference_no;
            $expense->delete();

            UserActivityController::log('Delete', "Deleted Munazzam Expense ID #{$id} (Ref: {$refNo})");

            return redirect()->route('account.munazzam-expenses.index')->with('success', 'Munazzam Expense deleted successfully!');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete expense: ' . $e->getMessage());
        }
    }

    public function report(Request $request)
    {
        $munazzamUsers = AccountUser::where('role_id', 1)->get();
        if ($munazzamUsers->isEmpty()) {
            $munazzamUsers = AccountUser::all();
        }

        $banks = \App\Models\Bank::all();
        $accounts = $banks;
        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        $expenseHeads = \App\Models\MunazzamExpenseHead::all();

        $selectedSeasonId = session('selected_hajj_season_id');

        $query = MunazzamExpense::with(['user', 'bank', 'hajjSeason'])
            ->orderBy('transaction_date', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        } elseif ($request->filled('bank_id')) {
            $query->where('account_id', $request->bank_id);
        }

        if ($request->filled('expense_type')) {
            $query->where('expense_type', $request->expense_type);
        }

        if ($request->filled('hajj_season_id')) {
            $query->where('hajj_season_id', $request->hajj_season_id);
        } elseif ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        $expenses = $query->get();

        $totalPKR = $expenses->sum(function($exp) {
            return $exp->currency == 'SAR' ? ($exp->amount * $exp->roe) : $exp->amount;
        });
        $totalSAR = $expenses->where('currency', 'SAR')->sum('amount');

        return view('account.munazzam_expenses.report', compact(
            'expenses',
            'munazzamUsers',
            'banks',
            'accounts',
            'seasons',
            'expenseHeads',
            'totalPKR',
            'totalSAR'
        ));
    }
}
