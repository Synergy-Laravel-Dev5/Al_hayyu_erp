@extends('account.layout.master')

@section('page_title', 'Create Bank To Bank Transfer')

@section('main_section')
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bx bx-error-circle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li><i class="bx bx-error-circle me-1"></i> {{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="container-fluid py-2">

        {{-- Top Header Section --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="bx bx-transfer-alt text-primary me-2"></i> New Bank To Bank Transfer
                </h3>
                <p class="text-muted small mb-0">Create fund transfer between Munazzam bank accounts.</p>
            </div>
            <div>
                <a href="{{ route('account.banks.transfer.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="bx bx-arrow-back me-1"></i> Back to Transfers List
                </a>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-12 col-xl-12">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                            <i class="bx bx-file-blank text-primary me-2"></i> Transfer Details
                        </h5>
                        <span class="badge bg-primary-subtle text-primary border border-primary rounded-pill px-3 py-1">
                            Currency: PKR
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <form action="{{ route('account.banks.transfer.store') }}" method="POST" enctype="multipart/form-data" id="transferForm">
                            @csrf

                            <div class="row g-3">
                                {{-- Hajj Season --}}
                                <div class="col-md-6 mb-2">
                                    <label for="hajj_season_id" class="form-label fw-semibold">Hajj Season <span class="text-danger">*</span></label>
                                    <select name="hajj_season_id" id="hajj_season_id" class="form-select rounded-3" required>
                                        @foreach ($seasons as $s)
                                            <option value="{{ $s->id }}" {{ (string)old('hajj_season_id', $defaultSeasonId) === (string)$s->id ? 'selected' : '' }}>
                                                {{ $s->name }} ({{ $s->year }}) {{ $s->is_active ? ' - Active' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Transfer Date --}}
                                <div class="col-md-6 mb-2">
                                    <label for="transaction_date" class="form-label fw-semibold">Transfer Date <span class="text-danger">*</span></label>
                                    <input type="date" name="transaction_date" id="transaction_date" class="form-control rounded-3" value="{{ old('transaction_date', date('Y-m-d')) }}" required>
                                </div>

                                {{-- Source Bank (From Bank) --}}
                                <div class="col-md-6 mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="from_bank_id" class="form-label fw-semibold mb-0">
                                            From Bank (Source) <span class="text-danger">*</span>
                                        </label>
                                        {{-- Live Balance Display Badge --}}
                                        <span id="fromBankBalanceBadge" class="badge bg-info-subtle text-info border border-info rounded-pill px-2 py-1" style="display: none;">
                                            Available Balance: <strong id="fromBankBalanceText">PKR 0.00</strong>
                                        </span>
                                    </div>
                                    <select name="from_bank_id" id="from_bank_id" class="form-select rounded-3" required>
                                        <option value="">-- Select Source Bank --</option>
                                        @foreach ($banks as $bank)
                                            @php
                                                $bal = $bankBalances[$bank->id] ?? 0;
                                            @endphp
                                            <option value="{{ $bank->id }}" 
                                                    data-balance="{{ $bal }}"
                                                    data-name="{{ $bank->name }}"
                                                    {{ (string)old('from_bank_id') === (string)$bank->id ? 'selected' : '' }}>
                                                {{ $bank->name }} (A/C: {{ $bank->account_no ?? 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div id="balanceAlertBox" class="mt-2" style="display: none;"></div>
                                </div>

                                {{-- Destination Bank (To Bank) --}}
                                <div class="col-md-6 mb-2">
                                    <label for="to_bank_id" class="form-label fw-semibold">
                                        To Bank (Destination) <span class="text-danger">*</span>
                                    </label>
                                    <select name="to_bank_id" id="to_bank_id" class="form-select rounded-3" required>
                                        <option value="">-- Select Destination Bank --</option>
                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}" {{ (string)old('to_bank_id') === (string)$bank->id ? 'selected' : '' }}>
                                                {{ $bank->name }} (A/C: {{ $bank->account_no ?? 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Transfer Amount --}}
                                <div class="col-md-6 mb-2">
                                    <label for="amount" class="form-label fw-semibold">Transfer Amount (PKR) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text fw-bold bg-light">PKR</span>
                                        <input type="number" step="0.01" min="1" name="amount" id="amount" class="form-control rounded-end-3" 
                                               placeholder="Enter transfer amount" value="{{ old('amount') }}" required>
                                    </div>
                                    <small id="amountHelpText" class="text-muted"></small>
                                </div>

                                {{-- Proof of Payment --}}
                                <div class="col-md-6 mb-2">
                                    <label for="file" class="form-label fw-semibold">
                                        Proof of Payment <span class="text-muted">(Receipt / Screenshot / PDF)</span>
                                    </label>
                                    <input type="file" name="file" id="file" class="form-control rounded-3" accept="image/*,.pdf">
                                    <small class="text-muted">Allowed formats: JPG, PNG, JPEG, PDF (Max: 5MB)</small>
                                </div>

                                {{-- Remarks / Description --}}
                                <div class="col-12 mb-3">
                                    <label for="remarks" class="form-label fw-semibold">Remarks / Note <span class="text-muted">(Optional)</span></label>
                                    <textarea name="remarks" id="remarks" rows="2" class="form-control rounded-3" placeholder="Enter any specific notes, cheque number, or online transfer ID...">{{ old('remarks') }}</textarea>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                <a href="{{ route('account.banks.transfer.index') }}" class="btn btn-light rounded-pill px-4">
                                    Cancel
                                </a>
                                <button type="submit" id="submitTransferBtn" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                                    <i class="bx bx-check-circle me-1"></i> Transfer Now
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        $(document).ready(function() {
            function validateAndDisplayBalance() {
                var selectedOption = $('#from_bank_id').find(':selected');
                var balance = parseFloat(selectedOption.data('balance'));
                var bankName = selectedOption.data('name');
                var enteredAmount = parseFloat($('#amount').val()) || 0;
                var submitBtn = $('#submitTransferBtn');
                var balanceBadge = $('#fromBankBalanceBadge');
                var balanceText = $('#fromBankBalanceText');
                var alertBox = $('#balanceAlertBox');

                if ($('#from_bank_id').val() !== '') {
                    balanceBadge.show();
                    balanceText.text('PKR ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

                    if (balance <= 0) {
                        balanceBadge.removeClass('bg-info-subtle text-info border-info').addClass('bg-danger-subtle text-danger border-danger');
                        alertBox.show().html('<div class="alert alert-danger py-2 px-3 mb-0 small"><i class="bx bx-error-circle me-1"></i> <strong>' + bankName + '</strong> balance is ' + (balance < 0 ? 'Negative' : 'Zero') + '. Transfer is not allowed on zero or negative balance!</div>');
                        submitBtn.prop('disabled', true);
                        return;
                    } else {
                        balanceBadge.removeClass('bg-danger-subtle text-danger border-danger').addClass('bg-success-subtle text-success border-success');
                        alertBox.hide();
                        submitBtn.prop('disabled', false);
                    }

                    if (enteredAmount > balance) {
                        alertBox.show().html('<div class="alert alert-warning py-2 px-3 mb-0 small"><i class="bx bx-error-circle me-1"></i> Transfer amount (PKR ' + enteredAmount.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ') exceeds available balance (PKR ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ')!</div>');
                        submitBtn.prop('disabled', true);
                    } else if (balance > 0) {
                        alertBox.hide();
                        submitBtn.prop('disabled', false);
                    }
                } else {
                    balanceBadge.hide();
                    alertBox.hide();
                    submitBtn.prop('disabled', false);
                }
            }

            $('#from_bank_id, #amount').on('change keyup input', validateAndDisplayBalance);
            validateAndDisplayBalance();

            $('#transferForm').on('submit', function(e) {
                var fromBank = $('#from_bank_id').val();
                var toBank = $('#to_bank_id').val();
                if (fromBank === toBank && fromBank !== '') {
                    e.preventDefault();
                    alert('Source and destination banks cannot be the same!');
                    return false;
                }

                var selectedOption = $('#from_bank_id').find(':selected');
                var balance = parseFloat(selectedOption.data('balance'));
                var amount = parseFloat($('#amount').val()) || 0;

                if (balance <= 0) {
                    e.preventDefault();
                    alert('Transfer is not allowed from a bank with zero or negative balance!');
                    return false;
                }

                if (amount > balance) {
                    e.preventDefault();
                    alert('Transfer amount exceeds the available balance!');
                    return false;
                }
            });
        });
    </script>
@endsection
