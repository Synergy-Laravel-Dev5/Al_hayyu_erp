@extends('account.layout.master')
@section('page_title', 'OPAP Create')
@section('main_section')

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bx bx-error-circle me-1"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (isset($errors) && $errors->any())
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
            <h3 class="card-title fs-4 fw-semibold">Add Opap</h3>
        </div>
        <form action="{{ route('account.opap.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Date</label>
                    <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror" id="transaction_date" value="{{ old('transaction_date') }}" />
                    @error('transaction_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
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

                <!-- Bank Selection -->
                <div class="col-4 mb-3">
                    <label for="bank_id" class="form-label">Bank Account</label>
                    <select name="bank_id" id="bank_id" class="form-select @error('bank_id') is-invalid @enderror">
                        <option value="">Select Bank</option>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank->id }}" {{ old('bank_id') == $bank->id ? 'selected' : '' }}>
                                {{ $bank->name }} ({{ $bank->account_no }})
                            </option>
                        @endforeach
                    </select>
                    @error('bank_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- From Account Selection (Only Munazzam PKR) -->
                <div class="col-4 mb-3">
                    <label for="from_account" class="form-label">From Account</label>
                    <select name="from_account" class="form-select @error('from_account') is-invalid @enderror" id="from_account">
                        <option value="1" selected>Munazzam (PKR)</option>
                    </select>
                    @error('from_account')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- To Account (Only OPAP) -->
                <div class="col-4 mb-3">
                    <label for="to_account_display" class="form-label">To Account</label>
                    <input type="hidden" name="to_account" value="{{ $data->id ?? 3 }}">
                    <input type="text" id="to_account_display" class="form-control" value="{{ $data->name ?? 'OPAP' }}" readonly>
                </div>

                <!-- SAR ROE -->
                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">SAR ROE (Against Bank Currency)</label>
                    <input type="text" id="roe" name="roe" class="form-control @error('roe') is-invalid @enderror" placeholder="Enter Amount" value="{{ old('roe', 75) }}">
                    @error('roe')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Transaction Type -->
                <div class="col-md-4 col-sm-6 mb-3">
                    <label for="transaction_type" class="form-label">Transaction Type</label>
                    <select name="transaction_type" class="form-select @error('transaction_type') is-invalid @enderror" id="transaction_type">
                        <option value="Debit" {{ old('transaction_type') == 'Debit' ? 'selected' : '' }}>Debit</option>
                    </select>
                    @error('transaction_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="opap_tax" class="form-label">Opap Tax (SAR)</label>
                    <input type="text" id="opap_tax" name="opap_tax" class="form-control" placeholder="Enter Opap Tax" value="{{ old('opap_tax', 0) }}">
                </div>

                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label" id="tax_label">Bank Tax PKR</label>
                    <input type="text" name="tax" class="form-control" placeholder="Tax" value="{{ old('tax', '') }}">
                </div>

                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="remittence_tax" class="form-label" id="remittence_tax_label">Remittance Tax PKR</label>
                    <input type="text" name="remittence_tax" class="form-control" placeholder="Bank Tax" value="{{ old('remittence_tax', 0) }}">
                </div>

                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="third_party_tax" class="form-label" id="third_party_tax_label">Third Party Charges PKR</label>
                    <input type="text" name="third_party_tax" class="form-control" placeholder="Third Party Tax" value="{{ old('third_party_tax', 0) }}">
                </div>

                <!-- Reference -->
                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="refrence" class="form-label">Refrence</label>
                    <input type="text" id="refrence" name="reference" class="form-control" placeholder="Reference" value="{{ old('reference', $newReference) }}">
                </div>

                <!-- Proof of Payment -->
                <div class="col-4 mb-3">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control">
                    @if ($errors->has('file'))
                        <span class="text-danger">{{ $errors->first('file') }}</span>
                    @endif
                </div>

                <div class="col-md-4 mb-3">
                    <label for="total_amount" class="form-label">Enter Total Amount</label>
                    <input type="text" id="total_amount" name="total_amount" class="form-control" value="{{ old('total_amount') }}" placeholder="Total Amount">
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- HGOs -->
                <div class="col-12 mb-3">
                    <div class="row">
                        <div class="col-lg-10"></div>
                        <div class="col-lg-2">
                            <input type="text" id="show_amount" name="show_amount" class="form-control" value="" placeholder="View Total Amount" readonly>
                        </div>
                    </div>
                    <label for="agent_id" class="form-label">HGO</label>
                    <br>
                    <div id="agent-container">
                        @if(old('agent_id'))
                            @foreach (old('agent_id') as $index => $oldAgentId)
                                <div class="d-flex align-items-center mb-2">
                                    <select name="agent_id[]" onchange="updateRemainingBalance(this)" class="form-select" style="margin-right: 15px; flex-grow: 1;">
                                        @if(Auth::guard('account')->user()->role_id == 2)
                                            <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                                        @else
                                            <option value="">Select HGO</option>
                                            @foreach ($agents as $agent)
                                                <option value="{{ $agent->id }}" {{ isset($oldAgentId) && $oldAgentId == $agent->id ? 'selected' : '' }}>
                                                    {{ $agent->name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div style="margin-top: -24px;">
                                        <label for="agent_amount" class="form-label">Amount (As Per Bank Currency)</label>
                                        <input type="text" name="agent_amount[]" class="form-control agent-amount @error('agent_amount.'.$index) is-invalid @enderror" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="{{ old('agent_amount.'.$index, 0) }}">
                                    </div>
                                    <div style="margin-top: -19px; margin-left: 10px;">
                                        <label class="form-label">Bank Tax PKR</label>
                                        <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" value="" readonly>
                                    </div>
                                    <div style="margin-top: -19px; margin-left: 10px;">
                                        <label class="form-label">Remaining After Taxes PKR</label>
                                        <input type="text" name="remaining_balance[]" class="form-control remaining_balance" style="width: 200px; margin-left: 5px;" value="" readonly>
                                    </div>
                                    @if($index === 0 && Auth::guard('account')->user()->role_id == 1)
                                        <button type="button" class="btn btn-outline-secondary ms-2 add-agent"><i class="fas fa-plus"></i></button>
                                    @else
                                        <button type="button" class="btn btn-outline-secondary ms-2 remove-agent"><i class="fas fa-minus"></i></button>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <div class="d-flex align-items-center mb-2">
                                <select name="agent_id[]" onchange="updateRemainingBalance(this)" class="form-select" style="margin-right: 15px; flex-grow: 1;">
                                    @if(Auth::guard('account')->user()->role_id == 2)
                                        <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                                    @else
                                        <option value="">Select HGO</option>
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div style="margin-top: -24px;">
                                    <label for="agent_amount" class="form-label">Amount (As Per Bank Currency)</label>
                                    <input type="text" name="agent_amount[]" class="form-control agent-amount" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="0">
                                </div>
                                <div style="margin-top: -19px; margin-left: 10px;">
                                    <label for="tax" class="form-label" id="bank_tax_pkr">Bank Tax PKR</label>
                                    <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" value="" readonly>
                                </div>
                                <div style="margin-top: -19px; margin-left: 10px;">
                                    <label for="tax" class="form-label" id="remaining_after_tax">Remaining After Taxes PKR</label>
                                    <input type="text" name="remaining_balance[]" class="form-control remaining_balance" style="width: 200px; margin-left: 5px;" value="" readonly>
                                </div>
                                @if(Auth::guard('account')->user()->role_id == 1)
                                    <button type="button" class="btn btn-outline-secondary ms-2 add-agent"><i class="fas fa-plus"></i></button>
                                @endif
                            </div>
                        @endif
                    </div>
                    @error('agent_id.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    @error('agent_amount.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="col-12 mb-3">
                    <button type="submit" class="btn btn-primary waves-effect waves-light">Add Opap</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    $(document).ready(function() {
        function updateShowTax() {
            let totalAmount = 0;
            let taxValue = parseFloat($('input[name="tax"]').val()) || 0;

            $('.agent-amount').each(function() {
                let amount = parseFloat($(this).val().replace(/,/g, "")) || 0;
                totalAmount += amount;
            });

            $('.agent-amount').each(function() {
                let amount = parseFloat($(this).val().replace(/,/g, "")) || 0;
                let dividetax = 0;

                if (totalAmount > 0 && amount > 0) {
                    dividetax = (amount / totalAmount) * taxValue;
                }

                $(this).closest('.d-flex').find('.show_tax').val(dividetax.toFixed(2));
                updateRemainingBalance($(this).closest('.d-flex').find('select[name="agent_id[]"]')[0]);
            });
        }

        function formatNumberWithCommas(number) {
            let sanitizedNumber = number.replace(/[^\d.]/g, "");
            let parts = sanitizedNumber.split(".");
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return parts.join(".");
        }

        function parseNumber(value) {
            return parseFloat(String(value || '0').replace(/,/g, "")) || 0;
        }

        function updateTotal() {
            let totalAmount = parseNumber($('#total_amount').val());
            let roe = parseNumber($('#roe').val()) || 1;
            let fromAccount = $('#from_account').val();
            let agentAmounts = $('.agent-amount').map(function() {
                let amount = parseNumber($(this).val());
                if (fromAccount == '1') {
                    return amount / roe;
                } else if (fromAccount == '2') {
                    return amount * roe;
                }
                return 0;
            }).get();

            let totalAgentAmount = agentAmounts.reduce((acc, val) => acc + val, 0);

            let showAmount;
            if (fromAccount == '1') {
                showAmount = (totalAmount / roe) - totalAgentAmount;
            } else if (fromAccount == '2') {
                showAmount = (totalAmount * roe) - totalAgentAmount;
            } else {
                showAmount = 0;
            }

            $('#show_amount').val(showAmount.toFixed(2));
            $('#show_amount').css('color', showAmount < 0 ? 'red' : 'green');
        }

        $(document).on('input', 'input[name="agent_amount[]"]', function() {
            let value = $(this).val();
            $(this).val(formatNumberWithCommas(value));
            updateTotal();
            updateShowTax();
        });

        $(document).on('input', 'input[name="tax"]', function() {
            updateShowTax();
        });

        $('#total_amount, #roe').on('input', function() {
            if ($(this).attr('id') === 'total_amount') {
                $(this).val(formatNumberWithCommas($(this).val()));
            }
            updateTotal();
        });

        $('.add-agent').click(function() {
            var newAgentField = `
                <div class="d-flex align-items-center mb-2">
                    <select onchange="updateRemainingBalance(this)" name="agent_id[]" class="form-select mt-4" style="margin-right: 15px; flex-grow: 1;">
                        <option value="">Select HGO</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    <div>
                        <label for="agent_amount" class="form-label">Amount (As Per Bank Currency)</label>
                        <input type="text" name="agent_amount[]" class="form-control agent-amount" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="0">
                    </div>
                    <div style="margin-top: 2px; margin-left: 10px;">
                        <label class="form-label">Bank Tax PKR</label>
                        <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" value="" readonly>
                    </div>
                    <div style="margin-top: -1px; margin-left: 10px;">
                        <label class="form-label">Remaining After Taxes PKR</label>
                        <input type="text" name="remaining_balance[]" class="form-control remaining_balance" style="width: 200px; margin-left: 5px;" value="" readonly>
                    </div>
                    <button type="button" class="btn btn-outline-secondary ms-2 mt-4 remove-agent"><i class="fas fa-minus"></i></button>
                </div>
            `;
            $('#agent-container').append(newAgentField);
            updateShowTax();
        });

        $(document).on('click', '.remove-agent', function() {
            $(this).closest('.d-flex').remove();
            updateShowTax();
            updateTotal();
        });

        updateShowTax();
        updateTotal();
    });

    function updateRemainingBalance(elem) {
        if (!elem) return;
        const agentId = $(elem).val();
        const accountId = $('#from_account').val() || 1;

        if (!agentId) {
            $(elem).closest('.d-flex').find('.show_tax').val('');
            $(elem).closest('.d-flex').find('.remaining_balance').val('');
            return;
        }

        $.ajax({
            url: `{{ url('/account/get-agent-balance') }}/${agentId}/${accountId}`,
            method: 'GET',
            success: function(response) {
                if (response.status === 'success' && response.data) {
                    const balance = response.data.balance;
                    const showTax = parseFloat($(elem).closest('.d-flex').find('.show_tax').val()) || 0;
                    const agentAmount = parseFloat($(elem).closest('.d-flex').find('.agent-amount').val().replace(/,/g, "")) || 0;
                    const remainingBalanceField = $(elem).closest('.d-flex').find('.remaining_balance');

                    const remainingBalance = (balance - showTax - agentAmount).toFixed(2);
                    remainingBalanceField.val(remainingBalance);
                    remainingBalanceField.css('color', remainingBalance < 0 ? 'red' : 'green');
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const txDate = document.getElementById('transaction_date');
        if (txDate && !txDate.value) {
            txDate.value = new Date().toISOString().split('T')[0];
        }
    });
</script>
@endsection
