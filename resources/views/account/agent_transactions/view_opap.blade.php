@extends('account.layout.master')

@section('main_section')
@if (isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        @foreach ($errors->all() as $error)
            {{ $error }}<br>
        @endforeach
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mt-2">
            <div>
                <h1>Remittance Transactions</h1>
                <button id="exportPDF" class="btn btn-warning mb-3">Export PDF</button>
                <p class="small-text mb-1"><strong>HGO / Agent:</strong> {{ $agentName ?? 'N/A' }}</p>
                <p class="small-text mb-1"><strong>Account No:</strong> {{ $accountNo ?? 'N/A' }}</p>
                <p class="small-text mb-1">
                    <strong>Start Date:</strong> {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/M/Y') : 'All' }} &nbsp;|&nbsp;
                    <strong>End Date:</strong> {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/M/Y') : 'All' }}
                </p>
            </div>
        </div>

        @php
            $openingBalance = $balance_cf ?? 0;
            $openingBalancecf = $balance_cf ?? 0;
            $totalDebit = 0;
            $totalCredit = 0;
            $renderedMainIds = $fromAccounts->pluck('id')->flip();
        @endphp

        <!-- Opening Balance Banner -->
        <div class="alert alert-info border-0 rounded-4 shadow-sm p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: #F1F5F9; color: #0F172A; border-left: 4px solid #0EA5E9 !important;">
            <div>
                <h4 class="mb-0 fw-bold text-dark fs-5">
                    Opening Balance (b/f): <span class="text-primary">PKR {{ number_format($openingBalancecf, 2) }}</span>
                </h4>
            </div>
            <div class="text-end">
                <span class="badge bg-dark text-white rounded-pill px-3 py-2 font-size-12">
                    <i class="fas fa-calendar-alt text-warning me-1"></i> {{ session('selected_hajj_season_name', 'Hajj 2026') }}
                </span>
            </div>
        </div>

        <div class="table-responsive border rounded-3 shadow-sm mb-4">
        <table id="transactionsTable" class="table table-hover table-striped align-middle mb-0 w-100" style="font-size: 13px;">
            <thead class="table-dark">
                <tr>
                    <th class="col-date">Transaction Date</th>
                    <th class="col-hgo">HGO</th>
                    <th style="width: 110px;">Hajj Season</th>
                    <th style="width: 120px;">Ref #</th>
                    <th style="width: 70px;">ROE</th>
                    <th class="col-amount text-end">Debit</th>
                    <th class="col-amount text-end">Credit</th>
                    <th class="col-amount text-end">Balance</th>
                    <th class="col-proof text-center">Proof</th>
                </tr>
            </thead>
            <tbody>
                @if($fromAccounts->isEmpty())
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="mdi mdi-information-outline me-1"></i> No transactions found for this season / period. Opening balance is displayed above.
                        </td>
                    </tr>
                @endif
                @foreach($fromAccounts as $transaction)
                    @php
                        $adjustedAmount = $transaction->amount;

                        if ($transaction->transaction_type == 'Debit') {
                            $openingBalance += $adjustedAmount;
                            $totalDebit += $adjustedAmount;
                        } elseif ($transaction->transaction_type == 'Credit') {
                            $openingBalance -= $adjustedAmount;
                            $totalCredit += $adjustedAmount;
                        }
                    @endphp
                    <tr>
                        <td class="col-date">{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d/M/Y') }}</td>
                        <td class="col-hgo">{{ $transaction->agent->name ?? 'E Wallet' }}</td>
                        <td>
                            <span class="badge bg-info-subtle text-info border border-info rounded-pill px-2 py-1">
                                {{ $transaction->hajjSeason->name ?? ('Hajj ' . \Carbon\Carbon::parse($transaction->transaction_date)->format('Y')) }}
                            </span>
                        </td>
                        <td class="table-truncate-cell" title="{{ $transaction->reference_no }}" data-full-text="{{ $transaction->reference_no }}">{{ $transaction->reference_no }}</td>
                        <td>{{ $transaction->roe }}</td>
                        <td class="col-amount text-end">
                            @if ($transaction->transaction_type == 'Debit')
                                PKR {{ number_format($adjustedAmount, 2) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="col-amount text-end">
                            @if ($transaction->transaction_type == 'Credit')
                                PKR {{ number_format($adjustedAmount, 2) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="col-amount text-end fw-semibold">PKR {{ number_format($openingBalance, 2) }}</td>
                        <td class="col-proof text-center">
                            @if ($transaction->proof_url || $transaction->image)
                                <a href="{{ $transaction->proof_url ?? asset('assets/agent_transactions/' . $transaction->image) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle">View Proof</a>
                            @else
                                <span class="text-muted small">No Proof</span>
                            @endif
                        </td>
                    </tr>
                    @foreach($transaction->relatedTransactions as $relatedTransaction)
                    @if (!$renderedMainIds->has($relatedTransaction->id) && ($transaction->account_id == 4 || $relatedTransaction->from_account == 3 || $relatedTransaction->account_id == 3))
                        <tr>
                            <td class="col-date">{{ \Carbon\Carbon::parse($relatedTransaction->transaction_date)->format('d/M/Y') }}</td>
                            <td class="col-hgo">{{ $relatedTransaction->agent->name ?? 'E Wallet' }}</td>
                            <td>
                                <span class="badge bg-info-subtle text-info border border-info rounded-pill px-2 py-1">
                                    {{ $relatedTransaction->hajjSeason->name ?? ('Hajj ' . \Carbon\Carbon::parse($relatedTransaction->transaction_date)->format('Y')) }}
                                </span>
                            </td>
                            <td class="table-truncate-cell" title="{{ $relatedTransaction->reference_no }}" data-full-text="{{ $relatedTransaction->reference_no }}">{{ $relatedTransaction->reference_no }}</td>
                            <td>{{ $relatedTransaction->roe }}</td>
                            <td class="col-amount text-end">
                                @if ($relatedTransaction->transaction_type == 'Debit')
                                    @php
                                        $effectiveRelatedDebit = $relatedTransaction->amount;
                                        $totalDebit += $effectiveRelatedDebit;
                                    @endphp
                                    PKR {{ number_format($effectiveRelatedDebit, 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="col-amount text-end">
                                @if ($relatedTransaction->transaction_type == 'Credit')
                                    @php
                                        $effectiveRelatedCredit = $relatedTransaction->amount;
                                        $totalCredit += $effectiveRelatedCredit;
                                    @endphp
                                    PKR {{ number_format($effectiveRelatedCredit, 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="col-amount text-end fw-semibold">
                                @php
                                    $openingBalance -= ($relatedTransaction->transaction_type == 'Credit') ? $effectiveRelatedCredit : -$relatedTransaction->amount;
                                @endphp
                                PKR {{ number_format($openingBalance, 2) }}
                            </td>
                            <td class="col-proof text-center">
                                @if ($relatedTransaction->proof_url || $relatedTransaction->image)
                                    <a href="{{ $relatedTransaction->proof_url ?? asset('assets/agent_transactions/' . $relatedTransaction->image) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle">View Proof</a>
                                @endif
                            </td>
                        </tr>
                    @endif
                    @endforeach
                @endforeach
            </tbody>
        </table>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-5 mt-2">
            <div class="col">
                <div class="card border-success border-2 shadow-sm h-100 bg-success-subtle">
                    <div class="card-body text-center p-3">
                        <span class="text-success fw-bold small text-uppercase d-block mb-1">Credit Txns</span>
                        <h4 class="fw-bold text-success mb-0">{{ $totalCreditTransactions }}</h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card border-danger border-2 shadow-sm h-100 bg-danger-subtle">
                    <div class="card-body text-center p-3">
                        <span class="text-danger fw-bold small text-uppercase d-block mb-1">Debit Txns</span>
                        <h4 class="fw-bold text-danger mb-0">{{ $totalDebitTransactions }}</h4>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card border-primary border-2 shadow-sm h-100 bg-primary-subtle">
                    <div class="card-body text-center p-3">
                        <span class="text-primary fw-bold small text-uppercase d-block mb-1">Credit Amount</span>
                        <h5 class="fw-bold text-primary mb-0">PKR {{ number_format($totalCreditAmount, 2) }}</h5>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card border-warning border-2 shadow-sm h-100 bg-warning-subtle">
                    <div class="card-body text-center p-3">
                        <span class="text-dark fw-bold small text-uppercase d-block mb-1">Debit Amount</span>
                        <h5 class="fw-bold text-dark mb-0">PKR {{ number_format($totalDebitAmount, 2) }}</h5>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card border-dark border-2 shadow-sm h-100 bg-dark text-white">
                    <div class="card-body text-center p-3">
                        <span class="text-white-50 fw-bold small text-uppercase d-block mb-1">Closing Balance</span>
                        <h5 class="fw-bold text-white mb-0">PKR {{ number_format($closingBalance, 2) }}</h5>
                    </div>
                </div>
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

        doc.setFontSize(10);
        doc.setTextColor(128, 128, 128);
        const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
        const pageWidth = doc.internal.pageSize.width;
        const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
        const xPosition = pageWidth - textWidth - 14; 
        doc.text(`PRINTED ON: ${printedOnDateTime}`, xPosition, 10);

        doc.setTextColor(0, 0, 0); 

        doc.setFontSize(18);
        doc.text("Ledger", 14, 20);

        const accountNo = "{{ $accountNo }}";
        const startDate = "{{ \Carbon\Carbon::parse($startDate)->format('d-M-Y') }}";
        const endDate = "{{ \Carbon\Carbon::parse($endDate)->format('d-M-Y') }}";
        doc.setFontSize(12);
        doc.text(` Remittance`, 14, 30);
        doc.text(`HGO: {{ $agentName ?? 'N/A' }}`, 14, 35);
        doc.text(`Account No: ${accountNo}`, 14, 40);
        doc.text(`Period: ${startDate} - ${endDate}`, 14, 45);

        const openingBalance = "{{ number_format($openingBalancecf, 2) }}";
        doc.text(`Balance c/f: ${openingBalance}`, 14, 50);

        doc.autoTable({
            head: [['Transaction Date', 'HGO', 'Ref #', 'ROE', 'Debit', 'Credit', 'Balance']],
            body: Array.from(document.querySelectorAll('#transactionsTable tbody tr')).map(row => {
                // Adjust index as Season is now cell index 2
                return [
                    row.cells[0]?.innerText || '',  
                    row.cells[1]?.innerText || '',
                    row.cells[3]?.innerText || '',
                    row.cells[4]?.innerText || '',
                    row.cells[5]?.innerText || '',
                    row.cells[6]?.innerText || '',
                    row.cells[7]?.innerText || ''
                ];
            }),
            startY: 60, 
            theme: 'grid',
            headStyles: { fillColor: [183, 132, 39] },
            styles: {
                fontSize: 7 
            } 
        });

        const filename = `{{ $agentName ?? 'HGO' }}_Statement_${startDate}_to_${endDate}.pdf`.replace(/ /g, '_');
        doc.save(filename);
    });
</script>

@endsection
