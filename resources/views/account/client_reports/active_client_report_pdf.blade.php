<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Active Client Report</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #1e293b;
            margin: 12px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #005087;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .logo-img {
            max-height: 75px;
            width: auto;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            color: #005087;
            margin: 0 0 3px 0;
        }
        .subtitle {
            font-size: 9px;
            color: #475569;
            margin: 0;
        }
        .summary-bar {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-size: 9.5px;
            color: #0369a1;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            text-align: left;
            word-wrap: break-word;
        }
        table.data-table th {
            background-color: #005087;
            color: #ffffff;
            font-weight: bold;
            border-color: #004372;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-end {
            text-align: right !important;
        }
        .text-success {
            color: #15803d;
        }
        .text-danger {
            color: #b91c1c;
        }
        .tfoot-row td {
            background-color: #e2e8f0 !important;
            font-weight: bold;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 14%; text-align: left;">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" class="logo-img" alt="Logo">
                @endif
            </td>
            <td style="width: 72%; text-align: center;">
                <div class="title">Active Client Report (Paid Clients)</div>
                <div class="subtitle">
                    <strong>HGO Filter:</strong> {{ $selectedAgentName }} &nbsp;|&nbsp;
                    <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}
                </div>
            </td>
            <td style="width: 14%;"></td>
        </tr>
    </table>

    <div class="summary-bar">
        <strong>Active Clients:</strong> {{ number_format($totalClients) }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Total Package:</strong> PKR {{ number_format($totalPackageAmount, 2) }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Total Received:</strong> PKR {{ number_format($totalReceivedAmount, 2) }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Total Balance:</strong> PKR {{ number_format($totalBalanceAmount, 2) }}
    </div>

    @if($clients->isEmpty())
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6.5%;">#</th>
                    <th style="width: 21.5%;">HGO Name</th>
                    <th style="width: 17%;">Client Name</th>
                    <th style="width: 9.5%;">Passport No.</th>
                    <th style="width: 12.5%;">CNIC</th>
                    <th class="text-end" style="width: 11%;">Package Amount</th>
                    <th class="text-end" style="width: 11%;">Received Amount</th>
                    <th class="text-end" style="width: 11%;">Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 15px;">
                        No active clients with received payments found.
                    </td>
                </tr>
            </tbody>
        </table>
    @else
        @php
            $pages = [];
            $currentPage = [];
            $currentUnits = 0.0;
            $pageBudget = 36.0; // Page 1 has logo header + summary bar

            foreach ($clients as $index => $client) {
                $agentLines = max(1, (int) ceil(mb_strlen($client->agent->name ?? 'N/A') / 30));
                $clientLines = max(1, (int) ceil(mb_strlen($client->name ?? '') / 22));
                $rowUnits = max($agentLines, $clientLines) + 0.85;

                if (!empty($currentPage) && ($currentUnits + $rowUnits) > $pageBudget) {
                    $pages[] = $currentPage;
                    $currentPage = [];
                    $currentUnits = 0.0;
                    $pageBudget = 46.5; // Subsequent pages (leaves room for tfoot on last page)
                }

                $currentPage[$index] = $client;
                $currentUnits += $rowUnits;
            }

            if (!empty($currentPage)) {
                $pages[] = $currentPage;
            }
        @endphp
        @foreach($pages as $chunk)
            <table class="data-table" style="margin-bottom: 0; @if(!$loop->first) page-break-before: always; @endif">
                <thead>
                    <tr>
                        <th style="width: 6.5%;">#</th>
                        <th style="width: 21.5%;">HGO Name</th>
                        <th style="width: 17%;">Client Name</th>
                        <th style="width: 9.5%;">Passport No.</th>
                        <th style="width: 12.5%;">CNIC</th>
                        <th class="text-end" style="width: 11%;">Package Amount</th>
                        <th class="text-end" style="width: 11%;">Received Amount</th>
                        <th class="text-end" style="width: 11%;">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($chunk as $index => $client)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $client->agent->name ?? 'N/A' }}</td>
                            <td>{{ $client->name }}</td>
                            <td>{{ $client->passport_no ?? '-' }}</td>
                            <td>{{ $client->cnic ?? '-' }}</td>
                            <td class="text-end">PKR {{ number_format((float) ($client->package_amount ?? 0), 2) }}</td>
                            <td class="text-end text-success">PKR {{ number_format($client->received_amount, 2) }}</td>
                            <td class="text-end text-danger">PKR {{ number_format($client->balance_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                @if($loop->last)
                    <tfoot>
                        <tr class="tfoot-row">
                            <td colspan="5" class="text-end">Total:</td>
                            <td class="text-end">PKR {{ number_format($totalPackageAmount, 2) }}</td>
                            <td class="text-end text-success">PKR {{ number_format($totalReceivedAmount, 2) }}</td>
                            <td class="text-end text-danger">PKR {{ number_format($totalBalanceAmount, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @endforeach
    @endif
</body>
</html>
