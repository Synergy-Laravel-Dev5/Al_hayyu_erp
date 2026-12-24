@extends('account.layout.master')

@section('page_title', 'Bank Statement - ' . $bank->name)

@section('main_section')
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .card {
                box-shadow: none !important;
                border: 1px solid #dee2e6 !important;
            }
        }
    </style>

    <div class="container-fluid py-2">

        {{-- Top Header Section --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="bx bx-receipt text-primary me-2"></i> Bank Statement: {{ $bank->name }}
                </h3>
                <div class="text-muted small d-flex flex-wrap gap-3">
                    <span><strong>Account No:</strong> {{ $bank->account_no ?? '-' }}</span>
                    <span><strong>IBAN:</strong> {{ $bank->iban_no ?? '-' }}</span>
                    <span><strong>Season:</strong> {{ $selectedSeason ? $selectedSeason->name : 'All Seasons' }}</span>
                    @if ($startDate || $endDate)
                        <span>
                            <strong>Period:</strong>
                            {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d-m-Y') : 'Start' }}
                            to
                            {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d-m-Y') : 'Present' }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <a href="{{ route('account.banks.report', ['hajj_season_id' => $selectedSeasonId]) }}"
                   class="btn btn-outline-primary rounded-pill px-3">
                    <i class="bx bx-arrow-back me-1"></i> Back to Bank Report
                </a>
                <button onclick="window.print()" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="bx bx-printer me-1"></i> Print Statement
                </button>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="card shadow-sm border-0 rounded-4 mb-4 no-print">
            <div class="card-body p-3">
                <form action="{{ route('account.banks.statement', $bank->id) }}" method="GET">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="hajj_season_id" class="form-label fw-semibold text-secondary">Hajj Season</label>
                            <select name="hajj_season_id" id="hajj_season_id" class="form-select rounded-3">
                                @foreach ($seasons as $s)
                                    <option value="{{ $s->id }}"
                                        {{ (string)$selectedSeasonId === (string)$s->id ? 'selected' : '' }}>
                                        {{ $s->name }} ({{ $s->year }}) {{ $s->is_active ? ' - Active' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="start_date" class="form-label fw-semibold text-secondary">From Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control rounded-3" value="{{ $startDate }}">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label fw-semibold text-secondary">To Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control rounded-3" value="{{ $endDate }}">
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold w-100">
                                <i class="bx bx-search me-1"></i> Filter
                            </button>
                            <a href="{{ route('account.banks.statement', $bank->id) }}" class="btn btn-light rounded-pill px-3" title="Reset">
                                <i class="bx bx-refresh"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Statement Summary Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 text-white p-3" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Total Debit / Inflow</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($totalDebit, 2) }}</h3>
                            <small class="text-white-50">Total amount received in bank</small>
                        </div>
                        <div class="p-3 bg-white bg-opacity-20 rounded-circle text-white">
                            <i class="bx bx-down-arrow-circle bx-md"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 text-white p-3" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Total Credit / Outflow</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($totalCredit, 2) }}</h3>
                            <small class="text-white-50">Total amount paid / transferred</small>
                        </div>
                        <div class="p-3 bg-white bg-opacity-20 rounded-circle text-white">
                            <i class="bx bx-up-arrow-circle bx-md"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 text-white p-3" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Closing / Last Balance</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($closingBalance, 2) }}</h3>
                            <small class="text-white-50">Available statement balance</small>
                        </div>
                        <div class="p-3 bg-white bg-opacity-20 rounded-circle text-white">
                            <i class="bx bx-wallet bx-md"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Full Bank Statement Table --}}
        @php
            $runningBalance = (float) ($openingBalance ?? 0);
            $stmtTotalDebit = 0;
            $stmtTotalCredit = 0;
        @endphp

        <div class="card shadow-sm border-0 rounded-4 mb-4">
            <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                    <i class="bx bx-list-ul text-primary me-2"></i> Full Account Statement ({{ $bank->name }})
                </h5>
                <span class="badge bg-primary-subtle text-primary border border-primary rounded-pill px-3 py-1">
                    {{ $transactions->count() }} Transactions
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th style="width: 110px;">Date</th>
                                <th>Reference No</th>
                                <th>HGO / Client</th>
                                <th>Particulars / Description</th>
                                <th class="text-end text-success">Debit / Inflow (PKR)</th>
                                <th class="text-end text-danger">Credit / Outflow (PKR)</th>
                                <th class="text-end text-primary">Balance (PKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($startDate)
                                <tr class="table-secondary fw-semibold">
                                    <td class="text-center">-</td>
                                    <td>{{ \Carbon\Carbon::parse($startDate)->format('d-m-Y') }}</td>
                                    <td>-</td>
                                    <td>-</td>
                                    <td>Opening Balance (Brought Forward)</td>
                                    <td class="text-end">-</td>
                                    <td class="text-end">-</td>
                                    <td class="text-end fw-bold {{ $runningBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                                        PKR {{ number_format($runningBalance, 2) }}
                                    </td>
                                </tr>
                            @endif

                            @forelse ($transactions as $txn)
                                @php
                                    $amt = (float) $txn->amount;
                                    if ($txn->transaction_type === 'Debit') {
                                        $stmtTotalDebit += $amt;
                                        $runningBalance += $amt;
                                    } else {
                                        $stmtTotalCredit += $amt;
                                        $runningBalance -= $amt;
                                    }
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($txn->transaction_date)->format('d-m-Y') }}</td>
                                    <td>
                                        @if ($txn->reference_no)
                                            <span class="badge bg-light text-dark border font-monospace">{{ $txn->reference_no }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $txn->agent->name ?? 'Bank / Admin' }}</div>
                                        @if ($txn->client)
                                            <small class="text-muted">Client: {{ $txn->client->name }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $txn->reason ?: '-' }}</div>
                                        @if ($txn->remarks)
                                            <small class="text-muted">{{ $txn->remarks }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-success text-nowrap">
                                        @if ($txn->transaction_type === 'Debit')
                                            PKR {{ number_format($amt, 2) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-danger text-nowrap">
                                        @if ($txn->transaction_type === 'Credit')
                                            PKR {{ number_format($amt, 2) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-nowrap {{ $runningBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                                        PKR {{ number_format($runningBalance, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        No PKR transactions found for {{ $bank->name }} in the selected period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-dark">
                            <tr class="fw-bold align-middle">
                                <th colspan="5" class="text-end text-white">STATEMENT TOTAL / LAST BALANCE:</th>
                                <th class="text-end text-white text-nowrap">PKR {{ number_format($stmtTotalDebit, 2) }}</th>
                                <th class="text-end text-white text-nowrap">PKR {{ number_format($stmtTotalCredit, 2) }}</th>
                                <th class="text-end text-warning text-nowrap fs-6">PKR {{ number_format($runningBalance, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Last / Closing Balance Highlight Footer --}}
            <div class="card-footer bg-light p-3 border-top">
                <div class="row g-3 align-items-center">
                    @if ($startDate)
                        <div class="col-md-3 col-6">
                            <small class="text-muted text-uppercase fw-semibold d-block">Opening Balance</small>
                            <span class="fw-bold text-dark fs-6">PKR {{ number_format($openingBalance ?? 0, 2) }}</span>
                        </div>
                    @endif
                    <div class="{{ $startDate ? 'col-md-3' : 'col-md-4' }} col-6">
                        <small class="text-muted text-uppercase fw-semibold d-block">Total Debit (Inflow)</small>
                        <span class="fw-bold text-success fs-6">PKR {{ number_format($stmtTotalDebit, 2) }}</span>
                    </div>
                    <div class="{{ $startDate ? 'col-md-3' : 'col-md-4' }} col-6">
                        <small class="text-muted text-uppercase fw-semibold d-block">Total Credit (Outflow)</small>
                        <span class="fw-bold text-danger fs-6">PKR {{ number_format($stmtTotalCredit, 2) }}</span>
                    </div>
                    <div class="{{ $startDate ? 'col-md-3' : 'col-md-4' }} col-6 text-md-end">
                        <small class="text-muted text-uppercase fw-semibold d-block">Last / Closing Balance</small>
                        <span class="fw-bold fs-5 {{ $runningBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                            PKR {{ number_format($runningBalance, 2) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

