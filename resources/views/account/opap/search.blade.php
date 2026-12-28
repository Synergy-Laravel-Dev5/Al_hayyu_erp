@extends('account.layout.master')
@section('main_section')

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="card-title fs-4 fw-semibold">Update Opap</h3>
            </div>
            <form id="opapUpdateForm" action="{{ route('account.opap.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body row">
                    <div class="col-4 mb-3">
                        <label for="transaction_date" class="form-label">Date</label>
                        <input type="date" id="transaction_date" name="transaction_date" class="form-select1"
                            value="{{ \Carbon\Carbon::parse($transactions->first()->transaction_date)->format('Y-m-d') }}" />
                        @error('transaction_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Hajj Season Selection -->
                    <div class="col-4 mb-3">
                        <label for="hajj_season_id" class="form-label">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                            @foreach ($seasons as $season)
                                <option value="{{ $season->id }}"
                                    {{ old('hajj_season_id', $transactions->first()->hajj_season_id ?? $selectedSeasonId) == $season->id ? 'selected' : '' }}>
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
                                <option value="{{ $bank->id }}"
                                    {{ old('bank_id', $transactions->first()->bank_id) == $bank->id ? 'selected' : '' }}>
                                    {{ $bank->name }} ({{ $bank->account_no }})
                                </option>
                            @endforeach
                        </select>
                        @error('bank_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- From Account Selection -->
                    <div class="col-4 mb-3">
                        <label for="from_account" class="form-label">From Account</label>
                        <select name="from_account" class="form-select @error('from_account') is-invalid @enderror"
                            id="from_account">
                            {{-- <option value="">Select Account</option> --}}

                            <option value="{{ $account->id }}"
                                {{ $transactions->first()->account_id == $account->id ? 'selected' : '' }}>
                                ({{ $account->name }})

                            </option>

                        </select>
                        @error('from_account')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>


                    <!-- To Account -->
                    <div class="col-4 mb-3">
                        <label for="to_account" class="form-label">To Account</label>
                        <input type="text" class="form-control" value="Remittance Account" readonly>
                        <input type="hidden" id="to_account" name="to_account" value="3">
                    </div>

                    <div class="col-4 mb-3">
                        <label for="roe" class="form-label">SAR ROE (Against Bank Currency)</label>
                        <input type="text" id="roe" name="roe"
                            class="form-control @error('roe') is-invalid @enderror" placeholder="Enter Amount"
                            value="{{ old('roe', $transactions->first()->roe ?? '') }}">
                        @error('roe')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Transaction Type -->
                    <div class="col-md-4 col-sm-6 mb-3">
                        <label for="transaction_type" class="form-label">Transaction Type</label>
                        <select name="transaction_type" class="form-select @error('transaction_type') is-invalid @enderror"
                            id="transaction_type">
                            <option value="Debit" selected>Debit</option>
                        </select>
                        @error('transaction_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="tax" class="form-label">Remittance Tax (SAR)</label>
                        <input type="text" id="refrence" name="opap_tax" class="form-control"
                            placeholder="Enter Remittance Tax" value="{{ number_format($opapTax, 2) }}">
                    </div>

                    <div class="col-md-4  col-sm-4 mb-3">
                        {{-- <label for="tax" class="form-label">Bank Tax PKR</label> --}}
                        <label for="tax" class="form-label" id="tax_label">Bank Tax PKR</label>
                        <input type="text" name="tax" class="form-control" placeholder="Tax"
                            value="{{ $totalTax }}">
                    </div>
                    <div class="col-md-4 col-sm-4 mb-3">
                        {{-- <label for="remittence_tax" class="form-label">Remittence Tax PKR</label> --}}
                        <label for="remittence_tax" class="form-label" id="remittence_tax_label">Remittance Tax PKR</label>
                        <input type="text" name="remittence_tax" class="form-control" placeholder="Bank Tax"
                            value="{{ $totalRemittence }}">
                    </div>
                    <div class="col-md-4 col-sm-4 mb-3">
                        {{-- <label for="third_party_tax" class="form-label">Third Party Tax PKR</label> --}}
                        <label for="third_party_tax" class="form-label" id="third_party_tax_label">Third Party Tax
                            PKR</label>
                        <input type="text" name="third_party_tax" class="form-control" placeholder="Third Party Tax"
                            value="{{ $totalThirdParty }}">
                    </div>

                    <!-- Reference is editable. The old_reference hidden field carries the original value for lookup -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="reference" class="form-label">Reference</label>
                        <input type="text" id="reference" name="reference"
                            class="form-control @error('reference') is-invalid @enderror" placeholder="Reference Number"
                            value="{{ old('reference', $transactions->first()->reference_no ?? '') }}">
                        @error('reference')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <input type="hidden" name="old_reference" value="{{ $transactions->first()->reference_no ?? '' }}">

                    <div class="col-4">
                        <label for="payment" class="form-label">Proof of Payment</label>
                        <input type="file" id="file" name="file" class="form-control"
                            onchange="updateNewFile()">
                        @if ($transactions->first()->image)
                            <a href="{{ asset('assets/agent_transactions/' . $transactions->first()->image) }}"
                                target="_blank">View Proof</a>
                        @else
                            <p>No Proof Found</p>
                        @endif
                        @if ($errors->has('file'))
                            <span class="text-danger">{{ $errors->first('file') }}</span>
                        @endif
                    </div>
                    <input type="hidden" name="new_file" id="new_file" value="{{ $transactions->first()->image }}">

                    <div class="col-md-4">
                        @php
                            // dump($transactions->first->account_id);
                            $roe = $transactions->isNotEmpty() ? $transactions->first()->roe : 1;

                            // Default fallback to ensure $totalAmount is always defined
                            $totalAmount = $totAmount;

                            if ($transactions->first()->account_id == 2) {
                                $totalAmount = $totAmount / $roe;
                            } elseif ($transactions->first()->account_id == 1) {
                                $totalAmount = $totAmount * $roe;
                            }
                        @endphp
                        <label for="total_amount" class="form-label">Enter Total Amount</label>
                        <input type="text" id="total_amount" name="total_amount" class="form-control"
                            value="{{ number_format($totalAmount, 2) }}" placeholder="Total Amount">
                    </div>

                    <!-- Description -->
                    <div class="col-12 mb-3">
                        <label for="reason" class="form-label">Description</label>
                        <textarea name="reason" rows="2" placeholder="Reason for Payment"
                            class="form-control @error('reason') is-invalid @enderror">{{ $transactions->first()->reason }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>


                    <div id="agent-container">
                        <div class="row">
                            <div class="col-10"></div>
                            <div class="col-2 mb-3">
                                <input type="text" id="show_amount" name="show_amount" class="form-control"
                                    value="" readonly>
                            </div>
                        </div>
                        @foreach ($transactions as $index => $transaction)
                            <div class="row align-items-center mb-2">
                                <div class="col-md-6 form-group">
                                    <label for="agent_id_{{ $index }}">HGO ID</label>
                                    <select name="agent_id[]" id="agent_id_{{ $index }}" class="form-select">
                                        @if (Auth::guard('account')->user()->role_id == 2)
                                            <!-- Auto-select the logged-in agent if user role is 2 -->
                                            <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}
                                            </option>
                                        @else
                                            <option value="">Select HGO</option>
                                            @foreach ($agents as $agent)
                                                <option value="{{ $agent->id }}"
                                                    {{ $transaction->user_id == $agent->id ? 'selected' : '' }}>
                                                    {{ $agent->name }}
                                                </option>
                                            @endforeach
                                        @endif

                                    </select>
                                </div>
                                <div class="col-md-5 form-group">
                                    @php
                                        $agentInputAmount = $transaction->amount;
                                        if ($transaction->account_id == 1) {
                                            $agentInputAmount = $transaction->amount * ($transaction->roe ?: 1);
                                        } elseif ($transaction->account_id == 2) {
                                            $agentInputAmount = ($transaction->roe > 0) ? ($transaction->amount / $transaction->roe) : $transaction->amount;
                                        }
                                    @endphp
                                    <label for="amount_{{ $index }}">Amount (As Per Bank Currency)</label>
                                    <input type="text" name="agent_amount[]" id="amount_{{ $index }}"
                                        class="form-control agent-amount"
                                        value="{{ number_format($agentInputAmount, 2) }}">
                                </div>
                                @if (Auth::guard('account')->user()->role_id == 1)
                                    <div class="col-md-1 mt-4">
                                        <button type="button" class="btn btn-outline-secondary add-agent"><i
                                                class="fas fa-plus"></i></button>
                                    @else
                                @endif
                            </div>
                    </div>
                    @endforeach
                </div>

                <div class="col-12 mb-3">
                    <button type="submit" id="submitBtn" class="btn btn-primary waves-effect waves-light">Update
                        Remittance</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                </div>
        </div>
        </form>
    </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Function to calculate and update show_amount
            function updateTotal() {
                let totalAmount = parseNumber($('#total_amount').val());
                let roe = parseNumber($('#roe').val());
                let fromAccount = $('#from_account').val(); // Get selected account

                // Process agent amounts based on account type
                let agentAmounts = $('.agent-amount').map(function() {
                    let amount = parseNumber($(this).val());
                    return fromAccount == 1 ? (roe > 0 ? amount / roe : 0) : amount * roe;
                }).get();

                let totalAgentAmount = agentAmounts.reduce((acc, val) => acc + val, 0);

                // Calculate show amount based on account type
                let showAmount = fromAccount == 1 ?
                    ((roe > 0 ? totalAmount / roe : 0) - totalAgentAmount) :
                    ((totalAmount * roe) - totalAgentAmount);

                // Update the display value
                $('#show_amount').val(showAmount.toFixed(2));
                $('#show_amount').css('color', showAmount < 0 ? 'red' : 'green');
            }

            // Handle inputs dynamically and format values
            $(document).on('input', 'input[name="agent_amount[]"], #total_amount, #roe', function() {
                formatAmountInput(this);
                updateTotal();
            });

            // Update total when account type changes
            $('#from_account').on('change', function() {
                updateTotal();
            });


            // Function to format amount inputs with commas
            function formatAmountInput(inputField) {
                var input = $(inputField).val().replace(/[^0-9.]/g, '');
                var parts = input.split('.');
                var integerPart = parts[0];
                var decimalPart = parts.length > 1 ? '.' + parts[1].substring(0, 2) : '';
                integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                $(inputField).val(integerPart + decimalPart);
            }

            // Dynamically add agent field
            $('.add-agent').click(function() {
                var newAgentField = `
            <div class="row align-items-center mb-2">
                <div class="col-md-6 form-group">
                    <label for="agent_id_new">HGO ID</label>
                    <select name="agent_id[]" class="form-select">
                        <option value="">Select HGO</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5 form-group">
                    <label for="agent_amount_new">Amount (As Per Bank Currency)</label>
                    <input type="text" name="agent_amount[]" class="form-control agent-amount" value="0" placeholder="Amount">
                </div>
                <div class="col-md-1 mt-4">
                    <button type="button" class="btn btn-outline-danger remove-agent">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>`;
                $('#agent-container').append(newAgentField);
            });

            $(document).on('click', '.remove-agent', function() {
                $(this).closest('.row').remove();
                updateTotal(); // Update total after removing an agent
            });

            // Initial calculation on page load
            updateTotal();

            // Prevent double-submit: button ko disable kar do jese hi form submit ho
            $('#opapUpdateForm').on('submit', function() {
                $('#submitBtn').prop('disabled', true).text('Please wait...');
            });
        });

        function parseNumber(value) {
            return parseFloat(value.replace(/,/g, '')) || 0;
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fromAccount = document.getElementById('from_account');
            const taxLabel = document.getElementById('tax_label');
            const remittenceTaxLabel = document.getElementById('remittence_tax_label');
            const thirdPartyTaxLabel = document.getElementById('third_party_tax_label');

            // Function to update labels dynamically
            function updateLabels() {
                const currency = fromAccount.value == "2" ? "USD" : "PKR";

                taxLabel.textContent = `Bank Tax ${currency}`;
                remittenceTaxLabel.textContent = `Remittance Tax ${currency}`;
                thirdPartyTaxLabel.textContent = `Third Party Charges ${currency}`;
            }

            // Trigger label update on dropdown change
            fromAccount.addEventListener('change', updateLabels);

            // Trigger on page load for pre-selected account
            updateLabels();
        });
    </script>
@endsection
