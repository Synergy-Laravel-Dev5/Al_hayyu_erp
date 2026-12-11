@extends('account.layout.master')
@section('page_title', 'Edit HGO Transaction')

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
                <h3 class="card-title fs-4 fw-semibold">Edit HGO Transaction #{{ $transaction->id }}</h3>
                <a href="{{ route('account.agent-transactions.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
            </div>

            <form action="{{ route('account.agent-transactions.update', $transaction->id) }}" method="POST" id="transactionForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body row">
                    <!-- Transaction Date -->
                    <div class="col-md-4 mb-3">
                        <label for="transaction_date" class="form-label">Transaction Date</label>
                        <input type="date" name="transaction_date" class="form-control" id="transaction_date"
                            value="{{ old('transaction_date', $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') : date('Y-m-d')) }}" required />
                    </div>

                    <!-- Hajj Season Selection -->
                    <div class="col-md-4 mb-3">
                        <label for="hajj_season_id" class="form-label">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                            @foreach ($seasons as $season)
                                <option value="{{ $season->id }}" {{ (old('hajj_season_id', $transaction->hajj_season_id) == $season->id) ? 'selected' : '' }}>
                                    {{ $season->name }} ({{ $season->year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Agent Selection -->
                    <div class="col-md-4 mb-3">
                        <label for="agent_id" class="form-label">HGO</label>
                        <select name="agent_id" id="agent_id" class="form-select" required>
                            <option value="">Select HGO</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}" {{ (old('agent_id', $transaction->user_id) == $agent->id) ? 'selected' : '' }}>
                                    {{ $agent->name }}
                                </option>
                            @endforeach
                        </select>
                        <div id="agent_balance_info" class="mt-1 small fw-semibold" style="display: none;"></div>
                    </div>

                    <!-- Account Selection -->
                    <div class="col-md-4 mb-3">
                        <label for="account_id" class="form-label">Account</label>
                        <select name="account_id" class="form-select" id="account_id" required>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" {{ (old('account_id', $transaction->account_id) == $account->id) ? 'selected' : '' }}>
                                    {{ $account->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Bank Selection -->
                    <div class="col-md-4 mb-3">
                        <label for="bank_id" class="form-label">Bank</label>
                        <select name="bank_id" class="form-select" id="bank_id" required>
                            <option value="">Select Bank</option>
                            @foreach (\App\Models\Bank::all() as $bank)
                                <option value="{{ $bank->id }}" {{ (old('bank_id', $transaction->bank_id) == $bank->id) ? 'selected' : '' }}>
                                    {{ $bank->name }} ({{ $bank->account_no }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Currency -->
                    <div class="col-md-4 mb-3">
                        <label for="currency" class="form-label">Currency</label>
                        <select name="currency" class="form-select" id="currency" required>
                            <option value="PKR" {{ (old('currency', $transaction->currency) == 'PKR') ? 'selected' : '' }}>PKR</option>
                            <option value="USD" {{ (old('currency', $transaction->currency) == 'USD') ? 'selected' : '' }}>USD</option>
                            <option value="SAR" {{ (old('currency', $transaction->currency) == 'SAR') ? 'selected' : '' }}>SAR</option>
                        </select>
                    </div>

                    <!-- Amount -->
                    <div class="col-md-4 mb-3">
                        <label for="amount" class="form-label">Payment Amount <span class="text-danger">*</span></label>
                        <input type="text" id="amount" name="amount" class="form-control" placeholder="Enter Amount"
                            value="{{ old('amount', $transaction->amount) }}" required>
                    </div>

                    <!-- Transaction Type -->
                    <div class="col-md-4 mb-3">
                        <label for="transaction_type" class="form-label">Transaction Type</label>
                        <select name="transaction_type" class="form-select" id="transaction_type" required>
                            <option value="Debit" {{ old('transaction_type', $transaction->transaction_type) == 'Debit' ? 'selected' : '' }}>
                                Debit
                            </option>
                            <option value="Credit" {{ old('transaction_type', $transaction->transaction_type) == 'Credit' ? 'selected' : '' }}>
                                Credit
                            </option>
                        </select>
                    </div>

                    <!-- Reference No -->
                    <div class="col-md-4 mb-3">
                        <label for="refrence" class="form-label">Bank Reference No</label>
                        <input type="text" id="refrence" name="refrence" class="form-control" placeholder="Reference Number"
                            value="{{ old('refrence', $transaction->reference_no) }}">
                    </div>

                    <!-- Proof of Payment -->
                    <div class="col-md-6 mb-3">
                        <label for="file" class="form-label">Proof of Payment <small class="text-muted">(JPG, PNG, PDF max 200MB)</small></label>
                        <input type="file" id="file" name="file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.jfif,.pdf,.doc,.docx">
                        <div class="text-danger">
                            @error('file')
                                {{ $message }}
                            @enderror
                        </div>
                        @if($transaction->image)
                            <small class="text-muted mt-1 d-block">
                                Current file: <a href="{{ asset('assets/agent_transactions/' . $transaction->image) }}" target="_blank">View Proof</a>
                            </small>
                        @endif
                    </div>

                    <!-- Bank Statement -->
                    <div class="col-md-6 mb-3">
                        <label for="bank_statement" class="form-label">Bank Statement <small class="text-muted">(JPG, PNG, PDF max 200MB)</small></label>
                        <input type="file" id="bank_statement" name="bank_statement" class="form-control" accept=".jpg,.jpeg,.png,.webp,.jfif,.pdf,.doc,.docx">
                        <div class="text-danger">
                            @error('bank_statement')
                                {{ $message }}
                            @enderror
                        </div>
                        @if($transaction->statements)
                            <small class="text-muted mt-1 d-block">
                                Current file: <a href="{{ asset('assets/agent_transactions/' . $transaction->statements) }}" target="_blank">View Statement</a>
                            </small>
                        @endif
                    </div>

                    <!-- USD Only Fields Wrapper -->
                    <div id="usd_fields_wrapper" class="row col-12 p-0 m-0" style="display: none;">
                        <!-- Rate of Exchange (ROE) -->
                        <div class="col-md-6 mb-3">
                            <label for="roe" class="form-label">Rate of Exchange (ROE)</label>
                            <input type="text" name="roe" id="roe" class="form-control" placeholder="Enter ROE"
                                value="{{ old('roe', $transaction->roe ?? 1) }}">
                        </div>

                        <!-- Tax/Bank Charges -->
                        <div class="col-md-6 mb-3">
                            <label for="tax" class="form-label">Tax/Bank Charges (PKR)</label>
                            <input type="text" id="tax" name="tax" class="form-control"
                                placeholder="Tax/Bank Charges" value="{{ old('tax', $transaction->tax ?? 0) }}">
                        </div>

                        <!-- Remittance Charges -->
                        <div class="col-md-6 mb-3">
                            <label for="remittence_tax" class="form-label">Remittance Charges</label>
                            <input type="text" id="remittence_tax" name="remittence_tax" class="form-control"
                                placeholder="Remittance Tax" value="{{ old('remittence_tax', $transaction->remittance_tax ?? 0) }}">
                        </div>

                        <!-- Third Party Charges -->
                        <div class="col-md-6 mb-3">
                            <label for="third_tax" class="form-label">Third Party Charges</label>
                            <input type="text" id="third_tax" name="third_tax" class="form-control" placeholder="Third Party"
                                value="{{ old('third_tax', $transaction->third_party ?? 0) }}">
                        </div>
                    </div>

                    <!-- Reason/Description -->
                    <div class="col-12 mb-3">
                        <label for="reason" class="form-label">Reason / Details</label>
                        <textarea name="reason" id="reason" rows="3" placeholder="Reason for Payment" class="form-control">{{ old('reason', $transaction->reason) }}</textarea>
                    </div>

                    <!-- Submit Button -->
                    <div class="col-12 mb-3 d-flex justify-content-start">
                        <button type="submit" class="btn btn-warning waves-effect waves-light px-5 py-2 fw-bold me-2">
                            <i class="fas fa-save me-2"></i> Update Transaction
                        </button>
                        <a href="{{ route('account.agent-transactions.index') }}" class="btn btn-secondary px-4 py-2">Back</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            function handleAccountAndCurrency() {
                const selectedText = $('#account_id').find(':selected').text().trim();
                const selectedCurrency = $('#currency').val();
                const roeInput = $('#roe');

                if (selectedText.includes('USD') || selectedCurrency === 'USD') {
                    $('#usd_fields_wrapper').slideDown();
                    roeInput.prop('readonly', false);
                } else {
                    $('#usd_fields_wrapper').slideUp();
                    roeInput.val(1);
                    roeInput.prop('readonly', true);
                }
            }

            $('#account_id').on('change', function() {
                const selectedText = $(this).find(':selected').text().trim();
                if (selectedText.includes('USD')) {
                    $('#currency').val('USD');
                } else if (selectedText.includes('WALLET')) {
                    $('#currency').val('SAR');
                } else {
                    $('#currency').val('PKR');
                }
                handleAccountAndCurrency();
                fetchAgentBalance();
            });

            $('#currency').on('change', handleAccountAndCurrency);
            handleAccountAndCurrency();

            // ==================== Live HGO Balance Fetcher ====================
            function fetchAgentBalance() {
                const agentId = $('#agent_id').val();
                const accountId = $('#account_id').val();
                const balanceInfo = $('#agent_balance_info');

                if (!agentId || !accountId) {
                    balanceInfo.hide().html('');
                    return;
                }

                const currText = $('#account_id option:selected').text().trim();
                const curr = currText.includes('USD') ? 'USD' : (currText.includes('WALLET') ? 'SAR' : 'PKR');

                balanceInfo.show().html('<span class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Checking balance...</span>');

                const url = `{{ route('account.get.agent.balance', ['userId' => '__USER_ID__', 'accountId' => '__ACCOUNT_ID__']) }}`
                    .replace('__USER_ID__', agentId)
                    .replace('__ACCOUNT_ID__', accountId);

                $.ajax({
                    url: url,
                    method: 'GET',
                    success: function(res) {
                        if (res && res.status === 'success' && res.data) {
                            const bal = parseFloat(res.data.balance) || 0;
                            const formatted = Number(bal).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            const badgeClass = bal < 0 ? 'badge bg-danger text-white' : 'badge bg-success-subtle text-success border border-success-subtle';
                            balanceInfo.html(`<span class="${badgeClass} px-2 py-1"><i class="fas fa-wallet me-1"></i> Available Balance: ${curr} ${formatted}</span>`);
                        } else {
                            balanceInfo.hide().html('');
                        }
                    },
                    error: function() {
                        balanceInfo.hide().html('');
                    }
                });
            }

            $('#agent_id').on('change', fetchAgentBalance);
            if ($('#agent_id').val()) {
                fetchAgentBalance();
            }

            // Currency Input Formatters
            var taxEl = document.getElementById('tax');
            if (taxEl) {
                taxEl.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/[^0-9.]/g, '');
                    let parts = value.split('.');
                    let integerPart = parts[0];
                    let decimalPart = parts[1] ? '.' + parts[1] : '';
                    integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    e.target.value = integerPart + decimalPart;
                });
            }

            var formEl = document.getElementById('transactionForm');
            if (formEl) {
                formEl.addEventListener('submit', function(e) {
                    let amountInput = document.getElementById('amount');
                    let taxInput = document.getElementById('tax');
                    let remTaxInput = document.getElementById('remittence_tax');
                    let thirdTaxInput = document.getElementById('third_tax');
                    if (amountInput) amountInput.value = amountInput.value.replace(/,/g, '');
                    if (taxInput) taxInput.value = taxInput.value.replace(/,/g, '');
                    if (remTaxInput) remTaxInput.value = remTaxInput.value.replace(/,/g, '');
                    if (thirdTaxInput) thirdTaxInput.value = thirdTaxInput.value.replace(/,/g, '');
                });
            }
        });
    </script>
@endsection
