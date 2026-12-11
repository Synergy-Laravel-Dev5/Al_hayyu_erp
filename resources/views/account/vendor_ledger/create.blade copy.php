@extends('layout.master')
@section('main_section')

{{-- @if($records->isNotEmpty()) --}}
<div class="row">
    <div class="col-12">
        <div class="card">

            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="card-title fs-4 fw-semibold">Vendor Records</h3>
                </div>
                <button id="exportPDF" class="btn btn-danger mb-3">Export PDF</button>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <div>
                        <p style="font-size: 13px;">Agent: {{ $agentName }}</p>
                        <p style="font-size: 13px;">Account No: {{ $accountNo }}</p>
                        <p style="font-size: 13px;">Vendor Type: {{ $vendorType ?? 'All Vendor Types' }}</p>
                        <p style="font-size: 13px;">Vendor: {{ $vendorName ?? '' }}</p>
                        {{-- <p style="font-size: 13px;">Vendor ID: {{ $vendorId ?? 'Not Set' }}</p> --}}
                        <p style="font-size: 13px;">
                            Start Date: {{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }} &nbsp; To: &nbsp;
                            End Date: {{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}
                        </p>
                    </div>
                </div>

                <hr>

                {{-- @php
                $openingBalance = $openBalance ?? 0;
                $openingBalancecf = $openBalance ?? 0;
                $totalDebit = 0;
                $totalCredit = 0;
            @endphp --}}

            <!-- Opening Balance -->
            <div class="d-flex justify-content-between align-items-center mt-2" style="margin-left: 20px; font-size: 18px;">
                <p>Balance c/f: SAR {{ number_format($balanceCF, 2) }}</p>
            </div>

            <table id="transactionsTable" class="table table-bordered">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Agent</th>
                        <th>From Account</th>
                        <th>Reason</th>
                        <th>Vendor</th>
                        <th>Type</th>
                        <th>Debit</th>
                        <th>Credit</th>
                        <th>Balance</th>
                        <th>Proof</th>
                    </tr>
                </thead>
                <tbody>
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
                            <td>{{ $record->date }}</td>
                            <td>{{ $record->user->name ?? 'N/A' }}</td>
                            <td>E Wallet</td>
                            <td>{{ $record->reason }}</td>
                            <td>{{ $record->vendors->name ?? 'N/A' }}</td>
                            <td>{{ $record->vendorType->vendor_type ?? 'N/A' }}</td>
                            <td>SAR {{ number_format($debit, 2) }}</td>
                            <td>SAR {{ number_format($credit, 2) }}</td>
                            <td>SAR {{ number_format($totalBalance, 2) }}</td>
                            <td>
                                @if (pathinfo($record->image, PATHINFO_EXTENSION) === 'pdf')
                                    <a href="{{ asset('assets/agent_transactions/' . $record->image) }}" target="_blank">View PDF</a>
                                @elseif (in_array(pathinfo($record->image, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'gif']))
                                    <img src="{{ asset('assets/agent_transactions/' . $record->image) }}" alt="" style="max-width: 100px; max-height: 100px;">
                                @else
                                    <span>File type not supported</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    <!-- Totals Row -->
                    <tr class="fw-bold">
                        <td colspan="6" class="text-end">Totals:</td>
                        <td>SAR {{ number_format($totalCredit, 2) }}</td>
                        <td>SAR {{ number_format($totalDebit, 2) }}</td>
                        <td>SAR {{ number_format($totalBalance, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            </div>
        </div>
    </div>
</div>
{{-- @else
    <p>No records found.</p>
@endif --}}

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

<!-- JavaScript to Export Table to PDF -->
<script>
document.getElementById('exportPDF').addEventListener('click', function() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    // Define agentName, startDate, endDate
    const agentName = "{{ $records->first()->user->name ?? 'N/A' }}";
    const startDate = "{{ $records->first()->date ?? 'StartDate' }}";
    const endDate = "{{ $records->last()->date ?? 'EndDate' }}";

    // Print date on the PDF
    const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
    const pageWidth = doc.internal.pageSize.width;
    const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
    const xPosition = pageWidth - textWidth - 14;
    doc.text(`PRINTED ON: ${printedOnDateTime}`, xPosition, 10);

    // Set document title
    doc.setFontSize(18);
    doc.text("Vendor Records", 14, 20);
    doc.setFontSize(12);

    // Define the table data and headings
    doc.autoTable({
        head: [['Date', 'Agent', 'Reason', 'Debit', 'Credit', 'Balance']],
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
        startY: 40,
        theme: 'grid',
        headStyles: { fillColor: [220, 53, 69] },
        styles: {
            fontSize: 10
        }
    });

    const filename = `${agentName.replace(/ /g, '_')}_Statement_${startDate}_to_${endDate}.pdf`;
    doc.save(filename);
});


</script>

@endsection
