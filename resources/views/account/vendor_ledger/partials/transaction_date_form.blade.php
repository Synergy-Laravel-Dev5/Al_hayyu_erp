@php
    $formattedDate = $transaction->transaction_date
        ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d')
        : '';
@endphp
<form action="{{ route('account.transactions.updateDate', $transaction->id) }}" method="POST" class="update-transaction-date-form m-0">
    @csrf
    <div class="input-group input-group-sm" style="min-width: 170px;">
        <input type="date" name="transaction_date" class="form-control" value="{{ $formattedDate }}" required>
        <button type="submit" class="btn btn-success" title="Save Transaction Date">
            <i class="fas fa-save"></i>
        </button>
    </div>
</form>
