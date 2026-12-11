@extends('account.layout.master')
@section('page_title', 'Update Expense Transactions')
@section('main_section')
<div class="card">
    <div class="card-body">
        <h3 class="card-title fs-4 fw-semibold">Update Expense Transactions</h3>
        <form action="{{ url('expense_transaction/update', $expenseTransaction->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Date</label>
                    <input type="date" name="transaction_date" class="form-control" value="{{ $expenseTransaction->transaction_date }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label>Reference</label>
                    <input type="text" name="reference_no" class="form-control" value="{{ $expenseTransaction->reference_no }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label>Amount</label>
                    <input type="text" name="amount" class="form-control" value="{{ $expenseTransaction->amount }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label>Payment Type</label><br>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="payment_type" value="accounts" id="radioAccounts" {{ $expenseTransaction->payment_type == 'accounts' ? 'checked' : '' }}>
                        <label class="form-check-label" for="radioAccounts">Accounts</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="payment_type" value="cheque" id="radioCheque" {{ $expenseTransaction->payment_type == 'cheque' ? 'checked' : '' }}>
                        <label class="form-check-label" for="radioCheque">Cheque</label>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Account</label>
                    <select name="account_id" class="form-select">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" {{ $account->id == $expenseTransaction->account_id ? 'selected' : '' }}>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 mb-3" id="chequeInput" style="{{ $expenseTransaction->payment_type == 'cheque' ? '' : 'display:none' }}">
                    <label>Cheque No</label>
                    <input type="text" name="cheque_no" class="form-control" value="{{ $expenseTransaction->cheque_no }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label>HGO</label>
                    <select name="agent_id" class="form-select">
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" {{ $agent->id == $expenseTransaction->agent_id ? 'selected' : '' }}>
                                {{ $agent->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Expense Type</label>
                    <select name="expense_id" class="form-select">
                        @foreach ($expenses as $expense)
                            <option value="{{ $expense->id }}" {{ $expense->id == $expenseTransaction->expense_id ? 'selected' : '' }}>
                                {{ $expense->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Currency</label>
                    <select name="currency" class="form-select">
                        <option value="PKR" {{ $expenseTransaction->currency == 'PKR' ? 'selected' : '' }}>PKR</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Transaction Type</label>
                    <select name="transaction_type" class="form-select">
                        <option value="Debit" {{ $expenseTransaction->transaction_type == 'Debit' ? 'selected' : '' }}>Debit</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Proof of Payment</label>
                    <input type="file" name="file" class="form-control">
                    @if ($expenseTransaction->image)
                        <a href="{{ asset('assets/expense/' . $expenseTransaction->image) }}" target="_blank">View Uploaded</a>
                    @endif
                </div>
                <div class="col-md-12 mb-3">
                    <label>Description</label>
                    <textarea name="reason" class="form-control">{{ $expenseTransaction->description }}</textarea>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const radioAccounts = document.getElementById("radioAccounts");
        const radioCheque = document.getElementById("radioCheque");
        const chequeInput = document.getElementById("chequeInput");

        function toggleChequeField() {
            chequeInput.style.display = radioCheque.checked ? 'block' : 'none';
        }

        radioAccounts.addEventListener("change", toggleChequeField);
        radioCheque.addEventListener("change", toggleChequeField);
        toggleChequeField();
    });
</script>
@endsection
