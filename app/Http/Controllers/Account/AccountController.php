<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Account;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $accounts = Account::all();
        return view('account.accounts.index', compact('accounts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:accounts,name',
            'balance' => 'required|numeric',
            'account_no' => 'nullable|string|max:255',
            'iban_no' => 'nullable|string|max:255',
        ]);

        Account::create($validated);

        return redirect()->route('account.accounts.index')->with('success', 'Bank Account Created Successfully!');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $account = Account::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:accounts,name,' . $account->id,
            'balance' => 'required|numeric',
            'account_no' => 'nullable|string|max:255',
            'iban_no' => 'nullable|string|max:255',
        ]);

        $account->update($validated);

        return redirect()->route('account.accounts.index')->with('success', 'Bank Account Updated Successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $account = Account::findOrFail($id);
        $account->delete();

        return redirect()->route('account.accounts.index')->with('success', 'Bank Account Deleted Successfully!');
    }
}
