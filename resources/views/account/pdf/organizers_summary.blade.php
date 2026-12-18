<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Munazzam Organizers Summary & Quota Utilization</title>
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

        .progress-container {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin: 0;
            padding: 0;
        }

        .progress-container td {
            border: none !important;
            padding: 0 !important;
            vertical-align: middle;
            background: transparent !important;
        }

        .progress-bar-bg {
            width: 48px;
            background-color: #e2e8f0;
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
        }

        .progress-bar-fill {
            height: 6px;
            background-color: #005087;
            border-radius: 3px;
        }

        .badge-active {
            background-color: #dcfce7;
            color: #15803d;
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
        $totQuotaAllotted = collect($organizersData)->sum('quota_allotted');
        $totPackages = collect($organizersData)->sum('packages');
        $totVerifiedQuota = collect($organizersData)->sum('verified_quota');
        $totUtilization = $totQuotaAllotted > 0 ? round(($totVerifiedQuota / $totQuotaAllotted) * 100, 2) : 0;
        $totPayments = collect($organizersData)->sum('total_payments');
        $totOrgMora = collect($organizersData)->sum('mora_guarantee');
        $totOnelink = collect($organizersData)->sum('onelink');
        $totCard = collect($organizersData)->sum('card');
        $totManual = collect($organizersData)->sum('manual');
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
                <div class="report-subtitle">Munazzam Organizers Summary & Quota Utilization</div>
                <div class="report-desc">Detailed breakdown of allotted quota, package creation, and booking requests per Munazzam</div>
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
                <div><strong>Active Munazzam HGOs:</strong> {{ count($organizersData) }}</div>
            </td>
        </tr>
    </table>

    <!-- Main Data Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%;">S.NO</th>
                <th style="width: 6%;">REG. NO</th>
                <th style="width: 18%;">COMPANY NAME</th>
                <th style="width: 6%;">QUOTA ALLOTTED</th>
                <th style="width: 5%;">PACKAGES</th>
                <th style="width: 7%;">QUOTA AVAILED</th>
                <th style="width: 11%;">QUOTA UTILIZATION</th>
                <th style="width: 9%;">TOTAL PAYMENTS (PKR)</th>
                <th style="width: 9%;">MORA 5% (PKR)</th>
                <th style="width: 8%;">1LINK (PKR)</th>
                <th style="width: 7%;">CARD (PKR)</th>
                <th style="width: 7%;">MANUAL (PKR)</th>
                <th style="width: 4%;">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($organizersData as $org)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center fw-bold">{{ $org['munazzam_no'] ?? '-' }}</td>
                    <td class="text-start fw-bold" style="color: #0f172a;">{{ $org['company_name'] }}</td>
                    <td class="text-center">{{ number_format($org['quota_allotted']) }}</td>
                    <td class="text-center">{{ $org['packages'] }}</td>
                    <td class="text-center fw-bold" style="color: #005087;">{{ number_format($org['verified_quota']) }}</td>
                    <td>
                        <table class="progress-container">
                            <tr>
                                <td style="width: 50px;">
                                    <div class="progress-bar-bg">
                                        <div class="progress-bar-fill" style="width: {{ min(100, max(0, (float)$org['utilization_percentage'])) }}%;"></div>
                                    </div>
                                </td>
                                <td style="text-align: right; padding-left: 4px !important; font-weight: bold; color: #005087;">
                                    {{ $org['utilization_percentage'] }}%
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td class="text-end fw-bold">{{ number_format($org['total_payments']) }}</td>
                    <td class="text-end" style="color: #0369a1;">{{ number_format($org['mora_guarantee'], 2) }}</td>
                    <td class="text-end">{{ number_format($org['onelink']) }}</td>
                    <td class="text-end">{{ number_format($org['card']) }}</td>
                    <td class="text-end">{{ number_format($org['manual']) }}</td>
                    <td class="text-center">
                        <span class="badge-active">Active</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center" style="padding: 15px; color: #64748b;">No active organizers found.</td>
                </tr>
            @endforelse
        </tbody>
        @if(count($organizersData) > 0)
            <tfoot>
                <tr class="footer-total-row">
                    <th colspan="3" class="text-end" style="padding-right: 8px;">TOTAL:</th>
                    <th class="text-center">{{ number_format($totQuotaAllotted) }}</th>
                    <th class="text-center">{{ number_format($totPackages) }}</th>
                    <th class="text-center">{{ number_format($totVerifiedQuota) }}</th>
                    <th>
                        <table class="progress-container">
                            <tr>
                                <td style="width: 50px;">
                                    <div class="progress-bar-bg" style="background-color: rgba(255, 255, 255, 0.3);">
                                        <div class="progress-bar-fill" style="background-color: #ffffff; width: {{ min(100, max(0, $totUtilization)) }}%;"></div>
                                    </div>
                                </td>
                                <td style="text-align: right; padding-left: 4px !important; font-weight: bold; color: #ffffff;">
                                    {{ $totUtilization }}%
                                </td>
                            </tr>
                        </table>
                    </th>
                    <th class="text-end">{{ number_format($totPayments) }}</th>
                    <th class="text-end">{{ number_format($totOrgMora, 2) }}</th>
                    <th class="text-end">{{ number_format($totOnelink) }}</th>
                    <th class="text-end">{{ number_format($totCard) }}</th>
                    <th class="text-end">{{ number_format($totManual) }}</th>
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
