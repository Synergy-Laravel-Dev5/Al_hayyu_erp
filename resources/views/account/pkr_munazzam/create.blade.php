@extends('account.layout.master')
@section('page_title', 'HGO to HGO (PKR) Create')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="card-title fs-4 fw-semibold text-dark mb-0">HGO to HGO PKR Transaction</h3>
                        <a href="{{ route('account.pkr_munazzam.show') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bx bx-arrow-back me-1"></i> Back to List
                        </a>
                    </div>

                    <form action="{{ route('account.pkr_munazzam.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <!-- Hajj Season -->
                            <div class="col-md-6 mb-3">
                                <label for="hajj_season_id" class="form-label fw-semibold">Hajj Season</label>
                                <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                                    <option value="">Current Selected Season</option>
                                    @if(isset($seasons))
                                        @foreach ($seasons as $s)
                                            <option value="{{ $s->id }}" {{ (old('hajj_season_id', $selectedSeasonId) == $s->id) ? 'selected' : '' }}>
                                                {{ $s->name }} ({{ $s->year }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <!-- Transaction Date -->
                            <div class="col-md-6 mb-3">
                                <label for="transaction_date" class="form-label fw-semibold">Transaction Date <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date" class="form-control" id="transaction_date"
                                    value="{{ old('transaction_date', date('Y-m-d')) }}" required />
                            </div>

                            <!-- Account Selection -->
                            <div class="col-md-6 mb-3">
                                <label for="account_id" class="form-label fw-semibold">Account</label>
                                <select name="account_id" class="form-select" id="account_id">
                                    @foreach ($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ (old('account_id', 1) == $acc->id) ? 'selected' : '' }}>
                                            {{ $acc->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Credit Agent (Sender) -->
                            <div class="col-md-6 mb-3">
                                <label for="agent_id" class="form-label fw-semibold">Credit To (Sender) <span class="text-danger">*</span></label>
                                <select name="credit_agent_id" class="form-select" id="agent_id" required>
                                    <option value="">Select Credit Account (Sender)</option>
                                    @if (Auth::guard('account')->user()->role_id == 2)
                                        <option value="{{ Auth::guard('account')->id() }}" selected>
                                            {{ Auth::guard('account')->user()->name }}
                                        </option>
                                    @else
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->id }}" {{ old('credit_agent_id') == $agent->id ? 'selected' : '' }}>
                                                {{ $agent->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <!-- Debit Agent (Receiver) -->
                            <div class="col-md-6 mb-3">
                                <label for="debit_agent_id" class="form-label fw-semibold">Debit To (Receiver) <span class="text-danger">*</span></label>
                                <select name="debit_agent_id" class="form-select" id="debit_agent_id" required>
                                    <option value="">Select Debit Account (Receiver)</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent->id }}" {{ old('debit_agent_id') == $agent->id ? 'selected' : '' }}>
                                            {{ $agent->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Proof of Payment -->
                            <div class="col-md-6 mb-3">
                                <label for="payment" class="form-label fw-semibold">Proof of Payment</label>
                                <input type="file" id="payment" name="file" class="form-control">
                                @if ($errors->has('file'))
                                    <span class="text-danger small">{{ $errors->first('file') }}</span>
                                @endif
                            </div>

                            <!-- Amount PKR -->
                            <div class="col-md-4 mb-3">
                                <label for="amount" class="form-label fw-semibold">Credit PKR Amount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="amount" name="amount" class="form-control"
                                    placeholder="Enter Amount" value="{{ old('amount') }}" required>
                            </div>

                            <!-- Rate of Exchange -->
                            <div class="col-md-4 mb-3">
                                <label for="roe" class="form-label fw-semibold">Rate of Exchange (ROE)</label>
                                <input type="number" step="0.0001" name="roe" id="roe" class="form-control"
                                    placeholder="Enter ROE" value="{{ old('roe', 1) }}" readonly>
                            </div>

                            <!-- Amount After ROE -->
                            <div class="col-md-4 mb-3">
                                <label for="after_roe" class="form-label fw-semibold">Debit PKR Amount</label>
                                <input type="text" name="after_roe" id="after_roe" class="form-control bg-light"
                                    value="{{ old('amount') }}" readonly>
                            </div>

                            <!-- Description -->
                            <div class="col-12 mb-3">
                                <label for="description" class="form-label fw-semibold">Description / Remarks</label>
                                <textarea name="reason" rows="2" placeholder="HGO to HGO PKR Transaction details" class="form-control">{{ old('reason') }}</textarea>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bx bx-check-circle me-1"></i> Save Transaction
                                </button>
                                <a href="{{ route('account.pkr_munazzam.show') }}" class="btn btn-secondary ms-2">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const amountInput = document.getElementById('amount');
            const afterRoeInput = document.getElementById('after_roe');

            if (amountInput && afterRoeInput) {
                amountInput.addEventListener('input', function() {
                    afterRoeInput.value = this.value;
                });
            }
        });
    </script>
    @endpush
@endsection
