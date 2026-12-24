@extends('account.layout.master')

@section('page_title', 'Bank Report')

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
                    <i class="bx bx-building-house text-primary me-2"></i> Bank Report (PKR)
                </h3>
                <p class="text-muted small mb-0">Hajj Season & Bank-wise PKR balance summary and full bank statement.</p>
            </div>
            <div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="bx bx-printer me-1"></i> Print
                </button>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="card shadow-sm border-0 rounded-4 mb-4 no-print">
            <div class="card-header bg-white p-3 border-bottom">
                <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                    <i class="bx bx-filter-alt text-primary me-2"></i> Filter Bank Report
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('account.banks.report') }}" method="GET" id="bankReportForm">
                    <div class="row g-3 align-items-end">

                        {{-- Hajj Season Filter --}}
                        <div class="col-md-3">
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

                        {{-- Bank Filter --}}
                        <div class="col-md-3">
                            <label for="bank_id" class="form-label fw-semibold text-secondary">Bank</label>
                            <select name="bank_id" id="bank_id" class="form-select rounded-3">
                                <option value="all" {{ $selectedBankId === 'all' || empty($selectedBankId) ? 'selected' : '' }}>
                                    -- All Banks --
                                </option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}"
                                        {{ (string)$selectedBankId === (string)$bank->id ? 'selected' : '' }}>
                                        {{ $bank->name }} ({{ $bank->account_no ?? 'N/A' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Start Date --}}
                        <div class="col-md-2">
                            <label for="start_date" class="form-label fw-semibold text-secondary">From Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control rounded-3" value="{{ $startDate }}">
                        </div>

                        {{-- End Date --}}
                        <div class="col-md-2">
                            <label for="end_date" class="form-label fw-semibold text-secondary">To Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control rounded-3" value="{{ $endDate }}">
                        </div>

                        {{-- Action Buttons --}}
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold w-100">
                                <i class="bx bx-search me-1"></i> Filter
                            </button>
                            <a href="{{ route('account.banks.report') }}" class="btn btn-light rounded-pill px-3" title="Reset">
                                <i class="bx bx-refresh"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Summary Cards (Displays according to selected bank or all banks) --}}
        @php
            $displayBankName = 'All Banks';
            if ($selectedBankId && $selectedBankId !== 'all') {
                $foundBank = $banks->firstWhere('id', (int)$selectedBankId);
                if ($foundBank) {
                    $displayBankName = $foundBank->name;
                }
            }
        @endphp

        <div class="row g-3 mb-4">
            {{-- Total Inflow / Debit --}}
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 text-white p-3" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Total Inflow / Debit ({{ $displayBankName }})</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($cardDebit, 2) }}</h3>
                            <small class="text-white-50">Total amount received in bank</small>
                        </div>
                        <div class="p-3 bg-white bg-opacity-20 rounded-circle text-white">
                            <i class="bx bx-down-arrow-circle bx-md"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Total Outflow / Credit --}}
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 text-white p-3" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Total Outflow / Credit ({{ $displayBankName }})</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($cardCredit, 2) }}</h3>
                            <small class="text-white-50">Total amount paid / transferred</small>
                        </div>
                        <div class="p-3 bg-white bg-opacity-20 rounded-circle text-white">
                            <i class="bx bx-up-arrow-circle bx-md"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Net Bank Balance --}}
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 text-white p-3" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Net Bank Balance ({{ $displayBankName }})</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($cardNetBalance, 2) }}</h3>
                            <small class="text-white-50">Debit minus Credit</small>
                        </div>
                        <div class="p-3 bg-white bg-opacity-20 rounded-circle text-white">
                            <i class="bx bx-wallet bx-md"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bank Summary Table --}}
        <div class="card shadow-sm border-0 rounded-4 mb-4">
            <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                    <i class="bx bx-list-check text-primary me-2"></i> Bank-Wise Balance Summary
                </h5>
                <span class="badge bg-primary-subtle text-primary border border-primary rounded-pill px-3 py-1">
                    {{ $selectedSeason ? $selectedSeason->name : 'All Seasons' }}
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Bank Name</th>
                                <th>Account Number</th>
                                <th>IBAN Number</th>
                                {{-- <th class="text-center">Total Txns</th> --}}
                                <th class="text-end text-success">Total Debit / Received (PKR)</th>
                                <th class="text-end text-danger">Total Credit / Paid (PKR)</th>
                                <th class="text-end text-primary">Net Balance (PKR)</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bankSummary as $bs)
                                <tr class="{{ (string)$selectedBankId === (string)$bs['bank_id'] ? 'table-info' : '' }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="fw-bold text-dark">{{ $bs['bank_name'] }}</span>
                                    </td>
                                    <td>{{ $bs['account_no'] }}</td>
                                    <td>{{ $bs['iban_no'] }}</td>
                                    {{-- <td class="text-center">
                                        <span class="badge bg-secondary rounded-pill px-2 py-1">{{ $bs['count'] }}</span>
                                    </td> --}}
                                    <td class="text-end fw-semibold text-success">
                                        PKR {{ number_format($bs['total_debit'], 2) }}
                                    </td>
                                    <td class="text-end fw-semibold text-danger">
                                        PKR {{ number_format($bs['total_credit'], 2) }}
                                    </td>
                                    <td class="text-end fw-bold {{ $bs['net_balance'] >= 0 ? 'text-primary' : 'text-danger' }}">
                                        PKR {{ number_format($bs['net_balance'], 2) }}
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $isCurrentBank = (string)$selectedBankId === (string)$bs['bank_id'];
                                        @endphp
                                        <a href="{{ route('account.banks.statement', array_filter(['id' => $bs['bank_id'], 'hajj_season_id' => $selectedSeasonId, 'start_date' => $startDate, 'end_date' => $endDate])) }}"
                                           class="btn btn-sm {{ $isCurrentBank ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill px-3" title="View full bank statement">
                                            <i class="bx bx-receipt me-1"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No banks registered.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-dark">
                            <tr class="fw-bold align-middle">
                                <th colspan="4" class="text-end text-white">GRAND TOTAL:</th>
                                <th class="text-end text-white">PKR {{ number_format(collect($bankSummary)->sum('total_debit'), 2) }}</th>
                                <th class="text-end text-white">PKR {{ number_format(collect($bankSummary)->sum('total_credit'), 2) }}</th>
                                <th class="text-end text-white">PKR {{ number_format(collect($bankSummary)->sum('net_balance'), 2) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="alert alert-info border-0 shadow-sm rounded-4 d-flex align-items-center gap-2 no-print">
            <i class="bx bx-info-circle fs-4 text-primary"></i>
            <span>Click the <strong>View</strong> button on any bank above to view its full bank statement and closing balance.</span>
        </div>

    </div>
@endsection


