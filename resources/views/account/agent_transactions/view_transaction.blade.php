@extends('account.layout.master')
@section('page_title', 'Ledger Report')

@section('main_section')
    @if (isset($errors) && $errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h3 class="card-title fs-4 fw-semibold text-dark mb-0">Ledger Report</h3>
                        <div class="d-flex gap-2">
                            <a href="{{ route('account.ledgers.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="mdi mdi-arrow-left me-1"></i> Back
                            </a>
                            <button id="exportPDF" class="btn btn-warning btn-sm shadow-sm fw-semibold">
                                <i class="mdi mdi-file-pdf-box me-1"></i> Export PDF
                            </button>
                        </div>
                    </div>

                    <!-- Account / Agent Information -->
                    <div class="card-title fs-5 fw-semibold text-dark mb-2">
                        @if ($account_id == 1)
                            Al-Hayyu Munazzam : Collection Account (PKR)
                        @elseif($account_id == 2)
                            Al-Hayyu Munazzam : Munazzam (USD)
                        @elseif($account_id == 3)
                            Al-Hayyu Munazzam : Remittance (PKR)
                        @elseif($account_id == 4)
                            Al-Hayyu Munazzam : E-Wallet (SAR)
                        @else
                            Al-Hayyu Munazzam : Ledger
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap">
                        <div style="font-size: 13px; line-height: 1.6;">
                            <div><strong>HGO Name:</strong> {{ $agentName }}</div>
                            <div><strong>Account No:</strong> {{ $accountNo }}</div>
                            <div>
                                <strong>Period:</strong> 
                                {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : 'All' }} 
                                &nbsp;To:&nbsp; 
                                {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : 'All' }}
                            </div>
                        </div>
                    </div>

                    <hr>

                    @php
                        $openingBalance = $openBalance ?? ($balance_cf ?? 0);
                        $openingBalancecf = $openBalance ?? ($balance_cf ?? 0);
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp

                    <p class="mt-2 fw-bold fs-6 text-primary">
                        Balance c/f : {{ $accountCurrencycf ?? 'PKR' }} {{ number_format($openingBalancecf, 2) }}
                    </p>

                    <div class="table-responsive">
                        <table id="transactionsTable" class="table table-bordered table-hover align-middle w-100" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="col-date">Date</th>
                                    <th class="col-hgo">HGO</th>
                                    <th class="col-reason">Reason</th>
                                    <th class="col-amount text-end">Debit</th>
                                    <th class="col-amount text-end">Credit</th>
                                    <th class="col-amount text-end">Balance</th>
                                    <th class="col-proof text-center">Proof</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($transactions->isEmpty())
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            <i class="mdi mdi-information-outline me-1"></i> No transactions found for this season / period. Closing balance from previous season is shown above as Balance c/f.
                                        </td>
                                    </tr>
                                @endif
                                @foreach ($transactions as $transaction)
                                    @php
                                        $roe = ($transaction->roe > 0) ? (float)$transaction->roe : 1.0;
                                        if (in_array($transaction->account_id, [2, 6])) {
                                            if ($transaction->currency == 'PKR') {
                                                $effectiveDebit = $transaction->amount / $roe;
                                                $effectiveCredit = $transaction->amount / $roe;
                                            } else {
                                                $effectiveDebit = $transaction->amount * $roe;
                                                $effectiveCredit = $transaction->amount * $roe;
                                            }
                                        } else {
                                            $effectiveDebit = $transaction->amount * $roe;
                                            $effectiveCredit = $transaction->amount * $roe;
                                        }
                                    @endphp

                                    <tr>
                                        <td class="col-date">{{ $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('d/M/Y') : '-' }}</td>
                                        <td class="col-hgo">{{ $transaction->agent->name ?? ($transaction->user->name ?? 'N/A') }}</td>
                                        <td class="reason-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $transaction->reason }}" data-full-text="{{ $transaction->reason }}">
                                            {{ $transaction->reason ?: '—' }}
                                        </td>

                                        <td class="col-amount text-end">
                                            @if ($transaction->transaction_type == 'Debit')
                                                {{ $accountCurrencycf ?? '' }} {{ number_format($effectiveDebit, 2) }}
                                                @php $totalDebit += $effectiveDebit; @endphp
                                            @else
                                                —
                                            @endif
                                        </td>

                                        <td class="col-amount text-end">
                                            @if ($transaction->transaction_type == 'Credit')
                                                {{ $accountCurrencycf ?? '' }} {{ number_format($effectiveCredit, 2) }}
                                                @php $totalCredit += $effectiveCredit; @endphp
                                            @else
                                                —
                                            @endif
                                        </td>

                                        <td class="col-amount text-end fw-semibold">
                                            @php
                                                $openingBalance += ($transaction->transaction_type == 'Debit') ? $effectiveDebit : -$effectiveCredit;
                                            @endphp
                                            {{ $accountCurrencycf ?? '' }} {{ number_format($openingBalance, 2) }}
                                        </td>

                                        <td class="col-proof text-center">
                                            @if ($transaction->proof_url || $transaction->image)
                                                <a href="{{ $transaction->proof_url ?? asset('assets/agent_transactions/' . $transaction->image) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                    View Proof
                                                </a>
                                            @else
                                                <span class="text-muted small">No Proof</span>
                                            @endif
                                        </td>
                                    </tr>

                                    @foreach ($transaction->relatedTransactions as $relatedTransaction)
                                        @php
                                            $relRoe = ($relatedTransaction->roe > 0) ? (float)$relatedTransaction->roe : 1.0;
                                            $relAmount = $relatedTransaction->amount * $relRoe;
                                        @endphp
                                        <tr class="table-light">
                                            <td class="col-date">{{ $relatedTransaction->transaction_date ? \Carbon\Carbon::parse($relatedTransaction->transaction_date)->format('d/M/Y') : '-' }}</td>
                                            <td class="col-hgo">{{ $relatedTransaction->agent->name ?? 'N/A' }}</td>
                                            <td class="reason-cell" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $relatedTransaction->reason }}" data-full-text="{{ $relatedTransaction->reason }}">
                                                {{ $relatedTransaction->reason ?: '—' }}
                                            </td>

                                            <td class="col-amount text-end">
                                                @if ($relatedTransaction->transaction_type == 'Debit')
                                                    {{ $accountCurrencycf ?? '' }} {{ number_format($relAmount, 2) }}
                                                    @php $totalDebit += $relAmount; @endphp
                                                @else
                                                    —
                                                @endif
                                            </td>

                                            <td class="col-amount text-end">
                                                @if ($relatedTransaction->transaction_type == 'Credit')
                                                    {{ $accountCurrencycf ?? '' }} {{ number_format($relAmount, 2) }}
                                                    @php $totalCredit += $relAmount; @endphp
                                                @else
                                                    —
                                                @endif
                                            </td>

                                            <td class="col-amount text-end fw-semibold">
                                                @php
                                                    $openingBalance += ($relatedTransaction->transaction_type == 'Debit') ? $relAmount : -$relAmount;
                                                @endphp
                                                {{ $accountCurrencycf ?? '' }} {{ number_format($openingBalance, 2) }}
                                            </td>

                                            <td class="col-proof text-center">
                                                @if ($relatedTransaction->proof_url || $relatedTransaction->image)
                                                    <a href="{{ $relatedTransaction->proof_url ?? asset('assets/agent_transactions/' . $relatedTransaction->image) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                        View Proof
                                                    </a>
                                                @else
                                                    <span class="text-muted small">No Proof</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot class="table-secondary fw-bold">
                                <tr>
                                    <th colspan="3" class="text-end">Total:</th>
                                    <th class="col-amount text-end text-success">
                                        {{ $accountCurrencycf ?? '' }} {{ number_format($totalDebit, 2) }}
                                    </th>
                                    <th class="col-amount text-end text-danger">
                                        {{ $accountCurrencycf ?? '' }} {{ number_format($totalCredit, 2) }}
                                    </th>
                                    <th class="col-amount text-end text-primary">
                                        {{ $accountCurrencycf ?? '' }} {{ number_format($openingBalance, 2) }}
                                    </th>
                                    <th class="col-proof"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- jsPDF & AutoTable for PDF Export --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.getElementById('exportPDF').addEventListener('click', function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('l', 'mm', 'a4');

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
            doc.text("Ledger Report", 14, 20);

            // Account Info
            doc.setFontSize(11);
            const accountName = "{{ $account_id == 1 ? 'Collection Account (PKR)' : ($account_id == 2 ? 'Munazzam (USD)' : ($account_id == 3 ? 'Remittance (PKR)' : 'E-Wallet (SAR)')) }}";
            const agentName = "{{ $agentName }}";
            const accountNo = "{{ $accountNo }}";
            const startDate = "{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : 'All' }}";
            const endDate = "{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : 'All' }}";

            doc.text(`Al-Hayyu Munazzam: ${accountName}`, 14, 28);
            doc.text(`HGO Name: ${agentName}`, 14, 34);
            doc.text(`Account No: ${accountNo}`, 14, 40);
            doc.text(`Period: ${startDate} - ${endDate}`, 14, 46);

            const openingBalance = "{{ number_format($openingBalancecf, 2) }}";
            doc.text(`Balance c/f: {{ $accountCurrencycf ?? 'PKR' }} ${openingBalance}`, 14, 52);

            // Table Export
            doc.autoTable({
                head: [
                    ['Date', 'HGO', 'Reason', 'Debit', 'Credit', 'Balance', 'Proof']
                ],
                body: Array.from(document.querySelectorAll('#transactionsTable tbody tr')).map(row => [
                    row.cells[0]?.innerText.trim() || '',
                    row.cells[1]?.innerText.trim() || '',
                    row.cells[2]?.innerText.trim() || '',
                    row.cells[3]?.innerText.trim() || '',
                    row.cells[4]?.innerText.trim() || '',
                    row.cells[5]?.innerText.trim() || '',
                    row.cells[6]?.innerText.trim() || '',
                ]),
                startY: 58,
                theme: 'grid',
                headStyles: {
                    fillColor: [183, 132, 39]
                },
                styles: {
                    fontSize: 9
                }
            });

            const filename = `${agentName.replace(/[^a-zA-Z0-9]/g, '_')}_Statement_${startDate.replace(/[^a-zA-Z0-9]/g, '_')}_to_${endDate.replace(/[^a-zA-Z0-9]/g, '_')}.pdf`;
            doc.save(filename);
        });
    </script>
@endsection
