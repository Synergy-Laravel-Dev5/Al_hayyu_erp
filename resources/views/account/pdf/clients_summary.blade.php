<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Munazzam Clients Summary & Quota Utilization</title>
    <style>
        @page {
            margin: 12mm 10mm 12mm 10mm;
            size: a4 landscape;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            border-bottom: 2px solid #005087;
            padding-bottom: 8px;
        }

        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }

        .logo-img {
            max-height: 48px;
            width: auto;
        }

        .company-title {
            font-size: 16px;
            font-weight: bold;
            color: #005087;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 2px 0;
        }

        .report-subtitle {
            font-size: 11px;
            font-weight: bold;
            color: #334155;
            margin: 0 0 2px 0;
        }

        .report-desc {
            font-size: 7.5px;
            color: #64748b;
            margin: 0;
        }

        .meta-box {
            text-align: right;
            font-size: 7.5px;
            color: #475569;
            line-height: 1.35;
        }

        .meta-box strong {
            color: #0f172a;
        }

        .hgo-info-box {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 4px;
            padding: 5px 8px;
            margin-bottom: 10px;
            font-size: 8px;
            color: #0369a1;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5px;
        }

        .data-table th {
            background-color: #005087;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 4px;
            border: 1px solid #004372;
            text-align: center;
            font-size: 7px;
            letter-spacing: 0.3px;
        }

        .data-table td {
            padding: 4px 4px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center { text-align: center; }
        .text-start { text-align: left; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }

        .badge-verified {
            background-color: #dcfce7;
            color: #15803d;
            font-weight: bold;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.5px;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-partial {
            background-color: #e0f2fe;
            color: #0369a1;
            font-weight: bold;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.5px;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-pending {
            background-color: #f1f5f9;
            color: #64748b;
            font-weight: bold;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.5px;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-refunded {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #f87171;
            font-weight: bold;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.5px;
            text-transform: uppercase;
            display: inline-block;
        }

        .footer-total-row th {
            background-color: #004f88 !important;
            color: #ffffff !important;
            font-weight: bold;
            padding: 5px 4px;
            border: 1px solid #003a63;
            font-size: 7.5px;
        }

        .doc-footer {
            margin-top: 10px;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            font-size: 7px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>

    @php
        $totClientPackage = collect($clientsData)->sum('package_amount');
        $totClientMora = collect($clientsData)->sum('mora_guarantee');
        $totClientPaid = collect($clientsData)->sum('total_paid');
        $totClientBalance = collect($clientsData)->sum('balance');
        $totClientOnelink = collect($clientsData)->sum('onelink');
        $totClientCard = collect($clientsData)->sum('card');
        $totClientManual = collect($clientsData)->sum('manual');
    @endphp

    <!-- Document Header -->
    <table class="header-table">
        <tr>
            <td style="width: 14%; text-align: left;">
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" class="logo-img" alt="Logo">
                @endif
            </td>
            <td style="width: 58%; text-align: left; padding-left: 8px;">
                <div class="company-title">AL-Hayyu Munnazzam PVT LTD</div>
                <div class="report-subtitle">Munazzam Clients Summary & Quota Utilization</div>
                <div class="report-desc">Detailed breakdown of registered clients, package amounts, collections, and quota booking status</div>
            </td>
            <td style="width: 28%;" class="meta-box">
                <div><strong>Printed Date:</strong> {{ now()->format('d M, Y h:i A') }}</div>
                @if($selectedSeason)
                    <div><strong>Season:</strong> {{ $selectedSeason->name }} ({{ $selectedSeason->year }})</div>
                @endif
                <div>
                    <strong>Date Range:</strong> 
                    @if($fromDate || $toDate)
                        {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('d-M-Y') : 'Start' }} to {{ $toDate ? \Carbon\Carbon::parse($toDate)->format('d-M-Y') : 'Present' }}
                    @else
                        All Records (No Date Filter)
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <!-- HGO Profile Info Strip -->
    @if(isset($hgoUser))
        <table class="header-table" style="border-bottom: none; margin-bottom: 8px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 4px 8px;">
            <tr>
                <td style="width: 40%; font-size: 8px;">
                    <strong>Munazzam Organisation:</strong> <span style="color: #005087; font-weight: bold;">{{ $hgoUser->name }}</span>
                </td>
                <td style="width: 30%; font-size: 8px;">
                    <strong>Registration No:</strong> <span style="color: #005087; font-weight: bold;">{{ $hgoUser->account_no ?? '-' }}</span>
                </td>
                <td style="width: 30%; font-size: 8px; text-align: right;">
                    <strong>Total Clients:</strong> <span style="color: #005087; font-weight: bold;">{{ count($clientsData) }}</span>
                </td>
            </tr>
        </table>
    @endif

    <!-- Main Data Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%;">S.NO</th>
                <th style="width: 13%;">CLIENT NAME</th>
                <th style="width: 8%;">CNIC</th>
                <th style="width: 7%;">APP NO</th>
                <th style="width: 7%;">PASSPORT</th>
                <th style="width: 8%;">PACKAGE (PKR)</th>
                <th style="width: 10%;">ADDITIONAL FACILITIES</th>
                <th style="width: 8%;">TOTAL PACKAGE (PKR)</th>
                <th style="width: 8%;">MORA 5% (PKR)</th>
                <th style="width: 8%;">PAID (PKR)</th>
                <th style="width: 7%;">BALANCE (PKR)</th>
                <th style="width: 7%;">1LINK (PKR)</th>
                <th style="width: 6%;">CARD (PKR)</th>
                <th style="width: 6%;">MANUAL (PKR)</th>
                <th style="width: 6%;">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($clientsData as $clientItem)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-start fw-bold" style="color: #0f172a;">{{ $clientItem['name'] }}</td>
                    <td class="text-center">{{ $clientItem['cnic'] ?? '-' }}</td>
                    <td class="text-center">{{ $clientItem['application_no'] ?? '-' }}</td>
                    <td class="text-center">{{ $clientItem['passport_no'] ?? '-' }}</td>
                    <td class="text-end fw-bold">{{ number_format($clientItem['package_amount']) }}</td>
                    <td class="text-start">
                        @if(!empty($clientItem['facility_title']))
                            <div style="font-weight: bold; font-size: 8px; color: #0f172a;">{{ number_format($clientItem['facility_amount'], 2) }}</div>
                            <div style="font-size: 6.5px; color: #64748b;">{{ $clientItem['facility_title'] }}</div>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td class="text-end fw-bold" style="color: #0f172a;">
                        {{ number_format($clientItem['total_package_amount'] ?? ($clientItem['package_amount'] + ($clientItem['facility_amount'] ?? 0)), 2) }}
                    </td>
                    <td class="text-end" style="color: #0369a1;">{{ number_format($clientItem['mora_guarantee'], 2) }}</td>
                    <td class="text-end fw-bold" style="color: #15803d;">{{ number_format($clientItem['total_paid']) }}</td>
                    <td class="text-end fw-bold" style="color: {{ $clientItem['balance'] <= 0 ? '#15803d' : '#b91c1c' }};">
                        {{ number_format($clientItem['balance']) }}
                    </td>
                    <td class="text-end">{{ number_format($clientItem['onelink']) }}</td>
                    <td class="text-end">{{ number_format($clientItem['card']) }}</td>
                    <td class="text-end">{{ number_format($clientItem['manual']) }}</td>
                    <td class="text-center">
                        @if(!empty($clientItem['is_refunded']) || $clientItem['status'] == 'Refunded')
                            <span class="badge-refunded">Refunded</span>
                        @elseif($clientItem['status'] == 'Verified')
                            <span class="badge-verified">Verified</span>
                        @elseif($clientItem['status'] == 'Partially Paid')
                            <span class="badge-partial">Partial</span>
                        @else
                            <span class="badge-pending">Pending</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="text-center" style="padding: 15px; color: #64748b;">No clients found for this Munazzam.</td>
                </tr>
            @endforelse
        </tbody>
        @if(count($clientsData) > 0)
            @php
                $totClientFacility = collect($clientsData)->sum('facility_amount');
                $totClientTotalPackage = collect($clientsData)->sum(function($c) {
                    return $c['total_package_amount'] ?? ($c['package_amount'] + ($c['facility_amount'] ?? 0));
                });
            @endphp
            <tfoot>
                <tr class="footer-total-row">
                    <th colspan="5" class="text-end" style="padding-right: 8px;">TOTAL:</th>
                    <th class="text-end">{{ number_format($totClientPackage) }}</th>
                    <th class="text-end">
                        @if($totClientFacility > 0)
                            {{ number_format($totClientFacility, 2) }}
                        @else
                            -
                        @endif
                    </th>
                    <th class="text-end">{{ number_format($totClientTotalPackage, 2) }}</th>
                    <th class="text-end">{{ number_format($totClientMora, 2) }}</th>
                    <th class="text-end">{{ number_format($totClientPaid) }}</th>
                    <th class="text-end">{{ number_format($totClientBalance) }}</th>
                    <th class="text-end">{{ number_format($totClientOnelink) }}</th>
                    <th class="text-end">{{ number_format($totClientCard) }}</th>
                    <th class="text-end">{{ number_format($totClientManual) }}</th>
                    <th class="text-center">-</th>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="doc-footer">
        Generated automatically by AL-HAYYU Munazzam Management System &bull; Confidential Document
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("Helvetica", "normal");
            $pdf->page_text(750, 565, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, 7, array(100/255, 116/255, 139/255));
        }
    </script>
</body>
</html>
