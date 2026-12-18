@extends('account.layout.master')

@section('page_title', 'Active Client Report')

@section('main_section')
    <div class="row">
        <div class="col-12">
            {{-- Filter Card --}}
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-white">
                        <i class="bx bx-user-check me-2"></i> Active Client Report (Paid Clients)
                    </h5>
                    <div class="d-flex gap-2">
                        <a href="{{ route('account.active-client-report.excel', ['agent_id' => $selectedAgentId]) }}"
                           class="btn btn-light btn-sm fw-semibold">
                            <i class="bx bxs-spreadsheet text-success me-1"></i> Export Excel
                        </a>
                        <a href="{{ route('account.active-client-report.pdf', ['agent_id' => $selectedAgentId]) }}"
                           class="btn btn-light btn-sm fw-semibold">
                            <i class="bx bxs-file-pdf text-danger me-1"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('account.active-client-report.index') }}" class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label for="agent_id" class="form-label fw-semibold">HGO Name</label>
                            <select name="agent_id" id="agent_id" class="form-select">
                                @if(Auth::guard('account')->user()->role_id != 2)
                                    <option value="all" {{ $selectedAgentId === 'all' ? 'selected' : '' }}>All HGOs</option>
                                @endif
                                @foreach($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ (string)$selectedAgentId === (string)$agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-filter-alt me-1"></i> Filter
                            </button>
                            <a href="{{ route('account.active-client-report.index') }}" class="btn btn-secondary">
                                <i class="bx bx-reset me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Summary Cards --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <p class="text-muted mb-1">Active Clients</p>
                            <h4 class="mb-0 fw-bold text-primary">{{ number_format($totalClients) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Package Amount</p>
                            <h4 class="mb-0 fw-bold text-dark">PKR {{ number_format($totalPackageAmount, 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Received Amount</p>
                            <h4 class="mb-0 fw-bold text-success">PKR {{ number_format($totalReceivedAmount, 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Balance</p>
                            <h4 class="mb-0 fw-bold text-danger">PKR {{ number_format($totalBalanceAmount, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Report Table --}}
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">
                        Showing: {{ $selectedAgentName }} ({{ $totalClients }} {{ \Illuminate\Support\Str::plural('client', $totalClients) }})
                    </h6>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>HGO Name</th>
                                <th>Client Name</th>
                                <th>Passport No.</th>
                                <th>CNIC</th>
                                <th class="text-end">Package Amount</th>
                                <th class="text-end">Received Amount</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clients as $index => $client)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $client->agent->name ?? 'N/A' }}</td>
                                    <td>{{ $client->name }}</td>
                                    <td>{{ $client->passport_no ?? '-' }}</td>
                                    <td>{{ $client->cnic ?? '-' }}</td>
                                    <td class="text-end">PKR {{ number_format((float) ($client->package_amount ?? 0), 2) }}</td>
                                    <td class="text-end text-success fw-semibold">PKR {{ number_format($client->received_amount, 2) }}</td>
                                    <td class="text-end text-danger fw-semibold">PKR {{ number_format($client->balance_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        No active clients with received payments found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($clients->isNotEmpty())
                            <tfoot class="table-secondary fw-bold">
                                <tr>
                                    <td colspan="5" class="text-end">Total:</td>
                                    <td class="text-end">PKR {{ number_format($totalPackageAmount, 2) }}</td>
                                    <td class="text-end text-success">PKR {{ number_format($totalReceivedAmount, 2) }}</td>
                                    <td class="text-end text-danger">PKR {{ number_format($totalBalanceAmount, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
