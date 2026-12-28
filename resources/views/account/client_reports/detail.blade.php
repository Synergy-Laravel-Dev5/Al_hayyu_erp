@extends('account.layout.master')

@section('page_title', 'Client Detail')

@section('main_section')
<div class="card shadow border-0 rounded-4 overflow-hidden">
    <div class="card-body p-4">
        {{-- Title --}}
        <h3 class="mb-4 fw-bold text-primary">
            <i class="fas fa-user me-2"></i> Client Details
        </h3>

        {{-- Client Info --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <table class="table table-borderless mb-0">
                    <tr><th class="text-secondary">Name:</th><td>{{ $client->name }}</td></tr>
                    <tr><th class="text-secondary">CNIC:</th><td>{{ $client->cnic }}</td></tr>
                    <tr><th class="text-secondary">Phone:</th><td>{{ $client->phone_number ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">WhatsApp:</th><td>{{ $client->whatsapp_number ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Category:</th><td><span class="badge bg-info">{{ $client->package_category ?? 'N/A' }}</span></td></tr>
                    <tr><th class="text-secondary">Package Duration:</th><td>{{ $client->package_duration ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Package Days:</th><td>{{ $client->package_days ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Package Name:</th><td>{{ $client->package_name ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Passport:</th><td>{{ $client->passport_no }}</td></tr>
                    <tr><th class="text-secondary">Application No:</th><td>{{ $client->application_no }}</td></tr>
                    <tr><th class="text-secondary">Departure From:</th><td>{{ $client->departure_from ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Arrival From:</th><td>{{ $client->arrival_from ?? '-' }}</td></tr>
                    <tr><th class="text-secondary">Payment Plan:</th><td><span class="badge bg-secondary">{{ ucwords($client->payment_plan ?? '-') }}</span></td></tr>
                    <tr><th class="text-secondary">Remarks:</th><td>{{ $client->remarks ?? '-' }}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                @php
                    $calcTotalDeposit = isset($totalDeposit) ? $totalDeposit : $client->payments->sum('deposit_amount');
                    $calcRemainingBalance = isset($remainingBalance) ? $remainingBalance : ($client->package_amount - $calcTotalDeposit);
                @endphp
                <table class="table table-borderless mb-0">
                    <tr>
                        <th class="text-secondary">Package Amount:</th>
                        <td><span class="badge rounded-pill bg-primary px-3 py-2">{{ number_format($client->package_amount, 2) }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Mora 5% Guarantee:</th>
                        <td><span class="badge rounded-pill bg-info text-dark px-3 py-2">{{ number_format($client->mora_guarantee ?? ($client->package_amount * 0.05), 2) }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Total Deposit:</th>
                        <td><span class="badge rounded-pill bg-success px-3 py-2">{{ number_format($calcTotalDeposit, 2) }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Remaining Balance:</th>
                        <td><span class="badge rounded-pill bg-warning text-dark px-3 py-2">{{ number_format($calcRemainingBalance, 2) }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-secondary">HGO:</th>
                        <td>{{ $client->agent->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">City:</th>
                        <td>{{ $client->city ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Province:</th>
                        <td>{{ $client->province ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-secondary">Nationality:</th>
                        <td>{{ ucfirst($client->nationality ?? '-') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Payment History --}}
        <h4 class="mt-5 mb-3 fw-semibold text-dark">
            <i class="fas fa-credit-card me-2"></i> Payment History
        </h4>
        <div class="table-responsive shadow-sm rounded-3">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Reference / Receipt</th>
                        <th>Payment Plan</th>
                        <th>Payment Method</th>
                        <th>Deposit</th>
                        <th>Remaining Balance</th>
                        <th>Proof</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $paymentList = isset($history) ? $history : $client->payments;
                        $runningBalance = (float) $client->package_amount;
                    @endphp
                    @forelse($paymentList as $payment)
                        @php
                            $depositAmt = (float) $payment->deposit_amount;
                            $runningBalance -= $depositAmt;
                            $payDate = ($payment->date instanceof \Carbon\Carbon)
                                ? $payment->date->format('d-m-Y')
                                : (isset($payment->created_at) ? $payment->created_at->format('d-m-Y') : '-');
                            $payProof = $payment->proof_url ?? (!empty($payment->file) ? asset('assets/client_detail/' . $payment->file) : null);
                        @endphp
                        <tr>
                            <td>{{ $payDate }}</td>
                            <td>{{ $payment->receipt_no ?? '-' }}</td>
                            <td>{{ ucwords($payment->payment_plan ?? '-') }}</td>
                            <td>{{ $payment->payment_method ?? '-' }}</td>
                            <td>
                                <span class="text-success fw-bold">{{ number_format($depositAmt, 2) }}</span>
                            </td>
                            <td>
                                <span class="text-danger fw-bold">{{ number_format(max(0, $runningBalance), 2) }}</span>
                            </td>
                            <td>
                                @if ($payProof)
                                    <a href="{{ $payProof }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-folder-open me-2"></i> No payments found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Back Button --}}
        <a href="{{ route('account.client-report.index') }}" class="btn btn-outline-secondary mt-4">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>
</div>
@endsection
