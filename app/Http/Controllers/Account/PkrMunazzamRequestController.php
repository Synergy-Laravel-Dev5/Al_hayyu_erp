<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AgentTransaction;
use App\Models\TransactionApproval;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PkrMunazzamRequestController extends Controller
{
    public function requestView()
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $query = AgentTransaction::where('account_id', 1)
            ->where(function($q) {
                $q->where('pop', 1)->orWhere('munazzam_usd', 0);
            })
            ->whereNull('transaction_id')
            ->with(['agent', 'account'])
            ->orderBy('transaction_date', 'desc');

        if ($roleId == 2) {
            $query->where('user_id', $userId);
        }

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

        return view('account.pkr_munazzam.view_request', compact('transactions'));
    }

    // Reject Request
    public function requestReject($id)
    {
        $user = Auth::guard('account')->user();

        TransactionApproval::updateOrCreate(
            ['transaction_id' => $id, 'email' => $user->email],
            ['approved' => false]
        );

        return redirect()->back()->with('success', 'Transaction rejected successfully.');
    }

    // Accept Request
    public function requestAccept(Request $request, $id)
    {
        $user = Auth::guard('account')->user();
        $transaction = AgentTransaction::find($id);

        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaction not found.');
        }

        // Record approval
        TransactionApproval::updateOrCreate(
            ['transaction_id' => $id, 'email' => $user->email],
            ['approved' => true]
        );

        // Check if both admins approved
        $approvals = TransactionApproval::where('transaction_id', $id)
            ->pluck('approved', 'email')
            ->toArray();

        $isSuperAdminApproved = $approvals['alafuw@gmail.com'] ?? false;
        $isAdminApproved = $approvals['mukofficial31@gmail.com'] ?? false;

        if ($user->email === 'mukofficial31@gmail.com' && !$isSuperAdminApproved) {
            return redirect()->back()->with('error', 'Super Admin must approve this transaction first.');
        }

        if ($isSuperAdminApproved && $isAdminApproved) {
            $transaction->munazzam_usd = null; // Mark finalized/approved
            $transaction->pop = 0;
            $transaction->save();

            AgentTransaction::where('transaction_id', $id)->update(['pop' => 0, 'munazzam_usd' => null]);

            // Clear approvals
            TransactionApproval::where('transaction_id', $id)->delete();

            return redirect()->back()->with('success', 'Transaction accepted successfully after both approvals.');
        }

        // If single admin or not restricted by dual approval:
        if ($user->role_id == 1 && !isset($approvals['alafuw@gmail.com'])) {
            $transaction->munazzam_usd = null;
            $transaction->pop = 0;
            $transaction->save();

            AgentTransaction::where('transaction_id', $id)->update(['pop' => 0, 'munazzam_usd' => null]);

            return redirect()->back()->with('success', 'Transaction accepted successfully.');
        }

        return redirect()->back()->with('info', 'Your approval has been recorded. Waiting for the other admin.');
    }
}
