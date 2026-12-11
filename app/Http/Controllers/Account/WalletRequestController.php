<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use App\Models\AgentTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletRequestController extends Controller
{
    public function requestAdmin()
    {
        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $query = AgentTransaction::whereNotNull('user_id')
            ->where('pop', 1)
            ->whereNull('vendor_id')
            ->whereIn('from_account', [4])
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

        return view('account.wallet.admin_request', compact('data'));
    }

    public function requestReject($id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::find($id);

            if (!$transaction) {
                return back()->with('error', 'Transaction not found.');
            }
            $referenceTransactions = AgentTransaction::where('reference_no', $transaction->reference_no)->get();
            $referenceIds = $referenceTransactions->pluck('id')->toArray();

            AgentTransaction::whereIn('transaction_id', $referenceIds)->delete();

            AgentTransaction::where('reference_no', $transaction->reference_no)->delete();

            DB::commit();
            return redirect()->route('account.wallet.index')->with('success', 'All related transactions deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction deletion failed: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'An error occurred while deleting the transactions: ' . $th->getMessage());
        }
    }

    public function requestAccept($id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::find($id);

            if (!$transaction) {
                return back()->with('error', 'Transaction not found.');
            }
            $referenceTransactions = AgentTransaction::where('reference_no', $transaction->reference_no)->get();
            $referenceIds = $referenceTransactions->pluck('id')->toArray();

            AgentTransaction::whereIn('transaction_id', $referenceIds)
                ->update(['pop' => 0]);


            AgentTransaction::where('reference_no', $transaction->reference_no)
                ->update(['pop' => 0]);


            DB::commit();
            return redirect()->route('account.wallet.index')->with('success', 'All related transactions deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction deletion failed: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'An error occurred while deleting the transactions: ' . $th->getMessage());
        }
    }
}
