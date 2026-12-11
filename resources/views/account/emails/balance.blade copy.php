<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Account Ledger</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #dddddd;
            text-align: left;
            padding: 8px;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <h1>Hello!</h1>
    <h2>Your Munzzaim PKR Account Ledger</h2>
    <table>
        <thead>
            <tr>
                <th>S.No</th>
                <th>Agent</th>
                <th>Account</th>
                <th>Amount</th>
                <th>Currency</th>
                <th>Transaction Type</th>
                <th>Transaction Date</th>
                <th>Reason</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transactions as $index => $transaction)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td>
                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet' }}</td>
                    <td>{{ number_format($transaction->amount, 2) }}</td>
                    <td>{{ $transaction->currency }}</td>
                    <td>{{ $transaction->transaction_type }}</td>
                    <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d H:i') }}</td>
                    <td>{{ $transaction->reason }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p>Thank you for being a valued user!</p>
</body>
</html>
