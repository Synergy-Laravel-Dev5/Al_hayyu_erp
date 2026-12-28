@extends('account.layout.master')
@section('page_title', 'Client Transactions')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    @php
        $selectedAgentName = '';
        if (request('agent_id') && isset($uniqueAgents)) {
            $selectedUa = $uniqueAgents->firstWhere('user_id', (int) request('agent_id'));
            $selectedAgentName = $selectedUa->agent->name ?? '';
        }
    @endphp

    <div class="row">
        <div class="col-12">
            @if (request('payment_plan'))
                @php
                    $planLabels = [
                        'full_payment' => 'Full Payment',
                        'first_half_payment' => '1st Half Payment',
                        '1st_half_payment' => '1st Half Payment',
                        '1st half payment' => '1st Half Payment',
                        'second_half_payment' => '2nd Half Payment',
                        '2nd_half_payment' => '2nd Half Payment',
                        '2nd half payment' => '2nd Half Payment',
                        'first_installment' => '1st Installment',
                        '1st_installment' => '1st Installment',
                        'second_installment' => '2nd Installment',
                        '2nd_installment' => '2nd Installment',
                        'third_installment' => '3rd Installment',
                        '3rd_installment' => '3rd Installment',
                    ];
                    $currentPlanLabel =
                        $planLabels[strtolower(request('payment_plan'))] ??
                        ucwords(str_replace('_', ' ', request('payment_plan')));
                @endphp
                <div class="alert alert-info d-flex justify-content-between align-items-center mb-3 py-2 px-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-filter text-primary"></i>
                        <span>Filtered by Payment Plan: <strong>{{ $currentPlanLabel }}</strong> ({{ $transactions->total() }}
                            Transactions found)</span>
                    </div>
                    <a href="{{ route('account.client-transactions.index') }}" class="btn btn-sm btn-outline-dark bg-white">
                        <i class="fas fa-times me-1"></i> Clear Filter
                    </a>
                </div>
            @endif

            {{-- Navigation Tabs between HGO & Client Transactions --}}
            <div class="d-flex align-items-center mb-3 gap-2">
                <a href="{{ route('account.agent-transactions.index') }}" class="btn btn-outline-secondary fw-semibold shadow-sm">
                    <i class="fas fa-building me-1"></i> HGO To Munazzam
                </a>
                <a href="{{ route('account.client-transactions.index') }}" class="btn btn-primary fw-bold shadow-sm">
                    <i class="fas fa-users me-1"></i> HGO To Client
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="row">
                            <div class="col-lg-12">
                                <h3 class="card-title fs-4 fw-semibold mb-2">
                                    Client Transactions (HGO To Client)
                                    @if (isset($isRefundTab) && $isRefundTab)
                                        <span class="badge bg-danger ms-2 fs-6"><i class="fas fa-undo me-1"></i> Refunded
                                            Clients</span>
                                    @endif
                                </h3>
                                {{-- Regular vs Refunded Clients Filter Tabs --}}
                                <ul class="nav nav-pills mt-2">
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($isRefundTab) ? 'active fw-bold' : '' }}"
                                            href="{{ route('account.client-transactions.index', array_merge(request()->except('tab', 'page'))) }}">
                                            <i class="fas fa-user-check me-1"></i> Regular Transactions
                                            ({{ $regularCount ?? 0 }})
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link {{ !empty($isRefundTab) ? 'active fw-bold bg-danger text-white' : 'text-danger' }}"
                                            href="{{ route('account.client-transactions.index', array_merge(request()->except('page'), ['tab' => 'refunded'])) }}">
                                            <i class="fas fa-undo me-1"></i> Refunded Clients ({{ $refundedCount ?? 0 }})
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#referenceModal">
                                Search by Reference No
                            </button>

                            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#dateFilterModal">
                                Search by Date Range
                            </button>

                            <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#agentFilterModal">
                                Search by HGO
                            </button>

                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bankFilterModal">
                                Search by Bank
                            </button>

                            @if (request('reference_no') ||
                                    request('from_date') ||
                                    request('agent_id') ||
                                    request('bank_id') ||
                                    request('payment_plan') ||
                                    request('search'))
                                <a href="{{ route('account.client-transactions.index', request('tab') ? ['tab' => request('tab')] : []) }}" class="btn btn-outline-danger">
                                    Clear Filters
                                </a>
                            @endif

                            @if (Auth::guard('account')->user()->user_role == 0)
                                <a href="{{ route('account.client-transactions.create') }}"
                                    class="btn btn-success waves-effect waves-light fw-semibold">
                                    <i class="fa fa-plus-circle me-1"></i> Add Client Transaction
                                </a>
                                <a href="{{ route('account.client-transactions.refund') }}"
                                    class="btn btn-danger waves-effect waves-light fw-semibold">
                                    <i class="fa fa-undo me-1"></i> Refund Client
                                </a>
                            @endif
                        </div>
                    </div>

                    <hr>

                    <div class="table-responsive">
                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Client Name</th>
                                <th>Passport No</th>
                                <th>Application No</th>
                                <th>Payment Plan</th>
                                <th>HGO</th>
                                <th>Account</th>
                                <th>Bank</th>
                                <th>Reference No</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Transaction Type</th>
                                <th>Transaction Date</th>
                                <th>Hajj Season</th>
                                @if (!empty($isRefundTab))
                                    <th>Refund Slip</th>
                                    <th>Original POP</th>
                                @else
                                    <th>Proof of Payment</th>
                                @endif
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $allClientIds = $transactions->pluck('client_id')->unique()->filter();
                                $allClientPaymentsMap = \App\Models\AccountClientPayment::select(['id', 'client_id', 'payment_plan', 'deposit_date', 'file'])
                                    ->whereIn('client_id', $allClientIds)
                                    ->whereNull('deleted_at')
                                    ->where('pop', 0)
                                    ->orderBy('id', 'asc')
                                    ->get()
                                    ->groupBy('client_id');
                                $allClientTrxsMap = \App\Models\AgentTransaction::select(['id', 'client_id', 'transaction_date', 'transaction_type', 'image'])
                                    ->whereIn('client_id', $allClientIds)
                                    ->where('pop', 0)
                                    ->orderBy('id', 'asc')
                                    ->get()
                                    ->groupBy('client_id');
                                $clientDetailDir = public_path('assets/client_detail');
                                $clientDetailFiles = is_dir($clientDetailDir) ? array_flip(scandir($clientDetailDir) ?: []) : [];
                            @endphp
                            @foreach ($transactions as $transaction)
                                @php
                                    if ($transaction->transaction_type == 'Credit') {
                                        if ($transaction->currency == 'PKR') {
                                            $amounts =
                                                $transaction->amount / $transaction->roe -
                                                (float) ($transaction->tax ?? 0) -
                                                (float) ($transaction->remittance_tax ?? 0) -
                                                (float) ($transaction->third_party ?? 0);
                                        } else {
                                            $amounts =
                                                $transaction->amount * $transaction->roe -
                                                (float) ($transaction->tax ?? 0) -
                                                (float) ($transaction->remittance_tax ?? 0) -
                                                (float) ($transaction->third_party ?? 0);
                                        }
                                    } elseif ($transaction->transaction_type == 'Debit') {
                                        $amounts = $transaction->amount * $transaction->roe;
                                    }

                                    $isRefundedTrx =
                                        ($transaction->is_refunded == 1 &&
                                            $transaction->transaction_type == 'Credit') ||
                                        !empty($transaction->client->is_refunded);
                                    if ($isRefundedTrx) {
                                        $planName = 'Refunded';
                                    } else {
                                        $cPayments = (
                                            $allClientPaymentsMap[$transaction->client_id] ?? collect()
                                        )->values();
                                        $cTrxs = ($allClientTrxsMap[$transaction->client_id] ?? collect())->values();
                                        $trxPayment = null;
                                        if (!empty($transaction->reference_no)) {
                                            $trxPayment = $cPayments->firstWhere('order_id', $transaction->reference_no);
                                        }
                                        if (!$trxPayment) {
                                            $txDateStr = substr((string) $transaction->transaction_date, 0, 10);
                                            $txAmtVal = (float) ($amounts ?? $transaction->amount);
                                            $trxPayment = $cPayments->first(function ($p) use ($txDateStr, $txAmtVal) {
                                                return substr((string) $p->deposit_date, 0, 10) === $txDateStr
                                                    && abs((float) $p->deposit_amount - $txAmtVal) < 1;
                                            });
                                        }
                                        if (!$trxPayment) {
                                            $tIndex = $cTrxs->search(function ($t) use ($transaction) {
                                                return $t->id == $transaction->id;
                                            });
                                            $trxPayment = false !== $tIndex ? $cPayments->get($tIndex) : null;
                                        }
                                        $planName =
                                            $trxPayment->payment_plan ?? ($transaction->client->payment_plan ?? '-');
                                    }

                                    // Refund proof slip (uploaded on refund approval/creation)
                                    $refundSlipUrl = $transaction->image
                                        ? asset('assets/agent_transactions/' . $transaction->image)
                                        : null;

                                    // Original proof of payment from regular deposits
                                    $depositTrxs = ($allClientTrxsMap[$transaction->client_id] ?? collect())
                                        ->where('transaction_type', 'Debit')
                                        ->whereNotNull('image');
                                    $depositPayments = (
                                        $allClientPaymentsMap[$transaction->client_id] ?? collect()
                                    )->whereNotNull('file');

                                    // POP File path for regular tab
                                    $popFile = $transaction->image ?? ($trxPayment->file ?? null);
                                    $filePath = null;
                                    if ($transaction->image) {
                                        $filePath = asset('assets/agent_transactions/' . $transaction->image);
                                    } elseif (isset($trxPayment) && $trxPayment->file) {
                                        if (isset($clientDetailFiles[$trxPayment->file])) {
                                            $filePath = asset('assets/client_detail/' . $trxPayment->file);
                                        } else {
                                            $filePath = asset('assets/agent_transactions/' . $trxPayment->file);
                                        }
                                    }
                                @endphp

                                @php
                                    $isTrxRefunded = (!empty($transaction->is_refunded) && (int)$transaction->is_refunded === 1)
                                        || (!empty($transaction->client) && ((int)$transaction->client->is_refunded === 1 || strtolower(trim($transaction->client->payment_plan ?? '')) === 'refunded'));
                                @endphp

                                <tr class="{{ $isTrxRefunded ? 'table-danger' : '' }}" @if($isTrxRefunded) style="background-color: #ffe5e5 !important;" @endif>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="fw-bold text-primary d-inline-block text-truncate"
                                            style="max-width: 140px;" title="{{ $transaction->client->name ?? '-' }}">
                                            {{ $transaction->client->name ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ $transaction->client->passport_no ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->client->application_no ?? '-' }}</td>
                                    <td>
                                        @if ($planName && $planName !== '-')
                                            @php
                                                $planLower = strtolower(trim($planName));
                                                $badgeClass = 'bg-secondary';
                                                if (str_contains($planLower, 'refund')) {
                                                    $badgeClass = 'bg-danger text-white';
                                                } elseif (str_contains($planLower, 'full')) {
                                                    $badgeClass = 'bg-success';
                                                } elseif (
                                                    str_contains($planLower, '1st') ||
                                                    str_contains($planLower, 'first')
                                                ) {
                                                    $badgeClass = 'bg-primary';
                                                } elseif (
                                                    str_contains($planLower, '2nd') ||
                                                    str_contains($planLower, 'second')
                                                ) {
                                                    $badgeClass = 'bg-warning text-dark';
                                                } elseif (
                                                    str_contains($planLower, '3rd') ||
                                                    str_contains($planLower, 'third')
                                                ) {
                                                    $badgeClass = 'bg-purple text-white';
                                                }
                                            @endphp
                                            <span class="badge {{ $badgeClass }}"
                                                style="{{ $badgeClass === 'bg-purple text-white' ? 'background-color: #6f42c1 !important;' : '' }}">{{ $planName }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 120px;"
                                            title="{{ $transaction->agent->name ?? 'Bank Account' }}">
                                            {{ $transaction->agent->name ?? 'Bank Account' }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet' }}</td>
                                    <td>{{ $transaction->bank->name ?? 'N/A' }}</td>
                                    <td class="reference_no">{{ $transaction->reference_no }}</td>
                                    <td class="fw-semibold">{{ number_format($amounts, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>
                                        <span
                                            class="badge {{ $transaction->transaction_type == 'Debit' ? 'bg-danger' : 'bg-success' }}">
                                            {{ $transaction->transaction_type }}
                                        </span>
                                        @if ($transaction->is_refunded == 1)
                                            <span class="badge bg-warning text-dark ms-1" title="Refund Entry">
                                                <i class="fas fa-undo"></i> Refund
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d-m-Y') }}</td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                                            {{ $transaction->hajjSeason->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    @if (!empty($isRefundTab))
                                        <!-- 1. Refund Slip Column -->
                                        <td>
                                            @if ($refundSlipUrl)
                                                <a href="{{ $refundSlipUrl }}" target="_blank"
                                                    class="btn btn-sm btn-outline-danger" title="View Refund Proof Slip">
                                                    <i class="fas fa-file-invoice-dollar me-1"></i> Refund Slip
                                                </a>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <!-- 2. Original POP Column (Payment Proofs from Paid Deposits) -->
                                        <td>
                                            @php
                                                // Find original POPs from debit transactions or client payments
                                                $origFiles = collect();
                                                foreach ($depositTrxs as $dTrx) {
                                                    $origFiles->push([
                                                        'name' => 'Trx #' . $dTrx->id,
                                                        'url' => asset(
                                                            'assets/agent_transactions/' . $dTrx->image,
                                                        ),
                                                    ]);
                                                }
                                                foreach ($depositPayments as $dPay) {
                                                    $pPath = isset($clientDetailFiles[$dPay->file])
                                                        ? asset('assets/client_detail/' . $dPay->file)
                                                        : asset('assets/agent_transactions/' . $dPay->file);
                                                    $origFiles->push([
                                                        'name' => 'Pay #' . $dPay->id,
                                                        'url' => $pPath,
                                                    ]);
                                                }
                                                $origFiles = $origFiles->unique('url');
                                            @endphp

                                            @if ($origFiles->isNotEmpty())
                                                @if ($origFiles->count() == 1)
                                                    <a href="{{ $origFiles->first()['url'] }}" target="_blank"
                                                        class="btn btn-sm btn-outline-primary"
                                                        title="View Original Payment Proof">
                                                        <i class="fas fa-file-invoice me-1"></i> View POP
                                                    </a>
                                                @else
                                                    <div class="dropdown d-inline">
                                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle"
                                                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-images me-1"></i> {{ $origFiles->count() }}
                                                            POPs
                                                        </button>
                                                        <ul class="dropdown-menu shadow">
                                                            @foreach ($origFiles as $f)
                                                                <li>
                                                                    <a class="dropdown-item" href="{{ $f['url'] }}"
                                                                        target="_blank">
                                                                        <i
                                                                            class="fas fa-external-link-alt me-1 text-primary"></i>
                                                                        {{ $f['name'] }}
                                                                    </a>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    @else
                                        <td>
                                            @if ($filePath)
                                                <a href="{{ $filePath }}" target="_blank"
                                                    class="btn btn-sm btn-outline-primary" title="View Proof of Payment">
                                                    <i class="fas fa-file-invoice me-1"></i> View POP
                                                </a>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td>
                                        @if (Auth::guard('account')->user()->role_id == 1)
                                            <form action="{{ route('account.agent-transactions.destroy', $transaction->id) }}"
                                                method="POST" class="d-inline delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm delete-btn"
                                                    title="Delete"
                                                    onclick="return confirm('Are you sure you want to delete this client transaction?');">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if (Auth::guard('account')->user()->role_id != 2)
                                            <a href="{{ route('account.client-transactions.edit', $transaction->id) }}"
                                                class="btn btn-sm btn-success" title="Edit Transaction">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('account.agent-transactions.detail', $transaction->id) }}"
                                            class="btn btn-sm btn-info" title="View Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                        <div class="text-muted small">
                            @if ($transactions->total() > 0)
                                Showing {{ $transactions->firstItem() }} to {{ $transactions->lastItem() }} of {{ $transactions->total() }} entries
                            @else
                                Showing 0 entries
                            @endif
                        </div>
                        <div>
                            {{ $transactions->links('pagination::bootstrap-5') }}
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Reference No -->
    <div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="referenceModalLabel">Search by Reference No</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.client-transactions.index') }}" method="GET">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="reference_no_input" class="form-label">Reference No</label>
                            <input type="text" class="form-control" id="reference_no_input" name="reference_no"
                                value="{{ request('reference_no') }}" placeholder="Enter Reference No">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Date Range -->
    <div class="modal fade" id="dateFilterModal" tabindex="-1" aria-labelledby="dateFilterModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="dateFilterModalLabel">Search by Date Range</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.client-transactions.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="from_date" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="from_date" name="from_date"
                                value="{{ request('from_date') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="to_date" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="to_date" name="to_date"
                                value="{{ request('to_date') }}" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Agent Filter -->
    <div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="agentFilterModalLabel">Search by HGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.client-transactions.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="agent_id" class="form-label">Select HGO</label>
                            <select name="agent_id" id="agent_id_filter" class="form-select select2">
                                <option value="">Select HGO</option>
                                @foreach ($uniqueAgents as $ua)
                                    @if ($ua->agent)
                                        <option value="{{ $ua->user_id }}"
                                            {{ request('agent_id') == $ua->user_id ? 'selected' : '' }}>
                                            {{ $ua->agent->name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Bank Filter -->
    <div class="modal fade" id="bankFilterModal" tabindex="-1" aria-labelledby="bankFilterModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bankFilterModalLabel">Search by Bank</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.client-transactions.index') }}" method="GET">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="bank_id_filter" class="form-label">Select Bank</label>
                            <select name="bank_id" id="bank_id_filter" class="form-select select2">
                                <option value="">Select Bank</option>
                                @foreach (\App\Models\Bank::all() as $bank)
                                    <option value="{{ $bank->id }}"
                                        {{ request('bank_id') == $bank->id ? 'selected' : '' }}>
                                        {{ $bank->name }} ({{ $bank->account_no }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        #datatable_wrapper .dataTables_paginate,
        #datatable_wrapper .dataTables_info {
            display: none !important;
        }
    </style>

    <script>
        $(document).ready(function() {
            var currentSearch = @json(request('search', ''));
            var currentPerPage = {{ (int) request('per_page', 50) }};
            var timer = null;

            function bindServerSearch() {
                var $input = $('#datatable_filter input');
                if (!$input.length) return false;

                if ($.fn.DataTable.isDataTable('#datatable')) {
                    var dt = $('#datatable').DataTable();
                    dt.page.len(-1).draw(false);
                }

                var $lenSelect = $('#datatable_length select');
                if ($lenSelect.length) {
                    if (!$lenSelect.find('option[value="200"]').length) {
                        $lenSelect.append('<option value="200">200</option>');
                    }
                    $lenSelect.val(String(currentPerPage));
                    $lenSelect.off('change.dt').on('change.srv', function() {
                        var url = new URL(window.location.href);
                        url.searchParams.set('per_page', $(this).val());
                        url.searchParams.delete('page');
                        window.location.href = url.toString();
                    });
                }

                if (currentSearch) {
                    $input.val(currentSearch);
                }

                $input.off('.dt').on('keydown.srv', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(timer);
                        submitSearch($(this).val());
                    }
                }).on('input.srv', function() {
                    var val = $(this).val();
                    clearTimeout(timer);
                    timer = setTimeout(function() {
                        if (val.trim().length >= 2 || (val.trim() === '' && currentSearch !== '')) {
                            submitSearch(val);
                        }
                    }, 650);
                });
                return true;
            }

            function submitSearch(val) {
                var url = new URL(window.location.href);
                val = (val || '').trim();
                if (val) {
                    url.searchParams.set('search', val);
                } else {
                    url.searchParams.delete('search');
                }
                url.searchParams.delete('page');
                if (url.toString() !== window.location.href) {
                    window.location.href = url.toString();
                }
            }

            if (!bindServerSearch()) {
                setTimeout(bindServerSearch, 300);
            }
        });
    </script>
@endsection
