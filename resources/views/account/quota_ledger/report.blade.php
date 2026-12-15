@extends('account.layout.master')
@section('main_section')

    <div class="row d-print-none mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h4 class="fw-bold text-dark mb-0"><i class="bx bx-file text-primary me-2"></i>Quota Payment Ledger Report</h4>
            <div>
                <button id="exportPDF" class="btn btn-warning btn-sm me-2">
                    <i class="bx bxs-file-pdf"></i> Export PDF
                </button>
                <button onclick="window.print()" class="btn btn-dark btn-sm me-2">
                    <i class="bx bx-printer"></i> Print Statement
                </button>
                <a href="{{ route('account.quota-ledger.index') }}" class="btn btn-secondary btn-sm">
                    <i class="bx bx-arrow-back"></i> Back to Filters
                </a>
            </div>
        </div>
    </div>

    <!-- Print Only Header -->
    <div class="d-none d-print-block mb-4 text-center">
        <h2>Al-Hayyu Munazzam PVT LTD</h2>
        <h3>Quota Revenue Payment Ledger Statement</h3>
        <p class="mb-0">
            HGO: <strong>{{ $agent ? $agent->name : 'All HGOs' }}</strong> 
            | Hajj Season: <strong>{{ $selectedSeason ? $selectedSeason->name : 'Active Season' }}</strong>
        </p>
        @if($startDate || $endDate)
            <p class="mb-0">Date Range: <strong>{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : 'Beginning' }}</strong> to <strong>{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : 'Today' }}</strong></p>
        @endif
        <hr>
    </div>

    <!-- HGO Quota Statement Header Cards (Only visible if a single HGO is selected) -->
    @if($agent)
        <div class="row mb-4">
            <!-- Quota Statistics -->
            <div class="col-md-4">
                <div class="card border border-light" style="border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-body">
                        <span class="text-muted fs-8 fw-semibold uppercase block mb-1">HGO Summary</span>
                        <h4 class="fw-bold text-dark mb-0">{{ $agent->name }}</h4>
                        <p class="text-secondary mb-0">Quota: <strong>{{ $agent->quota }}</strong> | Hajis: <strong>{{ $agent->hajis }}</strong></p>
                    </div>
                </div>
            </div>

            <!-- Expected Revenue -->
            <div class="col-md-4">
                <div class="card border border-light" style="border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-body">
                        <span class="text-muted fs-8 fw-semibold uppercase block mb-1">Expected Revenue</span>
                        <h4 class="fw-bold text-primary mb-0">PKR {{ number_format($agent->expected_revenue, 2) }}</h4>
                        <p class="text-secondary mb-0">Based on Quotas @ PKR 2,000/Haji</p>
                    </div>
                </div>
            </div>

            <!-- Remaining Revenue Balance -->
            <div class="col-md-4">
                <div class="card border border-light" style="border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-body">
                        <span class="text-muted fs-8 fw-semibold uppercase block mb-1">Remaining Balance</span>
                        @if($agent->remaining_revenue > 0)
                            <h4 class="fw-bold text-danger mb-0">PKR {{ number_format($agent->remaining_revenue, 2) }}</h4>
                        @else
                            <h4 class="fw-bold text-success mb-0">Fully Paid</h4>
                        @endif
                        <p class="text-secondary mb-0">Received: <strong>PKR {{ number_format($agent->received_revenue, 2) }}</strong></p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Ledger Transaction Table -->
    <div class="card" style="border-radius: 12px; border: 1px solid rgba(224, 224, 224, 0.5); box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
        <div class="card-body">
            <h5 class="fw-bold text-dark mb-4">Transaction History</h5>
            
            <div class="table-responsive">
                <table id="quotaLedgerTable" class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>HGO Name</th>
                            <th>Season</th>
                            <th>Reference No</th>
                            <th>Remarks</th>
                            <th class="text-center d-print-none">Proof</th>
                            <th class="text-end">Amount (PKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $totalAmount = 0; @endphp
                        @forelse($payments as $payment)
                            <tr>
                                <td>{{ $payment->payment_date->format('d/M/Y') }}</td>
                                <td><span class="fw-semibold">{{ $payment->agent->name ?? 'N/A' }}</span></td>
                                <td>{{ $payment->hajjSeason->name ?? 'Default' }}</td>
                                <td>{{ $payment->reference_no ?? '-' }}</td>
                                <td>{{ $payment->remarks ?? '-' }}</td>
                                <td class="text-center d-print-none">
                                    @if($payment->image)
                                        <a href="{{ asset('assets/agent_transactions/' . $payment->image) }}" target="_blank" class="btn btn-xs btn-outline-info rounded-pill px-2 py-1">
                                            <i class="bx bx-file"></i> View Proof
                                        </a>
                                    @else
                                        <span class="text-muted fs-8">No File</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-success">PKR {{ number_format($payment->amount, 2) }}</td>
                            </tr>
                            @php $totalAmount += $payment->amount; @endphp
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">No payments match the filtered search ledger.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="5" class="text-end fw-bold text-dark">Total Paid (Received):</td>
                            <td class="d-print-none"></td>
                            <td class="text-end fw-bold text-success" style="font-size: 1.1rem;">PKR {{ number_format($totalAmount, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- jsPDF Library Assets -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

    <!-- JavaScript to Export Table to PDF -->
    <script>
        document.getElementById('exportPDF').addEventListener('click', function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            // Printed On (top right)
            doc.setFontSize(10);
            doc.setTextColor(128, 128, 128);
            const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
            const pageWidth = doc.internal.pageSize.width;
            const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
            const xPosition = pageWidth - textWidth - 14;
            doc.text(`PRINTED ON: ${printedOnDateTime}`, xPosition, 10);

            // Title
            doc.setTextColor(0, 0, 0);
            doc.setFontSize(18);
            doc.text("Quota Payments Ledger Statement", 14, 20);

            // Header Info
            doc.setFontSize(11);
            const hgoName = "{{ $agent ? $agent->name : 'All HGOs' }}";
            const seasonName = "{{ $selectedSeason ? $selectedSeason->name : 'Active Season' }}";
            const startDate = "{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : 'Beginning' }}";
            const endDate = "{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : 'Today' }}";

            doc.text(`Company: Al-Hayyu Munazzam PVT LTD`, 14, 30);
            doc.text(`HGO Name: ${hgoName}`, 14, 35);
            doc.text(`Hajj Season: ${seasonName}`, 14, 40);
            doc.text(`Period: ${startDate} - ${endDate}`, 14, 45);

            @if($agent)
                const quota = "{{ $agent->quota }}";
                const hajis = "{{ $agent->hajis }}";
                const expected = "PKR {{ number_format($agent->expected_revenue, 2) }}";
                const remaining = "PKR {{ number_format($agent->remaining_revenue, 2) }}";
                doc.text(`Quota: ${quota} (${hajis} Hajis) | Expected: ${expected} | Remaining: ${remaining}`, 14, 52);
            @endif

            // Table Export
            doc.autoTable({
                head: [['Date', 'HGO Name', 'Season', 'Reference No', 'Remarks', 'Amount (PKR)']],
                body: Array.from(document.querySelectorAll('#quotaLedgerTable tbody tr')).map(row => {
                    // skip empty message row
                    if(row.cells.length < 5) return [];
                    return [
                        row.cells[0]?.innerText || '',
                        row.cells[1]?.innerText || '',
                        row.cells[2]?.innerText || '',
                        row.cells[3]?.innerText || '',
                        row.cells[4]?.innerText || '',
                        row.cells[6]?.innerText || ''
                    ];
                }).filter(r => r.length > 0),
                startY: @if($agent) 60 @else 52 @endif,
                theme: 'grid',
                headStyles: { fillColor: [79, 70, 229] },
                styles: { fontSize: 8 }
            });

            // Save PDF
            const cleanName = hgoName.replace(/ /g, '_');
            doc.save(`${cleanName}_Quota_Ledger.pdf`);
        });
    </script>

    <!-- Custom CSS styles for layout and printing -->
    <style>
        .fs-8 { font-size: 0.75rem; }
        .btn-xs { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        @media print {
            .d-print-none {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
            }
            .card {
                box-shadow: none !important;
                border: none !important;
            }
            .table {
                width: 100% !important;
                border-collapse: collapse !important;
            }
            .table th, .table td {
                border: 1px solid #ddd !important;
                padding: 8px !important;
            }
        }
    </style>

@endsection
