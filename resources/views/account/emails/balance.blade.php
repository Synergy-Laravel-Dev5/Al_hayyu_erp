<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Account Balance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            margin-top: 50px;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            background-color: #ffffff;
        }
    </style>
</head>
<body>
    <div class="container">
       <h2 class="text-center" style="text-align: center"> {{ env('APP_NAME') }}</h2>
       <p class="bold">Assalam o Alaikum <b>{{ $agentName }},</b></p>
       <p>Here are your closing balances for the period ended on {{ \Carbon\Carbon::parse($date)->format('d/M/Y') }}</p>
        <p><strong>Collection Account (PKR): </strong>PKR {{ number_format($pkrBalance, 2) }}</p>
        <p><strong>Munazzam (USD): </strong>USD {{ number_format($usdBalance, 2) }}</p>
        <p><strong>Remittance: </strong>SAR {{ number_format($opapBalance, 2) }}</p>
        <p><strong>E-Wallet: </strong>SAR {{ number_format($walletBalance, 2) }}</p>
        <p><strong>Payments to Vendor: </strong>SAR {{ number_format($VendorBalance, 2) }}</p>
        <hr>
        <p>Find the Ledger of each accounts attached with this email.</p>
        <hr>

        <p style="font-family: monospace">This is a system-generated email. For any discrepancies, please contact us.</p>

        <p style="margin-top: 12px;">Regards, <br>{{ env('APP_NAME') }}</p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" integrity="sha384-0pUGZvbkm6XF6gxjEnlmuGrJXVbNuzT9qBBavbLwCsOGabYfZo0T0to5eqruptLy" crossorigin="anonymous"></script>
</body>
</html>
