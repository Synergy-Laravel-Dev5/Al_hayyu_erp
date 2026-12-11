@extends('account.layout.master')
@section('page_title', 'Expense Transactions')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h3 class="card-title fs-4 fw-semibold mb-0">Expense Transactions</h3>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#referenceModal">
                                Search by Reference No
                            </button>

                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#dateFilterModal">
                                Search by Date Range
                            </button>

                            @if (request('reference_no') || request('from_date') || request('to_date') || request('agent_id'))
                                <a href="{{ route('account.expense_transaction.show') }}" class="btn btn-outline-danger btn-sm">
                                    Clear Filters
                                </a>
                            @endif

                            <a href="{{ route('account.expense_transaction.create') }}"
                                class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 waves-effect waves-light shadow-sm">
                                <i class="fa fa-plus-circle me-1"></i> Add Transaction
                            </a>
                        </div>
                    </div>

                    <hr>

                    <div class="table-responsive">
                        <table id="transactionTable" class="table table-bordered table-hover align-middle dt-responsive nowrap w-100" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-nowrap">S.No</th>
                                    <th class="text-nowrap">Payment Type</th>
                                    <th class="text-nowrap">Expense Type</th>
                                    <th class="text-nowrap">Account / Cheque No</th>
                                    <th class="text-nowrap">Voucher No</th>
                                    <th class="text-nowrap text-end">Amount</th>
                                    <th class="text-nowrap">Currency</th>
                                    <th class="text-nowrap">Type</th>
                                    <th class="text-nowrap">Date</th>
                                    <th class="text-nowrap">Hajj Season</th>
                                    <th class="text-nowrap">Reason</th>
                                    <th class="text-nowrap text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $transaction)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                {{ $transaction->payment_type == 'accounts' ? 'Bank Account' : ucfirst($transaction->payment_type ?? 'Bank Account') }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-primary">
                                                {{ $transaction->expense->name ?? '-' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($transaction->payment_type == 'accounts')
                                                {{ $transaction->account->name ?? '-' }}
                                            @else
                                                {{ $transaction->cheque_no ?? '-' }}
                                            @endif
                                        </td>
                                        <td class="reference_no">
                                            <code>{{ $transaction->reference_no }}</code>
                                        </td>
                                        <td class="text-end fw-semibold">
                                            {{ number_format((float) str_replace(',', '', $transaction->amount), 2) }}
                                        </td>
                                        <td>{{ $transaction->currency }}</td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                {{ $transaction->transaction_type }}
                                            </span>
                                        </td>
                                        <td>{{ $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('d-m-Y') : '-' }}</td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                {{ $transaction->hajjSeason->name ?? 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="reason-cell"
                                            data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="{{ $transaction->description }}"
                                            data-full-text="{{ $transaction->description }}">
                                            {{ $transaction->description ?: '-' }}
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if(Auth::guard('account')->user()->role_id == 1)
                                                <div class="d-flex align-items-center justify-content-center gap-1 text-nowrap">
                                                    <a href="{{ route('account.expense_transaction.detail', $transaction->id) }}" class="btn btn-sm btn-outline-info py-1 px-2" title="View Transaction">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <form action="{{ route('account.expense_transaction.delete', $transaction->id) }}" method="POST" class="d-inline mb-0 delete-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 btn-delete" title="Delete Transaction">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Reference No -->
    <div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="referenceModalLabel">Search by Reference No</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.expense_transaction.show') }}" method="GET">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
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
    <div class="modal fade" id="dateFilterModal" tabindex="-1" aria-labelledby="dateFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="dateFilterModalLabel">Search by Date Range</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.expense_transaction.show') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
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

@endsection
