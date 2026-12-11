@extends('account.layout.master')
@section('page_title', 'HGO to HGO (PKR) Edit')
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
                        <h3 class="card-title fs-4 fw-semibold text-dark mb-0">Edit HGO to HGO (PKR) Transaction</h3>
                        <a href="{{ route('account.pkr_munazzam.show') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bx bx-arrow-back me-1"></i> Back to List
                        </a>
                    </div>

                    <form action="{{ route('account.pkr_munazzam.update', $transaction->id) }}" method="POST" id="transactionForm">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <!-- Transaction Date -->
                            <div class="col-md-6 mb-3">
                                <label for="transaction_date" class="form-label fw-semibold">Transaction Date <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date" class="form-control" id="transaction_date"
                                    value="{{ old('transaction_date', $transaction->transaction_date) }}" required />
                            </div>

                            <!-- HGO -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">HGO</label>
                                <input type="text" class="form-control bg-light" readonly value="{{ $transaction->agent->name ?? 'N/A' }}">
                            </div>

                            <!-- Amount -->
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label fw-semibold">Amount PKR <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="amount" name="amount" class="form-control"
                                    placeholder="Enter Amount" value="{{ old('amount', $transaction->amount) }}" required>
                            </div>

                            <!-- Rate of Exchange -->
                            <div class="col-md-6 mb-3">
                                <label for="roe" class="form-label fw-semibold">Rate of Exchange (ROE)</label>
                                <input type="number" step="0.0001" name="roe" id="roe" class="form-control"
                                    placeholder="Enter ROE" value="{{ old('roe', $transaction->roe ?? 1) }}">
                            </div>

                            <!-- Description -->
                            <div class="col-12 mb-3">
                                <label for="description" class="form-label fw-semibold">Description</label>
                                <textarea name="reason" rows="2" class="form-control">{{ old('reason', $transaction->reason) }}</textarea>
                            </div>

                            <!-- Submit Button -->
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bx bx-check-circle me-1"></i> Update Transaction
                                </button>
                                <a href="{{ route('account.pkr_munazzam.show') }}" class="btn btn-secondary ms-2">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
