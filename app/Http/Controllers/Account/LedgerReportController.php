<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Account;
use App\Models\Agent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class LedgerReportController extends Controller
{
    public function index()
    {
        $accounts = Account::all();
        $agents = Agent::all();
        $banks = \App\Models\Bank::all();

        $user = Auth::guard('account')->user();

        if ($user->role_id == 2) {
            // If the user is an agent, only pass their own record
            $uniqueAgents = AccountUser::where('id', $user->id)->get();
        } else {
            $uniqueAgents = AccountUser::where('role_id', 2)->get();
        }

        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();

        return view('account.ledger_report.index', compact('accounts', 'agents', 'uniqueAgents', 'seasons', 'banks'));
    }

}
