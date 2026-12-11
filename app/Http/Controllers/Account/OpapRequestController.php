<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AgentTransaction;

class OpapRequestController extends Controller
{
    public function requestView()
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->whereNull('transaction_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $transactions = [];

        if ($roleId == 2) {
            $query = AgentTransaction::where('user_id', $userId)
                ->whereNotNull('user_id')
                ->where('pop', 1)
                ->whereNull('transaction_id')
                ->whereIn('from_account', [3])
                ->with(['agent', 'account'])
                ->latest();

            if ($selectedSeason) {
                $query->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('transaction_date', $selectedSeason->year);
                      });
                });
            }

            $transactions = $query->get();
        } else {
            return 'landing';
        }

        $opaps = $transactions;

        return view('account.opap.view_request', compact('opaps', 'uniqueAgents'));
    }


    public function requestViewAdmin()
    {
        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $query = AgentTransaction::whereNotNull('user_id')
            ->where('pop', 1)
            ->whereNull('transaction_id')
            ->whereIn('from_account', [3])
            ->with(['agent', 'account'])
            ->latest();

        if ($selectedSeason) {
            $query->where(function($q) use ($selectedSeason) {
                $q->where('hajj_season_id', $selectedSeason->id)
                  ->orWhere(function($sub) use ($selectedSeason) {
                      $sub->whereNull('hajj_season_id')
                          ->whereYear('transaction_date', $selectedSeason->year);
                  });
            });
        }

        $data = $query->get();

        return view('account.opap.admin_request', compact('data'));
    }

    public function requestReject(Request $request, $id)
{
    $lead = AgentTransaction::findOrFail($id);

    // ❌ Don't delete — just save remarks
    $lead->remarks = '❌ Rejected: ' . ($request->remarks ?? 'No remarks provided');
    $lead->save();

    return redirect()->back()->with('success', 'Transaction rejected successfully with remarks.');
}


public function requestAccept(Request $request, $id)
{
    try {
        // ✅ Fetch the agent record
        $agent = AgentTransaction::find($id);

        if (!$agent) {
            return redirect()->back()->with('error', 'Agent transaction not found.');
        }

        // ✅ Save remarks before updating pop
        $agent->remarks = $request->remarks ?? null;
        $agent->pop = 0;
        $agent->save();

        // ✅ Update other records where transaction_id matches
        AgentTransaction::where('transaction_id', $agent->id)
            ->update(['pop' => 0]);

        // ✅ Fetch second related record
        $secondRecord = AgentTransaction::where('transaction_id', $agent->id)
            ->where('reason', $request->reason)
            ->first();

        if ($secondRecord) {
            AgentTransaction::where('transaction_id', $secondRecord->id)
                ->update(['pop' => 0]);
        }

        return redirect()->back()->with('success', 'Transaction accepted successfully with remarks.');
    } catch (\Throwable $th) {
        \Log::error('Error accepting transaction: ' . $th->getMessage());
        return redirect()->back()->with('error', 'An error occurred while processing the request.');
    }
}



}
