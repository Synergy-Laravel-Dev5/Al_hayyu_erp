<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Account;
use App\Models\AgentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class OpapController extends Controller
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

        $query = AgentTransaction::with(['account', 'bank', 'agent', 'hajjSeason'])
            ->where('from_account', 3)
            ->where('pop', 0)
            ->orderBy('transaction_date', 'desc')
            ->where('transaction_type', 'Debit');

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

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

        $opaps = $query->get()
            ->groupBy('reference_no')
            ->map(function ($group) {
                $firstRecord = $group->first();

                // Sum up `amount` and `opap_tax` separately
                $firstRecord->total_amount = $group->sum('amount');
                $firstRecord->total_tax = $group->sum('opap_tax');

                return $firstRecord;
            })->values();

        return view('account.opap.index', compact('opaps', 'uniqueAgents'));
    }

    public function show($id)
    {
        $opap = AgentTransaction::findOrFail($id);
        $data = Account::where('name', 'OPAP')->first();

        $transactions = AgentTransaction::where('reference_no', $opap->reference_no)
            ->where('transaction_type', 'Debit')
            ->get();

        $opap->total_amount = $transactions->sum('amount');

        $agents = AccountUser::all();

        return view('account.opap.show', compact('opap', 'data', 'transactions', 'agents'));
    }


    public function create()
    {
        $agents = AccountUser::where('role_id', 2)->get();
        $accounts = Account::where('id', 1)->get();
        $data = Account::where('id', 3)->first();
        $banks = \App\Models\Bank::orderBy('name')->get();
        $selectedSeasonId = session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::where('id', $selectedSeasonId)->get();
        if ($seasons->isEmpty()) {
            $seasons = \App\Models\HajjSeason::where('is_active', true)->get();
        }

        $lastTransaction = AgentTransaction::where('reference_no', 'LIKE', 'AG-OP-%')
            ->where('from_account', 3)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastTransaction && $lastTransaction->reference_no) {
            preg_match('/\d+$/', $lastTransaction->reference_no, $matches);
            $nextNumber = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
        } else {
            $nextNumber = 1;
        }

        $newReference = 'AG-OP-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        while (AgentTransaction::where('reference_no', $newReference)->whereNull('deleted_at')->exists()) {
            $nextNumber++;
            $newReference = 'AG-OP-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        }

        return view('account.opap.create', compact('agents', 'accounts', 'data', 'banks', 'newReference', 'seasons', 'selectedSeasonId'));
    }




    private function createMunazzamTaxEntries(
        AgentTransaction $parentOutflow,
        Request $request,
        int $agentId,
        float $someTax,
        float $someRemittance,
        float $someThirdParty,
        string $txDate,
        $seasonId,
        int $pop,
        ?string $fileName,
        string $outflowCurrency
    ): void {
        $accountPrefix = ((int) $request->from_account === 1) ? 'Munazzam (PKR)' : 'Munazzam (USD)';
        $taxEntries = [
            ['amount' => $someTax, 'reason' => "{$accountPrefix} - Bank Charges"],
            ['amount' => $someRemittance, 'reason' => "{$accountPrefix} - Remittence Tax"],
            ['amount' => $someThirdParty, 'reason' => "{$accountPrefix} - Third Party"],
        ];

        foreach ($taxEntries as $entry) {
            if ($entry['amount'] <= 0) {
                continue;
            }
            $taxTx = new AgentTransaction();
            $taxTx->hajj_season_id = $seasonId;
            $taxTx->amount = $entry['amount'];
            $taxTx->user_id = $agentId;
            $taxTx->transaction_id = $parentOutflow->id;
            $taxTx->account_id = null;
            $taxTx->bank_id = $request->bank_id;
            $taxTx->roe = 1;
            $taxTx->transaction_type = 'Credit';
            $taxTx->reason = $entry['reason'];
            $taxTx->transaction_date = $txDate;
            $taxTx->currency = $outflowCurrency;
            $taxTx->pop = $pop;
            $taxTx->image = $fileName;
            $taxTx->save();
        }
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
            'from_account' => 'required',
            'bank_id' => 'nullable|integer|exists:banks,id',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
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

            $totalAmount = array_sum($agent_amounts);
            $taxAmount = (float) str_replace(',', '', $request->input('tax', 0));
            $remittance_tax = (float) str_replace(',', '', $request->input('remittence_tax', 0));
            $third_party_tax = (float) str_replace(',', '', $request->input('third_party_tax', 0));
            $opap_tax = (float) str_replace(',', '', $request->input('opap_tax', 0));
            $roe = (float) str_replace(',', '', $request->input('roe', 1));
            if ($roe <= 0) $roe = 1;

            $fileName = null;
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $targetDir = public_path('assets/agent_transactions');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0777, true);
                }
                $file->move($targetDir, $fileName);
            }

            $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
            $seasonId = $request->filled('hajj_season_id')
                ? $request->hajj_season_id
                : (session('selected_hajj_season_id')
                    ?: (\App\Models\HajjSeason::where('is_active', 1)->first()->id
                        ?? \App\Models\HajjSeason::orderBy('year', 'desc')->first()->id
                        ?? null));

            $pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
            $toAccountId = 3; // Remittance Account ID is 3

            foreach ($agents as $index => $agentId) {
                $inputAmount = (float)$agent_amounts[$index];
                $proportion = ($totalAmount > 0) ? ($inputAmount / $totalAmount) : 0;

                $someTax = $proportion * $taxAmount;
                $someRemittance = $proportion * $remittance_tax;
                $someThirdParty = $proportion * $third_party_tax;
                $someOpapTax = $proportion * $opap_tax;

                // Calculate SAR amount and outflow amount based on source account
                if ($request->from_account == 1) {
                    // Collection Account is PKR. Input is PKR.
                    $sarAmount = ($roe > 0) ? ($inputAmount / $roe) : $inputAmount;
                    $outflowAmount = $inputAmount;
                    $outflowCurrency = 'PKR';
                } elseif ($request->from_account == 2) {
                    // USD Account. Input is USD.
                    $sarAmount = $inputAmount * $roe;
                    $outflowAmount = $inputAmount;
                    $outflowCurrency = 'USD';
                } else {
                    $sarAmount = $inputAmount;
                    $outflowAmount = $inputAmount;
                    $outflowCurrency = 'SAR';
                }

                $reasonText = $request->filled('reason') ? $request->reason : 'Munazzam to OPAP Transfer';

                // 1. Create Remittance Debit Transaction for the HGO (Inflow to Remittance in SAR)
                $debitTransaction = new AgentTransaction();
                $debitTransaction->transaction_date = $txDate;
                $debitTransaction->hajj_season_id = $seasonId;
                $debitTransaction->account_id = $request->from_account;
                $debitTransaction->from_account = $toAccountId;
                $debitTransaction->bank_id = $request->bank_id;
                $debitTransaction->user_id = $agentId;
                $debitTransaction->roe = $roe;
                $debitTransaction->opap_tax = $someOpapTax;
                $debitTransaction->amount = $sarAmount;
                $debitTransaction->image = $fileName;
                $debitTransaction->reference_no = $request->reference;
                $debitTransaction->reason = $reasonText;
                $debitTransaction->transaction_type = 'Debit';
                $debitTransaction->tax = $someTax;
                $debitTransaction->third_party = $someThirdParty;
                $debitTransaction->remittance_tax = $someRemittance;
                $debitTransaction->currency = 'SAR';
                $debitTransaction->pop = $pop;
                $debitTransaction->save();

                // 2. Create Collection Account Outflow (Credit) Transaction
                $collectionOutflow = new AgentTransaction();
                $collectionOutflow->transaction_date = $txDate;
                $collectionOutflow->hajj_season_id = $seasonId;
                $collectionOutflow->transaction_id = $debitTransaction->id;
                $collectionOutflow->account_id = $request->from_account;
                $collectionOutflow->from_account = null;
                $collectionOutflow->bank_id = $request->bank_id;
                $collectionOutflow->user_id = $agentId;
                $collectionOutflow->roe = 1;
                $collectionOutflow->currency = $outflowCurrency;
                $collectionOutflow->amount = $outflowAmount;
                $collectionOutflow->transaction_type = 'Credit';
                $collectionOutflow->reason = $reasonText;
                $collectionOutflow->image = $fileName;
                $collectionOutflow->pop = $pop;
                $collectionOutflow->save();

                // 3. Bank Tax, Remittance Tax & Third Party Credit deductions on Munazzam
                $this->createMunazzamTaxEntries(
                    $collectionOutflow,
                    $request,
                    (int) $agentId,
                    (float) $someTax,
                    (float) $someRemittance,
                    (float) $someThirdParty,
                    $txDate,
                    $seasonId,
                    $pop,
                    $fileName,
                    $outflowCurrency
                );

                // 4. OPAP Tax (if any)
                if ($someOpapTax > 0) {
                    $opaptax = new AgentTransaction();
                    $opaptax->transaction_date = $txDate;
                    $opaptax->hajj_season_id = $seasonId;
                    $opaptax->reference_no = null;
                    $opaptax->transaction_id = $debitTransaction->id;
                    $opaptax->account_id = $request->from_account;
                    $opaptax->bank_id = $request->bank_id;
                    $opaptax->reason = 'OPAP Tax';
                    $opaptax->from_account = $toAccountId;
                    $opaptax->amount = $someOpapTax;
                    $opaptax->user_id = $agentId;
                    $opaptax->roe = 1;
                    $opaptax->pop = $pop;
                    $opaptax->transaction_type = 'Credit';
                    $opaptax->currency = 'SAR';
                    $opaptax->remittance_tax = 0;
                    $opaptax->third_party = 0;
                    $opaptax->image = $fileName;
                    $opaptax->save();
                }
            }

            DB::commit();
            UserActivityController::log('Create', "Created Remittance transaction (Ref No: {$request->reference})");

            return to_route('account.opap.index')->with('success', 'Transaction created successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction creation failed: ' . $th->getMessage(), ['exception' => $th]);
            return back()->withInput()->with('error', 'An error occurred while creating the transaction: ' . $th->getMessage());
        }
    }

    public function search(Request $request)
    {
        if (!$request->filled('reference_no')) {
            return back()->with('error', 'Please enter a reference number.');
        }

        $reference_id = $request->input('reference_no');

        $agents = AccountUser::where('role_id', 2)->get();
        $account = Account::find(1);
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
        $totAmount = $transactions->sum('amount') + 0;

        $banks = \App\Models\Bank::orderBy('name')->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = $transactions->first()->hajj_season_id ?? session('selected_hajj_season_id');

        return view('account.opap.search', compact('transactions', 'totalTax', 'totalRemittence', 'totalThirdParty', 'agents', 'opapTax', 'account', 'totAmount', 'seasons', 'selectedSeasonId', 'banks'));
    }


    public function edit($id)
    {
        $opap = AgentTransaction::findOrFail($id);
        $agents = AccountUser::where('role_id', 2)->get();
        $accounts = Account::where('id', 1)->get();
        $data = Account::find(3);
        $banks = \App\Models\Bank::orderBy('name')->get();

        $transactions = AgentTransaction::where('reference_no', $opap->reference_no)
            ->where('transaction_type', 'Debit')
            ->where('from_account', 3)
            ->get();
        if ($transactions->isEmpty()) {
            $transactions = collect([$opap]);
        }

        $totalTax = $transactions->sum('tax') + 0;
        $totalRemittence = $transactions->sum('remittance_tax') + 0;
        $totalThirdParty = $transactions->sum('third_party') + 0;
        $totalOpapTax = $transactions->sum('opap_tax') + 0;

        $selectedSeasonId = $opap->hajj_season_id ?? session('selected_hajj_season_id');
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();

        return view('account.opap.edit', compact(
            'opap', 'transactions', 'agents', 'accounts', 'data', 'banks',
            'totalTax', 'totalRemittence', 'totalThirdParty', 'totalOpapTax',
            'seasons', 'selectedSeasonId'
        ));
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::find($id);

            if (!$transaction) {
                return back()->with('error', 'Transaction not found.');
            }

            $refNo = $transaction->reference_no;

            // Find all transactions with the same reference_no
            $referenceTransactions = AgentTransaction::where('reference_no', $transaction->reference_no)->get();

            // Collect IDs of all reference_no transactions and their child rows (for grandchild tax rows)
            $referenceIds = $referenceTransactions->pluck('id')->toArray();
            $childIds = AgentTransaction::whereIn('transaction_id', $referenceIds)->pluck('id')->toArray();
            $allParentIds = array_unique(array_merge($referenceIds, $childIds));

            AgentTransaction::whereIn('transaction_id', $allParentIds)->delete();

            // Delete the main transactions with the specified reference_no
            AgentTransaction::where('reference_no', $transaction->reference_no)->delete();

            DB::commit();
            UserActivityController::log('Delete', "Deleted Remittance transaction set (Ref No: {$refNo})");
            return redirect()->route('account.opap.index')->with('success', 'All related transactions deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction deletion failed: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'An error occurred while deleting the transactions: ' . $th->getMessage());
        }
    }

    public function update(Request $request)
    {
        $request->validate([
            'reference' => [
                'required',
                'string',
                Rule::unique('agent_transactions', 'reference_no')
                    ->whereNull('deleted_at')
                    ->whereNot('reference_no', $request->old_reference),
            ],
            'old_reference' => 'required|string',
            'from_account' => 'required',
            'bank_id' => 'nullable|integer|exists:banks,id',
            'reason' => 'nullable|string',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
        ]);

        // Find the main transactions by OLD reference_no
        $transactions = AgentTransaction::where('reference_no', $request->old_reference)->get();

        if ($transactions->isEmpty()) {
            return back()->with('error', 'Transaction not found.');
        }

        try {
            DB::beginTransaction();

            $existingImage = $transactions->first()->image ?? null;

            // Delete old records and their 1st & 2nd level linked records cleanly
            $refIds = $transactions->pluck('id')->toArray();
            $childIds = AgentTransaction::whereIn('transaction_id', $refIds)->pluck('id')->toArray();
            $allParentIds = array_unique(array_merge($refIds, $childIds));
            AgentTransaction::whereIn('transaction_id', $allParentIds)->forceDelete();
            AgentTransaction::whereIn('id', $refIds)->forceDelete();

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

            $totalAmount = array_sum($agent_amounts);
            $taxAmount = (float) str_replace(',', '', $request->input('tax', 0));
            $remittance_tax = (float) str_replace(',', '', $request->input('remittence_tax', 0));
            $third_party_tax = (float) str_replace(',', '', $request->input('third_party_tax', 0));
            $opap_tax = (float) str_replace(',', '', $request->input('opap_tax', 0));
            $roe = (float) str_replace(',', '', $request->input('roe', 1));
            if ($roe <= 0) $roe = 1;

            $fileName = $existingImage;
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $targetDir = public_path('assets/agent_transactions');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0777, true);
                }
                $file->move($targetDir, $fileName);
            }

            $txDate = $request->filled('transaction_date') ? $request->transaction_date : now()->format('Y-m-d');
            $seasonId = $request->filled('hajj_season_id')
                ? $request->hajj_season_id
                : (session('selected_hajj_season_id')
                    ?: (\App\Models\HajjSeason::where('is_active', 1)->first()->id
                        ?? \App\Models\HajjSeason::orderBy('year', 'desc')->first()->id
                        ?? null));

            $pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
            $toAccountId = 3; // Remittance Account

            foreach ($agents as $index => $agentId) {
                $inputAmount = (float)$agent_amounts[$index];
                $proportion = ($totalAmount > 0) ? ($inputAmount / $totalAmount) : 0;

                $someTax = $proportion * $taxAmount;
                $someRemittance = $proportion * $remittance_tax;
                $someThirdParty = $proportion * $third_party_tax;
                $someOpapTax = $proportion * $opap_tax;

                // Calculate SAR amount and outflow amount based on source account
                if ($request->from_account == 1) {
                    // Collection Account is PKR. Input is PKR.
                    $sarAmount = ($roe > 0) ? ($inputAmount / $roe) : $inputAmount;
                    $outflowAmount = $inputAmount;
                    $outflowCurrency = 'PKR';
                } elseif ($request->from_account == 2) {
                    // USD Account. Input is USD.
                    $sarAmount = $inputAmount * $roe;
                    $outflowAmount = $inputAmount;
                    $outflowCurrency = 'USD';
                } else {
                    $sarAmount = $inputAmount;
                    $outflowAmount = $inputAmount;
                    $outflowCurrency = 'SAR';
                }

                $reasonText = $request->filled('reason') ? $request->reason : 'Munazzam to OPAP Transfer';

                // 1. Create Remittance Debit Transaction for the HGO
                $debitTransaction = new AgentTransaction();
                $debitTransaction->transaction_date = $txDate;
                $debitTransaction->hajj_season_id = $seasonId;
                $debitTransaction->account_id = $request->from_account;
                $debitTransaction->from_account = $toAccountId;
                $debitTransaction->bank_id = $request->bank_id;
                $debitTransaction->user_id = $agentId;
                $debitTransaction->roe = $roe;
                $debitTransaction->opap_tax = $someOpapTax;
                $debitTransaction->amount = $sarAmount;
                $debitTransaction->image = $fileName;
                $debitTransaction->reference_no = $request->reference;
                $debitTransaction->reason = $reasonText;
                $debitTransaction->transaction_type = 'Debit';
                $debitTransaction->tax = $someTax;
                $debitTransaction->third_party = $someThirdParty;
                $debitTransaction->remittance_tax = $someRemittance;
                $debitTransaction->currency = 'SAR';
                $debitTransaction->pop = $pop;
                $debitTransaction->save();

                // 2. Create Collection Account Outflow (Credit) Transaction
                $collectionOutflow = new AgentTransaction();
                $collectionOutflow->transaction_date = $txDate;
                $collectionOutflow->hajj_season_id = $seasonId;
                $collectionOutflow->transaction_id = $debitTransaction->id;
                $collectionOutflow->account_id = $request->from_account;
                $collectionOutflow->from_account = null;
                $collectionOutflow->bank_id = $request->bank_id;
                $collectionOutflow->user_id = $agentId;
                $collectionOutflow->roe = 1;
                $collectionOutflow->currency = $outflowCurrency;
                $collectionOutflow->amount = $outflowAmount;
                $collectionOutflow->transaction_type = 'Credit';
                $collectionOutflow->reason = $reasonText;
                $collectionOutflow->image = $fileName;
                $collectionOutflow->pop = $pop;
                $collectionOutflow->save();

                // 3. Bank Tax, Remittance Tax & Third Party Credit deductions on Munazzam
                $this->createMunazzamTaxEntries(
                    $collectionOutflow,
                    $request,
                    (int) $agentId,
                    (float) $someTax,
                    (float) $someRemittance,
                    (float) $someThirdParty,
                    $txDate,
                    $seasonId,
                    $pop,
                    $fileName,
                    $outflowCurrency
                );

                // 4. OPAP Tax (if any)
                if ($someOpapTax > 0) {
                    $opaptax = new AgentTransaction();
                    $opaptax->transaction_date = $txDate;
                    $opaptax->hajj_season_id = $seasonId;
                    $opaptax->reference_no = null;
                    $opaptax->transaction_id = $debitTransaction->id;
                    $opaptax->account_id = $request->from_account;
                    $opaptax->bank_id = $request->bank_id;
                    $opaptax->reason = 'OPAP Tax';
                    $opaptax->from_account = $toAccountId;
                    $opaptax->amount = $someOpapTax;
                    $opaptax->user_id = $agentId;
                    $opaptax->roe = 1;
                    $opaptax->pop = $pop;
                    $opaptax->transaction_type = 'Credit';
                    $opaptax->currency = 'SAR';
                    $opaptax->remittance_tax = 0;
                    $opaptax->third_party = 0;
                    $opaptax->image = $fileName;
                    $opaptax->save();
                }
            }

            DB::commit();
            UserActivityController::log('Update', "Updated Remittance transaction (Old Ref: {$request->old_reference}, New Ref: {$request->reference})");

            return to_route('account.opap.index')->with('success', 'Transaction updated successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction update failed: ' . $th->getMessage(), ['exception' => $th]);
            return back()->withInput()->with('error', 'An error occurred while updating the transaction: ' . $th->getMessage());
        }
    }
}
