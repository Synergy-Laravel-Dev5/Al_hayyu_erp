@extends('account.layout.master')
@section('page_title', 'HGO To HGO (PKR) Requests')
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
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold text-dark mb-0">HGO to HGO (PKR) Requests</h3>
                    </div>

                    <div class="table-responsive">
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
                                    @php
                                        $approvalStatus = \Illuminate\Support\Facades\DB::table('transaction_approvals')
                                            ->where('transaction_id', $t->id)
                                            ->pluck('approved', 'email')
                                            ->toArray();

                                        $userEmail = Auth::guard('account')->user()->email ?? null;
                                        $superApproved = isset($approvalStatus['alafuw@gmail.com']) ? (bool)$approvalStatus['alafuw@gmail.com'] : null;
                                        $adminApproved = isset($approvalStatus['mukofficial31@gmail.com']) ? (bool)$approvalStatus['mukofficial31@gmail.com'] : null;
                                        $anyRejected = in_array(false, $approvalStatus ?? []);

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
                                    <tr>
                                        <td class="col-date">{{ \Carbon\Carbon::parse($t->transaction_date)->format('d-M-Y') }}</td>
                                        <td class="col-cheque">{{ $t->account_id == 1 ? 'Collection Account (PKR)' : 'E-Wallet' }}</td>
                                        <td class="col-hgo table-truncate-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $t->agent->name ?? 'N/A' }}" data-full-text="{{ $t->agent->name ?? 'N/A' }}">{{ $t->agent->name ?? 'N/A' }}</td>
                                        <td class="table-truncate-cell" style="max-width: 120px;" title="{{ $t->reference_no }}"><code>{{ $t->reference_no ?? '-' }}</code></td>
                                        <td class="col-amount text-end fw-semibold">{{ number_format($t->amount, 2) }}</td>
                                        <td><span class="badge bg-soft-info text-info">{{ $t->currency }}</span></td>
                                        <td class="reason-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $t->reason }}" data-full-text="{{ $t->reason }}">{{ $t->reason }}</td>
                                        <td class="col-proof text-center">
                                            @if($t->image)
                                                <a href="{{ asset('assets/agent_transactions/' . $t->image) }}" target="_blank"
                                                    class="badge bg-primary text-white text-decoration-none">
                                                    View Proof
                                                </a>
                                            @else
                                                <span class="text-muted small">No Proof</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $statusColor }} p-1 mb-1">{{ $finalStatus }}</span>
                                            <div class="small">
                                                <span class="badge {{ $superApproved === true ? 'bg-success' : ($superApproved === false ? 'bg-danger' : 'bg-secondary') }}">
                                                    {{ $superApproved === true ? 'Super Admin Approved' : ($superApproved === false ? 'Super Admin Rejected' : 'Waiting Super Admin') }}
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            @if(Auth::guard('account')->user()->role_id == 1)
                                                <div class="d-flex gap-1">
                                                    <form action="{{ route('account.pkr_munazzam.accept', $t->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-success btn-sm py-0 px-2">
                                                            <i class="bx bx-check"></i> Accept
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('account.pkr_munazzam.reject', $t->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-danger btn-sm py-0 px-2">
                                                            <i class="bx bx-x"></i> Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-muted small">Submitted</span>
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
    </div>
@endsection
