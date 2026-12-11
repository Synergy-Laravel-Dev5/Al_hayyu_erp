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
                    <hr>

                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Account</th>
                                <th>HGO</th>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Remittance Tax</th>
                                <th>Currency</th>
                                <th>Reason</th>
                                 <th>Remarks</th>
                                <th>Proof of Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $opap)
                                <tr>
                                    <td>{{ $opap->transaction_date }}</td>
                                    <td>
                                        {{ $opap->account_id == 1 ? 'Collection Account (PKR)' : 'Munazzam (USD)' }}
                                    </td>
                                    <td>{{ $opap->agent->name ?? 'N/A' }}</td>
                                    <td>{{ $opap->reference_no }}</td>
                                    <td>{{ number_format($opap->amount, 2) }}</td>
                                    <td>{{ number_format($opap->opap_tax, 2) }}</td>
                                    <td>{{ $opap->currency }}</td>
                                    <td>{{ $opap->reason }}</td>
                                     <td>{{ $opap->remarks ?? '-' }}</td>

                                 <td>
                                    @if($opap->image)
                                    <a href="{{ asset('assets/agent_transactions/' . $opap->image) }}" target="_blank">View Proof</a>
                                    @else
                                    <p>No Proof Found</p>
                                    @endif
                                </td>
                                    <!-- <td>
                                        <form action="{{ route('account.request.opap.reject', $opap->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('POST')
                                            <button type="submit" class="btn btn-danger btn-cancel btn-sm" title="Reject Transaction">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('account.request.opap.accept', $opap->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('POST')
                                            <input type="hidden" name="agent_id" value="{{ $opap->user_id }}">
                                            <input type="hidden" name="account_id" value="{{ $opap->account_id }}">
                                            <input type="hidden" name="amount" value="{{ $opap->amount }}">
                                            <input type="hidden" name="currency" value="{{ $opap->currency }}">
                                            <input type="hidden" name="reason" value="{{ $opap->reason }}">
                                            <input type="hidden" name="roe" value="{{ $opap->roe }}">
                                            <input type="hidden" name="tax" value="{{ $opap->tax ?? 0 }}">
                                        <button class="btn btn-success btn-accept btn-sm" >
                                            <i class="fas fa-check"></i>
                                        </button>
                                        </form>
                                    </td> -->

                                    <td>
    @if(empty($opap->remarks))
        <!-- Reject Button -->
        <button type="button" class="btn btn-danger btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#remarkModal"
            data-action="{{ route('account.request.opap.reject', $opap->id) }}"
            data-type="reject"
            title="Reject Transaction">
            <i class="fas fa-times"></i>
        </button>

        <!-- Accept Button -->
        <button type="button" class="btn btn-success btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#remarkModal"
            data-action="{{ route('account.request.opap.accept', $opap->id) }}"
            data-type="accept"
            data-agent="{{ $opap->user_id }}"
            data-account="{{ $opap->account_id }}"
            data-amount="{{ $opap->amount }}"
            data-currency="{{ $opap->currency }}"
            data-reason="{{ $opap->reason }}"
            data-roe="{{ $opap->roe }}"
            data-tax="{{ $opap->tax ?? 0 }}"
            title="Accept Transaction">
            <i class="fas fa-check"></i>
        </button>
    @else
        <span class="badge">-</span>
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
        var button = event.relatedTarget;
        var actionUrl = button.getAttribute('data-action');
        var type = button.getAttribute('data-type');

        remarkForm.action = actionUrl;

        submitBtn.textContent = (type === 'accept') ? 'Accept Transaction' : 'Reject Transaction';
        submitBtn.className = (type === 'accept') ? 'btn btn-success' : 'btn btn-danger';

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
