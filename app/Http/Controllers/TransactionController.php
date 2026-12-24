<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Company;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $package = session('dashboard_package', 'hajj');
        $year    = (int) session('dashboard_year', Carbon::now()->year);

        $query = Transaction::with(['client', 'company', 'booking.persons', 'booking.client', 'booking.company'])
            ->whereHas('booking', function ($q) use ($package, $year) {
                if ($package && $package !== 'all') {
                    $q->where('package_type', $package);
                }
                if ($year) {
                    $q->where(function ($sub) use ($year) {
                        $sub->where('package_year', $year)->orWhereNull('package_year');
                    });
                }
                $q->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                        ->orWhereIn('status', ['approved', 'confirmed']);
                });
            })
            ->latest();

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        $transactions = $query->get();

        $trashQuery = Transaction::onlyTrashed()
            ->whereHas('booking', function ($q) use ($package, $year) {
                if ($package && $package !== 'all') {
                    $q->where('package_type', $package);
                }
                if ($year) {
                    $q->where(function ($sub) use ($year) {
                        $sub->where('package_year', $year)->orWhereNull('package_year');
                    });
                }
                $q->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                        ->orWhereIn('status', ['approved', 'confirmed']);
                });
            });
        if (isCompanyUser()) {
            $trashQuery->where('company_id', getAuthCompanyId());
        }
        $trashCount = $trashQuery->count();

        $clients   = isCompanyUser()
            ? Client::where('status', 'active')->where('company_id', getAuthCompanyId())->orderBy('name')->get()
            : Client::where('status', 'active')->orderBy('name')->get();
        $companies = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::orderBy('company_name')->get();

        $summaryQuery = Transaction::with('client')
            ->confirmed()
            ->whereHas('booking', function ($q) use ($package, $year) {
                if ($package && $package !== 'all') {
                    $q->where('package_type', $package);
                }
                if ($year) {
                    $q->where(function ($sub) use ($year) {
                        $sub->where('package_year', $year)->orWhereNull('package_year');
                    });
                }
                $q->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                        ->orWhereIn('status', ['approved', 'confirmed']);
                });
            });
        if (isCompanyUser()) {
            $summaryQuery->where('company_id', getAuthCompanyId());
        }
        $clientSummary = $summaryQuery
            ->selectRaw('client_id, SUM(amount) as total_paid')
            ->groupBy('client_id')
            ->get();

        return view('transaction.index', compact(
            'transactions',
            'trashCount',
            'clients',
            'companies',
            'clientSummary',
            'package',
            'year'
        ));
    }

    private function authorizeTransactionAccess(Transaction $transaction)
    {
        if (isCompanyUser() && $transaction->company_id != getAuthCompanyId()) {
            abort(403, 'Unauthorized access to this transaction.');
        }
    }

    public function create(Request $request)
    {
        $clients   = isCompanyUser()
            ? Client::where('status', 'active')->where('company_id', getAuthCompanyId())->orderBy('name')->get()
            : Client::where('status', 'active')->orderBy('name')->get();
        $companies = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::orderBy('company_name')->get();
        $bookingsQuery = Booking::with(['client', 'company', 'package', 'persons'])
            ->where(function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            })
            ->latest();
        if (isCompanyUser()) {
            $bookingsQuery->where('company_id', getAuthCompanyId());
        }
        $bookings  = $bookingsQuery->get();
        $preselectedBookingId = $request->booking_id ?? old('booking_id');
        return view('transaction.create', compact('clients', 'companies', 'bookings', 'preselectedBookingId'));
    }

    public function store(Request $request)
    {
        $statusValidation = isCompanyUser() ? 'nullable|in:pending,confirmed,rejected' : 'required|in:pending,confirmed,rejected';

        $request->validate([
            'booking_for'      => 'required|in:client,company',
            'client_id'        => 'required_if:booking_for,client|nullable|exists:clients,id',
            'company_id'       => 'required_if:booking_for,company|nullable|exists:companies,id',
            'booking_id'       => 'required|exists:bookings,id',
            'payment_type'     => 'required|in:cash,bank_transfer,cheque,online',
            'amount'           => 'required|numeric|min:1',
            'payment_date'     => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'proof_of_payment' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            'notes'            => 'nullable|string',
            'status'           => $statusValidation,
        ]);

        if (isCompanyUser()) {
            $bookingFor = 'company';
            $companyId  = getAuthCompanyId();
            $clientId   = null;
            $txnStatus  = 'pending';
        } else {
            $clientId   = $request->booking_for === 'client'  ? $request->client_id  : null;
            $companyId  = $request->booking_for === 'company' ? $request->company_id : null;
            $txnStatus  = $request->status ?: 'confirmed';
        }

        $proofPath = null;

        if ($request->hasFile('proof_of_payment')) {
            $targetDir = public_path('assets/images/transaction_proofs');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            $file      = $request->file('proof_of_payment');
            $ext       = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
            $filename  = time() . '_' . uniqid() . '.' . $ext;
            $file->move($targetDir, $filename);
            $proofPath = $filename;
        }

        $bookingId = $request->booking_id;

        $transaction = Transaction::create([
            'client_id'        => $clientId,
            'company_id'       => $companyId,
            'booking_id'       => $bookingId,
            'payment_type'     => $request->payment_type,
            'amount'           => $request->amount,
            'payment_date'     => $request->payment_date,
            'reference_number' => $request->reference_number,
            'proof_of_payment' => $proofPath,
            'notes'            => $request->notes,
            'status'           => $txnStatus,
        ]);

        if ($transaction->booking_id && $transaction->status === 'confirmed') {
            $this->updateBookingBalance($transaction->booking_id);
        }

        // Auto-sync confirmed transaction to Account Panel ledger
        if ($transaction->status === 'confirmed') {
            \App\Services\LedgerSyncService::syncTransactionToLedger($transaction);
        }

        if (isCompanyUser()) {
            sendAppNotification(
                'New Transaction Pending Approval',
                "Company submitted payment transaction of PKR " . number_format($transaction->amount, 0) . " for approval.",
                route('transaction.index'),
                'warning',
                'mdi-cash-clock',
                true
            );
        }

        logUserActivity(
            'Transaction Created',
            'Amount: PKR ' . number_format($transaction->amount, 0) . ' | Type: ' . $transaction->payment_type . ' | Status: ' . $transaction->status,
            $transaction->id,
            'Transaction',
            $transaction->company_id
        );

        return redirect()->route('transaction.index')
            ->with('success', isCompanyUser() ? 'Transaction submitted successfully! It will be reflected in ledger once approved by Admin.' : 'Transaction added successfully!');
    }

    public function show($id)
    {
        $transaction = Transaction::with(['client', 'company', 'booking.persons', 'booking.client'])->findOrFail($id);
        $this->authorizeTransactionAccess($transaction);
        return view('transaction.show', compact('transaction'));
    }

    public function edit($id)
    {
        $transaction = Transaction::findOrFail($id);
        $this->authorizeTransactionAccess($transaction);
        $clients     = isCompanyUser()
            ? Client::where('status', 'active')->where('company_id', getAuthCompanyId())->orderBy('name')->get()
            : Client::where('status', 'active')->orderBy('name')->get();
        $companies   = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::orderBy('company_name')->get();
        $bookingsQuery = Booking::with(['client', 'company', 'package', 'persons'])
            ->where(function ($q) use ($transaction) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
                if ($transaction->booking_id) {
                    $q->orWhere('id', $transaction->booking_id);
                }
            })
            ->latest();
        if (isCompanyUser()) {
            $bookingsQuery->where('company_id', getAuthCompanyId());
        }
        $bookings    = $bookingsQuery->get();
        return view('transaction.edit', compact('transaction', 'clients', 'companies', 'bookings'));
    }

    public function update(Request $request, $id)
    {
        $transaction = Transaction::findOrFail($id);
        $this->authorizeTransactionAccess($transaction);

        $request->validate([
            'booking_for'      => isCompanyUser() ? 'nullable' : 'required|in:client,company',
            'client_id'        => isCompanyUser() ? 'nullable' : 'required_if:booking_for,client|nullable|exists:clients,id',
            'company_id'       => isCompanyUser() ? 'nullable' : 'required_if:booking_for,company|nullable|exists:companies,id',
            'booking_id'       => 'required|exists:bookings,id',
            'payment_type'     => 'required|in:cash,bank_transfer,cheque,online',
            'amount'           => 'required|numeric|min:1',
            'payment_date'     => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'proof_of_payment' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            'notes'            => 'nullable|string',
            'status'           => isCompanyUser() ? 'nullable|in:pending,confirmed,rejected' : 'required|in:pending,confirmed,rejected',
        ]);

        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $clientId  = null;
            $txnStatus = ($transaction->status === 'confirmed') ? 'confirmed' : 'pending';
        } else {
            $clientId  = $request->booking_for === 'client'  ? $request->client_id  : null;
            $companyId = $request->booking_for === 'company' ? $request->company_id : null;
            $txnStatus = $request->status;
        }

        if ($request->hasFile('proof_of_payment')) {
            $targetDir = public_path('assets/images/transaction_proofs');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            if ($transaction->proof_of_payment) {
                $oldPath = $targetDir . '/' . $transaction->proof_of_payment;
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $file      = $request->file('proof_of_payment');
            $ext       = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
            $filename  = time() . '_' . uniqid() . '.' . $ext;
            $file->move($targetDir, $filename);
            $transaction->proof_of_payment = $filename;
        }

        $bookingId = $request->booking_id;

        $oldBookingId = $transaction->booking_id;

        $transaction->update([
            'client_id'        => $clientId,
            'company_id'       => $companyId,
            'booking_id'       => $bookingId,
            'payment_type'     => $request->payment_type,
            'amount'           => $request->amount,
            'payment_date'     => $request->payment_date,
            'reference_number' => $request->reference_number,
            'notes'            => $request->notes,
            'status'           => $txnStatus,
        ]);

        if ($oldBookingId) {
            $this->updateBookingBalance($oldBookingId);
        }
        if ($bookingId && $bookingId != $oldBookingId) {
            $this->updateBookingBalance($bookingId);
        }

        // Auto-sync to Account Panel ledger
        if ($transaction->status === 'confirmed') {
            \App\Services\LedgerSyncService::syncTransactionToLedger($transaction);
        } else {
            \App\Services\LedgerSyncService::deleteSyncedLedgerEntry($transaction);
        }

        logUserActivity(
            'Transaction Updated',
            'Amount: PKR ' . number_format($transaction->amount, 0) . ' | Type: ' . $transaction->payment_type . ' | Status: ' . $transaction->status,
            $transaction->id,
            'Transaction',
            $transaction->company_id
        );

        return redirect()->route('transaction.index')
            ->with('success', 'Transaction updated successfully!');
    }

    public function destroy($id)
    {
        $transaction = Transaction::findOrFail($id);
        $bookingId   = $transaction->booking_id;

        // Delete from Account Panel ledger
        \App\Services\LedgerSyncService::deleteSyncedLedgerEntry($transaction);

        logUserActivity(
            'Transaction Moved to Trash',
            'Amount: PKR ' . number_format($transaction->amount, 0) . ' | Type: ' . $transaction->payment_type . ' | Status: ' . $transaction->status,
            $transaction->id,
            'Transaction',
            $transaction->company_id
        );

        $transaction->delete();

        if ($bookingId) {
            $this->updateBookingBalance($bookingId);
        }

        return redirect()->route('transaction.index')
            ->with('success', 'Transaction moved to trash.');
    }

    public function trash()
    {
        $query = Transaction::onlyTrashed()
            ->with(['client', 'company', 'booking'])
            ->whereHas('booking', function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            })
            ->latest();
        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }
        $transactions = $query->get();
        return view('transaction.trash', compact('transactions'));
    }

    public function restore($id)
    {
        $transaction = Transaction::onlyTrashed()->findOrFail($id);
        $transaction->restore();

        if ($transaction->booking_id) {
            $this->updateBookingBalance($transaction->booking_id);
        }

        logUserActivity(
            'Transaction Restored',
            'Amount: PKR ' . number_format($transaction->amount, 0) . ' | Type: ' . $transaction->payment_type . ' | Status: ' . $transaction->status,
            $transaction->id,
            'Transaction',
            $transaction->company_id
        );

        return redirect()->route('transaction.index')
            ->with('success', 'Transaction restored successfully.');
    }

    public function ledgerFilter()
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $clients = Client::where('status', 'active')
                ->whereHas('bookings', function ($b) use ($companyId) {
                    $b->where('company_id', $companyId)
                      ->where(function ($q) {
                          $q->where('is_final_approved', 1)
                            ->orWhereIn('status', ['approved', 'confirmed']);
                      });
                })
                ->with(['package', 'bookings' => function ($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->where(function ($sub) {
                          $sub->where('is_final_approved', 1)
                            ->orWhereIn('status', ['approved', 'confirmed']);
                      })
                      ->with('package');
                }])
                ->orderBy('name')
                ->get();

            $approvedBookings = Booking::with(['client', 'persons', 'package', 'company'])
                ->where('company_id', $companyId)
                ->where(function ($q) {
                    $q->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                })
                ->latest()
                ->get();

            return view('transaction.ledger-filter', compact('clients', 'approvedBookings'));
        }

        $clients = Client::where('status', 'active')
            ->whereHas('bookings', function ($b) {
                $b->where(function ($q) {
                    $q->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                });
            })
            ->with(['package', 'bookings' => function ($q) {
                $q->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                })->with('package');
            }])
            ->orderBy('name')
            ->get();

        if ($clients->isEmpty()) {
            $clients = Client::where('status', 'active')
                ->select(['id', 'name', 'package_id'])
                ->with(['package:id,name,package_name', 'bookings:id,client_id,package_id,package_name', 'bookings.package:id,name,package_name'])
                ->orderBy('name')
                ->get();
        }

        $approvedBookings = Booking::with(['client', 'persons', 'package', 'company'])
            ->where(function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            })
            ->latest()
            ->get();

        return view('transaction.ledger-filter', compact('clients', 'approvedBookings'));
    }

    public function ledgerView(Request $request)
    {
        $request->validate([
            'client_id' => 'required',
        ]);

        $clientId      = $request->client_id;
        $bookingId     = $request->booking_id ?? 'all';
        $isCompany     = isCompanyUser();
        $authCompanyId = $isCompany ? getAuthCompanyId() : null;

        if ($clientId === 'all') {
            $approvedBookingsQuery = Booking::where(function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            });

            if ($isCompany) {
                $approvedBookingsQuery->where('company_id', $authCompanyId);
            }

            $query = Transaction::with(['booking', 'client', 'company'])
                ->whereHas('booking', function ($q) use ($isCompany, $authCompanyId) {
                    if ($isCompany) {
                        $q->where('company_id', $authCompanyId);
                    }
                    $q->where(function ($sub) {
                        $sub->where('is_final_approved', 1)
                          ->orWhereIn('status', ['approved', 'confirmed']);
                    });
                });

            if ($isCompany) {
                $query->where('company_id', $authCompanyId);
            }

            if ($bookingId !== 'all' && !empty($bookingId)) {
                $approvedBookingsQuery->where('id', $bookingId);
                $query->where('booking_id', $bookingId);
            }

            if ($request->from_date && $request->to_date) {
                $query->whereBetween('payment_date', [
                    $request->from_date,
                    $request->to_date,
                ]);
            }

            $transactions     = $query->latest()->get();
            $transactionsPaid = (float) $transactions->where('status', 'confirmed')->sum('amount');
            $bookingReceived  = (float) (clone $approvedBookingsQuery)->whereDoesntHave('transactions', function ($t) {
                $t->where('status', 'confirmed');
            })->sum('total_received');
            $totalBooking     = (float) $approvedBookingsQuery->sum('total_amount');
            $totalPaid        = $bookingReceived + $transactionsPaid;
            $balance          = max(0, $totalBooking - $totalPaid);

            $client = (object)[
                'id'     => 'all',
                'name'   => 'All Clients',
                'phone'  => null,
                'email'  => null,
                'status' => 'active',
            ];

            return view('transaction.ledger', compact(
                'client',
                'transactions',
                'totalPaid',
                'totalBooking',
                'balance',
                'bookingReceived',
                'transactionsPaid'
            ));
        }

        if (!Client::where('id', $clientId)->exists()) {
            abort(404);
        }

        $client = Client::findOrFail($clientId);

        $approvedBookingsQuery = Booking::where('client_id', $clientId)
            ->where(function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            });

        if ($isCompany) {
            $approvedBookingsQuery->where('company_id', $authCompanyId);
        }

        $query = Transaction::with('booking')->where('client_id', $clientId)
            ->whereHas('booking', function ($q) use ($isCompany, $authCompanyId) {
                if ($isCompany) {
                    $q->where('company_id', $authCompanyId);
                }
                $q->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                });
            });

        if ($isCompany) {
            $query->where('company_id', $authCompanyId);
        }

        if ($bookingId !== 'all' && !empty($bookingId)) {
            $approvedBookingsQuery->where('id', $bookingId);
            $query->where('booking_id', $bookingId);
        }

        if ($request->from_date && $request->to_date) {
            $query->whereBetween('payment_date', [
                $request->from_date,
                $request->to_date,
            ]);
        }

        $transactions     = $query->latest()->get();
        $transactionsPaid = (float) $transactions->where('status', 'confirmed')->sum('amount');
        $bookingReceived  = (float) (clone $approvedBookingsQuery)->whereDoesntHave('transactions', function ($t) {
            $t->where('status', 'confirmed');
        })->sum('total_received');
        $totalBooking     = (float) $approvedBookingsQuery->sum('total_amount');
        $totalPaid        = $bookingReceived + $transactionsPaid;
        $balance          = max(0, $totalBooking - $totalPaid);

        return view('transaction.ledger', compact(
            'client',
            'transactions',
            'totalPaid',
            'totalBooking',
            'balance',
            'bookingReceived',
            'transactionsPaid'
        ));
    }

    public function invoiceFilter(Request $request)
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $clients = Client::where('status', 'active')
                ->whereHas('bookings', function ($b) use ($companyId) {
                    $b->where('company_id', $companyId);
                })
                ->get();
        } else {
            $clients = Client::where('status', 'active')->get();
        }

        $transactions = collect();

        if ($request->filled('client_id')) {
            $txQuery = Transaction::where('client_id', $request->client_id)
                ->whereHas('booking', function ($q) {
                    $q->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                });
            if (isCompanyUser()) {
                $txQuery->where('company_id', getAuthCompanyId());
            }
            $transactions = $txQuery->latest()->get();
        }

        return view('transaction.invoice-filter', compact('clients', 'transactions'));
    }

    public function companyLedgerFilter()
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $companies = Company::where('id', $companyId)->get();
            $approvedBookings = Booking::with('company')
                ->where('company_id', $companyId)
                ->where(function ($q) {
                    $q->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                })
                ->latest()
                ->get();

            return view('transaction.company-ledger-filter', compact('companies', 'approvedBookings'));
        }
        $companies = Company::orderBy('company_name')->get();

        $approvedBookings = Booking::with('company')
            ->whereNotNull('company_id')
            ->where(function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            })
            ->latest()
            ->get();

        return view('transaction.company-ledger-filter', compact('companies', 'approvedBookings'));
    }

    public function companyLedgerView(Request $request)
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
        } else {
            $request->validate([
                'company_id' => 'required|exists:companies,id',
            ]);
            $companyId = $request->company_id;
        }

        $company   = Company::findOrFail($companyId);
        $bookingId = $request->booking_id ?? 'all';

        $bookingsQuery = Booking::with(['client', 'persons', 'package', 'transactions'])
            ->where('company_id', $companyId)
            ->where(function ($q) {
                $q->where('is_final_approved', 1)
                  ->orWhereIn('status', ['approved', 'confirmed']);
            });

        if ($bookingId !== 'all' && !empty($bookingId)) {
            $bookingsQuery->where('id', $bookingId);
        }

        $bookings = $bookingsQuery->latest()->get();

        $paymentPlanCounts = [
            'full_payment'       => 0,
            'first_installment'  => 0,
            'second_installment' => 0,
            'third_installment'  => 0,
            'pending'            => 0,
        ];

        foreach ($bookings as $b) {
            $bAmount = (float) ($b->total_amount ?? 0);
            $hasConfirmedTxns = $b->transactions->where('status', 'confirmed')->isNotEmpty();
            $bTxPaid = (float) $b->transactions->where('status', 'confirmed')->sum('amount');
            $bDirect = (float) ($b->total_received ?? 0);
            
            $bPaid = $hasConfirmedTxns ? $bTxPaid : $bDirect;
            $bBal  = max(0, $bAmount - $bPaid);

            $b->calculated_received = $bPaid;
            $b->calculated_balance  = $bBal;

            $mode = strtolower(trim($b->payment_mode ?? ''));
            if (($bBal <= 0 && $bAmount > 0) || $mode === 'full payment' || $mode === 'full') {
                $paymentPlanCounts['full_payment']++;
                $b->payment_stage = 'Full Payment';
                $b->payment_badge = 'bg-success';
            } elseif ($bPaid > 0) {
                $ratio = $bAmount > 0 ? ($bPaid / $bAmount) : 0;
                $txCount = $b->transactions->where('status', 'confirmed')->count();
                if ($ratio <= 0.40 || $txCount == 1 || $mode === '1st installment' || $mode === 'first installment') {
                    $paymentPlanCounts['first_installment']++;
                    $b->payment_stage = '1st Payment';
                    $b->payment_badge = 'bg-primary';
                } elseif ($ratio <= 0.75 || $txCount == 2 || $mode === '2nd installment' || $mode === 'second installment') {
                    $paymentPlanCounts['second_installment']++;
                    $b->payment_stage = '2nd Payment';
                    $b->payment_badge = 'bg-warning text-dark';
                } else {
                    $paymentPlanCounts['third_installment']++;
                    $b->payment_stage = '3rd Payment';
                    $b->payment_badge = 'bg-purple text-white';
                }
            } else {
                $paymentPlanCounts['pending']++;
                $b->payment_stage = 'Pending';
                $b->payment_badge = 'bg-secondary';
            }
        }

        $totalBooking  = (float) $bookings->sum('total_amount');
        $totalPax      = (int) $bookings->sum('no_of_pax');
        $bookingsCount = (int) $bookings->count();

        $transactionsQuery = Transaction::with(['booking.client', 'booking.persons', 'client'])
            ->where('company_id', $companyId)
            ->whereHas('booking', function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                });
            });

        if ($bookingId !== 'all' && !empty($bookingId)) {
            $transactionsQuery->where('booking_id', $bookingId);
        }

        if ($request->from_date && $request->to_date) {
            $transactionsQuery->whereBetween('payment_date', [
                $request->from_date,
                $request->to_date,
            ]);
        }

        $transactions     = $transactionsQuery->latest()->get();
        $transactionsPaid = (float) $transactions->where('status', 'confirmed')->sum('amount');

        // Only sum initial direct received for bookings that have NO confirmed transactions in transaction table
        $directBookingsReceived = (float) $bookings->filter(function($b) {
            return $b->transactions->where('status', 'confirmed')->isEmpty();
        })->sum('total_received');

        $bookingReceived = $directBookingsReceived;
        $totalPaid       = $directBookingsReceived + $transactionsPaid;
        $balance         = max(0, $totalBooking - $totalPaid);

        // Map transaction payment order per booking
        $bookingTxnOrders = [];
        $allBookingTxns = Transaction::whereIn('booking_id', $bookings->pluck('id'))
            ->where('status', 'confirmed')
            ->where('company_id', $companyId)
            ->whereHas('booking', function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->where(function ($sub) {
                    $sub->where('is_final_approved', 1)
                      ->orWhereIn('status', ['approved', 'confirmed']);
                });
            })
            ->orderBy('payment_date', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('booking_id');

        foreach ($allBookingTxns as $bId => $txList) {
            $runningAmt = 0;
            $bObj = $bookings->firstWhere('id', $bId);
            $bTot = $bObj ? (float) $bObj->total_amount : 0;
            foreach ($txList as $seq => $txItem) {
                $runningAmt += (float) $txItem->amount;
                $seqIndex = $seq + 1;
                $ordinal = match ($seqIndex) {
                    1 => '1st Payment',
                    2 => '2nd Payment',
                    3 => '3rd Payment',
                    default => "{$seqIndex}th Payment",
                };
                if ($bTot > 0 && $runningAmt >= $bTot) {
                    $ordinal = 'Full Payment';
                }
                $bookingTxnOrders[$txItem->id] = $ordinal;
            }
        }

        return view('transaction.company-ledger', compact(
            'company',
            'bookings',
            'transactions',
            'totalBooking',
            'bookingReceived',
            'transactionsPaid',
            'totalPaid',
            'balance',
            'totalPax',
            'bookingsCount',
            'paymentPlanCounts',
            'bookingTxnOrders'
        ));
    }

    public function invoice($id)
    {
        $transaction = Transaction::with([
            'client',
            'company',
            'booking.hotels',
        ])->findOrFail($id);

        $booking   = $transaction->booking;
        $hotels    = $booking ? $booking->hotels : collect();
        $clientId  = $transaction->client_id;
        $companyId = $transaction->company_id;

        if ($clientId) {
            $totalBooking = Booking::where('client_id', $clientId)->sum('total_amount');

            $totalPaid = Transaction::where('client_id', $clientId)
                ->where('status', 'confirmed')
                ->where(function ($q) use ($transaction) {
                    $q->where('payment_date', '<', $transaction->payment_date)
                        ->orWhere(function ($q2) use ($transaction) {
                            $q2->where('payment_date', '=', $transaction->payment_date)
                                ->where('id', '<=', $transaction->id);
                        });
                })
                ->sum('amount');
        } else {
            $totalBooking = Booking::where('company_id', $companyId)->sum('total_amount');

            $totalPaid = Transaction::where('company_id', $companyId)
                ->where('status', 'confirmed')
                ->where(function ($q) use ($transaction) {
                    $q->where('payment_date', '<', $transaction->payment_date)
                        ->orWhere(function ($q2) use ($transaction) {
                            $q2->where('payment_date', '=', $transaction->payment_date)
                                ->where('id', '<=', $transaction->id);
                        });
                })
                ->sum('amount');
        }

        $balance = $totalBooking - $totalPaid;

        return view('transaction.invoice', compact(
            'transaction',
            'booking',
            'hotels',
            'totalBooking',
            'totalPaid',
            'balance'
        ));
    }

    public function approve($id)
    {
        $transaction = Transaction::findOrFail($id);
        $transaction->update(['status' => 'confirmed']);

        if ($transaction->booking_id) {
            $this->updateBookingBalance($transaction->booking_id);
        }

        // Auto-sync confirmed transaction to Account Panel ledger
        \App\Services\LedgerSyncService::syncTransactionToLedger($transaction);

        logUserActivity(
            'Transaction Approved',
            'Transaction #' . $transaction->id . ' approved. Amount: PKR ' . number_format($transaction->amount, 0),
            $transaction->id,
            'Transaction',
            $transaction->company_id
        );

        if ($transaction->company_id) {
            sendAppNotification(
                'Transaction Approved',
                "Payment transaction of PKR " . number_format($transaction->amount, 0) . " has been approved.",
                route('transaction.show', $transaction->id),
                'success',
                'mdi-check-circle',
                false
            );
        }

        return back()->with('success', 'Transaction approved successfully!');
    }

    public function reject($id)
    {
        $transaction = Transaction::findOrFail($id);
        $transaction->update(['status' => 'rejected']);

        if ($transaction->booking_id) {
            $this->updateBookingBalance($transaction->booking_id);
        }

        // Remove from Account Panel ledger on rejection
        \App\Services\LedgerSyncService::deleteSyncedLedgerEntry($transaction);

        logUserActivity(
            'Transaction Rejected',
            'Transaction #' . $transaction->id . ' rejected. Amount: PKR ' . number_format($transaction->amount, 0),
            $transaction->id,
            'Transaction',
            $transaction->company_id
        );

        if ($transaction->company_id) {
            sendAppNotification(
                'Transaction Rejected',
                "Payment transaction of PKR " . number_format($transaction->amount, 0) . " was rejected.",
                route('transaction.show', $transaction->id),
                'danger',
                'mdi-close-circle',
                false
            );
        }

        return back()->with('success', 'Transaction rejected.');
    }

    private function updateBookingBalance($bookingId)
    {
        if (!$bookingId) return;

        $booking = Booking::find($bookingId);
        if (!$booking) return;

        $hasTxns = Transaction::where('booking_id', $bookingId)->exists();
        $paid = $hasTxns
            ? (float) Transaction::where('booking_id', $bookingId)->where('status', 'confirmed')->sum('amount')
            : (float) ($booking->total_received ?? 0);

        $booking->update([
            'balance' => max(0, $booking->total_amount - $paid),
        ]);
    }
}
