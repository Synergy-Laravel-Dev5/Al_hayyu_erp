@extends('account.layout.master')
@section('page_title', 'Munazzam Edit')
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
            <h3 class="card-title fs-4 fw-semibold">Munazzam to Munazzam USD to PKR</h3>
        </div>
        <form action="{{ route('account.munazzam.update', $transaction->id) }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            @method('PUT')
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
                            <option value="{{ $season->id }}" {{ (old('hajj_season_id', $transaction->hajj_season_id ?? $selectedSeasonId) == $season->id) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Account Selection -->
                <div class="col-4 mb-3">
                    <label for="account_id" class="form-label">Account</label>
                    <select name="account_id" class="form-select" id="account_id">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" data-currency="{{ $acc->name }}" {{ (old('account_id', $transaction->account_id ?? $account->id ?? 2) == $acc->id) ? 'selected' : '' }}>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-4 mb-3">
                    <label for="agent_id" class="form-label">Credit To</label>
                    <select name="credit_agent_id" class="form-select" id="agent_id" onchange="updateDebitField()">
                        <option value="">Select Credit Account</option>
                        @if (Auth::guard('account')->user()->role_id == 2)
                            <option value="{{ Auth::guard('account')->user()->id }}"
                                {{ (old('credit_agent_id') == Auth::guard('account')->user()->id || $transaction->user_id == Auth::guard('account')->user()->id) ? 'selected' : '' }}>
                                {{ Auth::guard('account')->user()->name }}
                            </option>
                        @else
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}"
                                    {{ (old('credit_agent_id') == $agent->id || $transaction->user_id == $agent->id) ? 'selected' : '' }}>
                                    {{ $agent->name }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="col-4 mb-3">
                    <label for="debit_agent_id" class="form-label">Debit To</label>
                    <input type="text" name="debit_agent_id" id="debit_agent_id" class="form-control" readonly value="{{ $transaction->agent->name}}">
                </div>

                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Amount USD</label>
                    <input type="text" id="amount" name="amount" class="form-control" placeholder="Enter Amount" value="{{ $transaction->amount}}">
                </div>

                <!-- Rate of Exchange (ROE) -->
                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">Rate of Exchange (ROE)</label>
                    <input type="text" name="roe" id="roe" class="form-control" placeholder="Enter ROE" value="{{ $transaction->munazzam_roe }}">
                </div>

                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">Amount After (ROE) PKR</label>
                    <input type="text" name="after_roe" id="after_roe" class="form-control" placeholder="" value="" readonly>
                </div>


                <div class="col-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Munazzam USD Convert To PKR" class="form-control">{{ $transaction->reason }}</textarea>
                </div>
                <!-- Submit Button -->
                <div class="col-12 mb-3 d-flex justify-content-start">
                    <button type="submit" class="btn btn-primary waves-effect waves-light me-2">Add Transaction</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                </div>

            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('transaction_date').value = today;

        // Format the Amount Field
        document.getElementById('amount').addEventListener('input', function (e) {
            let value = e.target.value.replace(/[^0-9.]/g, ''); // Allow numbers and decimal point
            let parts = value.split('.');
            let integerPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            let decimalPart = parts[1] ? '.' + parts[1] : '';
            e.target.value = integerPart + decimalPart;
        });

        // Calculate Amount After ROE
        function updateAfterRoe() {
            const amount = parseFloat(document.getElementById('amount').value.replace(/,/g, '')) || 0;
            const roe = parseFloat(document.getElementById('roe').value) || 1;
            const afterRoe = amount * roe;
            document.getElementById('after_roe').value = afterRoe.toLocaleString('en-US', { maximumFractionDigits: 2 });
        }

        document.getElementById('roe').addEventListener('input', updateAfterRoe);
        document.getElementById('amount').addEventListener('input', updateAfterRoe);

        // Remove commas before form submission
        document.getElementById('transactionForm').addEventListener('submit', function (e) {
            const amountField = document.getElementById('amount');
            amountField.value = amountField.value.replace(/,/g, ''); // Remove commas
        });
    });
    </script>

<script>
    function updateDebitField() {
        // Get the selected option text
        const creditAgentSelect = document.getElementById('agent_id');
        const selectedAgentText = creditAgentSelect.options[creditAgentSelect.selectedIndex].text;

        // Update the Debit To field with the selected agent name
        const debitAgentInput = document.getElementById('debit_agent_id');
        debitAgentInput.value = selectedAgentText;
    }
</script>
@endsection
