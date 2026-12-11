@extends('account.layout.master')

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
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold">HGO Transactions</h3>

                        @if(Auth::guard('account')->user()->user_role == 0)

                            <div>
                                <a href="{{ route('account.agent-transactions.create') }}" class="btn btn-primary waves-effect waves-light">
                                    <i class="fa fa-plus-circle me-2"></i> Add Transaction
                                </a>
                            </div>
                        @endif
                    </div>


                    <hr>

                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>HGO</th>
                                <th>Client Name</th>
                                <th>Passport No</th>
                                <th>Account</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Transaction Type</th>
                                <th>Transaction Date</th>
                                <th>Reason</th>
                                <th>Remarks</th>
                                 <th>Proof of Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transactions as $transaction)
                            @php
                                 if ($transaction->account_id == 2) {
                                if ($transaction->currency == 'PKR') {
                                    $adjustedAmount = ($transaction->amount / $transaction->roe)- (float)($transaction->tax ?? 0);
                                } elseif ($transaction->currency == 'USD') {
                                    $adjustedAmount = ($transaction->amount * $transaction->roe)- (float)($transaction->tax ?? 0);
                                }
                            }
                            else {
                                // Ensure tax is treated as a float to avoid type issues
                                $adjustedAmount = ($transaction->amount * $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->third_party ?? 0) - (float)($transaction->remittance_tax ?? 0);
                            }
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td> <!-- Agent relationship -->
                                <td>
                                    @if ($transaction->client)
                                        <span class="fw-semibold text-primary" title="{{ $transaction->client->name }}">
                                            {{ $transaction->client->name }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($transaction->client && $transaction->client->passport_no)
                                        <span class="badge bg-light text-dark border">
                                            {{ $transaction->client->passport_no }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $transaction->account->name ?? 'Vendor E wWallet'}}</td>
                                <td>
                                    {{ number_format($adjustedAmount, 2) }}

                                </td>
                                {{-- <td>
                                    @php
                                        $amount = (float)$transaction->amount;
                                        $roe = (float)$transaction->roe;
                                        $tax = (float)($transaction->tax ?? 0);
                                        $totalAmount = ($amount * $roe) + $tax;
                                    @endphp
                                    {{ number_format($totalAmount, 2) }}
                                </td> --}}
                                <td>{{ $transaction->currency }}</td>
                                <td>{{ $transaction->transaction_type }}</td>
                                <td>{{ Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d H:i') }}</td>
                                <td>{{ $transaction->reason }}</td>
                                 <td>{{ $transaction->remarks ?? '-' }}</td>
                                  <td>
                                    @if($transaction->proof_url || $transaction->image)
                                    <a href="{{ $transaction->proof_url ?? asset('assets/agent_transactions/' . $transaction->image) }}" target="_blank">View Proof</a>
                                    @else
                                    <p>No Proof Found</p>
                                    @endif
                                </td>
                                <td>


                                    @if(Auth::guard('account')->user()->role_id == 2)
                                    <a href="{{ route('account.agent-transactions.edit', $transaction->id) }}" class="btn btn-sm btn-success d-inline">
                                        <i class="fas fa-edit"></i>
                                    </a>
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
