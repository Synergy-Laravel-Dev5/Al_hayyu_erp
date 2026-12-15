@extends('account.layout.master')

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
                        <h3 class="card-title fs-4 fw-semibold">Expense Ledger Report</h3>
                    </div>

                    <!-- PDF Export Button -->
                    <button id="exportPDF" class="btn btn-warning mb-3">Export PDF</button>

                    <!-- Account Information -->
                    <div class="card-title fs-4 fw-semibold">
                        @if($account_id == 1)
                            Al-Hayyu Munazzam : Collection Account (PKR)
                        @elseif($account_id != 1)
                        (Cheque Entries)
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <div>
                            <p style="font-size: 13px;">{{ $agentName }}</p>
                            <p style="font-size: 13px;">
                                Start Date: {{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }} &nbsp; To: &nbsp;
                                End Date: {{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}
                            </p>
                        </div>
                    </div>

                    <hr>

                    @php
                        $openingBalance = $openBalance ?? 0;
                        $openingBalancecf = $openBalance ?? 0;
                        $totalCredit = 0;
                        $totalDebit = 0;
                    @endphp

                    <!-- Opening Balance -->
                    <p class="d-flex justify-content-between align-items-center mt-2" style="margin-left: 20px; font-size: 18px;">
                        Balance c/f : {{ number_format($openingBalancecf, 2) }}
                    </p>

                    @php
                        $openingBalance = $openBalance ?? 0;
                        $totalCredit = 0;
                        $totalDebit = 0;
                        $bankTax = 100;
                    @endphp

                    <!-- Transactions Table -->
                    <table id="transactionsTable" class="table table-bordered table-hover align-middle w-100" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th class="col-date">Date</th>
                                <th class="col-hgo">HGO / Cheque No</th>
                                <th class="col-reason">Reason</th>
                                <th style="width: 120px;">Expense Type</th>
                                <th class="col-amount text-end">Debit</th>
                                <th class="col-amount text-end">Balance</th>
                                <th class="col-proof text-center">Proof</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transactions as $transaction)
                            <tr>
                                <td class="col-date">{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d/M/Y') }}</td>
                                <td class="col-hgo">{{ $transaction->agent->name ?? $transaction->cheque_no }}</td>
                                <td class="reason-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $transaction->description }}" data-full-text="{{ $transaction->description }}">
                                    {{ $transaction->description ?: '—' }}
                                </td>
                                <td>{{ $transaction->expense->name ?? '—' }}</td>
                                <td class="col-amount text-end">
                                    @php
                                        $originalDebit = $transaction->amount ?? 0;
                                        $effectiveDebit = $originalDebit;
                                        $totalDebit += $effectiveDebit;
                                    @endphp
                                    PKR {{ number_format($originalDebit, 2) }}
                                </td>


                                <td class="col-amount text-end fw-semibold">
                                    @php
                                        $effectiveCredit = 0;
                                        $openingBalance += $effectiveDebit;
                                    @endphp
                                    PKR {{ number_format($openingBalance, 2) }}
                                </td>

                                <td class="col-proof text-center">
                                    @if($transaction->image)
                                    <a href="{{ asset('assets/expense/' . $transaction->image) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle">View Proof</a>
                                    @else
                                    <span class="text-muted small">No Proof</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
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

            doc.setFontSize(10);
            doc.setTextColor(128, 128, 128);
            const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
            const pageWidth = doc.internal.pageSize.width;
            const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
            const xPosition = pageWidth - textWidth - 14;
            doc.text(`PRINTED ON: ${printedOnDateTime}`, xPosition, 10);

            doc.setTextColor(0, 0, 0);
            doc.setFontSize(18);
            doc.text("Expense Ledger", 14, 20);

            doc.setFontSize(12);
            doc.text(`HGO / Beneficiary: {{ $agentName ?? 'N/A' }}`, 14, 30);
            doc.text(`Period: {{ \Carbon\Carbon::parse($startDate)->format('d/M/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/M/Y') }}`, 14, 36);

            doc.autoTable({
                head: [['Date', 'Beneficiary / Cheque', 'Description', 'Expense Type', 'Debit', 'Balance']],
                body: Array.from(document.querySelectorAll('#transactionsTable tbody tr')).map(row => {
                    return [
                        row.cells[0]?.innerText?.trim() || '',
                        row.cells[1]?.innerText?.trim() || '',
                        row.cells[2]?.innerText?.trim() || '',
                        row.cells[3]?.innerText?.trim() || '',
                        row.cells[4]?.innerText?.trim() || '',
                        row.cells[5]?.innerText?.trim() || ''
                    ];
                }),
                startY: 44,
                theme: 'grid',
                headStyles: { fillColor: [183, 132, 39] },
                styles: { fontSize: 7 }
            });

            doc.save('Expense_Ledger_Report.pdf');
        });
    </script>
@endsection
