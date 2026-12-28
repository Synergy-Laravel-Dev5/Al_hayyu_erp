@extends('account.layout.master')
@section('page_title', 'Remittance Details')
@section('main_section')

<div class="card shadow border-0 rounded-4 overflow-hidden">
    <div class="card-body p-4">
        {{-- Title --}}
        <h3 class="mb-4 fw-bold text-primary">
            <i class="fas fa-file-invoice-dollar me-2"></i> Remittance Transaction Details
        </h3>

        {{-- Transaction Info --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr><th class="text-secondary">Date:</th><td>{{ $opap->transaction_date ?? 'N/A' }}</td></tr>
                    <tr><th class="text-secondary">From Account:</th>
                        <td>{{ \App\Models\Account::find($opap->account_id)->name ?? ($opap->account_id == 1 ? 'Collection Account (PKR)' : ($opap->account_id == 2 ? 'Munazzam (USD)' : 'N/A')) }}</td></tr>
                    <tr><th class="text-secondary">To Account:</th><td>{{ \App\Models\Account::find($opap->from_account)->name ?? ($data->name ?? 'Remittance Account') }}</td></tr>
                    <tr><th class="text-secondary">Bank:</th><td>{{ $opap->bank ? $opap->bank->name . ' (' . $opap->bank->account_no . ')' : 'N/A' }}</td></tr>
                    <tr><th class="text-secondary">Transaction Type:</th><td>{{ $opap->transaction_type }}</td></tr>
                    <tr><th class="text-secondary">Reference No:</th><td>{{ $opap->reference_no }}</td></tr>
                </table>
            </div>

            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr><th class="text-secondary">ROE:</th><td>{{ $opap->roe }}</td></tr>
                    <tr><th class="text-secondary">Remittance Tax:</th><td>{{ $opap->opap_tax }}</td></tr>
                    <tr><th class="text-secondary">Bank Tax:</th><td>{{ $opap->tax }}</td></tr>
                    <tr><th class="text-secondary">Remittance Tax PKR:</th><td>{{ $opap->remittence_tax }}</td></tr>
                    <tr><th class="text-secondary">Third Party Charges:</th><td>{{ $opap->third_party_tax }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Proof + Amount + Description --}}
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <label class="fw-semibold text-secondary">Proof of Payment:</label><br>
                @if($opap->image)
                    <a href="{{ asset('assets/agent_transactions/'.$opap->image) }}"
                       target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-file-alt me-1"></i> View File
                    </a>
                @else
                    <span class="text-muted">No file uploaded</span>
                @endif
            </div>
            <div class="col-md-4 mb-3">
                <label class="fw-semibold text-secondary">Total Amount:</label><br>
                <span class="badge rounded-pill bg-success px-3 py-2">
                    {{ number_format($opap->total_amount ?? $opap->amount, 2) }}
                </span>
            </div>
            <div class="col-md-12 mb-3">
                <label class="fw-semibold text-secondary">Description:</label>
                <div class="border rounded p-2 bg-light">{{ $opap->reason }}</div>
            </div>
        </div>

        {{-- Agents Section --}}
        <h4 class="mt-4 mb-3 fw-semibold text-dark">
            <i class="fas fa-users me-2"></i> HGO
        </h4>
        <div class="table-responsive shadow-sm rounded-3">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>HGO</th>
                        <th>Amount (Bank Currency)</th>
                        <th>Bank Tax</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $grandTotal = 0;
                        $totalTax = 0;
                    @endphp
                    @forelse($transactions as $transaction)
                        @php
                            $grandTotal += $transaction->amount ?? 0;
                            $totalTax += $transaction->tax ?? 0;
                        @endphp
                        <tr>
                            <td>{{ optional($transaction->agent)->name ?? 'N/A' }}</td>
                            <td class="text-success fw-bold">{{ number_format($transaction->amount ?? 0, 2) }}</td>
                            <td class="text-danger fw-bold">{{ number_format($transaction->tax ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="fas fa-folder-open me-2"></i> No agents found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Summary Totals --}}
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="p-3 bg-success bg-opacity-10 border border-success rounded-3">
                    <h5 class="text-success mb-1 fw-bold"> Grand Total (Remittance in SAR)</h5>
                    <h4 class="fw-bolder text-success mb-0">{{ number_format($grandTotal, 2) }}</h4>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-danger bg-opacity-10 border border-danger rounded-3">
                    <h5 class="text-danger mb-1 fw-bold">Total Bank Tax</h5>
                    <h4 class="fw-bolder text-danger mb-0">{{ number_format($totalTax, 2) }}</h4>
                </div>
            </div>
        </div>

        {{-- Back Button --}}
        <a href="{{ route('account.opap.index') }}" class="btn btn-outline-secondary mt-4">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

@endsection
