@extends('account.layout.master')

@section('page_title', 'Client Report Filter')

@section('main_section')
<div class="card">
    <div class="card-body">
        <h4 class="mb-4 fw-semibold">Client Report Filter</h4>
        <form method="GET" action="{{ route('account.client-report.search') }}">
            <div class="row">
                {{-- Agent Filter --}}
                <div class="col-3 mb-4">
                    <label for="agent_id" class="form-label">Agents</label>
                    <select name="agent_id" id="agent_id" class="form-select">
                        <option value="">All Agents</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" {{ request('agent_id') == $agent->id || (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id) ? 'selected' : '' }}>
                                {{ $agent->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Account Filter (DB se) --}}
                <div class="col-3 mb-4">
                    <label for="account_id" class="form-label">Accounts</label>
                    <select name="account_id" id="account_id" class="form-select">
                        <option value="">All Accounts</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" {{ request('account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Date From --}}
                <div class="col-3 mb-3">
                    <label for="start_date" class="form-label">From Date</label>
                    <input type="date" name="start_date" class="form-control" id="start_date"
                           value="{{ request('start_date', date('Y-m-d')) }}">
                </div>

                {{-- Date To --}}
                <div class="col-3 mb-3">
                    <label for="end_date" class="form-label">To Date</label>
                    <input type="date" name="end_date" class="form-control" id="end_date"
                           value="{{ request('end_date') }}">
                </div>

                {{-- Submit --}}
                <div class="col-12 mt-3">
                    <button type="submit" class="btn btn-primary">View Report</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
