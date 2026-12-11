@extends('account.layout.master')

@section('page_title', 'Client Report')

@section('main_section')
    <div class="card">
        <div class="card-body">
            <h4 class="mb-4 fw-semibold">Client Report</h4>
            <form method="GET" action="{{ route('account.client-report.search') }}">
                @csrf
                <div class="row">
                    {{-- Agent --}}
                    <div class="col-4 mb-3">
                        <label for="agent_id" class="form-label">HGO</label>
                        <select name="agent_id" id="agent_id" class="form-select" {{ (isset($restrictedAgentId) && $restrictedAgentId !== null) ? 'readonly' : '' }}>
                            @if(!isset($restrictedAgentId) || $restrictedAgentId === null)
                                <option value="">Select HGO</option>
                            @endif
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}"
                                    {{ request('agent_id') == $agent->id || ((isset($restrictedAgentId) && $restrictedAgentId == $agent->id) || (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id)) ? 'selected' : '' }}>
                                    {{ $agent->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Client --}}
                    <div class="col-4 mb-3">
                        <label for="client_id" class="form-label">Client</label>
                        <select name="client_id" id="client_id" class="form-select client_id">
                            <option value="">Select Client</option>
                            <option value="0" {{ request('client_id') === '0' ? 'selected' : '' }}>All Clients</option>
                        </select>
                    </div>

                    {{-- Bank / Account --}}
                    <div class="col-4 mb-3">
                        <label for="account_id" class="form-label">Bank</label>
                        <select name="account_id" class="form-select" id="account_id">
                            <option value="">Select Bank</option>
                            @if(isset($accounts) && count($accounts) > 0)
                                @foreach ($accounts as $account)
                                    @php
                                        $accountName = $account->name;
                                        if ($accountName === 'Al-Azeem (PKR)') {
                                             $accountName = config('app.al_azeem.pkr');
                                        } elseif ($accountName === 'Al-Azeem (USD)') {
                                             $accountName = config('app.al_azeem.usd');
                                        }
                                    @endphp
                                    <option value="{{ $account->id }}" {{ request('account_id') == $account->id ? 'selected' : '' }}>
                                        {{ $accountName }}
                                    </option>
                                @endforeach
                            @else
                                <option value="3" {{ request('account_id') == 3 ? 'selected' : '' }}>Remittance</option>
                                <option value="4" {{ request('account_id') == 4 ? 'selected' : '' }}>E Wallet</option>
                                <option value="5" {{ request('account_id') == 5 ? 'selected' : '' }}>
                                    {{ config('app.al_azeem.pkr') }}</option>
                                <option value="6" {{ request('account_id') == 6 ? 'selected' : '' }}>
                                    {{ config('app.al_azeem.usd') }}</option>
                            @endif
                        </select>
                    </div>

                    <!-- Hajj Season Selection -->
                    <div class="col-4 mb-3">
                        <label for="hajj_season_id" class="form-label">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                            <option value="">All Hajj Seasons</option>
                            @if(isset($seasons))
                                @foreach ($seasons as $season)
                                    <option value="{{ $season->id }}" {{ (request('hajj_season_id', session('selected_hajj_season_id')) == $season->id) ? 'selected' : '' }}>
                                        {{ $season->name }} ({{ $season->year }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    {{-- From Date --}}
                    <div class="col-4 mb-3">
                        <label class="form-label">From Date</label>
                        <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                    </div>

                    {{-- To Date --}}
                    <div class="col-4 mb-3">
                        <label class="form-label">To Date</label>
                        <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                    </div>

                    {{-- Button --}}
                    <div class="col-4 mb-3 d-flex align-items-end">
                        <button class="btn btn-primary w-100">View Report</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Dependent Dropdown Script --}}
    <script>
        $(document).ready(function() {
            function loadClients(agentId, selectedClientId) {
                let $clientSelect = $('#client_id');
                if (agentId) {
                    $.get("{{ url('/account/get-clients-by-agent') }}/" + agentId, function(data) {
                        $clientSelect.empty();
                        $clientSelect.append('<option value="">Select Client</option>');
                        $clientSelect.append('<option value="0" ' + (String(selectedClientId) === '0' ? 'selected' : '') + '>All Clients</option>');
                        $.each(data, function(key, client) {
                            let isSel = String(client.id) === String(selectedClientId) ? 'selected' : '';
                            $clientSelect.append('<option value="' + client.id + '" ' + isSel + '>' + client.name + '</option>');
                        });
                    }).fail(function(xhr) {
                        console.error('Failed to fetch clients:', xhr.status, xhr.responseText);
                    });
                } else {
                    $clientSelect.empty();
                    $clientSelect.append('<option value="">Select Client</option>');
                    $clientSelect.append('<option value="0">All Clients</option>');
                }
            }

            let currentAgentId = $('#agent_id').val();
            let currentClientId = "{{ request('client_id', '0') }}";

            if (currentAgentId) {
                loadClients(currentAgentId, currentClientId);
            }

            $('#agent_id').on('change', function() {
                loadClients($(this).val(), '0');
            });
        });
    </script>
@endsection
