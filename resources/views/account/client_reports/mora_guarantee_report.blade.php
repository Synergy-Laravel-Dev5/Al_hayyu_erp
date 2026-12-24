@extends('account.layout.master')

@section('page_title', 'Mora 5% Guarantee Report')

@section('main_section')
    {{-- Success & Error Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-3" role="alert">
            @foreach ($errors->all() as $error)
                <div><i class="fas fa-exclamation-circle me-2"></i> {{ $error }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            {{-- Filter Card --}}
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="card-title mb-0 fw-bold" style="color: #005087;">
                            <i class="fas fa-shield-alt me-2"></i> Mora 5% Guarantee Report
                        </h4>
                        <div>
                            <button id="exportPDF" class="btn btn-outline-danger btn-sm shadow-sm me-2">
                                <i class="fas fa-file-pdf me-1"></i> Export PDF
                            </button>
                            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm shadow-sm">
                                <i class="fas fa-print me-1"></i> Print
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body bg-light rounded-bottom p-3">
                    <form method="GET" action="{{ route('account.mora-guarantee-report.index') }}" id="moraReportFilter">
                        <div class="row g-3 align-items-end">
                            {{-- HGO Selector --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-secondary">
                                    <i class="fas fa-building me-1"></i> Select HGO 
                                </label>
                                @if(Auth::guard('account')->user()->role_id == 2)
                                    <input type="text" class="form-control" value="{{ Auth::guard('account')->user()->name }}" readonly>
                                    <input type="hidden" name="agent_id" value="{{ Auth::guard('account')->user()->id }}">
                                @else
                                    <select name="agent_id" id="agent_id" class="form-select select2">
                                        <option value="all" {{ $selectedAgentId === 'all' || empty($selectedAgentId) ? 'selected' : '' }}>
                                            -- All HGOs (All Organizers) --
                                        </option>
                                        @foreach($agents as $agent)
                                            <option value="{{ $agent->id }}" {{ (string)$selectedAgentId === (string)$agent->id ? 'selected' : '' }}>
                                                {{ $agent->name }} ({{ $agent->account_no ?? 'No Reg' }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            {{-- From Date --}}
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary">
                                    <i class="far fa-calendar-alt me-1"></i> From Date
                                </label>
                                <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                            </div>

                            {{-- To Date --}}
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary">
                                    <i class="far fa-calendar-alt me-1"></i> To Date
                                </label>
                                <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                            </div>

                            {{-- Filter Buttons --}}
                            <div class="col-md-2 d-flex gap-2">
                                <button type="submit" class="btn text-white w-100 fw-semibold" style="background-color: #005087;">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <a href="{{ route('account.mora-guarantee-report.index') }}" class="btn btn-outline-secondary" title="Reset Filters">
                                    <i class="fas fa-redo-alt"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Summary Cards --}}
            <div class="row mb-4">
                {{-- Total Clients --}}
                <div class="col-md-4 col-sm-6 mb-3 mb-md-0">
                    <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #0d6efd !important;">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Total Clients</span>
                                <h3 class="fw-bold text-primary mb-0">{{ number_format($totalClients) }}</h3>
                                {{-- <small class="text-muted">Registered in selected period</small> --}}
                            </div>
                            <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                                <i class="fas fa-users fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Total Package Amount --}}
                <div class="col-md-4 col-sm-6 mb-3 mb-md-0">
                    <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #198754 !important;">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Total Package Amount</span>
                                <h3 class="fw-bold text-success mb-0">PKR {{ number_format($totalPackageAmount, 2) }}</h3>
                                <small class="text-muted">Sum of clients' packages</small>
                            </div>
                            <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success">
                                <i class="fas fa-money-bill-wave fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Total Mora 5% Guarantee --}}
                <div class="col-md-4 col-sm-12">
                    <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #005087 !important; background-color: #f0f7fc;">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-teal small fw-bold text-uppercase d-block mb-1" style="color: #005087;">Total Mora 5% Guarantee</span>
                                <h3 class="fw-bold mb-0" style="color: #005087;">PKR {{ number_format($totalMoraGuarantee, 2) }}</h3>
                                <small class="text-muted fw-semibold">5% of total package amount</small>
                            </div>
                            <div class="p-3 rounded-circle" style="background-color: rgba(0, 80, 135, 0.15); color: #005087;">
                                <i class="fas fa-shield-alt fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- HGOs Summary Table (Shown when viewing all HGOs) --}}
            @if(count($hgoSummary) > 0)
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h5 class="card-title mb-0 fw-bold" style="color: #005087;">
                            <i class="fas fa-list-alt me-2"></i> HGO-Wise Mora 5% Guarantee Summary
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle">
                                <thead style="background-color: #005087; color: #ffffff;">
                                    <tr>
                                        <th>S.No</th>
                                        <th>Munazzam Reg No</th>
                                        <th>HGO </th>
                                        <th class="text-center">Total Clients</th>
                                        <th class="text-end">Total Package Amount (PKR)</th>
                                        <th class="text-end">Mora 5% Guarantee (PKR)</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($hgoSummary as $summary)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td class="fw-semibold">{{ $summary['agent_account_no'] }}</td>
                                            <td class="fw-semibold">{{ $summary['agent_name'] }}</td>
                                            <td class="text-center">{{ number_format($summary['clients_count']) }}</td>
                                            <td class="text-end fw-semibold">PKR {{ number_format($summary['total_package_amount'], 2) }}</td>
                                            <td class="text-end fw-bold" style="color: #005087;">PKR {{ number_format($summary['total_mora_guarantee'], 2) }}</td>
                                            <td class="text-center">
                                                <a href="{{ route('account.mora-guarantee-report.index', ['agent_id' => $summary['agent_id'], 'start_date' => $startDate, 'end_date' => $endDate]) }}"
                                                   class="btn btn-sm btn-outline-primary" title="Filter this HGO">
                                                    <i class="fas fa-search me-1"></i> View Clients
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot style="background-color: #004f88; color: #ffffff;">
                                    <tr class="fw-bold align-middle">
                                        <th colspan="3" class="text-end text-white">GRAND TOTAL:</th>
                                        <th class="text-center text-white">{{ number_format(collect($hgoSummary)->sum('clients_count')) }}</th>
                                        <th class="text-end text-white">PKR {{ number_format(collect($hgoSummary)->sum('total_package_amount'), 2) }}</th>
                                        <th class="text-end text-white">PKR {{ number_format(collect($hgoSummary)->sum('total_mora_guarantee'), 2) }}</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Clients Detail Table --}}
            <div class="card shadow border-0 rounded-4 overflow-hidden mb-4">
                <div class="card-header d-flex justify-content-between align-items-center text-white p-3" style="background: linear-gradient(135deg, #005087 0%, #00365c 100%);">
                    <h5 class="mb-0 text-white fw-bold">
                        <i class="fas fa-users me-2"></i> Client List & Mora 5% Guarantee Breakdown ({{ $selectedAgentName }})
                    </h5>
                    <span class="badge bg-white text-dark px-3 py-2 fw-semibold">
                        Total Clients: {{ number_format($totalClients) }}
                    </span>
                </div>

                <div class="card-body bg-white p-3">
                    <div class="table-responsive shadow-sm rounded-3">
                        <table id="moraTable" class="table table-bordered table-hover align-middle text-center mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th>S.No</th>
                                    <th>Client Name</th>
                                    <th>CNIC</th>
                                    <th>Passport #</th>
                                    <th>Application No</th>
                                    <th>Payment Plan</th>
                                    <th>Package Category</th>
                                    <th>Package Amount (PKR)</th>
                                    <th class="bg-info text-white">Mora 5% Guarantee (PKR)</th>
                                    <th>HGO </th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($clients as $client)
                                    @php
                                        $pkgAmt = (float) ($client->package_amount ?? 0);
                                        $moraAmt = (float) ($client->mora_guarantee ?? ($pkgAmt * 0.05));
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-semibold text-start">{{ $client->name }}</td>
                                        <td>{{ $client->cnic ?? '-' }}</td>
                                        <td>{{ $client->passport_no ?? '-' }}</td>
                                        <td>{{ $client->application_no ?? '-' }}</td>
                                        <td>
                                            @if($client->payment_plan)
                                                <span class="badge bg-secondary text-capitalize">{{ $client->payment_plan }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @if($client->package_category)
                                                <span class="badge bg-soft-primary text-primary">{{ $client->package_category }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="fw-semibold text-end">
                                            PKR {{ number_format($pkgAmt, 2) }}
                                        </td>
                                        <td class="fw-bold text-end" style="color: #005087; background-color: #f0f8ff;">
                                            PKR {{ number_format($moraAmt, 2) }}
                                        </td>
                                        <td>{{ $client->agent->name ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('account.client-report.detail', $client->id) }}"
                                               class="btn btn-sm btn-outline-info" title="View Detail">
                                                <i class="fas fa-search"></i>
                                            </a>
                                            <a href="{{ route('account.clients.edit', $client->id) }}"
                                               class="btn btn-sm btn-outline-warning" title="Edit Client">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted py-4">
                                            <i class="fas fa-folder-open me-2"></i> No client records found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if(count($clients) > 0)
                                <tfoot class="table-dark">
                                    <tr class="fw-bold align-middle">
                                        <th colspan="7" class="text-end">SUB TOTAL / GRAND TOTAL:</th>
                                        <th class="text-end">PKR {{ number_format($totalPackageAmount, 2) }}</th>
                                        <th class="text-end bg-info text-white">PKR {{ number_format($totalMoraGuarantee, 2) }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                        <div class="text-muted small">
                            @if ($clients->total() > 0)
                                Showing {{ $clients->firstItem() }} to {{ $clients->lastItem() }} of {{ $clients->total() }} clients
                            @else
                                Showing 0 clients
                            @endif
                        </div>
                        <div>{{ $clients->links('pagination::bootstrap-5') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- PDF Export Scripts --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.getElementById('exportPDF').addEventListener('click', function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('landscape');

            const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
            const pageWidth = doc.internal.pageSize.width;

            // Printed Date
            doc.setFontSize(9);
            doc.setTextColor(128, 128, 128);
            const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
            doc.text(`PRINTED ON: ${printedOnDateTime}`, pageWidth - textWidth - 14, 10);

            // Title
            doc.setTextColor(0, 80, 135);
            doc.setFontSize(16);
            doc.text("Mora 5% Guarantee Report", 14, 18);

            // Info Section
            doc.setFontSize(10);
            doc.setTextColor(0, 0, 0);
            doc.text(`Selected HGO: {{ $selectedAgentName }}`, 14, 26);
            doc.text(`Total Clients: {{ number_format($totalClients) }}`, 14, 32);
            doc.text(`Total Package Amount: PKR {{ number_format($totalPackageAmount, 2) }}`, 120, 26);
            doc.text(`Total Mora 5% Guarantee: PKR {{ number_format($totalMoraGuarantee, 2) }}`, 120, 32);

            // Period
            const periodStr = `Period: {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d M, Y') : 'Start' }} - {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d M, Y') : 'End' }}`;
            doc.text(periodStr, 14, 38);

            // Table export
            const table = document.querySelector("#moraTable");
            doc.autoTable({
                html: table,
                startY: 44,
                theme: 'grid',
                headStyles: {
                    fillColor: [0, 80, 135]
                },
                styles: {
                    fontSize: 8
                }
            });

            doc.save(`Mora_5_Percent_Guarantee_Report_{{ \Carbon\Carbon::now()->format('d_M_Y') }}.pdf`);
        });
    </script>
@endsection
