@extends('account.layout.master')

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
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold">Bank Transactions</h3>
                        <div>
                            {{-- <a href="{{ route('account.agent-transactions.create') }}"
                                class="btn btn-primary waves-effect waves-light">
                                <i class="fa fa-plus-circle me-2"></i> Add Transaction
                            </a> --}}
                        </div>
                    </div>
                    <hr>

                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>HGO</th>
                                <th>Account</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Transaction Type</th>
                                <th>Transaction Date</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transactions as $transaction)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $transaction->agent->name }}</td> <!-- Agent relationship -->
                                    <td>{{ $transaction->account->name }}</td> <!-- Agent relationship -->
                                    <td>{{ number_format($transaction->amount, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>{{ $transaction->transaction_type }}</td>
                                    <td>{{ Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') }}</td>
                                    <td>{{ $transaction->reason }}</td>

                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </div>
@endsection
