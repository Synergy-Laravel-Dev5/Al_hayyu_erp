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
            <h3 class="card-title fs-4 fw-semibold">Agent to Agent/Account Transaction</h3>
        </div>
        <form action="{{ url('journal_voucher/store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">
                <!-- Transaction Date -->
                <div class="col-6 mb-3">
                    <label for="transaction_date" class="form-label">Transaction Date</label>
                    <input type="date" name="transaction_date" class="form-control" id="transaction_date" value="{{ old('transaction_date') }}" required />
                </div>
                <!-- Reference -->
                <div class="col-6 mb-3">
                    <label for="reference_no" class="form-label">Reference No</label>
                    <input type="text" id="reference_no" name="reference_no" class="form-control" value="{{ old('reference_no', $newReference) }}" readonly>
                </div>

                <!-- From Agent -->
                <div class="col-3 mb-3">
                    <label for="from_agent_id" class="form-label">From Agent</label>
                    <select name="from_agent_id" class="form-select @error('from_agent_id') is-invalid @enderror" id="from_agent_id">
                        @if(auth()->user()->role_id == 2)
                            <option value="{{ auth()->user()->id }}" selected>{{ auth()->user()->name }}</option>
                        @else
                            <option value="">Select Agent</option>
                            @foreach($agents as $agent)
                                <option value="{{ $agent->id }}" {{ old('from_agent_id') == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                            @endforeach
                        @endif
                    </select>
                    @error('from_agent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <!-- From Account -->
                <div class="col-3 mb-3">
                    <label for="from_account_id" class="form-label">From Account</label>
                    <select name="from_account_id" class="form-select @error('from_account_id') is-invalid @enderror" id="from_account_id">
                        <option value="">Select Account</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('from_account_id') == $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('from_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <!-- To Agent -->
                <div class="col-3 mb-3">
                    <label for="to_agent_id" class="form-label">To Agent</label>
                    <select name="to_agent_id" class="form-select @error('to_agent_id') is-invalid @enderror" id="to_agent_id">
                        <option value="">Select Agent</option>
                        @foreach($agents as $agent)
                            <option value="{{ $agent->id }}" {{ old('to_agent_id') == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    @error('to_agent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <!-- To Account -->
                <div class="col-3 mb-3">
                    <label for="to_account_id" class="form-label">To Account</label>
                    <select name="to_account_id" class="form-select @error('to_account_id') is-invalid @enderror" id="to_account_id">
                        <option value="">Select Account</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('to_account_id') == $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('to_account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control numeric-inpu @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="Enter Amount" required>
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <!-- ROE -->
                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">Rate of Exchange (ROE)</label>
                    <input type="text" name="roe" id="roe" class="form-control @error('roe') is-invalid @enderror" value="{{ old('roe', 1) }}">
                    @error('roe')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <!-- Proof of Payment -->
                <div class="col-4 mb-3">
                    <label for="file" class="form-label">Proof of Payment</label>
                    <input type="file" id="file" name="file" class="form-control">
                    @error('file')<div class="text-danger">{{ $message }}</div>@enderror
                </div>
                
                <!-- Charges -->
                <div class="col-4 mb-3">
                    <label for="tax" class="form-label">Tax/Bank Charges</label>
                    <input type="text" id="tax" name="tax" class="form-control numeric-input @error('tax') is-invalid @enderror" value="{{ old('tax', 0) }}" placeholder="0">
                    @error('tax')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-4 mb-3">
                    <label for="remittence_tax" class="form-label">Remittance Charges</label>
                    <input type="text" id="remittence_tax" name="remittence_tax" class="form-control numeric-input @error('remittence_tax') is-invalid @enderror" value="{{ old('remittence_tax', 0) }}" placeholder="0">
                    @error('remittence_tax')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-4 mb-3">
                    <label for="third_tax" class="form-label">Third Party Charges</label>
                    <input type="text" id="third_tax" name="third_tax" class="form-control numeric-input @error('third_tax') is-invalid @enderror" value="{{ old('third_tax', 0) }}" placeholder="0">
                    @error('third_tax')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" class="form-control" placeholder="Enter Reason">{{ old('reason') }}</textarea>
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
        // Set today's date
        document.getElementById('transaction_date').value = new Date().toISOString().split('T')[0];

        // Numeric formatting for inputs
        //document.querySelectorAll('.numeric-input').forEach(input => {
        //    input.addEventListener('input', e => {
        //        let val = e.target.value.replace(/[^0-9.]/g, '');
        //        let parts = val.split('.');
        //        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        //        e.target.value = parts.join('.');
        //    });
        //});

        // Update ROE based on To Account and Currency
        function updateROE() {
            const accountText = document.getElementById('to_account_id').selectedOptions[0]?.text || '';
            const curr = document.getElementById('currency').value;
            const roeInput = document.getElementById('roe');
            if ((accountText.includes('USD') && curr === 'USD') || (accountText.includes('PKR') && curr === 'PKR')) {
                roeInput.value = 1;
                roeInput.readOnly = true;
            } else {
                roeInput.readOnly = false;
                roeInput.value = '';
            }
        }
        document.getElementById('to_account_id').addEventListener('change', updateROE);
        document.getElementById('currency').addEventListener('change', updateROE);
        updateROE();
    });
</script>
@endsection
