<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\MunazzamExpenseHead;
use Illuminate\Http\Request;

class MunazzamExpenseHeadController extends Controller
{
    public function index()
    {
        $heads = MunazzamExpenseHead::all();
        return view('account.munazzam_expense_heads.index', compact('heads'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:munazzam_expense_heads,name',
        ]);

        MunazzamExpenseHead::create($validated);

        return redirect()->route('account.munazzam-expense-heads.index')->with('success', 'Munazzam Expense Head Created Successfully!');
    }

    public function update(Request $request, $id)
    {
        $head = MunazzamExpenseHead::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:munazzam_expense_heads,name,' . $head->id,
        ]);

        $head->update($validated);

        return redirect()->route('account.munazzam-expense-heads.index')->with('success', 'Munazzam Expense Head Updated Successfully!');
    }

    public function destroy($id)
    {
        $head = MunazzamExpenseHead::findOrFail($id);
        $head->delete();

        return redirect()->route('account.munazzam-expense-heads.index')->with('success', 'Munazzam Expense Head Deleted Successfully!');
    }
}
