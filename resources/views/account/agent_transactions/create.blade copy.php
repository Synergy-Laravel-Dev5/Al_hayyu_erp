@extends('layout.master')
@section('page_title', 'Agent Transaction Create')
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
            <h3 class="card-title fs-4 fw-semibold">Agent Transactions</h3>
        </div>
        <form action="{{ url('agent-transactions/store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">
                <!-- Transaction Date -->
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Transaction Date</label>
                    <input type="date" name="transaction_date" class="form-control" id="transaction_date" />
                </div>
                <div class="col-4 mb-3">
                    <label for="agent_id" class="form-label">Agent</label>
                    <select name="agent_id" class="form-select" id="agent_id">
                        @if (Auth::user()->role_id == 2)
                            <option value="{{ Auth::user()->id }}">{{ Auth::user()->name }}</option>
                        @else
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>


                <!-- Account Selection -->
                <div class="col-4 mb-3">
                    <label for="account_id" class="form-label">Account</label>
                    <select name="account_id" class="form-select" id="account_id">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" data-currency="{{ $account->name }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
            <!-- Currency -->
            <div class="col-4 mb-3">
                <label for="currency" class="form-label">Currency</label>
                <select name="currency" class="form-select" id="currency">
                    <option value="">Select Currency</option>
                    <option value="PKR" {{ old('currency') == 'PKR' ? 'selected' : '' }}>PKR</option>
                    <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                </select>
            </div>


                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control" placeholder="Enter Amount" value="{{ old('amount')}}">
                </div>

                <!-- Rate of Exchange (ROE) -->
                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">Rate of Exchange (ROE)</label>
                    <input type="text" name="roe" id="roe" class="form-control" placeholder="Enter ROE" value="1">
                </div>

               <!-- Tax/Bank Charges -->
            <div class="col-md-4 col-sm-4 mb-3">
                <label for="tax" class="form-label">Tax/Bank Charges (PKR)</label>
                <input type="text" id="tax" name="tax" class="form-control" placeholder="Tax/Bank Charges" value="{{ old('tax', 0) }}">
            </div>

            <!-- Remittance Charges -->
            <div class="col-md-4 col-sm-4 mb-3">
                <label for="remittence_tax" class="form-label">Remittance Charges</label>
                <input type="text" id="remittence_tax" name="remittence_tax" class="form-control" placeholder="Remittance Tax" value="{{ old('remittence_tax', 0) }}">
            </div>

            <!-- Third Party Charges -->
            <div class="col-md-4 col-sm-4 mb-3">
                <label for="third_tax" class="form-label">Third Party Charges</label>
                <input type="text" id="third_tax" name="third_tax" class="form-control" placeholder="Third Party" value="{{ old('third_tax', 0) }}">
            </div>

                 <!-- Transaction Type -->
                <div class="col-md-4 col-sm-6 mb-3">
                    <label for="transaction_type" class="form-label">Transaction Type</label>
                    <select name="transaction_type" class="form-select" id="transaction_type">
                        <option value="">Select Transaction</option>
                        <option value="Debit" {{ old('transaction_type') == 'Debit' ? 'selected' : '' }}>Debit</option>
                        <option value="Credit" {{ old('transaction_type') == 'Credit' ? 'selected' : '' }}>Credit</option>
                    </select>
                </div>

                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Refrence</label>
                    <input type="text" id="refrence" name="refrence" class="form-control" placeholder="Tax/Bank Charges" value="{{ old('refrence', $newReference) }}">
                </div>
                  <!-- Client Name -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="client_name" class="form-label">Client Name</label>
                        <input type="text" id="client_name" name="client_name" class="form-control"
                            placeholder="Enter Client Name" value="{{ old('client_name') }}">
                    </div>

                    <!-- Application Number -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="application_no" class="form-label">Application Number</label>
                        <input type="text" id="application_no" name="application_no" class="form-control"
                            placeholder="Enter Application Number" value="{{ old('application_no') }}">
                    </div>

                    <!-- Package Amount -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="package_amount" class="form-label">Package Amount</label>
                        <input type="text" id="package_amount" name="package_amount" class="form-control"
                            placeholder="Enter Package Amount" value="{{ old('package_amount') }}">
                    </div>

                    <!-- Refund Amount -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="refund_amount" class="form-label">Refund Amount</label>
                        <input type="text" id="refund_amount" name="refund_amount" class="form-control"
                            placeholder="Enter Refund Amount" value="{{ old('refund_amount') }}">
                    </div>

                    <!-- Balance -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="balance" class="form-label">Balance</label>
                        <input type="text" id="balance" name="balance" class="form-control"
                            placeholder="Enter Balance" value="{{ old('balance') }}">
                    </div>

                <!-- Proof of Payment -->
                <div class="col-4 mb-3">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control">
                    <div class="text-danger">@error('file'){{ $message }}
                    @enderror</div>
                </div>

                     <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control">{{ old('reason') }}</textarea>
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
$(document).ready(function() {
    function updateROEField() {
        const selectedAccount = $('#account_id').find(':selected').data('currency');
        const selectedCurrency = $('#currency').val();
        const roeInput = $('#roe');

        // If both account and currency are USD OR both are PKR, set ROE to 1
        if ((selectedAccount && selectedAccount.includes('USD') && selectedCurrency === 'USD') ||
            (selectedAccount && selectedAccount.includes('PKR') && selectedCurrency === 'PKR')) {
            roeInput.val(1);
            roeInput.prop('readonly', true);
        } else {
            roeInput.prop('readonly', false);
            roeInput.val('');
        }
    }

    // Trigger on account and currency change
    $('#account_id, #currency').on('change', updateROEField);

    // Trigger change event on page load to set correct ROE field status
    updateROEField();
});

document.addEventListener('DOMContentLoaded', function () {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('transaction_date').value = today;
    });

    document.getElementById('amount').addEventListener('input', function (e) {
        let value = e.target.value.replace(/[^0-9.]/g, '');
        let parts = value.split('.');
        let integerPart = parts[0];
        let decimalPart = parts[1] ? '.' + parts[1] : '';
        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        e.target.value = integerPart + decimalPart;
    });

    document.getElementById('tax').addEventListener('input', function (e) {
        let value = e.target.value.replace(/[^0-9.]/g, '');
        let parts = value.split('.');
        let integerPart = parts[0];
        let decimalPart = parts[1] ? '.' + parts[1] : '';
        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        e.target.value = integerPart + decimalPart;
    });

    // Remove commas before form submission
    document.getElementById('transactionForm').addEventListener('submit', function(e) {
        let amountInput = document.getElementById('amount');
        let taxInput = document.getElementById('tax');
        amountInput.value = amountInput.value.replace(/,/g, '');
        taxInput.value = taxInput.value.replace(/,/g, '');
    });
    function updateBalance() {
        let packageAmount = parseFloat(document.getElementById('package_amount').value.replace(/,/g, '')) || 0;
        let refundAmount = parseFloat(document.getElementById('refund_amount').value.replace(/,/g, '')) || 0;

        let balance = packageAmount - refundAmount;

        document.getElementById('balance').value = balance.toLocaleString();
    }

    document.getElementById('package_amount').addEventListener('input', updateBalance);
    document.getElementById('refund_amount').addEventListener('input', updateBalance);
</script>
</script>

@endsection
