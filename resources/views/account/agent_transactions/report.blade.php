@extends('account.layout.master')

@section('page_title', 'Client Report')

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
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold">Client Report</h3>
                    </div>

                    <!-- PDF Export Button -->
                    <button id="exportPDF" class="btn btn-danger mb-3">Export PDF</button>

                    <!-- Account / Agent Information -->
                    <div class="card-title fs-4 fw-semibold">
                        Report Information
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <div>
                            <p style="font-size: 13px;">HGO: {{ $agentName ?? 'N/A' }}</p>
                            <p style="font-size: 13px;">Bank: {{ $accountName ?? 'N/A' }}</p>
                            <p style="font-size: 13px;">
                                From: {{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }} &nbsp;
                                To: {{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}
                            </p>
                        </div>
                    </div>

                    <hr>

                    <!-- Client Report Table -->
                    <table id="clientReportTable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>Client Name</th>
                                <th>Application No</th>
                                <th>Package Amount</th>
                                <th>Refund Amount</th>
                                <th>Balance</th>
                                <th>HGO Name</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clients as $client)
                                <tr>
                                    <td>{{ $client['client_name'] }}</td>
                                    <td>{{ $client['application_no'] }}</td>
                                    <td>{{ number_format($client['package_amount'], 2) }}</td>
                                    <td>{{ number_format($client['refund_amount'], 2) }}</td>
                                    <td>{{ number_format($client['balance'], 2) }}</td>
                                    <td>{{ $client['agent_name'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">No records found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- jsPDF & AutoTable --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.getElementById('exportPDF').addEventListener('click', function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            // Printed Date
            doc.setFontSize(10);
            doc.setTextColor(128, 128, 128);
            const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
            const pageWidth = doc.internal.pageSize.width;
            const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
            const xPosition = pageWidth - textWidth - 14;
            doc.text(`PRINTED ON: ${printedOnDateTime}`, xPosition, 10);

            // Title
            doc.setFontSize(18);
            doc.setTextColor(0, 0, 0);
            doc.text("Client Report", 14, 20);

            // Info Section
            doc.setFontSize(12);
            doc.text(`HGO: {{ $agentName ?? 'N/A' }}`, 14, 30);
            doc.text(`Bank: {{ $accountName ?? 'N/A' }}`, 14, 35);
            doc.text(`Period: {{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}`, 14, 40);

            // Table
            doc.autoTable({
                head: [['Client Name', 'Application No', 'Package Amount', 'Refund Amount', 'Balance', 'HGO Name']],
                body: Array.from(document.querySelectorAll('#clientReportTable tbody tr')).map(row => {
                    return [
                        row.cells[0]?.innerText || '',
                        row.cells[1]?.innerText || '',
                        row.cells[2]?.innerText || '',
                        row.cells[3]?.innerText || '',
                        row.cells[4]?.innerText || '',
                        row.cells[5]?.innerText || ''
                    ];
                }),
                startY: 50,
                theme: 'grid',
                headStyles: { fillColor: [255, 0, 0] },
                styles: { fontSize: 7 }
            });

            doc.save('client_report.pdf');
        });
    </script>
@endsection
