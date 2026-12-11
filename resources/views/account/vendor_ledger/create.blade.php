@extends('account.layout.master')
@section('main_section')

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="card-title fs-4 fw-semibold">Vendor Records</h3>
                </div>
                <button id="exportPDF" class="btn btn-warning mb-3">Export PDF</button>

                <div class="d-flex justify-content-between align-items-center mt-2">
                    <div>
                        <p style="font-size: 13px;">HGO: {{ $agentName }}</p>
                        <p style="font-size: 13px;">Account No: {{ $accountNo }}</p>
                        <p style="font-size: 13px;">Vendor Type: {{ $vendorType ?? 'All Vendor Types' }}</p>
                        <p style="font-size: 13px;">Vendor: {{ $vendorName ?? '' }}</p>
                        <p style="font-size: 13px;">
                            Start Date: {{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }} &nbsp; To: &nbsp;
                            End Date: {{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}
                        </p>
                    </div>
                </div>

                <hr>

                <!-- Opening Balance -->
                <div class="d-flex justify-content-between align-items-center mt-2" style="margin-left: 20px; font-size: 18px;">
                    <p>Balance c/f: SAR {{ number_format($balanceCF, 2) }}</p>
                </div>

                <!-- Transactions Table -->
                <table id="transactionsTable" class="table table-bordered table-hover align-middle w-100" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th class="col-date text-nowrap">Date</th>
                            <th class="col-hgo text-nowrap">HGO</th>
                            <th class="col-cheque text-nowrap">From Account</th>
                            <th class="col-reason text-nowrap">Reason</th>
                            <th class="text-nowrap" style="max-width: 140px;">Vendor</th>
                            <th class="text-nowrap" style="max-width: 110px;">Type</th>
                            <th class="col-amount text-nowrap text-end">Debit</th>
                            <th class="col-amount text-nowrap text-end">Credit</th>
                            <th class="col-amount text-nowrap text-end">Balance</th>
                            <th class="col-proof text-nowrap text-center">Proof</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($records->isEmpty())
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">No records found for the selected criteria.</td>
                            </tr>
                        @else
                            @php
                                $totalDebit = 0;
                                $totalCredit = 0;
                                $totalBalance = $balanceCF ?? 0;
                            @endphp
                            @foreach($records as $record)
                                @php
                                    $debit = $record->amount;
                                    $credit = 0;
                                    $totalDebit += $debit;
                                    $totalCredit += $credit;
                                    $totalBalance += ($credit + $debit);
                                @endphp
                                <tr>
                                    <td class="col-date">{{ $record->date }}</td>
                                    <td class="col-hgo table-truncate-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $record->user->name ?? 'N/A' }}" data-full-text="{{ $record->user->name ?? 'N/A' }}">{{ $record->user->name ?? 'N/A' }}</td>
                                    <td class="col-cheque">E Wallet</td>
                                    <td class="reason-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $record->reason }}" data-full-text="{{ $record->reason }}">{{ $record->reason }}</td>
                                    <td class="table-truncate-cell" style="max-width: 140px;" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $record->vendors->name ?? 'N/A' }}" data-full-text="{{ $record->vendors->name ?? 'N/A' }}">{{ $record->vendors->name ?? 'N/A' }}</td>
                                    <td class="table-truncate-cell" style="max-width: 110px;">{{ $record->vendorType->vendor_type ?? 'N/A' }}</td>
                                    <td class="col-amount text-end fw-semibold">SAR {{ number_format($debit, 2) }}</td>
                                    <td class="col-amount text-end fw-semibold">SAR {{ number_format($credit, 2) }}</td>
                                    <td class="col-amount text-end fw-bold text-primary">SAR {{ number_format($totalBalance, 2) }}</td>
                                    <td class="col-proof text-center">
                                        @if($record->image)
                                        <a href="{{ asset('assets/agent_transactions/' . $record->image) }}" target="_blank" class="badge bg-primary text-white text-decoration-none">View Proof</a>
                                        @else
                                        <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                    @if(!$records->isEmpty())
                        <tfoot class="fw-bold table-light">
                            <tr>
                                <th colspan="6" class="text-end">Totals:</th>
                                <th class="col-amount text-end text-nowrap">SAR {{ number_format($totalDebit, 2) }}</th>
                                <th class="col-amount text-end text-nowrap">SAR {{ number_format($totalCredit, 2) }}</th>
                                <th class="col-amount text-end text-nowrap text-primary">SAR {{ number_format($totalBalance, 2) }}</th>
                                <th class="col-proof"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

<!-- JavaScript to Export Table to PDF -->
<script>
document.getElementById('exportPDF').addEventListener('click', function() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    // Define agent details and date variables
    const agentName = "{{ $agentName ?? 'N/A' }}";
    const accountNo = "{{ $accountNo ?? 'N/A' }}";
    const vendorType = "{{ $vendorType ?? 'All Vendor Types' }}";
    const vendorName = "{{ $vendorName ?? 'N/A' }}";
    const startDate = "{{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }}";
    const endDate = "{{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}";

    // Add printed date and reduce its font size
    const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
    doc.setFontSize(10);
    const pageWidth = doc.internal.pageSize.width;
    const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
    const xPosition = pageWidth - textWidth - 14;
    doc.text(`PRINTED ON: ${printedOnDateTime}`, xPosition, 10);

    // Set document title
    doc.setFontSize(18);
    doc.text("Vendor Records", 14, 20);

    // Add Agent Details with adjusted font size
    doc.setFontSize(12);
    let yPosition = 30; // Starting Y position
    doc.text(`HGO: ${agentName}`, 14, yPosition);
    doc.text(`Account No: ${accountNo}`, 14, yPosition + 6);
    doc.text(`Vendor Type: ${vendorType}`, 14, yPosition + 12);
    doc.text(`Vendor: ${vendorName}`, 14, yPosition + 18);
    doc.text(`Start Date: ${startDate} To End Date: ${endDate}`, 14, yPosition + 24);

    // Define the table data and headings
    doc.autoTable({
        head: [['Date', 'HGO', 'Reason', 'Debit', 'Credit', 'Balance']],
        body: Array.from(document.querySelectorAll('#transactionsTable tbody tr')).map(row => {
            const cells = row.cells;
            return [
                cells[0] ? cells[0].innerText : 'N/A',
                cells[1] ? cells[1].innerText : 'N/A',
                cells[3] ? cells[3].innerText : 'N/A',
                cells[6] ? cells[6].innerText : '0',
                cells[7] ? cells[7].innerText : '0',
                cells[8] ? cells[8].innerText : '0',
            ];
        }),
        startY: yPosition + 30,  // Start table below the agent details
        theme: 'grid',
        headStyles: { fillColor: [183, 132, 39] },
        styles: { fontSize: 10 }
    });

    // Save the PDF with a generated filename
    const filename = `${agentName.replace(/ /g, '_')}_Statement_${startDate}_to_${endDate}.pdf`;
    doc.save(filename);
});

</script>

@endsection
