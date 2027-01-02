<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;
use App\Models\HajjSeason;
use App\Models\Account;
use App\Models\AgentTransaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->distinct()
            ->get();

        // Base query to filter wallet records (E-Wallet Debit records)
        $query = AgentTransaction::with(['bank', 'agent', 'hajjSeason'])
            ->where('from_account', 4)
            ->where('pop', 0)
            ->where('transaction_type', 'Debit');

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        // Adjust query based on user role
        if ($roleId == 2) {
            $query->where('user_id', $userId);
        }

        // Reference filter
        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'like', '%' . $request->reference_no . '%');
        }

        // Date filter
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->to_date);
        }

        // Agent filter
        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        // Retrieve records and calculate totals grouped by reference_no
        $opaps = $query->get()
            ->groupBy('reference_no')
            ->map(function ($group) {
                $firstRecord = $group->first();
                $firstRecord->total_amount = $group->sum(function ($item) {
                    return $item->amount - ($item->opap_tax ?? $item->tax ?? 0);
                });
                return $firstRecord;
            })->values();

        return view('account.wallet.index', compact('opaps', 'uniqueAgents'));
    }

    public function show($id)
    {
        $opap = AgentTransaction::with('agent')->findOrFail($id);

        if (empty($opap->total_amount)) {
            $opap->total_amount = $opap->amount;
        }

        $data = Account::where('id', $opap->account_id)->first();

        $transactions = AgentTransaction::with('agent')
            ->where('reference_no', $opap->reference_no)
            ->whereNotNull('user_id')
            ->get();

        return view('account.wallet.show', compact('opap', 'data', 'transactions'));
    }

    public function create()
    {
        $accounts = Account::orderBy('name')->get();
        $data = Account::where('id', 4)->first() ?? Account::find(4);
        $opap = Account::where('id', 3)->first() ?? Account::find(3);
        $agents = AccountUser::where('role_id', 2)->get();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = HajjSeason::where('id', $selectedSeasonId)->get();
        if ($seasons->isEmpty()) {
            $seasons = HajjSeason::where('is_active', true)->get();
        }

        $lastTransaction = AgentTransaction::where('reference_no', 'LIKE', 'AG-EW-%')
            ->where('from_account', 4)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastTransaction && $lastTransaction->reference_no) {
            preg_match('/\d+$/', $lastTransaction->reference_no, $matches);
            $nextNumber = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
        } else {
            $nextNumber = 1;
        }

        $newReference = 'AG-EW-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        while (AgentTransaction::where('reference_no', $newReference)->whereNull('deleted_at')->exists()) {
            $nextNumber++;
            $newReference = 'AG-EW-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }

        return view('account.wallet.create', compact('accounts', 'data', 'opap', 'agents', 'newReference', 'seasons', 'selectedSeasonId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'reference' => [
                'required',
                'string',
                Rule::unique('agent_transactions', 'reference_no')->whereNull('deleted_at'),
            ],
            'reason' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $rawAgents = $request->input('agent_id', []);
            $rawAmounts = $request->input('agent_amount', []);
            $agents = [];
            $agent_amounts = [];

            foreach ($rawAgents as $idx => $aId) {
                if (!empty($aId) && isset($rawAmounts[$idx])) {
                    $amt = (float) str_replace(',', '', $rawAmounts[$idx]);
                    if ($amt > 0) {
                        $agents[] = (int) $aId;
                        $agent_amounts[] = $amt;
                    }
                }
            }

            if (empty($agents)) {
                return back()->withInput()->with('error', 'Please select at least one HGO with an amount greater than 0.');
            }

            $taxAmount = (float) str_replace(',', '', $request->input('tax', 0));
            $third_party_taxes = (float) str_replace(',', '', $request->input('third_party_tax', 0));
            $roe = (float) str_replace(',', '', $request->input('roe', 1));
            if ($roe <= 0) $roe = 1;

            $totalAmountPKR = array_sum($agent_amounts);
            $fileName = null;

            // Handle file upload
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;

                try {
                    $targetDir = public_path('assets/agent_transactions');
                    if (!file_exists($targetDir)) {
                        @mkdir($targetDir, 0777, true);
                    }
                    $file->move($targetDir, $fileName);
                } catch (\Exception $e) {
                    Log::error('File upload error: ' . $e->getMessage());
                    return back()->withInput()->with('error', 'Failed to upload the file: ' . $e->getMessage());
                }
            }

            $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
            $seasonId = $request->filled('hajj_season_id')
                ? $request->hajj_season_id
                : (session('selected_hajj_season_id')
                    ?: (HajjSeason::where('is_active', 1)->first()->id
                        ?? HajjSeason::orderBy('year', 'desc')->first()->id
                        ?? null));

            // Source Account: Remittance (default 3)
            // Destination Account: E-Wallet (default 4)
            $sourceAccountId = (int) $request->input('to_account', 3);
            $destAccountId = (int) $request->input('from_account', 4);
            $pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;

            foreach ($agents as $index => $agentId) {
                $transactionAmountInPKR = (float) $agent_amounts[$index];

                // Calculate proportionate tax
                $proportion = ($totalAmountPKR > 0) ? ($transactionAmountInPKR / $totalAmountPKR) : 0;
                $agentTax = $proportion * $taxAmount;
                $thirdTax = $proportion * $third_party_taxes;

                // Converted SAR amount
                $sarAmount = ($roe > 0) ? ($transactionAmountInPKR / $roe) : $transactionAmountInPKR;

                $user = AccountUser::find($agentId);
                if ($user && $user->wallet_vendor == 0) {
                    // Check available balance in Remittance (sourceAccountId: 3) in PKR
                    $remittanceTxs = DB::table('agent_transactions')
                        ->whereNull('deleted_at')
                        ->where('pop', 0)
                        ->where(function($q) use ($sourceAccountId) {
                            $q->where('from_account', $sourceAccountId)
                              ->orWhere(function($sub) use ($sourceAccountId) {
                                  $sub->where('account_id', $sourceAccountId)->whereNull('from_account');
                              });
                        })
                        ->where(function($q) use ($agentId) {
                            $q->where('user_id', $agentId)
                              ->orWhereIn('transaction_id', function($sub) use ($agentId) {
                                  $sub->select('id')->from('agent_transactions')->where('user_id', $agentId)->whereNull('deleted_at');
                              });
                        })
                        ->get();

                    $agentBalanceInPKR = 0;
                    foreach ($remittanceTxs as $t) {
                        $amt = (float) $t->amount;
                        if ($t->transaction_type == 'Debit') {
                            $agentBalanceInPKR += $amt;
                        } elseif ($t->transaction_type == 'Credit') {
                            $agentBalanceInPKR -= $amt;
                        }
                    }

                    $agentName = $user->name;

                    if ($transactionAmountInPKR > ($agentBalanceInPKR + 0.01)) {
                        DB::rollBack();
                        return back()->withInput()->with('error', "Insufficient OPAP balance for {$agentName}: Transfer amount (" . number_format($transactionAmountInPKR, 2) . " SAR) cannot exceed available OPAP balance (" . number_format($agentBalanceInPKR, 2) . " SAR).");
                    }
                }

                $reasonText = $request->filled('reason') ? $request->reason : 'OPAP to E-Wallet Transfer';

                // 1. Create Debit Transaction for E-Wallet (Destination Account: 4, Currency: SAR)
                $debitTransaction = new AgentTransaction();
                $debitTransaction->transaction_date = $txDate;
                $debitTransaction->hajj_season_id = $seasonId;
                $debitTransaction->from_account = $destAccountId; // 4 (E-Wallet)
                $debitTransaction->account_id = $sourceAccountId; // 3 (Remittance)
                $debitTransaction->user_id = $agentId;
                $debitTransaction->roe = $roe;
                $debitTransaction->opap_tax = $agentTax;
                $debitTransaction->tax = $agentTax;
                $debitTransaction->third_party = $thirdTax;
                $debitTransaction->transaction_type = 'Debit';
                $debitTransaction->currency = 'SAR';
                $debitTransaction->amount = $sarAmount;
                $debitTransaction->reason = $reasonText;
                $debitTransaction->reference_no = $request->reference;
                $debitTransaction->image = $fileName;
                $debitTransaction->pop = $pop;
                $debitTransaction->save();

                // 2. Create Credit Transaction for Remittance Outflow (Source Account: 3, Currency: PKR)
                $creditTransaction = new AgentTransaction();
                $creditTransaction->transaction_date = $txDate;
                $creditTransaction->hajj_season_id = $seasonId;
                $creditTransaction->transaction_id = $debitTransaction->id;
                $creditTransaction->from_account = $sourceAccountId; // 3 (Remittance)
                $creditTransaction->account_id = $destAccountId; // 4 (E-Wallet)
                $creditTransaction->user_id = $agentId;
                $creditTransaction->roe = $roe;
                $creditTransaction->transaction_type = 'Credit';
                $creditTransaction->currency = 'PKR';
                $creditTransaction->amount = $transactionAmountInPKR;
                $creditTransaction->reason = $reasonText;
                $creditTransaction->reference_no = $request->reference;
                $creditTransaction->image = $fileName;
                $creditTransaction->pop = $pop;
                $creditTransaction->save();

                // 3. Record tax entries if any
                if ($agentTax > 0) {
                    $banktax = new AgentTransaction();
                    $banktax->hajj_season_id = $seasonId;
                    $banktax->amount = $agentTax;
                    $banktax->user_id = $agentId;
                    $banktax->account_id = $sourceAccountId;
                    $banktax->transaction_id = $creditTransaction->id;
                    $banktax->roe = $roe;
                    $banktax->transaction_type = 'Credit';
                    $banktax->reason = 'Tax Entry - OPAP (PKR)';
                    $banktax->transaction_date = $txDate;
                    $banktax->currency = 'PKR';
                    $banktax->pop = $pop;
                    $banktax->image = $fileName;
                    $banktax->save();
                }

                if ($thirdTax > 0) {
                    $third_party_tax = new AgentTransaction();
                    $third_party_tax->hajj_season_id = $seasonId;
                    $third_party_tax->amount = $thirdTax;
                    $third_party_tax->transaction_id = $creditTransaction->id;
                    $third_party_tax->account_id = $sourceAccountId;
                    $third_party_tax->user_id = $agentId;
                    $third_party_tax->roe = $roe;
                    $third_party_tax->transaction_type = 'Debit';
                    $third_party_tax->reason = 'OPAP (PKR) - Third Party Charges';
                    $third_party_tax->transaction_date = $txDate;
                    $third_party_tax->currency = 'PKR';
                    $third_party_tax->reference_no = $request->reference;
                    $third_party_tax->pop = $pop;
                    $third_party_tax->image = $fileName;
                    $third_party_tax->save();
                }
            }

            DB::commit();

            UserActivityController::log('Create', "Recorded Remittance to E-Wallet transaction (Ref: {$request->reference})");

            return redirect()->route('account.wallet.index')->with('success', 'Transaction recorded successfully.');
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $transaction = AgentTransaction::find($id);
        $reference_id = $transaction ? $transaction->reference_no : $id;

        $agents = AccountUser::where('role_id', 2)->get();
        $accounts = Account::all();
        $transactions = AgentTransaction::where('reference_no', $reference_id)
            ->where('transaction_type', 'Debit')
            ->get();

        if ($transactions->isEmpty()) {
            return back()->with('error', 'No transaction found with the given reference number.');
        }

        $totalTax = $transactions->sum('tax') + 0;
        $totalRemittence = $transactions->sum('remittance_tax') + 0;
        $totalThirdParty = $transactions->sum('third_party') + 0;
        $opapTax = $transactions->sum('opap_tax') + 0;

        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = $transactions->first()->hajj_season_id ?? session('selected_hajj_season_id');

        return view('account.wallet.edit', compact('transactions', 'totalTax', 'totalRemittence', 'totalThirdParty', 'agents', 'opapTax', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function search(Request $request)
    {
        $reference_id = $request->input('reference_no');

        $agents = AccountUser::where('role_id', 2)->get();
        $accounts = Account::all();
        $transactions = AgentTransaction::where('reference_no', $reference_id)
            ->where('transaction_type', 'Debit')
            ->get();

        if ($transactions->isEmpty()) {
            return back()->with('error', 'No transaction found with the given reference number.');
        }

        $totalTax = $transactions->sum('tax') + 0;
        $totalRemittence = $transactions->sum('remittance_tax') + 0;
        $totalThirdParty = $transactions->sum('third_party') + 0;
        $opapTax = $transactions->sum('opap_tax') + 0;

        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = $transactions->first()->hajj_season_id ?? session('selected_hajj_season_id');

        return view('account.wallet.edit', compact('transactions', 'totalTax', 'totalRemittence', 'totalThirdParty', 'agents', 'opapTax', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function update(Request $request, $id)
    {
        $refNo = $request->old_reference ?? $id ?? $request->reference;

        $request->validate([
            'reference' => [
                'required',
                'string',
                Rule::unique('agent_transactions', 'reference_no')
                    ->whereNull('deleted_at')
                    ->whereNot('reference_no', $refNo),
            ],
            'reason' => 'required',
        ]);

        $transactions = AgentTransaction::where('reference_no', $refNo)->get();

        if ($transactions->isEmpty()) {
            return back()->with('error', 'Transaction not found.');
        }

        try {
            DB::beginTransaction();

            $existingImage = $transactions->first()->image ?? null;

            // Delete old records
            foreach ($transactions as $transaction) {
                AgentTransaction::where('transaction_id', $transaction->id)->forceDelete();
                $transaction->forceDelete();
            }

            $rawAgents = $request->input('agent_id', []);
            $rawAmounts = $request->input('agent_amount', []);
            $agents = [];
            $agent_amounts = [];

            foreach ($rawAgents as $idx => $aId) {
                if (!empty($aId) && isset($rawAmounts[$idx])) {
                    $amt = (float) str_replace(',', '', $rawAmounts[$idx]);
                    if ($amt > 0) {
                        $agents[] = (int) $aId;
                        $agent_amounts[] = $amt;
                    }
                }
            }

            if (empty($agents)) {
                DB::rollback();
                return back()->withInput()->with('error', 'Please select at least one HGO with an amount greater than 0.');
            }

            $taxAmount = (float) str_replace(',', '', $request->input('tax', 0));
            $third_party_taxes = (float) str_replace(',', '', $request->input('third_tax', $request->input('third_party_tax', 0)));
            $roe = (float) str_replace(',', '', $request->input('roe', 1));
            if ($roe <= 0) $roe = 1;

            $totalAmountPKR = array_sum($agent_amounts);
            $fileName = $existingImage;

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;

                try {
                    $targetDir = public_path('assets/agent_transactions');
                    if (!file_exists($targetDir)) {
                        @mkdir($targetDir, 0777, true);
                    }
                    $file->move($targetDir, $fileName);
                } catch (\Exception $e) {
                    Log::error('File upload error: ' . $e->getMessage());
                    return back()->withInput()->with('error', 'Failed to upload the file: ' . $e->getMessage());
                }
            }

            $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
            $seasonId = $request->filled('hajj_season_id')
                ? $request->hajj_season_id
                : (session('selected_hajj_season_id')
                    ?: (HajjSeason::where('is_active', 1)->first()->id
                        ?? HajjSeason::orderBy('year', 'desc')->first()->id
                        ?? null));

            $sourceAccountId = (int) $request->input('to_account', 3);
            $destAccountId = (int) $request->input('from_account', 4);
            $pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;

            foreach ($agents as $index => $agentId) {
                $transactionAmountInPKR = (float) $agent_amounts[$index];

                $proportion = ($totalAmountPKR > 0) ? ($transactionAmountInPKR / $totalAmountPKR) : 0;
                $agentTax = $proportion * $taxAmount;
                $thirdTax = $proportion * $third_party_taxes;

                $sarAmount = ($roe > 0) ? ($transactionAmountInPKR / $roe) : $transactionAmountInPKR;

                $user = AccountUser::find($agentId);
                if ($user && $user->wallet_vendor == 0) {
                    $remittanceTxs = DB::table('agent_transactions')
                        ->whereNull('deleted_at')
                        ->where('pop', 0)
                        ->where(function($q) use ($sourceAccountId) {
                            $q->where('from_account', $sourceAccountId)
                              ->orWhere(function($sub) use ($sourceAccountId) {
                                  $sub->where('account_id', $sourceAccountId)->whereNull('from_account');
                              });
                        })
                        ->where(function($q) use ($agentId) {
                            $q->where('user_id', $agentId)
                              ->orWhereIn('transaction_id', function($sub) use ($agentId) {
                                  $sub->select('id')->from('agent_transactions')->where('user_id', $agentId)->whereNull('deleted_at');
                              });
                        })
                        ->get();

                    $agentBalanceInPKR = 0;
                    foreach ($remittanceTxs as $t) {
                        $amt = (float) $t->amount;
                        if ($t->transaction_type == 'Debit') {
                            $agentBalanceInPKR += $amt;
                        } elseif ($t->transaction_type == 'Credit') {
                            $agentBalanceInPKR -= $amt;
                        }
                    }

                    $agentName = $user->name;

                    if ($transactionAmountInPKR > ($agentBalanceInPKR + 0.01)) {
                        DB::rollback();
                        return back()->withInput()->with('error', "Transfer amount (" . number_format($transactionAmountInPKR, 2) . " PKR) cannot be greater than the available balance for Remittance Account (" . number_format($agentBalanceInPKR, 2) . " PKR) for {$agentName}.");
                    }
                }

                // 1. Create Debit Transaction for E-Wallet (Destination Account: 4, Currency: SAR)
                $debitTransaction = new AgentTransaction();
                $debitTransaction->transaction_date = $txDate;
                $debitTransaction->hajj_season_id = $seasonId;
                $debitTransaction->from_account = $destAccountId;
                $debitTransaction->account_id = $sourceAccountId;
                $debitTransaction->user_id = $agentId;
                $debitTransaction->roe = $roe;
                $debitTransaction->tax = $agentTax;
                $debitTransaction->opap_tax = $agentTax;
                $debitTransaction->transaction_type = 'Debit';
                $debitTransaction->currency = 'SAR';
                $debitTransaction->amount = $sarAmount;
                $debitTransaction->reason = $request->reason;
                $debitTransaction->third_party = $thirdTax;
                $debitTransaction->reference_no = $request->reference;
                $debitTransaction->image = $fileName;
                $debitTransaction->pop = $pop;
                $debitTransaction->save();

                // 2. Create Credit Transaction for Remittance Outflow (Source Account: 3, Currency: PKR)
                $creditTransaction = new AgentTransaction();
                $creditTransaction->transaction_date = $txDate;
                $creditTransaction->hajj_season_id = $seasonId;
                $creditTransaction->transaction_id = $debitTransaction->id;
                $creditTransaction->from_account = $sourceAccountId;
                $creditTransaction->account_id = $destAccountId;
                $creditTransaction->roe = $roe;
                $creditTransaction->user_id = $agentId;
                $creditTransaction->transaction_type = 'Credit';
                $creditTransaction->currency = 'PKR';
                $creditTransaction->amount = $transactionAmountInPKR;
                $creditTransaction->reason = $reasonText;
                $creditTransaction->reference_no = $request->reference;
                $creditTransaction->pop = $pop;
                $creditTransaction->image = $fileName;
                $creditTransaction->save();

                // 3. Tax entries
                if ($agentTax > 0) {
                    $banktax = new AgentTransaction();
                    $banktax->hajj_season_id = $seasonId;
                    $banktax->amount = $agentTax;
                    $banktax->user_id = $agentId;
                    $banktax->account_id = $sourceAccountId;
                    $banktax->transaction_id = $creditTransaction->id;
                    $banktax->roe = $roe;
                    $banktax->transaction_type = 'Credit';
                    $banktax->reason = 'Tax Entry - OPAP (PKR)';
                    $banktax->transaction_date = $txDate;
                    $banktax->currency = 'PKR';
                    $banktax->pop = $pop;
                    $banktax->image = $fileName;
                    $banktax->save();
                }

                if ($thirdTax > 0) {
                    $third_party_tax = new AgentTransaction();
                    $third_party_tax->hajj_season_id = $seasonId;
                    $third_party_tax->amount = $thirdTax;
                    $third_party_tax->transaction_id = $creditTransaction->id;
                    $third_party_tax->account_id = $sourceAccountId;
                    $third_party_tax->user_id = $agentId;
                    $third_party_tax->roe = $roe;
                    $third_party_tax->transaction_type = 'Debit';
                    $third_party_tax->reason = 'OPAP (PKR) - Third Party Charges';
                    $third_party_tax->transaction_date = $txDate;
                    $third_party_tax->currency = 'PKR';
                    $third_party_tax->reference_no = $request->reference;
                    $third_party_tax->pop = $pop;
                    $third_party_tax->image = $fileName;
                    $third_party_tax->save();
                }
            }

            DB::commit();

            UserActivityController::log('Update', "Updated Remittance to E-Wallet transaction (Ref: {$request->reference})");

            return redirect()->route('account.wallet.index')->with('success', 'Transaction updated successfully.');
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::find($id);

            if (!$transaction) {
                return back()->with('error', 'Transaction not found.');
            }
            $referenceTransactions = AgentTransaction::where('reference_no', $transaction->reference_no)->get();
            $referenceIds = $referenceTransactions->pluck('id')->toArray();

            $refNo = $transaction->reference_no;

            AgentTransaction::whereIn('transaction_id', $referenceIds)->delete();
            AgentTransaction::where('reference_no', $transaction->reference_no)->delete();

            DB::commit();
            UserActivityController::log('Delete', "Deleted Remittance to E-Wallet transaction (Ref: {$refNo})");
            return redirect()->route('account.wallet.index')->with('success', 'All related transactions deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction deletion failed: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'An error occurred while deleting the transactions: ' . $th->getMessage());
        }
    }

    public function getWalletBalance($userId)
    {
        try {
            $selectedSeasonId = session('selected_hajj_season_id');
            $selectedSeason = $selectedSeasonId ? HajjSeason::find($selectedSeasonId) : HajjSeason::getActiveSeason();
            $eligibleSeasonIds = $selectedSeason ? HajjSeason::where('year', '<=', $selectedSeason->year)->pluck('id')->toArray() : [];

            // Query Remittance Account (3) transactions for this HGO
            $txQuery = DB::table('agent_transactions')
                ->whereNull('deleted_at')
                ->where('pop', 0)
                ->where(function($q) {
                    $q->where('from_account', 3)
                      ->orWhere(function($sub) {
                          $sub->where('account_id', 3)->whereNull('from_account');
                      });
                });

            if ($selectedSeason) {
                $txQuery->where(function ($q) use ($selectedSeason, $eligibleSeasonIds) {
                    $q->whereIn('hajj_season_id', $eligibleSeasonIds)
                      ->orWhere(function ($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('transaction_date', '<=', $selectedSeason->year);
                      });
                });
            }

            $txQuery->where(function($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhereIn('transaction_id', function($sub) use ($userId) {
                      $sub->select('id')->from('agent_transactions')->where('user_id', $userId)->whereNull('deleted_at');
                  });
            });

            $allTransactions = $txQuery->select([
                'id', 'user_id', 'account_id', 'from_account', 'transaction_type', 
                'amount', 'roe', 'currency', 'transaction_id'
            ])->get();

            $balance = 0;
            $totalCredit = 0;
            $totalDebit = 0;

            foreach ($allTransactions as $t) {
                $amt = (float) $t->amount;
                if ($t->transaction_type == 'Debit') {
                    $totalDebit += $amt;
                    $balance += $amt;
                } elseif ($t->transaction_type == 'Credit') {
                    $totalCredit += $amt;
                    $balance -= $amt;
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'balance' => round($balance, 2),
                    'total_debit' => round($totalDebit, 2),
                    'total_credit' => round($totalCredit, 2),
                ],
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error in getWalletBalance: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching agent balance. Please try again.',
            ], 500);
        }
    }
}
