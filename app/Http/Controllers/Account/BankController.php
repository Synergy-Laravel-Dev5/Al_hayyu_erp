<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Bank;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function index()
    {
        $banks = Bank::all();
        return view('account.banks.index', compact('banks'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:banks,name',
            'account_no' => 'nullable|string|max:255',
            'iban_no' => 'nullable|string|max:255',
        ]);

        $bank = Bank::create($validated);

        UserActivityController::log('Create', "Created Bank Account '{$bank->name}' (ID: {$bank->id})");

        return redirect()->route('account.banks.index')->with('success', 'Bank Account Created Successfully!');
    }

    public function update(Request $request, $id)
    {
        $bank = Bank::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:banks,name,' . $bank->id,
            'account_no' => 'nullable|string|max:255',
            'iban_no' => 'nullable|string|max:255',
        ]);

        $bank->update($validated);

        UserActivityController::log('Update', "Updated Bank Account '{$bank->name}' (ID: {$bank->id})");

        return redirect()->route('account.banks.index')->with('success', 'Bank Account Updated Successfully!');
    }

    public function destroy($id)
    {
        $bank = Bank::findOrFail($id);
        $name = $bank->name;
        $bank->delete();

        UserActivityController::log('Delete', "Deleted Bank Account '{$name}' (ID: {$id})");

        return redirect()->route('account.banks.index')->with('success', 'Bank Account Deleted Successfully!');
    }

    public function report(Request $request)
    {
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $banks = Bank::orderBy('name', 'asc')->get();

        $selectedSeasonId = $this->resolveSeasonId($request, $seasons);
        $selectedBankId = $request->input('bank_id', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $selectedSeason = $selectedSeasonId ? \App\Models\HajjSeason::find($selectedSeasonId) : null;
        $selectedBank = ($selectedBankId && $selectedBankId !== 'all') ? $banks->firstWhere('id', (int)$selectedBankId) : null;

        $statementData = $this->buildBankStatementData(
            $selectedBank?->id,
            $selectedSeason,
            $startDate,
            $endDate
        );

        $transactions = $statementData['transactions'];
        $openingBalance = $statementData['openingBalance'];
        $cardDebit = $statementData['totalDebit'];
        $cardCredit = $statementData['totalCredit'];
        $cardNetBalance = $statementData['closingBalance'];

        // Calculate season transactions for ALL banks for the summary table
        $seasonAllQuery = \App\Models\AgentTransaction::whereNotNull('bank_id')
            ->where('currency', 'PKR')
            ->where('pop', 0);
        $this->applySeasonFilter($seasonAllQuery, $selectedSeason);
        $seasonAllTransactions = $seasonAllQuery->get();

        $bankSummary = [];
        $totalDebitAll = 0;
        $totalCreditAll = 0;

        foreach ($banks as $bank) {
            $bankTxns = $seasonAllTransactions->where('bank_id', $bank->id);
            $debit = $bankTxns->where('transaction_type', 'Debit')->sum('amount');
            $credit = $bankTxns->where('transaction_type', 'Credit')->sum('amount');
            $netBalance = $debit - $credit;

            $totalDebitAll += $debit;
            $totalCreditAll += $credit;

            $bankSummary[] = [
                'bank_id' => $bank->id,
                'bank_name' => $bank->name,
                'account_no' => $bank->account_no ?? '-',
                'iban_no' => $bank->iban_no ?? '-',
                'count' => $bankTxns->count(),
                'total_debit' => $debit,
                'total_credit' => $credit,
                'net_balance' => $netBalance,
            ];
        }

        $totalNetBalance = $totalDebitAll - $totalCreditAll;

        return view('account.banks.report', compact(
            'banks',
            'seasons',
            'selectedSeasonId',
            'selectedSeason',
            'selectedBankId',
            'selectedBank',
            'startDate',
            'endDate',
            'transactions',
            'openingBalance',
            'bankSummary',
            'cardDebit',
            'cardCredit',
            'cardNetBalance',
            'totalDebitAll',
            'totalCreditAll',
            'totalNetBalance'
        ));
    }

    public function statement(Request $request, $id)
    {
        $bank = Bank::findOrFail($id);
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = $this->resolveSeasonId($request, $seasons);
        $selectedSeason = $selectedSeasonId ? \App\Models\HajjSeason::find($selectedSeasonId) : null;
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $statementData = $this->buildBankStatementData($bank->id, $selectedSeason, $startDate, $endDate);

        return view('account.banks.statement', [
            'bank' => $bank,
            'seasons' => $seasons,
            'selectedSeasonId' => $selectedSeasonId,
            'selectedSeason' => $selectedSeason,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'transactions' => $statementData['transactions'],
            'openingBalance' => $statementData['openingBalance'],
            'totalDebit' => $statementData['totalDebit'],
            'totalCredit' => $statementData['totalCredit'],
            'closingBalance' => $statementData['closingBalance'],
        ]);
    }

    private function resolveSeasonId(Request $request, $seasons)
    {
        $defaultSeasonId = session('selected_hajj_season_id')
            ?? (\App\Models\HajjSeason::where('is_active', 1)->value('id') ?? ($seasons->first()->id ?? null));

        return $request->filled('hajj_season_id') ? $request->input('hajj_season_id') : $defaultSeasonId;
    }

    private function applySeasonFilter($query, $selectedSeason): void
    {
        if ($selectedSeason) {
            $query->where(function ($sub) use ($selectedSeason) {
                $sub->where('hajj_season_id', $selectedSeason->id)
                    ->orWhere(function ($s2) use ($selectedSeason) {
                        $s2->whereNull('hajj_season_id')
                            ->whereYear('transaction_date', $selectedSeason->year);
                    });
            });
        }
    }

    private function buildBankStatementData(?int $bankId, $selectedSeason, ?string $startDate, ?string $endDate): array
    {
        $query = \App\Models\AgentTransaction::with(['agent', 'bank', 'hajjSeason', 'client', 'account'])
            ->whereNotNull('bank_id')
            ->where('currency', 'PKR')
            ->where('pop', 0);

        $this->applySeasonFilter($query, $selectedSeason);

        if ($bankId) {
            $query->where('bank_id', $bankId);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('transaction_date', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->whereDate('transaction_date', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }

        $transactions = $query->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $openingBalance = 0;
        if ($bankId && $startDate) {
            $openQuery = \App\Models\AgentTransaction::where('bank_id', $bankId)
                ->where('currency', 'PKR')
                ->where('pop', 0)
                ->whereDate('transaction_date', '<', $startDate);
            $this->applySeasonFilter($openQuery, $selectedSeason);
            $openTxns = $openQuery->get();
            $openingBalance = $openTxns->where('transaction_type', 'Debit')->sum('amount')
                - $openTxns->where('transaction_type', 'Credit')->sum('amount');
        }

        $totalDebit = $transactions->where('transaction_type', 'Debit')->sum('amount');
        $totalCredit = $transactions->where('transaction_type', 'Credit')->sum('amount');
        $closingBalance = $openingBalance + $totalDebit - $totalCredit;

        return [
            'transactions' => $transactions,
            'openingBalance' => $openingBalance,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'closingBalance' => $closingBalance,
        ];
    }

    public function transferIndex()
    {
        $banks = Bank::orderBy('name', 'asc')->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $defaultSeasonId = session('selected_hajj_season_id') ?? (\App\Models\HajjSeason::where('is_active', 1)->value('id') ?? ($seasons->first()->id ?? null));
        $selectedSeason = $defaultSeasonId ? \App\Models\HajjSeason::find($defaultSeasonId) : null;

        // Get transfer transactions paired by reference_no starting with 'B2B-'
        $transferRecords = \App\Models\AgentTransaction::with(['bank', 'hajjSeason'])
            ->where('currency', 'PKR')
            ->where(function($q) {
                $q->where('reference_no', 'like', 'B2B-%')
                  ->orWhere('reason', 'like', 'Bank Transfer%');
            })
            ->where('pop', 0)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy(function($item) {
                return $item->reference_no ?: ('TEMP-' . $item->transaction_date . '-' . $item->amount);
            });

        // Bank balances calculation for the selected season
        $bankBalances = [];
        foreach ($banks as $bank) {
            $q = \App\Models\AgentTransaction::where('bank_id', $bank->id)
                ->where('currency', 'PKR')
                ->where('pop', 0);
            
            if ($selectedSeason) {
                $q->where(function ($sub) use ($selectedSeason) {
                    $sub->where('hajj_season_id', $selectedSeason->id)
                        ->orWhere(function ($s2) use ($selectedSeason) {
                            $s2->whereNull('hajj_season_id')
                               ->whereYear('transaction_date', $selectedSeason->year);
                        });
                });
            }

            $txns = $q->get();
            $debit = $txns->where('transaction_type', 'Debit')->sum('amount');
            $credit = $txns->where('transaction_type', 'Credit')->sum('amount');
            $bankBalances[$bank->id] = $debit - $credit;
        }

        return view('account.banks.transfer', compact('banks', 'seasons', 'defaultSeasonId', 'transferRecords', 'bankBalances'));
    }

    public function transferCreate()
    {
        $banks = Bank::orderBy('name', 'asc')->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $defaultSeasonId = session('selected_hajj_season_id') ?? (\App\Models\HajjSeason::where('is_active', 1)->value('id') ?? ($seasons->first()->id ?? null));
        $selectedSeason = $defaultSeasonId ? \App\Models\HajjSeason::find($defaultSeasonId) : null;

        // Bank balances calculation for the selected season
        $bankBalances = [];
        foreach ($banks as $bank) {
            $q = \App\Models\AgentTransaction::where('bank_id', $bank->id)
                ->where('currency', 'PKR')
                ->where('pop', 0);
            
            if ($selectedSeason) {
                $q->where(function ($sub) use ($selectedSeason) {
                    $sub->where('hajj_season_id', $selectedSeason->id)
                        ->orWhere(function ($s2) use ($selectedSeason) {
                            $s2->whereNull('hajj_season_id')
                               ->whereYear('transaction_date', $selectedSeason->year);
                        });
                });
            }

            $txns = $q->get();
            $debit = $txns->where('transaction_type', 'Debit')->sum('amount');
            $credit = $txns->where('transaction_type', 'Credit')->sum('amount');
            $bankBalances[$bank->id] = $debit - $credit;
        }

        return view('account.banks.transfer_create', compact('banks', 'seasons', 'defaultSeasonId', 'bankBalances'));
    }

    public function transferStore(Request $request)
    {
        $request->validate([
            'from_bank_id' => 'required|exists:banks,id|different:to_bank_id',
            'to_bank_id' => 'required|exists:banks,id',
            'amount' => 'required|numeric|min:1',
            'transaction_date' => 'required|date',
            'file' => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp,jfif,doc,docx|max:204800',
        ], [
            'from_bank_id.different' => 'From Bank and To Bank cannot be the same bank account.',
        ]);

        $fromBank = Bank::findOrFail($request->from_bank_id);
        $toBank = Bank::findOrFail($request->to_bank_id);
        $seasonId = $request->hajj_season_id ?? (session('selected_hajj_season_id') ?? \App\Models\HajjSeason::where('is_active', 1)->value('id'));
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : null;
        $amount = (float) $request->amount;

        // Calculate available balance of From Bank for this season
        $sourceQuery = \App\Models\AgentTransaction::where('bank_id', $fromBank->id)
            ->where('currency', 'PKR')
            ->where('pop', 0);
        if ($selectedSeason) {
            $sourceQuery->where(function ($sub) use ($selectedSeason) {
                $sub->where('hajj_season_id', $selectedSeason->id)
                    ->orWhere(function ($s2) use ($selectedSeason) {
                        $s2->whereNull('hajj_season_id')
                           ->whereYear('transaction_date', $selectedSeason->year);
                    });
            });
        }
        $sourceTxns = $sourceQuery->get();
        $sourceDebit = $sourceTxns->where('transaction_type', 'Debit')->sum('amount');
        $sourceCredit = $sourceTxns->where('transaction_type', 'Credit')->sum('amount');
        $sourceAvailableBalance = $sourceDebit - $sourceCredit;

        if ($sourceAvailableBalance <= 0) {
            return back()->withInput()->with('error', "Cannot transfer! Current balance for {$fromBank->name} is PKR " . number_format($sourceAvailableBalance, 2) . " (Transfer is not allowed on zero or negative balance).");
        }

        if ($amount > $sourceAvailableBalance) {
            return back()->withInput()->with('error', "Transfer amount (PKR " . number_format($amount, 2) . ") exceeds the available source bank balance (PKR " . number_format($sourceAvailableBalance, 2) . ")!");
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $userId = Auth::guard('account')->id(); // Admin ID
            $refNo = 'B2B-' . strtoupper(uniqid());
            $userRemarks = $request->remarks ? ' | Remarks: ' . $request->remarks : '';

            // Handle Proof of Payment file upload
            $fileName = null;
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('assets/agent_transactions'), $fileName);
            }

            // 1. Outflow from Source Bank (Credit)
            \App\Models\AgentTransaction::create([
                'user_id' => $userId,
                'account_id' => 1, // Munazzam PKR
                'bank_id' => $fromBank->id,
                'hajj_season_id' => $seasonId,
                'currency' => 'PKR',
                'transaction_type' => 'Credit',
                'amount' => $amount,
                'roe' => 1,
                'transaction_date' => $request->transaction_date,
                'reason' => 'Bank Transfer Out to ' . $toBank->name . ' (A/C: ' . ($toBank->account_no ?? '-') . ')' . $userRemarks,
                'reference_no' => $refNo,
                'pop' => 0,
                'image' => $fileName,
            ]);

            // 2. Inflow into Destination Bank (Debit)
            \App\Models\AgentTransaction::create([
                'user_id' => $userId,
                'account_id' => 1, // Munazzam PKR
                'bank_id' => $toBank->id,
                'hajj_season_id' => $seasonId,
                'currency' => 'PKR',
                'transaction_type' => 'Debit',
                'amount' => $amount,
                'roe' => 1,
                'transaction_date' => $request->transaction_date,
                'reason' => 'Bank Transfer In from ' . $fromBank->name . ' (A/C: ' . ($fromBank->account_no ?? '-') . ')' . $userRemarks,
                'reference_no' => $refNo,
                'pop' => 0,
                'image' => $fileName,
            ]);

            UserActivityController::log('Create', "Bank to Bank Transfer of PKR " . number_format($amount, 2) . " from {$fromBank->name} to {$toBank->name} (Ref: {$refNo})");

            \Illuminate\Support\Facades\DB::commit();

            return redirect()->route('account.banks.transfer.index')->with('success', "PKR " . number_format($amount, 2) . " successfully transferred from {$fromBank->name} to {$toBank->name}!");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->withInput()->with('error', 'Bank transfer failed: ' . $e->getMessage());
        }
    }

    public function transferDestroy($reference_no)
    {
        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            if (str_starts_with($reference_no, 'TEMP-')) {
                // For temporary reference: TEMP-YYYY-MM-DD-AMOUNT
                $parts = explode('-', $reference_no);
                $date = $parts[1] . '-' . $parts[2] . '-' . $parts[3];
                $amount = $parts[4] ?? 0;

                $records = \App\Models\AgentTransaction::where('currency', 'PKR')
                    ->whereDate('transaction_date', $date)
                    ->where('amount', $amount)
                    ->where('reason', 'like', 'Bank Transfer%')
                    ->get();
            } else {
                $records = \App\Models\AgentTransaction::where('reference_no', $reference_no)
                    ->where('currency', 'PKR')
                    ->get();
            }

            foreach ($records as $rec) {
                if ($rec->image && file_exists(public_path('assets/agent_transactions/' . $rec->image))) {
                    @unlink(public_path('assets/agent_transactions/' . $rec->image));
                }
                $rec->delete();
            }

            UserActivityController::log('Delete', "Reversed Bank to Bank Transfer records (Ref: {$reference_no})");

            \Illuminate\Support\Facades\DB::commit();

            return redirect()->route('account.banks.transfer.index')->with('success', "Transfer record ($reference_no) successfully deleted and bank balances have been reverted.");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->with('error', 'Failed to delete transfer: ' . $e->getMessage());
        }
    }
}


