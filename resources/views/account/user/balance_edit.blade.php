@extends('account.layout.master')

@section('main_section')
    <form action="{{ route('account.balance.update', $agent->id) }}" method="POST" enctype="multipart/form-data" class="row">
        @csrf
<input type="hidden" name="id" id="id" value="{{ $agent->id }}">
        <!-- Opening Balance Input -->
        <div class="col-6 mb-3">
            <label for="opening_balance" class="form-label">Opening Balance</label>
            <input type="number" name="opening_balance" class="form-control" placeholder="Enter Balance" value=""
                required>
        </div>

        <!-- Submit Button -->
        <div class="col-12 mt-4 pt-2">
            <button class="btn btn-primary" type="submit">Update Balance</button>
        </div>
    </form>
@endsection
