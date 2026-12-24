@extends('account.layout.master')

@section('page_title', 'Client Report Results')

@section('main_section')
    {{-- Error Messages --}}
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-3" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow border-0 rounded-4 overflow-hidden">

                {{-- Card Header --}}
                <div
                    class="card-header d-flex justify-content-between align-items-center bg-gradient bg-primary text-white p-3">
                    <h5 class="mb-0">
                        <i class="fas fa-users me-2"></i> Client Report Results
                    </h5>
                    <button id="exportPDF" class="btn btn-light btn-sm shadow-sm">
                        <i class="fas fa-file-pdf text-danger me-1"></i> Export PDF
                    </button>
                </div>

                {{-- Card Body --}}
                <div class="card-body bg-white">

                    {{-- Report Information --}}
                    <div class="border rounded-3 p-3 mb-4 bg-light shadow-sm">
                        <h6 class="fw-bold text-secondary mb-3">
                            <i class="fas fa-info-circle me-2"></i> Report Information
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Agent:</strong> {{ $agentName ?? 'N/A' }}</p>
                                @if ($clientName)
                                    <p class="mb-1"><strong>Client:</strong> {{ $clientName }}</p>
                                @endif
                                <p class="mb-1"><strong>Bank:</strong> {{ $accountName ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1">
                                    <strong>Period:</strong>
                                    {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d M, Y') : 'Start' }} →
                                    {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d M, Y') : 'End' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Results Table --}}
                    <div class="table-responsive shadow-sm rounded-3">
                        <table id="clientsTable" class="table table-bordered table-hover align-middle text-center mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th>S.No</th>
                                    <th>Date</th>
                                    <th>Client Name</th>
                                    <th>CNIC</th>
                                    <th>Passport</th>
                                    <th>Application No</th>
                                    <th>Receipt No</th>
                                    <th>Package Amount</th>
                                    <th>Mora 5% Guarantee</th>
                                    <th>Credit Amount</th>
                                    <th>Balance</th>
                                    <th>Balance %</th>
                                    <th>HGO</th>
                                    <th>Proof</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $key = 1; @endphp
                                @forelse($clients as $client)
                                    @php
                                        $entries = (isset($client->report_entries) && count($client->report_entries) > 0)
                                            ? $client->report_entries
                                            : ($client->payments ?? collect());
                                    @endphp
                                    @foreach ($entries as $payment)
                                        @php
                                            $balance = $payment->balance;
                                            $balancePercent =
                                                $client->package_amount > 0
                                                    ? ($balance / $client->package_amount) * 100
                                                    : 0;
                                            $receiptNo = !empty($payment->receipt_no) ? $payment->receipt_no : ($client->receipt_no ?? '-');
                                            $proofUrl = $payment->file_url ?? ($payment->file ? (file_exists(public_path('assets/agent_transactions/' . $payment->file)) ? asset('assets/agent_transactions/' . $payment->file) : asset('assets/client_detail/' . $payment->file)) : null);
                                        @endphp
                                        <tr>
                                            <td>{{ $key++ }}</td>
                                            <td>{{ $payment->deposit_date }}</td>
                                            <td>{{ $client->name }}</td>
                                            <td>{{ $client->cnic }}</td>
                                            <td>{{ $client->passport_no }}</td>
                                            <td>{{ $client->application_no }}</td>
                                            <td>{{ $receiptNo }}</td>
                                            <td>{{ number_format($client->package_amount, 2) }}</td>
                                            <td class="text-primary fw-semibold">
                                                {{ number_format($client->mora_guarantee ?? ($client->package_amount * 0.05), 2) }}
                                            </td>
                                            <td class="text-success fw-semibold">
                                                {{ number_format($payment->deposit_amount, 2) }}</td>
                                            <td class="text-danger fw-semibold">{{ number_format($balance, 2) }}</td>
                                            <td>{{ number_format($balancePercent, 2) }}%</td>
                                            <td>{{ $client->agent->name ?? '-' }}</td>
                                            <td>
                                                @if ($proofUrl)
                                                    <a href="{{ $proofUrl }}"
                                                        target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('account.client-report.detail', $client->id) }}"
                                                    class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-search"></i> Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="15" class="text-center text-muted py-4">
                                            <i class="fas fa-folder-open me-2"></i> No records found
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($clients instanceof \Illuminate\Pagination\AbstractPaginator)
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
                    @endif

                </div> {{-- End Card Body --}}
            </div>
        </div>
    </div>

    {{-- PDF Export Scripts --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.getElementById('exportPDF').addEventListener('click', function() {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF();

            // Printed Date
            doc.setFontSize(10);
            doc.setTextColor(128, 128, 128);
            const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
            const pageWidth = doc.internal.pageSize.width;
            const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
            doc.text(`PRINTED ON: ${printedOnDateTime}`, pageWidth - textWidth - 14, 10);

            // Title
            doc.setTextColor(0, 0, 0);
            doc.setFontSize(16);
            doc.text("Client Report Results", 14, 20);

            // Info Section
            doc.setFontSize(11);
            doc.text(`Agent: {{ $agentName ?? 'N/A' }}`, 14, 30);
            @if ($clientName)
                doc.text(`Client: {{ $clientName }}`, 14, 36);
                doc.text(`Bank: {{ $accountName ?? 'N/A' }}`, 14, 42);
                doc.text(
                    `Period: ${"{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : '' }}"} - ${"{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : '' }}"}`,
                    14, 48);
            @else
                doc.text(`Bank: {{ $accountName ?? 'N/A' }}`, 14, 36);
                doc.text(
                    `Period: ${"{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : '' }}"} - ${"{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : '' }}"}`,
                    14, 42);
            @endif

            // Table export
            const table = document.querySelector("#clientsTable");
            doc.autoTable({
                html: table,
                startY: 55,
                theme: 'grid',
                headStyles: {
                    fillColor: [41, 128, 185]
                },
                styles: {
                    fontSize: 8
                }
            });

            doc.save(`Client_Report_{{ \Carbon\Carbon::now()->format('d_M_Y') }}.pdf`);
        });
    </script>
@endsection
