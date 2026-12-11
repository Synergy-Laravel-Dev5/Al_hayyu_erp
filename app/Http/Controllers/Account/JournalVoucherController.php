<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Account;
use App\Models\AgentTransaction;
use App\Models\VendorType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JournalVoucherController extends Controller
{
    public function show(Request $request){
        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $query = AgentTransaction::where("is_journal", true)
            ->with(['agent', 'account', 'hajjSeason'])
            ->orderBy("transaction_date", "desc");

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
            $query->where('user_id', $request->agent_id);
        }

        $journals = $query->get();
        return view('account.journal_voucher.index', compact('journals', 'uniqueAgents'));
    }

    public function create(){
        $agents = AccountUser::where('role_id', 2)->get();
        $accounts = Account::all();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::where('id', $selectedSeasonId)->get();
        if ($seasons->isEmpty()) {
            $seasons = \App\Models\HajjSeason::where('is_active', true)->get();
        }
        $lastTransaction = AgentTransaction::where('reference_no', 'LIKE', 'AG-MZ-%')
        ->whereIn('account_id', [1, 2])
        ->orderBy('id', 'desc')
        ->first();

        $vendortypes = VendorType::get();
        // $agents  
        if ($lastTransaction && $lastTransaction->reference_no) {
            preg_match('/\d+$/', $lastTransaction->reference_no, $matches);
            $nextNumber = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
        } else {
            $nextNumber = 1;
        }

        $newReference = 'AG-MZ-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

        return view('account.journal_voucher.create',compact("agents", "accounts","vendortypes","newReference", "seasons", "selectedSeasonId"));
    }

    // https://chatgpt.com/share/680b6fab-5b88-8004-a3e3-375523b26329
    function store (Request $request){
        // dd($request->all());
        // USD Transaction Record
        $from_currency = "SAR";
        if($request->from_account_id == 1){
            $from_currency = "PKR";
        }else if($request->from_account_id == 2){
            $from_currency = "USD";
        }

        $to_currency = "SAR";
        if($request->to_account_id == 1){
            $to_currency = "PKR";
        }else if($request->to_account_id == 2){
            $to_currency = "USD";
        }

        $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');

        // Credit Transactions
        $creditTransaction = new AgentTransaction();
        $creditTransaction->is_journal = true;
        $creditTransaction->reference_no = $request->reference_no;
        $creditTransaction->transaction_date = $txDate;
        $creditTransaction->hajj_season_id = $request->hajj_season_id ?? session('selected_hajj_season_id');
        
        if($request->transaction_type_mode == 'return'){
             $creditTransaction->cheque_number = $request->cheque_number;
        }
        
        $creditTransaction->user_id = $request->from_agent_id;
        // $creditTransaction->from_account = $request->from_account_id;
        // $creditTransaction->account_id = $request->from_account_id;
        if ($request->from_account_id == 3 || $request->from_account_id == 4){
            $creditTransaction->from_account = $request->from_account_id;
            $creditTransaction->account_id = $request->to_account_id;
        }else{   
            $creditTransaction->account_id = $request->from_account_id;
        }
        $creditTransaction->currency = $from_currency;
        $creditTransaction->munazzam_usd = 1;
        $creditTransaction->munazzam_roe = 1;
        $creditTransaction->tax = 0;
        $creditTransaction->transaction_type = 'Credit';
        $creditTransaction->reason = $request->reason ?: 'Munazzam USD Convert To PKR';
        // $creditTransaction->reason = $request->reason ? 'Munazzam USD Convert To PKR';
        // if (($request->from_account_id == 3 || $request->from_account_id == 4) && $request->to_account_id == 2){
        //     $creditTransaction->amount = (($request->amount / $request->roe) / $request->roe);
        // }else{
        // }
        $creditTransaction->amount = $request->amount;
        $creditTransaction->roe = 1;
        $creditTransaction->save();
        // Taxes 
        if ($request->tax) {
            $banktax = new AgentTransaction();
            $banktax->is_journal = true;
            $banktax->reference_no = $request->reference_no;
            
            $banktax->amount = $request->tax;
            $banktax->user_id = $request->from_agent_id;
            $banktax->roe = 1;
            $banktax->transaction_type = 'Credit';

            if($request->from_account_id == 1) {
                $banktax->reason = 'Munazzam (PKR) - Bank Charges';
                $banktax->account_id = $request->from_account_id;

            } else if($request->from_account_id == 2) {
                $banktax->reason = 'Munazzam (USD) - Bank Charges';
                $banktax->account_id = $request->from_account_id;
                
            } else if($request->from_account_id == 3) {
                $banktax->reason = 'Opap - Bank Charges';
                $banktax->account_id = $request->to_account_id;
                $banktax->from_account = $request->from_account_id;

            $banktax->transaction_id = $creditTransaction->id;

            } else if($request->from_account_id == 4) {
                $banktax->reason = 'E-Wallet - Bank Charges';
                $banktax->account_id = $request->to_account_id;
                $banktax->from_account = $request->from_account_id;

            $banktax->transaction_id = $creditTransaction->id;
            }

            $banktax->transaction_date = $txDate;
            $banktax->currency = $from_currency;
            if (Auth::guard('account')->user()->role_id == 2) {
                $banktax->pop = 1;
            } else {
                $banktax->pop = 0;
            }
            // $banktax->image = $fileName;
            $banktax->save();
        }
        
        // remittence_tax
        if ($request->remittence_tax) {
            $remittencetax = new AgentTransaction();
            $remittencetax->is_journal = true;
            $remittencetax->reference_no = $request->reference_no;
            
            $remittencetax->amount = $request->remittence_tax;
            $remittencetax->user_id = $request->from_agent_id;
            $remittencetax->roe = 1;
            $remittencetax->transaction_type = 'Credit';

            if($request->from_account_id == 1) {
                $remittencetax->reason = 'Munazzam (PKR) - Remittence Charges';
                $remittencetax->account_id = $request->from_account_id;

            } else if($request->from_account_id == 2) {
                $remittencetax->reason = 'Munazzam (USD) - Remittence Charges';
                $remittencetax->account_id = $request->from_account_id;
                
            } else if($request->from_account_id == 3) {
                $remittencetax->reason = 'Opap - Remittence Charges';
                $remittencetax->account_id = $request->to_account_id;
                $remittencetax->from_account = $request->from_account_id;

            $remittencetax->transaction_id = $creditTransaction->id;

            } else if($request->from_account_id == 4) {
                $remittencetax->reason = 'E-Wallet - Remittence Charges';
                $remittencetax->account_id = $request->to_account_id;
                $remittencetax->from_account = $request->from_account_id;

            $remittencetax->transaction_id = $creditTransaction->id;
            }

            $remittencetax->transaction_date = $txDate;
            $remittencetax->currency = $from_currency;
            if (Auth::guard('account')->user()->role_id == 2) {
                $remittencetax->pop = 1;
            } else {
                $remittencetax->pop = 0;
            }
            // $remittencetax->image = $fileName;
            $remittencetax->save();
        }

        // third part tax
        if ($request->third_tax) {
            $thirdtax = new AgentTransaction();
            $thirdtax->is_journal = true;
            $thirdtax->reference_no = $request->reference_no;
            
            $thirdtax->amount = $request->third_tax;
            $thirdtax->user_id = $request->from_agent_id;
            $thirdtax->roe = 1;
            $thirdtax->transaction_type = 'Credit';

            if($request->from_account_id == 1) {
                $thirdtax->reason = 'Munazzam (PKR) - Third Party Charges';
                $thirdtax->account_id = $request->from_account_id;

            } else if($request->from_account_id == 2) {
                $thirdtax->reason = 'Munazzam (USD) - Third Party Charges';
                $thirdtax->account_id = $request->from_account_id;
                
            } else if($request->from_account_id == 3) {
                $thirdtax->reason = 'Opap - Third Party Charges';
                $thirdtax->account_id = $request->to_account_id;
                $thirdtax->from_account = $request->from_account_id;

            $thirdtax->transaction_id = $creditTransaction->id;

            } else if($request->from_account_id == 4) {
                $thirdtax->reason = 'E-Wallet - Third Party Charges';
                $thirdtax->account_id = $request->to_account_id;
                $thirdtax->from_account = $request->from_account_id;

            $thirdtax->transaction_id = $creditTransaction->id;
            }

            $thirdtax->transaction_date = $txDate;
            $thirdtax->currency = $from_currency;
            if (Auth::guard('account')->user()->role_id == 2) {
                $thirdtax->pop = 1;
            } else {
                $thirdtax->pop = 0;
            }
            // $thirdtax->image = $fileName;
            $thirdtax->save();
        }

        if($request->transaction_type_mode == 'transfer'){
        // Debit Transaction Record 
        $debitTransaction = new AgentTransaction();
        $debitTransaction->is_journal = true;
        $debitTransaction->transaction_date = $txDate;
        $debitTransaction->hajj_season_id = $request->hajj_season_id ?? session('selected_hajj_season_id');
        $debitTransaction->reference_no = $request->reference_no;

        // $debitTransaction->transaction_id = $creditTransaction->id;
        $debitTransaction->user_id = $request->to_agent_id;
        // $debitTransaction->from_account = $request->from_account_id;
        // $debitTransaction->account_id = $request->to_account_id;
        // $debitTransaction->from_account = $request->to_account_id;
        if ($request->to_account_id == 3 || $request->to_account_id == 4){
            $debitTransaction->from_account = $request->to_account_id;
            $debitTransaction->account_id = $request->from_account_id;
        }else{   
            $debitTransaction->account_id = $request->to_account_id;
        }

        $debitTransaction->munazzam_usd = 1;
        if ($request->to_account_id != 3 && ($request->from_account_id == 1 || $request->from_account_id == 2)){
            $debitTransaction->munazzam_id = $creditTransaction->id;
        }
        
        $debitTransaction->currency = $to_currency;
        $debitTransaction->transaction_type = 'Debit';
        $debitTransaction->reason = $request->reason ?: '';
        // $debitTransaction->reason = 'Munazzam USD Convert To PKR';
        if(($request->from_account_id == 1 && $request->to_account_id != 3 && $request->to_account_id != 4) || (($request->from_account_id == 3 || $request->from_account_id == 4) && $request->to_account_id == 2)){
            $debitTransaction->amount = (($request->amount / $request->roe) / $request->roe);

        }else if($request->to_account_id == 3 || $request->to_account_id == 4){

            if($request->from_account_id == 2){
                $debitTransaction->amount = $request->amount * $request->roe;
            }else{
                $debitTransaction->amount = $request->amount / $request->roe;
            }

        }
        else{
            $debitTransaction->amount = $request->amount;
        }
        $debitTransaction->roe = $request->roe;
        $debitTransaction->save();
        }
           
        UserActivityController::log('Create', "Created Journal Voucher (Ref: {$request->reference_no}, Mode: {$request->transaction_type_mode}, Amount: {$request->amount})");

        return redirect()->route('account.journal_voucher.show');
    }
    
    
    public function destroy($id)
{
    $transaction = AgentTransaction::findOrFail($id);
    $refNo = $transaction->reference_no;

    // Delete related transactions (e.g., same reference_no)
    AgentTransaction::where('reference_no', $transaction->reference_no)->delete();

    UserActivityController::log('Delete', "Deleted Journal Voucher (Ref: {$refNo})");

    return redirect()->route('account.journal_voucher.show')->with('success', 'Journal voucher and related transactions deleted successfully.');
}

}
