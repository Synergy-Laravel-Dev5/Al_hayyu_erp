<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\AgentAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AgentTransaction;

class AgentAccountController extends Controller
{

    public function index(Request $request)
    {
        $user = Auth::guard('account')->user();

        // Filter transactions for the authenticated agent (user)
        $transactions = AgentTransaction::where('user_id', $user->id)->get();

        return view('account.agent_transactions.index', compact('transactions'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(AgentAccount $agentAccount)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AgentAccount $agentAccount)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AgentAccount $agentAccount)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AgentAccount $agentAccount)
    {
        //
    }
}
