@extends('account.layout.master')
@section('page_title', 'Expense Detail')
@section('main_section')

<div class="card mb-4">
    <div class="card-body">
        <h4 class="card-title fw-bold mb-3">Expense Details</h4>
        <p><strong>Date:</strong> {{ $expenseTransaction->transaction_date }}</p>
        <p><strong>Reference:</strong> {{ $expenseTransaction->reference_no }}</p>
        <p><strong>Amount:</strong> {{ number_format($expenseTransaction->amount) }} {{ $expenseTransaction->currency }}</p>
        <p><strong>Payment Type:</strong> {{ ucfirst($expenseTransaction->payment_type) }}</p>
        @if ($expenseTransaction->cheque_no)
        <p><strong>Cheque No:</strong> {{ $expenseTransaction->cheque_no }}</p>
        @endif
        <p><strong>Transaction Type:</strong> {{ $expenseTransaction->transaction_type }}</p>
        <p><strong>Account:</strong> {{ $expenseTransaction->account->name ?? '-' }}</p>
        <p><strong>Expense Type:</strong> {{ $expenseTransaction->expense->name ?? '-' }}</p>
        <p><strong>Description:</strong> {{ $expenseTransaction->description }}</p>
        @if ($expenseTransaction->image)
            <p><strong>Proof of Payment:</strong> <a href="{{ asset('assets/expense/' . $expenseTransaction->image) }}" target="_blank">View File</a></p>
        @endif
    </div>
</div>

@if ($agentTransactions->count() > 0)
<div class="card">
    <div class="card-body">
        <h4 class="card-title fw-bold mb-3">Linked HGO Transactions</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>HGO</th>
                        <th>Account</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($agentTransactions as $txn)
                        <tr>
                            <td>{{ $txn->transaction_date }}</td>
                            <td>{{ $txn->user->name ?? '-' }}</td>
                            <td>{{ $txn->account->name ?? '-' }}</td>
                            <td>{{ number_format(abs($txn->amount), 2) }}</td>
                            <td>{{ $txn->transaction_type }}</td>
                            <td>{{ $txn->reference_no }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@else
    <div class="alert alert-info">No linked HGO transactions found for this expense.</div>
@endif

@endsection
