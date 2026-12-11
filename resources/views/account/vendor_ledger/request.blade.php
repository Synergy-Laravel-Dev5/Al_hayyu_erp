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
                    <h3 class="card-title fs-4 fw-semibold">Request Transactions</h3>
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
                        @foreach ($request as $transaction)
                        @php
                        if ($transaction->account_id == 2) {
                        if ($transaction->currency == 'PKR') {
                        $adjustedAmount = ($transaction->amount / $transaction->roe)- (float)($transaction->tax ?? 0);
                        } elseif ($transaction->currency == 'USD') {
                        $adjustedAmount = ($transaction->amount * $transaction->roe)- (float)($transaction->tax ?? 0);
                        }
                        }
                        else {
                        $adjustedAmount = ($transaction->amount * $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->third_party ?? 0) - (float)($transaction->remittance_tax ?? 0);
                        }
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td>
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
                            <td>{{ $transaction->currency }}</td>
                            <td>{{ $transaction->transaction_type }}</td>
                            <td>{{ Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d ') }}</td>
                            <td>{{ $transaction->reason }}</td>
                            <td>{{ $transaction->remarks ?? '-' }}</td>

                            <td>
                                @if($transaction->image)
                                <a href="{{ asset('assets/agent_transactions/' . $transaction->image) }}" target="_blank">View Proof</a>
                                @else
                                <p>No Proof Found</p>
                                @endif
                            </td>
                            <td>
                                @if(empty($transaction->remarks))
                                <!-- Reject Button (opens modal) -->
                                <button type="button" class="btn btn-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#remarkModal"
                                    data-action="{{ route('account.transactions.reject', $transaction->id) }}"
                                    data-type="reject"
                                    title="Reject Transaction">
                                    <i class="fas fa-times"></i>
                                </button>

                                <!-- Accept Button (opens modal) -->
                                <button type="button" class="btn btn-success btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#remarkModal"
                                    data-action="{{ route('account.transactions.accept', $transaction->id) }}"
                                    data-type="accept"
                                    data-agent="{{ $transaction->user_id }}"
                                    data-account="{{ $transaction->account_id }}"
                                    data-amount="{{ $transaction->amount }}"
                                    data-currency="{{ $transaction->currency }}"
                                    data-transaction_type="{{ $transaction->transaction_type }}"
                                    data-reason="{{ $transaction->reason }}"
                                    data-roe="{{ $transaction->roe }}"
                                    data-tax="{{ $transaction->tax ?? 0 }}"
                                    title="Accept Transaction">
                                    <i class="fas fa-check"></i>
                                </button>
                                @else
                                <span class="badge text-dark">-</span>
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


<!-- Remarks Modal -->
<div class="modal fade" id="remarkModal" tabindex="-1" aria-labelledby="remarkModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="remarkForm" method="POST">
                @csrf
                @method('POST')

                <div class="modal-header">
                    <h5 class="modal-title" id="remarkModalLabel">Add Remarks</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter remarks..." required></textarea>
                    </div>

                    <!-- Hidden Inputs for Accept Form -->
                    <input type="hidden" name="agent_id" id="agent_id">
                    <input type="hidden" name="account_id" id="account_id">
                    <input type="hidden" name="amount" id="amount">
                    <input type="hidden" name="currency" id="currency">
                    <input type="hidden" name="transaction_type" id="transaction_type">
                    <input type="hidden" name="reason" id="reason">
                    <input type="hidden" name="roe" id="roe">
                    <input type="hidden" name="tax" id="tax">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="submitBtn" class="btn btn-primary">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var remarkModal = document.getElementById('remarkModal');
        var remarkForm = document.getElementById('remarkForm');
        var submitBtn = document.getElementById('submitBtn');

        remarkModal.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget; // Button that triggered the modal
            var actionUrl = button.getAttribute('data-action');
            var type = button.getAttribute('data-type');

            // Set form action dynamically
            remarkForm.action = actionUrl;

            // Update button text and color
            submitBtn.textContent = (type === 'accept') ? 'Accept Transaction' : 'Reject Transaction';
            submitBtn.className = (type === 'accept') ? 'btn btn-success' : 'btn btn-danger';

            // Fill hidden inputs (only for accept)
            document.getElementById('agent_id').value = button.getAttribute('data-agent') || '';
            document.getElementById('account_id').value = button.getAttribute('data-account') || '';
            document.getElementById('amount').value = button.getAttribute('data-amount') || '';
            document.getElementById('currency').value = button.getAttribute('data-currency') || '';
            document.getElementById('transaction_type').value = button.getAttribute('data-transaction_type') || '';
            document.getElementById('reason').value = button.getAttribute('data-reason') || '';
            document.getElementById('roe').value = button.getAttribute('data-roe') || '';
            document.getElementById('tax').value = button.getAttribute('data-tax') || '';
        });
    });
</script>

@endsection
