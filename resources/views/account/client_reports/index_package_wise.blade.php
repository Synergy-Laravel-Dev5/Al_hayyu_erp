@extends('account.layout.master')

@section('page_title', 'Client Report Package Wise')

@section('main_section')
    <div class="card">
        <div class="card-body">
            <h4 class="mb-4 fw-semibold">Client Report Package Wise</h4>
            <form method="GET" action="{{ route('account.client-report.package-wise.search') }}">
                @csrf
                <div class="row">
                    {{-- Agent (HGO) --}}
                    <div class="col-4 mb-3">
                        <label for="agent_id" class="form-label">HGO</label>
                        <select name="agent_id" id="agent_id" class="form-select" required>
                            <option value="">Select HGO</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}"
                                    {{ request('agent_id') == $agent->id || (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id) ? 'selected' : '' }}>
                                    {{ $agent->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Package Amount Dropdown --}}
                    <div class="col-4 mb-3">
                        <label for="package_amount" class="form-label">Package Amount</label>
                        <select name="package_amount" id="package_amount" class="form-select">
                            <option value="">Select Package Amount</option>
                            <option value="all" {{ request('package_amount') === 'all' ? 'selected' : '' }}>All Package Amount</option>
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

                    {{-- Button --}}
                    <div class="col-12 mb-3 d-flex justify-content-end">
                        <button class="btn btn-primary px-4">View Report</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Dependent Dropdown Script --}}
    <script>
        $(document).ready(function() {
            $('#agent_id').on('change', function() {
                let agentId = $(this).val();
                let $packageSelect = $('#package_amount');

                if (agentId) {
                    $.get("{{ url('/account/get-packages-by-agent') }}/" + agentId, function(data) {
                        $packageSelect.empty();
                        $packageSelect.append('<option value="">Select Package Amount</option>');
                        $packageSelect.append('<option value="all">All Package Amount</option>');
                        $.each(data, function(key, packageAmount) {
                            // format as number with commas for user friendly view but store raw
                            let formatted = parseFloat(packageAmount).toLocaleString();
                            $packageSelect.append('<option value="' + packageAmount + '">' + formatted + '</option>');
                        });
                    }).fail(function(xhr) {
                        console.error('Failed to fetch packages:', xhr.status, xhr.responseText);
                    });
                } else {
                    $packageSelect.empty();
                    $packageSelect.append('<option value="">Select Package Amount</option>');
                }
            });

            // Trigger change if agent_id is pre-selected
            if ($('#agent_id').val()) {
                $('#agent_id').trigger('change');
            }
        });
    </script>
@endsection
