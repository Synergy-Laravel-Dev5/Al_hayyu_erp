@extends('account.layout.master')

@section('page_title', 'Munazzam Expense Report')

@section('main_section')
    <div class="container-fluid py-2">

        {{-- Top Header Section --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fas fa-file-invoice-dollar text-primary me-2"></i> Munazzam Expense Report
                </h3>
                <p class="text-muted small mb-0">Filtered report for Munazzam Admin users and company expenses.</p>
            </div>
            <div>
                <a href="{{ route('account.munazzam-expenses.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="fas fa-list me-1"></i> View All Expenses
                </a>
                <a href="{{ route('account.munazzam-expenses.create') }}" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class="fas fa-plus me-1"></i> Add Expense
                </a>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="card shadow-sm border-0 rounded-4 mb-4">
            <div class="card-header bg-white p-3 border-bottom">
                <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                    <i class="fas fa-filter text-info me-2"></i> Search & Filter Report
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('account.munazzam-expenses.report') }}" method="GET">
                    <div class="row g-3 align-items-end">

                        {{-- Munazzam User Filter --}}
                        <div class="col-md-3">
                            <label for="user_id" class="form-label fw-semibold text-secondary">Munazzam User</label>
                            <select name="user_id" id="user_id" class="form-select rounded-3">
                                <option value="">-- All Munazzam Users --</option>
                                @foreach ($munazzamUsers as $user)
                                    <option value="{{ $user->id }}"
                                        {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} (Munazzam Admin)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Account Filter --}}
                        <div class="col-md-3">
                            <label for="account_id" class="form-label fw-semibold text-secondary">Bank / Account</label>
                            <select name="account_id" id="account_id" class="form-select rounded-3">
                                <option value="">-- All Banks --</option>
                                @foreach (($accounts ?? $banks ?? \App\Models\Bank::all()) as $bank)
                                    <option value="{{ $bank->id }}"
                                        {{ (request('account_id') == $bank->id || request('bank_id') == $bank->id) ? 'selected' : '' }}>
                                        {{ $bank->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Expense Head Filter --}}
                        <div class="col-md-3">
                            <label for="expense_type" class="form-label fw-semibold text-secondary">Expense Head</label>
                            <select name="expense_type" id="expense_type" class="form-select rounded-3">
                                <option value="">-- All Expense Heads --</option>
                                @foreach ($expenseHeads as $head)
                                    <option value="{{ $head->name }}"
                                        {{ request('expense_type') == $head->name ? 'selected' : '' }}>
                                        {{ $head->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Hajj Season Filter --}}
                        <div class="col-md-2">
                            <label for="hajj_season_id" class="form-label fw-semibold text-secondary">Hajj Season</label>
                            <select name="hajj_season_id" id="hajj_season_id" class="form-select rounded-3">
                                <option value="">-- All Seasons --</option>
                                @foreach ($seasons as $s)
                                    <option value="{{ $s->id }}"
                                        {{ request('hajj_season_id', session('selected_hajj_season_id')) == $s->id ? 'selected' : '' }}>
                                        {{ $s->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Start Date --}}
                        <div class="col-md-2">
                            <label for="start_date" class="form-label fw-semibold text-secondary">Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control rounded-3"
                                value="{{ request('start_date') }}">
                        </div>

                        {{-- End Date --}}
                        <div class="col-md-2">
                            <label for="end_date" class="form-label fw-semibold text-secondary">End Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control rounded-3"
                                value="{{ request('end_date') }}">
                        </div>

                        <div class="col-md-12 d-flex gap-2 justify-content-end mt-3">
                            <a href="{{ route('account.munazzam-expenses.report') }}"
                                class="btn btn-light rounded-pill px-4">Reset</a>
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                                <i class="fas fa-search me-1"></i> Apply Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 bg-primary text-white p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Total Expense (PKR)</div>
                            <h3 class="fw-bold mb-0 text-white">PKR {{ number_format($totalPKR, 2) }}</h3>
                        </div>
                        <div class="p-3 bg-white bg-opacity-10 rounded-circle text-white">
                            <i class="fas fa-money-bill-wave fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 bg-success text-white p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-size-12 fw-bold">Total Expense (SAR)</div>
                            <h3 class="fw-bold mb-0 text-white">SAR {{ number_format($totalSAR, 2) }}</h3>
                        </div>
                        <div class="p-3 bg-white bg-opacity-10 rounded-circle text-white">
                            <i class="fas fa-coins fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Expense Report Table --}}
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-header bg-white p-3 border-bottom">
                <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                    <i class="fas fa-table text-primary me-2"></i> Filtered Munazzam Expense Records (Total:
                    {{ $expenses->count() }})
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="transactionTable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Munazzam User</th>
                                <th>Account</th>
                                <th>Reference No</th>
                                <th>Expense Category</th>
                                <th>Currency</th>
                                <th>Amount</th>
                                <th>ROE</th>
                                <th>Value (PKR)</th>
                                <th>Hajj Season</th>
                                <th>Reason / Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $exp)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">
                                        {{ \Carbon\Carbon::parse($exp->transaction_date)->format('d-m-Y') }}</td>
                                    <td>
                                        <span
                                            class="badge bg-primary-subtle text-primary border border-primary px-3 py-1 rounded-pill">
                                            <i class="fas fa-user-shield me-1"></i>
                                            {{ $exp->user->name ?? 'Munazzam Admin' }}
                                        </span>
                                    </td>
                                    <td>{{ $exp->bank->name ?? 'General' }}</td>
                                    <td class="fw-bold text-dark">{{ $exp->reference_no }}</td>
                                    <td><span
                                            class="badge bg-secondary rounded-pill px-3 py-1">{{ $exp->expense_type ?? 'General' }}</span>
                                    </td>
                                    <td class="fw-bold">{{ $exp->currency }}</td>
                                    <td class="fw-bold text-danger fs-6">
                                        {{ number_format($exp->amount, 2) }}
                                    </td>
                                    <td>{{ number_format($exp->roe, 4) }}</td>
                                    <td class="fw-bold text-dark">
                                        {{ number_format($exp->currency == 'SAR' ? ($exp->amount * $exp->roe) : $exp->amount, 2) }}
                                    </td>
                                    <td>
                                        <span
                                            class="badge bg-info-subtle text-info border border-info px-3 py-1 rounded-pill">
                                            {{ $exp->hajjSeason->name ?? 'Hajj ' . \Carbon\Carbon::parse($exp->transaction_date)->format('Y') }}
                                        </span>
                                    </td>
                                    <td class="small text-muted text-start">{{ $exp->reason ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="text-center text-muted py-5">
                                        <i class="fas fa-search-minus fa-2x mb-2 text-secondary"></i>
                                        <p class="mb-0">No Munazzam Expense records found matching criteria.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
