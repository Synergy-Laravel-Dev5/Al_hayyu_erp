  <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Account Balance PDF</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 13px;
        }
        table th, table td {
            border: 1px solid #dee2e6;
            padding: 5px;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="d-flex justify-content-between mb-4">
            <div>
                <p><strong>Printed On:</strong> {{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}</p>
            </div>

            <!-- Agent Details -->
            <div class="text-right">
                <h4>Vendor Wallet</h4>
                <p><strong>Agent Name:</strong> {{ $agentName }}</p>
                <p><strong>Account No:</strong> {{ $accountNo }}</p>
                <p>
                    <strong>Start Date:</strong> {{ \Carbon\Carbon::now()->subDays(6)->format('d/M/Y') }} &nbsp;
                    <strong>To:</strong> &nbsp;
                    <strong>End Date:</strong> {{ \Carbon\Carbon::parse($date)->format('d/M/Y') }}
                </p>
            </div>
        </div>
        <p class="d-flex justify-content-between align-items-center mt-2" style="margin-left: 20px; font-size: 18px;">
            Balance c/f : {{ number_format($initialBalanceVendor, 2) }}
        </p>
        <table class="table table-bordered" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Ref #</th>
                    <th>Vendor Name</th>
                    <th>Vendor Type</th>
                    <th>Debit</th>
                    <th>Credit</th>
                    <th>Balance</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $balance = $initialBalanceVendor;
                    $totalDebit = 0;
                    $totalCredit = 0;
                @endphp

                @foreach($vendortransactions as $transaction)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d/M/Y') }}</td>
                        <td>{{ $transaction->reason }}</td>
                        <td>{{ $transaction->reference_no }}</td>
                        <td>{{ $transaction->vendors->name }}</td>
                        <td>{{ $transaction->vendorType->vendor_type }}</td>

                            <td>SAR {{ number_format($transaction->amount, 2) }}</td>
                            <td>-</td>
                            @php

                                $balance += $transaction->amount;
                                $totalDebit += $transaction->amount;
                            @endphp

                        <td>SAR {{ number_format($balance, 2) }}</td>

                    </tr>
                @endforeach

                <!-- Totals Row -->
                <tr>
                    <td colspan="5" class="text-right"><strong>Total:</strong></td>
                    <td><strong>SAR {{ number_format($totalDebit, 2) }}</strong></td>
                    <td><strong>SAR {{ number_format($totalCredit, 2) }}</strong></td>
                    <td><strong>SAR {{ number_format($balance, 2) }}</strong></td>
                </tr>

            </tbody>
        </table>
    </div>
    <!-- Bootstrap JS (Optional) -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
