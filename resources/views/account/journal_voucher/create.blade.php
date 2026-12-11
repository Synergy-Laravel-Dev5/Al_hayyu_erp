@extends('account.layout.master')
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
        <h3 class="card-title fs-4 fw-semibold mb-3">HGO to HGO/Account Transaction</h3>

        <form action="{{ route('account.journal_voucher.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf

            <!-- Type: Transfer or Return -->
            <div class="mb-3">
                <label class="form-label me-3">Transaction Type:</label>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="transaction_type_mode" id="transfer" value="transfer" checked>
                    <label class="form-check-label" for="transfer">Transfer</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="transaction_type_mode" id="return" value="return">
                    <label class="form-check-label" for="return">Return</label>
                </div>
            </div>

            <div class="row modal-body">

                <!-- Transaction Date -->
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Transaction Date</label>
                    <input type="date" name="transaction_date" class="form-control" id="transaction_date" value="{{ old('transaction_date') }}" required />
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

                <!-- Reference No -->
                <div class="col-4 mb-3">
                    <label for="reference_no" class="form-label">Reference No</label>
                    <input type="text" id="reference_no" name="reference_no" class="form-control" value="{{ old('reference_no', $newReference) }}" readonly>
                </div>

                <!-- From Agent -->
                <div class="col-3 mb-3">
                    <label for="from_agent_id" class="form-label">From HGO</label>
                    <select name="from_agent_id" class="form-select" id="from_agent_id" required>
                        @if(Auth::guard('account')->user()->role_id == 2)
                            <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                        @else
                            <option value="">Select HGO</option>
                            @foreach($agents as $agent)
                                <option value="{{ $agent->id }}" {{ old('from_agent_id') == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- From Account -->
                <div class="col-3 mb-3">
                    <label for="from_account_id" class="form-label">From Account</label>
                    <select name="from_account_id" class="form-select" id="from_account_id" required>
                        <option value="">Select Account</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('from_account_id') == $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- To Agent (for Transfer only) -->
                <div class="col-3 mb-3 to-fields">
                    <label for="to_agent_id" class="form-label">To HGO</label>
                    <select name="to_agent_id" class="form-select" id="to_agent_id">
                        <option value="">Select HGO</option>
                        @foreach($agents as $agent)
                            <option value="{{ $agent->id }}" {{ old('to_agent_id') == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- To Account (for Transfer only) -->
                <div class="col-3 mb-3 to-fields">
                    <label for="to_account_id" class="form-label">To Account</label>
                    <select name="to_account_id" class="form-select" id="to_account_id">
                        <option value="">Select Account</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('to_account_id') == $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Cheque Number (for Return only) -->
                <div class="col-6 mb-3 return-fields d-none">
                    <label for="cheque_number" class="form-label">Cheque Number</label>
                    <input type="text" id="cheque_number" name="cheque_number" class="form-control" placeholder="Enter Cheque Number">
                </div>

                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control" required>
                </div>

                <!-- ROE -->
                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">Rate of Exchange (ROE)</label>
                    <input type="text" name="roe" id="roe" class="form-control" value="{{ old('roe', 1) }}">
                </div>

                <!-- Proof of Payment -->
                <div class="col-4 mb-3">
                    <label for="file" class="form-label">Proof of Payment</label>
                    <input type="file" id="file" name="file" class="form-control">
                </div>

                <!-- Taxes -->
                <div class="col-4 mb-3">
                    <label for="tax" class="form-label">Tax/Bank Charges</label>
                    <input type="text" id="tax" name="tax" class="form-control" value="{{ old('tax', 0) }}">
                </div>
                <div class="col-4 mb-3">
                    <label for="remittence_tax" class="form-label">Remittance Charges</label>
                    <input type="text" id="remittence_tax" name="remittence_tax" class="form-control" value="{{ old('remittence_tax', 0) }}">
                </div>
                <div class="col-4 mb-3">
                    <label for="third_tax" class="form-label">Third Party Charges</label>
                    <input type="text" id="third_tax" name="third_tax" class="form-control" value="{{ old('third_tax', 0) }}">
                </div>

                <!-- Reason -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" class="form-control">{{ old('reason') }}</textarea>
                </div>

                <!-- Submit -->
                <div class="col-12 mb-3 d-flex">
                    <button type="submit" class="btn btn-primary me-2">Add Transaction</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleFields = () => {
        const isReturn = document.getElementById('return').checked;
        document.querySelectorAll('.to-fields').forEach(e => e.classList.toggle('d-none', isReturn));
        document.querySelectorAll('.return-fields').forEach(e => e.classList.toggle('d-none', !isReturn));
    };

    document.querySelectorAll('input[name="transaction_type_mode"]').forEach(radio => {
        radio.addEventListener('change', toggleFields);
    });

    toggleFields();
});
</script>
@endsection
