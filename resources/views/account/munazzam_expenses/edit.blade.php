@extends('account.layout.master')

@section('page_title', 'Edit Munazzam Expense')

@section('main_section')
<div class="container-fluid py-2">

    @if($errors->any())
        @foreach($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm border-0 bg-danger text-white" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> {{ $error }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endforeach
    @endif

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white p-4 border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0 fw-bold text-dark">
                    <i class="fas fa-edit text-warning me-2"></i> Edit Munazzam Expense
                </h4>
                <a href="{{ route('account.munazzam-expenses.index') }}" class="btn btn-outline-secondary rounded-pill px-3 btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
        </div>

        <div class="card-body p-4">
            <form action="{{ route('account.munazzam-expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    {{-- Transaction Date --}}
                    <div class="col-md-4">
                        <label for="transaction_date" class="form-label fw-semibold text-secondary">Transaction Date <span class="text-danger">*</span></label>
                        <input type="date" name="transaction_date" id="transaction_date" class="form-control rounded-3" value="{{ old('transaction_date', $expense->transaction_date ? $expense->transaction_date->format('Y-m-d') : date('Y-m-d')) }}" required>
                    </div>

                    {{-- Munazzam User Selection --}}
                    <div class="col-md-4">
                        <label for="user_id" class="form-label fw-semibold text-secondary">Munazzam User / Admin <span class="text-danger">*</span></label>
                        <select name="user_id" id="user_id" class="form-select rounded-3" required>
                            @foreach($munazzamUsers as $user)
                                <option value="{{ $user->id }}" {{ old('user_id', $expense->user_id) == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} (Munazzam Admin)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Reference Number --}}
                    <div class="col-md-4">
                        <label for="reference_no" class="form-label fw-semibold text-secondary">Reference No <span class="text-danger">*</span></label>
                        <input type="text" name="reference_no" id="reference_no" class="form-control rounded-3 fw-bold text-dark" value="{{ old('reference_no', $expense->reference_no) }}" required>
                    </div>
{{-- Bank Selection --}}
<div class="col-md-4">
    <label for="bank_id" class="form-label fw-semibold text-secondary">Bank <span class="text-danger">*</span></label>
    <select name="bank_id" id="bank_id" class="form-select rounded-3" required>
        <option value="">-- Select Bank --</option>
        @foreach(\App\Models\Bank::all() as $bank)
            <option value="{{ $bank->id }}" {{ old('bank_id', $expense->account_id ?? '') == $bank->id ? 'selected' : '' }}>
                {{ $bank->name }} ({{ $bank->account_no }})
            </option>
        @endforeach
    </select>
</div>

                    {{-- Currency --}}
                    <div class="col-md-4">
                        <label for="currency" class="form-label fw-semibold text-secondary">Currency <span class="text-danger">*</span></label>
                        <select name="currency" id="currency" class="form-select rounded-3" required>
                            <option value="PKR" {{ old('currency', $expense->currency) == 'PKR' ? 'selected' : '' }}>PKR (Pakistani Rupee)</option>
                            <option value="SAR" {{ old('currency', $expense->currency) == 'SAR' ? 'selected' : '' }}>SAR (Saudi Riyal)</option>
                        </select>
                    </div>

                    {{-- Amount --}}
                    <div class="col-md-4">
                        <label for="amount" class="form-label fw-semibold text-secondary">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control rounded-3 fs-5 fw-bold" value="{{ old('amount', $expense->amount) }}" required>
                    </div>

                    {{-- ROE --}}
                    <div class="col-md-4">
                        <label for="roe" class="form-label fw-semibold text-secondary">Rate of Exchange (ROE) <span class="text-danger">*</span></label>
                        <input type="number" step="0.0001" name="roe" id="roe" class="form-control rounded-3" value="{{ old('roe', $expense->roe) }}" required>
                    </div>

                    {{-- Expense Head --}}
                    <div class="col-md-4">
                        <label for="expense_type" class="form-label fw-semibold text-secondary">Expense Head <span class="text-danger">*</span></label>
                        <select name="expense_type" id="expense_type" class="form-select rounded-3" required>
                            <option value="">-- Select Expense Head --</option>
                            @foreach($expenseHeads as $head)
                                <option value="{{ $head->name }}" {{ old('expense_type', $expense->expense_type) == $head->name ? 'selected' : '' }}>
                                    {{ $head->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Hajj Season --}}
                    <div class="col-md-4">
                        <label for="hajj_season_id" class="form-label fw-semibold text-secondary">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select rounded-3">
                            @foreach($seasons as $s)
                                <option value="{{ $s->id }}" {{ old('hajj_season_id', $expense->hajj_season_id) == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }} (Year: {{ $s->year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Proof File --}}
                    <div class="col-md-6">
                        <label for="image" class="form-label fw-semibold text-secondary">Update Attachment / Proof</label>
                        <input type="file" name="image" id="image" class="form-control rounded-3">
                        @if($expense->image)
                            <small class="text-muted mt-1 d-block">
                                Current file: <a href="{{ asset('assets/munazzam_expenses/' . $expense->image) }}" target="_blank">View Proof</a>
                            </small>
                        @endif
                    </div>

                    {{-- Reason / Description --}}
                    <div class="col-md-12">
                        <label for="reason" class="form-label fw-semibold text-secondary">Reason / Details</label>
                        <textarea name="reason" id="reason" rows="3" class="form-control rounded-3">{{ old('reason', $expense->reason) }}</textarea>
                    </div>

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-warning py-3 px-5 rounded-3 fw-bold shadow-sm text-dark">
                            <i class="fas fa-save me-2"></i> Update Munazzam Expense
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
