@extends('account.layout.master')
@section('page_title', 'E Wallet Details')
@section('main_section')

<div class="card shadow border-0 rounded-4 overflow-hidden">
    <div class="card-body p-4">

        {{-- Title --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-primary mb-0">
                <i class="fas fa-wallet me-2"></i> E Wallet Transaction Details
            </h3>
            <a href="{{ route('account.wallet.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        {{-- Transaction Info --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr><th class="text-secondary">Date:</th><td>{{ $opap->transaction_date }}</td></tr>
                    <tr><th class="text-secondary">From Account:</th>
                        <td>{{ $opap->from_account == 1 ? 'Collection Account (PKR)' : ($opap->from_account == 3 ? 'Remittance (PKR)' : 'Collection Account (PKR)') }}</td>
                    </tr>
                    <tr><th class="text-secondary">To Account:</th><td>{{ $data->name ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">HGO:</th><td>{{ $opap->agent->name ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Reference No:</th><td>{{ $opap->reference_no }}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr>
                        <th class="text-secondary">Amount:</th>
                        <td><span class="badge rounded-pill bg-success px-3 py-2">{{ number_format($opap->total_amount, 2) }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Currency:</th>
                        <td><span class="badge rounded-pill bg-info text-dark px-3 py-2">{{ $opap->currency }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Reason:</th>
                        <td>{{ $opap->reason }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Agents Table --}}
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
                    @forelse($transactions as $transaction)
                        <tr>
                            <td>{{ optional($transaction->agent)->name ?? 'N/A' }}</td>
                            <td class="text-success fw-bold">{{ number_format($transaction->amount ?? 0, 2) }}</td>
                            <td class="text-danger fw-bold">{{ number_format($transaction->tax ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="fas fa-folder-open me-2"></i> No HGO found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Actions --}}
        <div class="mt-3">
            @if(Auth::guard('account')->user()->role_id == 1)
                <form action="{{ route('account.wallet.search') }}" method="GET" class="d-inline">
                    <input type="hidden" name="reference_no" value="{{ $opap->reference_no }}">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
