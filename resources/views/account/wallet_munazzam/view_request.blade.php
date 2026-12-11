@extends('account.layout.master')

@section('main_section')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <hr>
                <table id="datatable" class="table table-bordered table-hover align-middle w-100" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th class="col-date text-nowrap">Date</th>
                            <th class="col-cheque text-nowrap">Account</th>
                            <th class="col-hgo text-nowrap">HGO</th>
                            <th class="text-nowrap" style="max-width: 120px;">Reference</th>
                            <th class="col-amount text-nowrap text-end">Amount</th>
                            <th class="text-nowrap" style="width: 70px;">Currency</th>
                            <th class="col-reason text-nowrap">Reason</th>
                            <th class="col-proof text-nowrap text-center">Proof of Payment</th>
                            <th class="text-nowrap" style="max-width: 150px;">Status</th>
                            <th class="text-nowrap text-center" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $t)
                        <tr>
                            <td class="col-date">{{ $t->transaction_date }}</td>
                            <td class="col-cheque">{{ $t->account_id == 1 ? 'PKR' : 'E-Wallet' }}</td>
                            <td class="col-hgo table-truncate-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $t->agent->name ?? 'N/A' }}" data-full-text="{{ $t->agent->name ?? 'N/A' }}">{{ $t->agent->name ?? 'N/A' }}</td>
                            <td class="table-truncate-cell" style="max-width: 120px;" title="{{ $t->reference_no }}"><code>{{ $t->reference_no }}</code></td>
                            <td class="col-amount text-end fw-semibold">{{ number_format($t->amount, 2) }}</td>
                            <td><span class="badge bg-info-subtle text-info border border-info-subtle">{{ $t->currency }}</span></td>
                            <td class="reason-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $t->reason }}" data-full-text="{{ $t->reason }}">{{ $t->reason }}</td>
                            <td class="col-proof text-center">
                                @if($t->image)
                                <a href="{{ asset('assets/agent_transactions/' . $t->image) }}" target="_blank" class="badge bg-primary text-white text-decoration-none">View Proof</a>
                                @else
                                <span class="text-muted small">No Proof</span>
                                @endif
                            </td>
                            <td>
    @php
  

    // 🔹 Fetch all approval statuses for this transaction
    $approvalStatus = DB::table('transaction_approvals')
        ->where('transaction_id', $t->id)
        ->pluck('approved', 'email')
        ->toArray();

    $userEmail = Auth::guard('account')->user()->email ?? null;
    $allowedEmails = ['mukofficial31@gmail.com', 'alafuw@gmail.com'];

    // 🔹 Convert values to proper booleans
    $superApproved = isset($approvalStatus['alafuw@gmail.com']) ? (bool)$approvalStatus['alafuw@gmail.com'] : null;
    $adminApproved = isset($approvalStatus['mukofficial31@gmail.com']) ? (bool)$approvalStatus['mukofficial31@gmail.com'] : null;
    $anyRejected = in_array(false, $approvalStatus ?? []);

    // 🔹 Determine overall final status
    if ($anyRejected) {
        $finalStatus = 'Rejected';
        $statusColor = 'danger';
    } elseif ($superApproved === true && $adminApproved === true) {
        $finalStatus = 'Approved';
        $statusColor = 'success';
    } elseif ($superApproved === true && $adminApproved === null) {
        $finalStatus = 'Waiting Admin';
        $statusColor = 'warning text-dark';
    } elseif ($adminApproved === true && $superApproved === null) {
        $finalStatus = 'Waiting Super Admin';
        $statusColor = 'warning text-dark';
    } else {
        $finalStatus = 'Pending';
        $statusColor = 'secondary';
    }
    @endphp

    {{-- 🌐 Overall Status --}}
    <div class="mb-2">
        <span class="badge bg-{{ $statusColor }} p-2">{{ $finalStatus }}</span>
    </div>

    {{-- 👥 Detailed Status --}}
    <div class="mb-2">
        {{-- Super Admin --}}
        <span class="badge
            {{ $superApproved === true ? 'bg-success' : ($superApproved === false ? 'bg-danger' : 'bg-secondary') }}">
            {{ $superApproved === true ? 'Super Admin Approved' : ($superApproved === false ? 'Super Admin Rejected' : 'Waiting Super Admin') }}
        </span>
        <br>
        {{-- Admin --}}
        <span class="badge
            {{ $adminApproved === true ? 'bg-success' : ($adminApproved === false ? 'bg-danger' : 'bg-secondary') }}">
            {{ $adminApproved === true ? 'Admin Approved' : ($adminApproved === false ? 'Admin Rejected' : 'Waiting Admin') }}
        </span>
    </div>
</td>

<td>
    {{-- ⚙️ Action Buttons --}}
    @if(in_array($finalStatus, ['Pending', 'Waiting Admin', 'Waiting Super Admin']))
        {{-- Reject --}}
        <form action="{{ route('account.walletrequest.reject', $t->id) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit"
                class="btn btn-danger btn-sm"
                title="Reject Transaction"
                {{ !in_array($userEmail, $allowedEmails) || isset($approvalStatus[$userEmail]) ? 'disabled' : '' }}>
                <i class="fas fa-times"></i>
            </button>
        </form>

        {{-- Accept --}}
        <form action="{{ route('account.walletrequest.accept', $t->id) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit"
                class="btn btn-success btn-sm"
                title="Approve Transaction"
                {{ !in_array($userEmail, $allowedEmails) || isset($approvalStatus[$userEmail]) ? 'disabled' : '' }}>
                <i class="fas fa-check"></i>
            </button>
        </form>
    @endif
</td>

                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
