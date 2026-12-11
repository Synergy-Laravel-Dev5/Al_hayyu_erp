<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Agent;
use App\Models\AgentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AgentController extends Controller
{

    // public function index()
    // {
    //     $agents = AccountUser::where('role_id', 2)->get();
    //     return view('account.agent.index', compact('agents'));
    // }

    public function index()
    {
        $agents = AccountUser::where('role_id', 2)->get();

        foreach ($agents as $agent) {
            $quota = (float) ($agent->quota ?? 0);
            $hajiPerQuota = (int) ($agent->haji_per_quota ?? 1);
            $pricePerHaji = (float) ($agent->price_per_haji ?? 2000);

            $totalHaji = $quota * $hajiPerQuota;
            $totalBalance = $totalHaji * $pricePerHaji;

            $usedAmount = AgentTransaction::where('user_id', $agent->id)
                ->where('currency', 'PKR')
                ->where('transaction_type', 'Debit')
                ->sum('amount');

            $receivedBalance = (float) \App\Models\HgoQuotaPayment::where('user_id', $agent->id)
                ->sum('amount');

            $remainingBalance = max(0, $totalBalance - $receivedBalance);

            $progressPercentage = $totalBalance > 0
                ? ($receivedBalance / $totalBalance) * 100
                : 0;

            $agent->total_haji = $totalHaji;
            $agent->haji_per_quota = $hajiPerQuota;
            $agent->price_per_haji = $pricePerHaji;
            $agent->expected_balance = $totalBalance;
            $agent->receivable_balance = $receivedBalance;
            $agent->remaining_balance = $remainingBalance;
            $agent->progress_percentage = round($progressPercentage, 2);
        }

        return view('account.agent.index', compact('agents'));
    }

    public function showuser()
    {
        $agents = AccountUser::where('role_id', 1)->get();
        return view('account.user.index', compact('agents'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'email', 'unique:account_users,email,NULL,id,deleted_at,NULL'],
            'password'        => ['required', 'string', 'min:3'],
            'account_no'      => ['nullable', 'string'],
            'package_amount'  => ['nullable', 'numeric'],
            'quota'           => ['nullable', 'numeric'],
            'haji_per_quota'  => ['nullable', 'integer', 'min:1'],
            'price_per_haji'  => ['nullable', 'numeric', 'min:0'],
            'mora_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $user = new AccountUser();
            $user->name            = $request->name;
            $user->email           = strtolower(trim($request->email));
            $user->account_no      = $request->account_no;
            $user->password        = Hash::make($request->password);
            $user->package_amount  = null;
            $user->quota           = $request->quota;
            $user->haji_per_quota  = $request->filled('haji_per_quota') ? (int) $request->haji_per_quota : 1;
            $user->price_per_haji  = $request->filled('price_per_haji') ? (float) $request->price_per_haji : 2000.00;
            $user->mora_percentage = $request->filled('mora_percentage') ? (float) $request->mora_percentage : 5.00;
            $user->role_id         = $request->role_id ?? 2;
            $user->status          = $request->status ?? 1;
            $user->user_opap       = $request->user_opap ?? 0;
            $user->wallet_vendor   = $request->wallet_vendor ?? 0;
            $user->vendor_payment  = $request->vendor_payment ?? 0;
            $user->user_role       = $request->user_role ?? 0;
            $user->save();

            // Automatically sync / create corresponding Company in Main ERP if HGO
            if ((int)$user->role_id === 2) {
                \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($user);
            }

            UserActivityController::log('Create', "Added new user/HGO '{$user->name}' (Email: {$user->email}, Role ID: {$user->role_id}, Mora: {$user->mora_percentage}%)");

            return back()->with('success', 'Agent Added Successfully!');
        } catch (\Throwable $th) {
            return back()->with('error', 'Agent Added Failed! → ' . $th->getMessage());
        }
    }

   public function edit($agent)
{
    try {
        $agent = is_numeric($agent) ? AccountUser::findOrFail($agent) : $agent;
        
        // If email contains _deleted_ suffix, remove it before displaying
        if (str_contains($agent->email, '_deleted_')) {
            $agent->email = preg_replace('/_deleted_\d+$/', '', $agent->email);
        }
        
        if ($agent->role_id == 1) {
            return view('account.user.edit', compact('agent'));
        } elseif ($agent->role_id == 2) {
            return view('account.agent.edit', compact('agent'));
        } else {
            return back()->with('error', 'Invalid user role.');
        }
    } catch (\Throwable $th) {
        return back()->with('error', 'Agent Updation Failed! ' . $th->getMessage());
    }
}

    public function update(Request $request, $agent)
    {
        $agent = is_numeric($agent) ? AccountUser::findOrFail($agent) : $agent;

       
$request->validate([
    'name' => ['required'],
    'email' => [
        'required',
        'email',
        Rule::unique('account_users', 'email')
            ->ignore($agent->id)
            ->whereNull('deleted_at'),
    ],
    'password'        => ['nullable', 'string', 'min:3'],
    'quota'           => ['nullable', 'numeric'],
    'haji_per_quota'  => ['nullable', 'integer', 'min:1'],
    'price_per_haji'  => ['nullable', 'numeric', 'min:0'],
    'mora_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
]);

        try {
            $agent->name           = $request->name;
            $agent->account_no     = $request->account_no;
            $agent->email          = strtolower(trim($request->email));
            $agent->package_amount = null;
            $agent->quota          = $request->quota;
            $agent->haji_per_quota = $request->filled('haji_per_quota') ? (int) $request->haji_per_quota : 1;
            $agent->price_per_haji = $request->filled('price_per_haji') ? (float) $request->price_per_haji : 2000.00;

            if ($request->has('mora_percentage')) {
                $newMora = (float) $request->mora_percentage;
                $agent->mora_percentage = $newMora;

                // Automatically sync all existing clients of this HGO to the new percentage
                \App\Models\AccountClient::where('agent_id', $agent->id)
                    ->update([
                        'mora_guarantee' => DB::raw("ROUND(package_amount * ({$newMora} / 100), 2)")
                    ]);
            }

            if ($request->has('status')) {
                $agent->status = $request->status;
            }

            if ($request->has('user_opap')) {
                $agent->user_opap = $request->user_opap;
            }
            if ($request->has('wallet_vendor')) {
                $agent->wallet_vendor = $request->wallet_vendor;
            }
            if ($request->has('vendor_payment')) {
                $agent->vendor_payment = $request->vendor_payment;
            }
            if ($request->has('user_role')) {
                $agent->user_role = $request->user_role;
            }

            if ($request->filled('password') && Auth::guard('account')->user()->role_id == 1) {
                $agent->password = Hash::make($request->password);
            }

            $agent->save();

            // Keep linked Main ERP Company name and quota in sync
            if ((int)$agent->role_id === 2) {
                $linkedCompany = \App\Models\Company::where('account_user_id', $agent->id)->first();
                if ($linkedCompany) {
                    $newAllocated = (int) ($agent->quota ?? 0);
                    $approvedPax = (int) $linkedCompany->bookings()->whereIn('status', ['approved', 'confirmed'])->sum('no_of_pax');
                    $linkedCompany->update([
                        'company_name'    => $agent->name,
                        'allocated_quota' => $newAllocated,
                        'quota'           => max(0, $newAllocated - $approvedPax),
                    ]);
                }
            }

            UserActivityController::log('Update', "Updated user/HGO '{$agent->name}' (ID: {$agent->id}, Mora: {$agent->mora_percentage}%)");

             if ($agent->role_id == 1) {
                return redirect()->route('account.show.user')->with('success', 'User updated successfully!');
            } elseif ($agent->role_id == 2) {
                return redirect()->route('account.agent.list')->with('success', 'HGO updated successfully!');
            } else {
                return back()->with('success', 'User updated successfully!');
            }

        } catch (\Throwable $th) {
            Log::error("Agent Update Failed: " . $th->getMessage());
          
    return back()->with(
        'error',
        'Agent Updation Failed! → ' . $th->getMessage()
    );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($agent)
    {
        try {
            $agent = is_numeric($agent) ? AccountUser::findOrFail($agent) : $agent;
            $agentName = $agent->name;
            $agentId = $agent->id;
            
            // Append _deleted_timestamp to email to free up unique constraint
            $agent->email = $agent->email . '_deleted_' . time();
            $agent->save();

            $agent->delete();
            UserActivityController::log('Delete', "Deleted user/HGO '{$agentName}' (ID: {$agentId})");
            return back()->with('success', 'Agent deleted Successfully!');
        } catch (\Throwable $th) {
            Log::error("Agent Deleted: " . $th->getMessage());
            return back()->with('error', 'Agent Deleted Failed!');
        }
    }

    public function forceDeleteAgent($id)
{
    try {
        $agent = AccountUser::withTrashed()->findOrFail($id);

        $agentName = $agent->name;
        $agentId = $agent->id;

        $agent->forceDelete();

        UserActivityController::log(
            'Force Delete',
            "Permanently deleted user/HGO '{$agentName}' (ID: {$agentId})"
        );

        return back()->with('success', 'Agent permanently deleted successfully.');

    } catch (\Throwable $th) {
        Log::error("Agent Force Delete Failed: " . $th->getMessage());

        return back()->with('error', 'Agent permanent deletion failed!');
    }
}

    public function toggleStatus($id)
    {
        try {
            $user = AccountUser::findOrFail($id);
            $newStatus = ($user->status == 1 || $user->status === null) ? 0 : 1;
            $user->status = $newStatus;
            $user->save();

            $statusLabel = $newStatus == 1 ? 'Active' : 'Inactive';
            UserActivityController::log('Update', "Changed HGO/User status of '{$user->name}' to {$statusLabel}");

            $msg = $newStatus == 1 
                ? "HGO '{$user->name}' has been successfully activated!" 
                : "HGO '{$user->name}' has been deactivated (login disabled).";

            return back()->with('success', $msg);
        } catch (\Throwable $th) {
            return back()->with('error', 'Status update failed: ' . $th->getMessage());
        }
    }

    public function updateMoraPercentage(Request $request, $id)
    {
        try {
            $request->validate([
                'mora_percentage' => 'required|numeric|min:0|max:100',
            ]);

            $agent = AccountUser::findOrFail($id);
            $mora = (float) $request->mora_percentage;
            $agent->mora_percentage = $mora;
            $agent->save();

            UserActivityController::log('Update', "Updated Mora % for HGO '{$agent->name}' (ID: {$agent->id}) to {$mora}%");

            $label = ($mora == 0) ? '0% (Exempt)' : "{$mora}%";
            return back()->with('success', "Mora % for '{$agent->name}' updated successfully to {$label}!");
        } catch (\Throwable $th) {
            Log::error("Update Mora Percentage Failed: " . $th->getMessage());
            return back()->with('error', 'Failed to update Mora %: ' . $th->getMessage());
        }
    }

    public function balanceedit($id)
    {
        try {
            $agent = AccountUser::find($id);
            return view('account.user.balance_edit', compact('agent'));
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }

    public function balanceupdate(Request $request)
    {


        $user = AccountUser::findOrFail($request->id);
        $user->opening_balance += $request->opening_balance;
        $user->remaining_balance += $request->opening_balance;
        $user->save();
        return redirect()->route('account.agents.index')->with('success', 'Balance updated successfully!');
    }

    public function trash()
    {
        $agents = AccountUser::onlyTrashed()->orderBy('deleted_at', 'desc')->get();
        return view('account.user.trash', compact('agents'));
    }

     public function restore($id)
    {
        $agents = AccountUser::onlyTrashed()->findOrFail($id);
        $agents->restore();

        return redirect()->route('account.show.user')->with('success', 'Agent restored successfully!');
    }

        public function agenttrash()
        {
            $agents = AccountUser::onlyTrashed()->where('role_id', 2)->get();
            return view('account.agent.trash', compact('agents'));
        }
public function agentrestore($id)
{
    $agent = AccountUser::withTrashed()->findOrFail($id);
    
     if (str_contains($agent->email, '_deleted_')) {
        $agent->email = preg_replace('/_deleted_\d+$/', '', $agent->email);
    }
    
    $agent->restore();

    return redirect()->route('account.agent.trash')->with('success', 'Agent restored successfully.');
}

        public function revenueManagement(Request $request)
        {
            $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
            $seasonId = $request->input('hajj_season_id') ?? session('selected_hajj_season_id');
            $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

            $agents = AccountUser::where('role_id', 2)->get();

            $totalExpectedRevenue = 0;
            $totalReceivedRevenue = 0;

            foreach ($agents as $agent) {
                $quota = (float) ($agent->quota ?? 0);
                $hajiPerQuota = (int) ($agent->haji_per_quota ?? 1);
                $pricePerHaji = (float) ($agent->price_per_haji ?? 2000);
                $hajis = $quota * $hajiPerQuota;
                $expectedRevenue = $hajis * $pricePerHaji;

                // Calculate actual received (dedicated quota payments)
                $receivedQuery = \App\Models\HgoQuotaPayment::where('user_id', $agent->id);

                if ($selectedSeason) {
                    $receivedQuery->where(function($q) use ($selectedSeason) {
                        $q->where('hajj_season_id', $selectedSeason->id)
                          ->orWhere(function($sub) use ($selectedSeason) {
                              $sub->whereNull('hajj_season_id')
                                  ->whereYear('payment_date', $selectedSeason->year);
                          });
                    });
                }

                $receivedAmount = $receivedQuery->sum('amount');
                $remaining = $expectedRevenue - $receivedAmount;

                $agent->quota = $quota;
                $agent->hajis = $hajis;
                $agent->expected_revenue = $expectedRevenue;
                $agent->received_revenue = $receivedAmount;
                $agent->remaining_revenue = $remaining;

                $totalExpectedRevenue += $expectedRevenue;
                $totalReceivedRevenue += $receivedAmount;
            }

            // Calculate Munazzam Expenses
            $expenseQuery = \App\Models\MunazzamExpense::query();
            if ($selectedSeason) {
                $expenseQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('transaction_date', $selectedSeason->year);
                      });
                });
            }

            $expenses = $expenseQuery->get();
            $totalExpenses = 0;
            foreach ($expenses as $exp) {
                $totalExpenses += ($exp->amount * $exp->roe);
            }

            // Group expenses by type/category for visualization
            $expensesGrouped = \App\Models\MunazzamExpense::query();
            if ($selectedSeason) {
                $expensesGrouped->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('transaction_date', $selectedSeason->year);
                      });
                });
            }
            $expensesGrouped = $expensesGrouped->select('expense_type', \DB::raw('SUM(amount * roe) as total'))
                ->groupBy('expense_type')
                ->get();

            // Fetch recorded quota payments to list with ledger filtering
            $paymentsQuery = \App\Models\HgoQuotaPayment::with(['agent', 'hajjSeason'])->orderBy('payment_date', 'desc');
            if ($selectedSeason) {
                $paymentsQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('payment_date', $selectedSeason->year);
                      });
                });
            }

            $filterAgentId = $request->input('filter_agent_id');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            if ($filterAgentId) {
                $paymentsQuery->where('user_id', $filterAgentId);
            }
            if ($startDate) {
                $paymentsQuery->whereDate('payment_date', '>=', $startDate);
            }
            if ($endDate) {
                $paymentsQuery->whereDate('payment_date', '<=', $endDate);
            }

            $quotaPayments = $paymentsQuery->get();

            $expectedProfit = $totalExpectedRevenue - $totalExpenses;
            $receivedProfit = $totalReceivedRevenue - $totalExpenses;

            $selectedSeasonId = $selectedSeason ? $selectedSeason->id : null;

            return view('account.agent.revenue', compact(
                'agents',
                'seasons',
                'selectedSeasonId',
                'totalExpectedRevenue',
                'totalReceivedRevenue',
                'totalExpenses',
                'expectedProfit',
                'receivedProfit',
                'expensesGrouped'
            ));
        }

        public function quotaPaymentsIndex(Request $request)
        {
            $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
            $seasonId = $request->input('hajj_season_id') ?? session('selected_hajj_season_id');
            $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

            $agents = AccountUser::where('role_id', 2)->get();

            $paymentsQuery = \App\Models\HgoQuotaPayment::with(['agent', 'hajjSeason'])->orderBy('payment_date', 'desc');

            if ($selectedSeason) {
                $paymentsQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('payment_date', $selectedSeason->year);
                      });
                });
            }

            $quotaPayments = $paymentsQuery->get();
            $selectedSeasonId = $selectedSeason ? $selectedSeason->id : null;

            return view('account.agent.quota_payments_index', compact('agents', 'seasons', 'quotaPayments', 'selectedSeasonId'));
        }

        public function updateQuotaPayment(Request $request, $id)
        {
            $payment = \App\Models\HgoQuotaPayment::findOrFail($id);

            $validated = $request->validate([
                'user_id' => 'required|exists:account_users,id',
                'amount' => 'required|numeric|min:0',
                'payment_date' => 'required|date',
                'reference_no' => 'nullable|string|max:255',
                'remarks' => 'nullable|string',
                'hajj_season_id' => 'nullable|exists:hajj_seasons,id',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:20480',
            ]);

            $seasonId = $validated['hajj_season_id'] ?? session('selected_hajj_season_id');
            if (!$seasonId) {
                $activeSeason = \App\Models\HajjSeason::getActiveSeason();
                $seasonId = $activeSeason ? $activeSeason->id : null;
            }

            $fileName = $payment->image;
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move(public_path('assets/agent_transactions'), $fileName);
            }

            $payment->update([
                'user_id' => $validated['user_id'],
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'reference_no' => $validated['reference_no'],
                'remarks' => $validated['remarks'],
                'hajj_season_id' => $seasonId,
                'image' => $fileName,
            ]);

            return back()->with('success', 'Quota Revenue Payment Updated Successfully!');
        }

        public function storeQuotaPayment(Request $request)
        {
            $validated = $request->validate([
                'user_id' => 'required|exists:account_users,id',
                'amount' => 'required|numeric|min:0',
                'payment_date' => 'required|date',
                'reference_no' => 'nullable|string|max:255',
                'remarks' => 'nullable|string',
                'hajj_season_id' => 'nullable|exists:hajj_seasons,id',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:20480',
            ]);

            $seasonId = $validated['hajj_season_id'] ?? session('selected_hajj_season_id');
            if (!$seasonId) {
                $activeSeason = \App\Models\HajjSeason::getActiveSeason();
                $seasonId = $activeSeason ? $activeSeason->id : null;
            }

            $fileName = null;
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move(public_path('assets/agent_transactions'), $fileName);
            }

            \App\Models\HgoQuotaPayment::create([
                'user_id' => $validated['user_id'],
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'reference_no' => $validated['reference_no'],
                'remarks' => $validated['remarks'],
                'hajj_season_id' => $seasonId,
                'image' => $fileName,
            ]);

            return back()->with('success', 'Quota Revenue Payment Recorded Successfully!');
        }

        public function destroyQuotaPayment($id)
        {
            $payment = \App\Models\HgoQuotaPayment::findOrFail($id);
            $payment->delete();

            return back()->with('success', 'Quota Revenue Payment Deleted Successfully!');
        }

        public function quotaLedgerIndex()
        {
            $user = Auth::guard('account')->user();
            if ($user->role_id == 2) {
                $uniqueAgents = AccountUser::where('id', $user->id)->get();
            } else {
                $uniqueAgents = AccountUser::where('role_id', 2)->get();
            }
            $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
            return view('account.quota_ledger.index', compact('uniqueAgents', 'seasons'));
        }

        public function quotaLedgerReport(Request $request)
        {
            $validated = $request->validate([
                'user' => 'required|array',
                'hajj_season_id' => 'nullable|exists:hajj_seasons,id',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
            ]);

            $userId = $validated['user'][0] ?? 0;
            $seasonId = $validated['hajj_season_id'] ?? session('selected_hajj_season_id');
            $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

            $paymentsQuery = \App\Models\HgoQuotaPayment::with(['agent', 'hajjSeason'])->orderBy('payment_date', 'asc');

            if ($userId != 0) {
                $paymentsQuery->where('user_id', $userId);
            }

            if ($selectedSeason) {
                $paymentsQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('payment_date', $selectedSeason->year);
                      });
                });
            }

            $startDate = $validated['start_date'];
            $endDate = $validated['end_date'];

            if ($startDate) {
                $paymentsQuery->whereDate('payment_date', '>=', $startDate);
            }
            if ($endDate) {
                $paymentsQuery->whereDate('payment_date', '<=', $endDate);
            }

            $payments = $paymentsQuery->get();

            $agent = null;
            if ($userId != 0) {
                $agent = AccountUser::find($userId);
                if ($agent) {
                    $quota = (float) ($agent->quota ?? 0);
                    $hajiPerQuota = (int) ($agent->haji_per_quota ?? 1);
                    $pricePerHaji = (float) ($agent->price_per_haji ?? 2000);
                    $hajis = $quota * $hajiPerQuota;
                    $expectedRevenue = $hajis * $pricePerHaji;

                    $totalReceivedQuery = \App\Models\HgoQuotaPayment::where('user_id', $userId);
                    if ($selectedSeason) {
                        $totalReceivedQuery->where(function($q) use ($selectedSeason) {
                            $q->where('hajj_season_id', $selectedSeason->id)
                              ->orWhere(function($sub) use ($selectedSeason) {
                                  $sub->whereNull('hajj_season_id')
                                      ->whereYear('payment_date', $selectedSeason->year);
                              });
                        });
                    }
                    $receivedAmount = $totalReceivedQuery->sum('amount');
                    $remaining = $expectedRevenue - $receivedAmount;

                    $agent->quota = $quota;
                    $agent->hajis = $hajis;
                    $agent->expected_revenue = $expectedRevenue;
                    $agent->received_revenue = $receivedAmount;
                    $agent->remaining_revenue = $remaining;
                }
            } else {
                $agents = AccountUser::where('role_id', 2)->get();
                $totalQuota = 0;
                $totalHajis = 0;
                $totalExpected = 0;
                foreach ($agents as $a) {
                    $q = (float) ($a->quota ?? 0);
                    $hpq = (int) ($a->haji_per_quota ?? 1);
                    $pph = (float) ($a->price_per_haji ?? 2000);
                    $h = $q * $hpq;
                    $totalQuota += $q;
                    $totalHajis += $h;
                    $totalExpected += ($h * $pph);
                }

                $totalReceivedQuery = \App\Models\HgoQuotaPayment::query();
                if ($selectedSeason) {
                    $totalReceivedQuery->where(function($q) use ($selectedSeason) {
                        $q->where('hajj_season_id', $selectedSeason->id)
                          ->orWhere(function($sub) use ($selectedSeason) {
                              $sub->whereNull('hajj_season_id')
                                  ->whereYear('payment_date', $selectedSeason->year);
                          });
                    });
                }
                $receivedAmount = $totalReceivedQuery->sum('amount');
                $remaining = $totalExpected - $receivedAmount;

                $agent = (object)[
                    'name' => 'All HGOs',
                    'quota' => $totalQuota,
                    'hajis' => $totalHajis,
                    'expected_revenue' => $totalExpected,
                    'received_revenue' => $receivedAmount,
                    'remaining_revenue' => $remaining
                ];
            }

            return view('account.quota_ledger.report', compact(
                'payments',
                'agent',
                'selectedSeason',
                'startDate',
                'endDate',
                'userId'
            ));
        }

}
