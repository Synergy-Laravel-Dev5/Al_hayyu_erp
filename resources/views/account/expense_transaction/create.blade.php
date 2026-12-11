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

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="card-title fs-4 fw-semibold">Expense Transactions</h3>
        </div>
        <form action="{{ route('account.expense_transaction.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">
                <!-- Transaction Date -->
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Transaction Date</label>
                    <input type="date" name="transaction_date" class="form-control" id="transaction_date" />
                </div>

                <!-- Hajj Season Selection -->
                <div class="col-4 mb-3">
                    <label for="hajj_season_id" class="form-label">Hajj Season</label>
                    <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                        @foreach ($seasons as $season)
                            <option value="{{ $season->id }}" {{ (isset($selectedSeasonId) && $selectedSeasonId == $season->id) || ($season->is_active && !isset($selectedSeasonId)) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Payment Type -->
                <div class="col-4 mb-3">
                    <label class="form-label d-block">Payment Type</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="payment_type" id="radioAccounts" value="accounts" {{ old('payment_type', 'accounts') == 'accounts' ? 'checked' : '' }}>
                        <label class="form-check-label" for="radioAccounts">Accounts</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="payment_type" id="radioCheque" value="cheque" {{ old('payment_type') == 'cheque' ? 'checked' : '' }}>
                        <label class="form-check-label" for="radioCheque">Cheque</label>
                    </div>
                    @error('payment_type') <div class="text-danger mt-1">{{ $message }}</div> @enderror
                </div>

                <!-- Account Dropdown -->
                <div class="col-4 mb-3" id="accountDropdown">
                    <label for="account_id" class="form-label">Account</label>
                    <select name="account_id" class="form-select @error('account_id') is-invalid @enderror" id="account_id">
                        <option value="">Select Account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Cheque No -->
                <div class="col-4 mb-3" id="chequeInput" style="display: none;">
                    <label for="cheque_no" class="form-label">Cheque No</label>
                    <input type="text" name="cheque_no" id="cheque_no" class="form-control" placeholder="Enter Cheque No" value="{{ old('cheque_no') }}">
                </div>

                <!-- Expense Type -->
                <div class="col-4 mb-3">
                    <label for="expense_id" class="form-label">Expense Type</label>
                    <select name="expense_id" class="form-select @error('expense_id') is-invalid @enderror" id="expense_id" required>
                        <option>Select Expense</option>
                        @foreach ($expenses as $expense)
                            <option value="{{ $expense->id }}" {{ old('expense_id') == $expense->id ? 'selected' : '' }}>
                                {{ $expense->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Currency -->
                <div class="col-4 mb-3">
                    <label for="currency" class="form-label">Currency</label>
                    <select name="currency" class="form-select" id="currency">
                        <option value="PKR" selected>PKR</option>
                    </select>
                </div>

                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Total Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control" placeholder="Enter Total Amount" value="{{ old('amount')}}">
                </div>

                <!-- Transaction Type -->
                <div class="col-md-4 mb-3">
                    <label for="transaction_type" class="form-label">Transaction Type</label>
                    <select name="transaction_type" class="form-select" id="transaction_type">
                        <option value="Credit" selected>Credit</option>
                    </select>
                </div>

                <!-- Reference -->
                <div class="col-md-4 mb-3">
                    <label for="reference_no" class="form-label">Reference</label>
                    <input type="text" id="reference_no" name="reference_no" class="form-control @error('reference_no') is-invalid @enderror"
                        placeholder="Reference" value="{{ old('reference_no', $newReference) }}">
                    @error('reference_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <!-- File Upload -->
                <div class="col-4 mb-3">
                    <label for="file" class="form-label">Proof of Payment</label>
                    <input type="file" id="file" name="file" class="form-control">
                    <div class="text-danger">@error('file'){{ $message }}@enderror</div>
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control">{{ old('reason') }}</textarea>
                </div>

                <!-- Agent Rows -->
                <div class="col-12 mb-3" id="agentSection">
                    <label class="form-label">HGO & Amounts</label>
                    <div id="agent-container">
                        <div class="d-flex align-items-center mb-2 agent-row">
                            <select name="agent_id[]" class="form-select me-2 agent-select" style="width: 250px;" required>
                                <option value="">Select HGO</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="agent_amount[]" class="form-control me-2" placeholder="Amount" style="width: 200px;" required>
                            <input type="text" class="form-control me-2 remaining-balance" placeholder="Balance" readonly style="width: 180px;">
                            <button type="button" class="btn btn-outline-danger remove-agent">–</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-primary mt-2" id="add-agent">+ Add HGO</button>
                </div>

                <!-- Submit -->
                <div class="col-12 mb-3 d-flex justify-content-start">
                    <button type="submit" class="btn btn-primary me-2">Add Expense</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById('transaction_date').value = new Date().toISOString().split('T')[0];

    const radioAccounts = document.getElementById("radioAccounts");
    const radioCheque = document.getElementById("radioCheque");
    const chequeInput = document.getElementById("chequeInput");

    function toggleCheque() {
        chequeInput.style.display = radioCheque.checked ? 'block' : 'none';
    }

    radioAccounts.addEventListener('change', toggleCheque);
    radioCheque.addEventListener('change', toggleCheque);
    toggleCheque();

    document.getElementById('add-agent').addEventListener('click', function () {
        const container = document.getElementById('agent-container');
        const newRow = document.createElement('div');
        newRow.classList.add('d-flex', 'align-items-center', 'mb-2', 'agent-row');
        newRow.innerHTML = `
            <select name="agent_id[]" class="form-select me-2 agent-select" style="width: 250px;" required>
                <option value="">Select HGO</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                @endforeach
            </select>
            <input type="text" name="agent_amount[]" class="form-control me-2" placeholder="Amount" style="width: 200px;" required>
            <input type="text" class="form-control me-2 remaining-balance" placeholder="Balance" readonly style="width: 180px;">
            <button type="button" class="btn btn-outline-danger remove-agent">–</button>
        `;
        container.appendChild(newRow);
    });

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-agent')) {
            e.target.closest('.agent-row').remove();
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('agent-select')) {
            const row = e.target.closest('.agent-row');
            const agentId = e.target.value;
            const accountId = document.getElementById('account_id').value;

            if (agentId && accountId) {
                fetch("{{ url('account/get-agent-balance') }}/" + agentId + "/" + accountId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            const balance = parseFloat(data.data.balance).toFixed(2);
                            row.querySelector('.remaining-balance').value = balance;
                            row.querySelector('.remaining-balance').style.color = balance < 0 ? 'red' : 'green';
                        } else {
                            row.querySelector('.remaining-balance').value = 'Error';
                        }
                    }).catch(() => {
                        fetch("{{ url('get-agent-balance') }}/" + agentId + "/" + accountId)
                            .then(r => r.json())
                            .then(d => {
                                if (d.status === 'success') {
                                    const bal = parseFloat(d.data.balance).toFixed(2);
                                    row.querySelector('.remaining-balance').value = bal;
                                    row.querySelector('.remaining-balance').style.color = bal < 0 ? 'red' : 'green';
                                } else {
                                    row.querySelector('.remaining-balance').value = 'Error';
                                }
                            }).catch(() => {
                                row.querySelector('.remaining-balance').value = 'Error';
                            });
                    });
            }
        }
    });
});
</script>
@endsection
