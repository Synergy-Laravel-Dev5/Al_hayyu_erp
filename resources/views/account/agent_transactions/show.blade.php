@extends('account.layout.master')
@section('page_title', 'Agent Transaction Details')
@section('main_section')
<div class="card shadow border-0 rounded-4 overflow-hidden">
    <div class="card-body p-4">
        {{-- Title --}}
        <h3 class="mb-4 fw-bold text-primary">
            <i class="fas fa-file-invoice-dollar me-2"></i> HGO Transaction Details
        </h3>
        {{-- Transaction Info --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr>
                        <th class="text-secondary">Transaction Date:</th>
                        <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d-m-Y') ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">HGO:</th>
                        <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Account:</th>
                        <td>{{ $transaction->account->name ?? 'Vendor E Wallet' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Reference No:</th>
                        <td>{{ $transaction->reference_no ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Transaction Type:</th>
                        <td>{{ $transaction->transaction_type ?? 'N/A' }}</td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr>
                        <th class="text-secondary">Currency:</th>
                        <td>{{ $transaction->currency ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Rate of Exchange (ROE):</th>
                        <td>{{ $transaction->roe ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Tax/Bank Charges (PKR):</th>
                        <td>{{ number_format($transaction->tax ?? 0, 2) }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Remittance Charges:</th>
                        <td>{{ number_format($transaction->remittance_tax ?? 0, 2) }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Third Party Charges:</th>
                        <td>{{ number_format($transaction->third_party ?? 0, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
        {{-- Proof + Amount + Description --}}
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <label class="fw-semibold text-secondary">Proof of Payment:</label><br>
                @if($transaction->proof_url || $transaction->image || $transaction->file)
                    <a href="{{ $transaction->proof_url ?? asset('assets/agent_transactions/'.($transaction->image ?? $transaction->file)) }}"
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
                    @php
                        if ($transaction->transaction_type == 'Credit') {
                            if($transaction->currency == 'PKR') {
                                $amounts = $transaction->amount / $transaction->roe - (float)($transaction->tax ?? 0) - (float)($transaction->remittance_tax ?? 0) - (float)($transaction->third_party ?? 0);
                            } else {
                                $amounts = $transaction->amount * $transaction->roe - (float)($transaction->tax ?? 0) - (float)($transaction->remittance_tax ?? 0) - (float)($transaction->third_party ?? 0);
                            }
                        } elseif ($transaction->transaction_type == 'Debit') {
                            $amounts = $transaction->amount * $transaction->roe;
                        }
                    @endphp
                    {{ number_format($amounts ?? $transaction->amount, 2) }}
                </span>
            </div>
            <div class="col-md-12 mb-3">
                <label class="fw-semibold text-secondary">Description:</label>
                <div class="border rounded p-2 bg-light">{{ $transaction->reason ?? 'N/A' }}</div>
            </div>
        </div>
        {{-- Agents Section (Optional, if multiple agents are involved) --}}
        @if(isset($transactions) && count($transactions) > 0)
        <h4 class="mt-4 mb-3 fw-semibold text-dark">
            <i class="fas fa-users me-2"></i> Related Transactions
        </h4>
        <div class="table-responsive shadow-sm rounded-3">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>HGO</th>
                        <th>Amount ({{ $transaction->currency }})</th>
                        <th>Tax/Bank Charges</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $grandTotal = 0;
                        $totalTax = 0;
                    @endphp
                    @forelse($transactions as $relatedTransaction)
                        @php
                            if ($relatedTransaction->transaction_type == 'Credit') {
                                if($relatedTransaction->currency == 'PKR') {
                                    $amounts = $relatedTransaction->amount / $relatedTransaction->roe - (float)($relatedTransaction->tax ?? 0) - (float)($relatedTransaction->remittance_tax ?? 0) - (float)($relatedTransaction->third_party ?? 0);
                                } else {
                                    $amounts = $relatedTransaction->amount * $relatedTransaction->roe - (float)($relatedTransaction->tax ?? 0) - (float)($relatedTransaction->remittance_tax ?? 0) - (float)($relatedTransaction->third_party ?? 0);
                                }
                            } elseif ($relatedTransaction->transaction_type == 'Debit') {
                                $amounts = $relatedTransaction->amount * $relatedTransaction->roe;
                            }
                            $grandTotal += $amounts ?? 0;
                            $totalTax += $relatedTransaction->tax ?? 0;
                        @endphp
                        <tr>
                            <td>{{ optional($relatedTransaction->agent)->name ?? 'N/A' }}</td>
                            <td class="text-success fw-bold">{{ number_format($amounts ?? 0, 2) }}</td>
                            <td class="text-danger fw-bold">{{ number_format($relatedTransaction->tax ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="fas fa-folder-open me-2"></i> No related transactions found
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
                    <h5 class="text-success mb-1 fw-bold">Grand Total ({{ $transaction->currency }})</h5>
                    <h4 class="fw-bolder text-success mb-0">{{ number_format($grandTotal, 2) }}</h4>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-danger bg-opacity-10 border border-danger rounded-3">
                    <h5 class="text-danger mb-1 fw-bold">Total Tax/Bank Charges</h5>
                    <h4 class="fw-bolder text-danger mb-0">{{ number_format($totalTax, 2) }}</h4>
                </div>
            </div>
        </div>
        @endif
        {{-- Back Button --}}
        <a href="{{ route('account.agent-transactions.index') }}" class="btn btn-outline-secondary mt-4">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>
@endsection
