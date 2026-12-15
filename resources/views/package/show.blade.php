@extends('layout.master')

@section('title', $package->name . ' | Al-Hayyu Munazzam')

@section('content')
    <style>
        .ah-toolbar {
            max-width: 1060px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ah-sheet {
            max-width: 1060px;
            margin: 0 auto 36px;
            background: #FFFFFF;
            border: 1.5px solid #CBD5E1;
            box-shadow: 0 18px 45px rgba(0, 61, 115, 0.12);
            padding: 18px;
        }

        /* TOP BANNER LIKE REFERENCE */
        .ah-top-banner {
            display: flex;
            flex-wrap: wrap;
            border: 2px solid #003D73;
            margin-bottom: 10px;
        }

        .ah-banner-left {
            flex: 1.3;
            min-width: 280px;
            background: #003D73;
            color: #FFFFFF;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .ah-banner-logo {
            background: #FFFFFF;
            padding: 6px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }

        .ah-banner-logo img {
            height: 46px;
            width: auto;
            object-fit: contain;
        }

        .ah-banner-left h2 {
            font-size: 21px;
            font-weight: 800;
            color: #9BE17D;
            margin: 0 0 2px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .ah-banner-left .sub {
            font-size: 12px;
            color: #E2E8F0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .ah-banner-right {
            flex: 1;
            min-width: 260px;
            background: linear-gradient(135deg, #5E9E47 0%, #4E8A39 100%);
            color: #FFFFFF;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .ah-pkg-code-box {
            border-right: 1.5px solid rgba(255, 255, 255, 0.45);
            padding-right: 16px;
        }

        .ah-pkg-code-box .lbl {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            opacity: 0.9;
        }

        .ah-pkg-code-box .val {
            font-size: 15px;
            font-weight: 800;
        }

        .ah-duration-box {
            text-align: center;
            flex: 1;
        }

        .ah-duration-box .days-title {
            font-size: 20px;
            font-weight: 800;
            font-style: italic;
            line-height: 1.15;
        }

        .ah-duration-box .meta-badges {
            margin-top: 5px;
            display: flex;
            justify-content: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .ah-duration-box .meta-badges span {
            border: 1px solid rgba(255, 255, 255, 0.75);
            padding: 2px 8px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* ITINERARY TABLE */
        .ah-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            margin-bottom: 12px;
        }

        .ah-table th,
        .ah-table td {
            border: 1px solid #94A3B8;
            padding: 6px 10px;
            text-align: center;
            vertical-align: middle;
        }

        .ah-table thead th {
            background: #003D73;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .ah-table .sub-header {
            background: #EDF6EA;
            color: #003D73;
            font-weight: 800;
            font-size: 12px;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .ah-table tbody tr:nth-child(even) {
            background: #F8FAFC;
        }

        .ah-table tbody tr.mina-row {
            background: #EDF6EA !important;
            font-weight: 600;
        }

        .ah-table tbody tr.departure-row {
            background: #E0F2FE !important;
            font-weight: 800;
            color: #003D73;
        }

        .ah-note-strip {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            background: #F8FAFC;
            border: 1.5px solid #003D73;
            margin-bottom: 12px;
            font-size: 12.5px;
            font-weight: 700;
            color: #0F172A;
        }

        .ah-note-strip .note-pill {
            background: #003D73;
            color: #FFFFFF;
            padding: 4px 12px;
            font-size: 11.5px;
            letter-spacing: 0.3px;
        }

        .ah-price-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-bottom: 14px;
        }

        .ah-price-table th,
        .ah-price-table td {
            border: 1px solid #003D73;
            padding: 8px 12px;
            text-align: center;
        }

        .ah-price-table th {
            background: #003D73;
            color: #FFFFFF;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
        }

        .ah-price-table td.price-val {
            font-size: 16px;
            font-weight: 800;
            color: #005293;
        }

        @media print {
            .ah-toolbar,
            .left-side-menu,
            .navbar-custom {
                display: none !important;
            }

            .ah-sheet {
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0;
            }
        }
    </style>

    @php
        $tier = strtoupper($package->category ?? $package->package_type ?? 'STANDARD');
        $days = max(1, (int) ($package->days ?? 14));
        $year = $package->year ?? '2027';
        $maktab = $package->maktab ?? $package->maktab_number ?? 'Standard Maktab';
        $pricePkr = (float) ($package->package_amount ?? $package->adult_pkr ?? 0);

        $accommodations = $package->accommodations ?? collect();
    @endphp

    <div class="content-page">
        <div class="content">
            <div class="container-fluid pt-3">

                <!-- TOOLBAR -->
                <div class="ah-toolbar">
                    <a href="{{ route('package.index') }}" class="btn btn-dark btn-sm rounded-pill px-3">
                        &larr; Back to List
                    </a>

                    <div class="d-flex flex-wrap gap-2">
                        @unless (isCompanyUser())
                            @can('package_edit')
                                <a href="{{ route('package.edit', $package->id) }}" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                    <i class="mdi mdi-pencil me-1"></i> Edit
                                </a>
                            @endcan
                        @endunless
                        <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="mdi mdi-printer me-1"></i> Print
                        </button>
                        <a href="{{ route('package.pdf', $package->id) }}" class="btn btn-primary btn-sm rounded-pill px-3">
                            <i class="mdi mdi-download me-1"></i> Download PDF
                        </a>
                    </div>
                </div>

                <!-- PACKAGE SHEET -->
                <div class="ah-sheet">

                    <!-- TOP HEADER BANNER -->
                    <div class="ah-top-banner">
                        <div class="ah-banner-left">
                            <div class="ah-banner-logo">
                                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam">
                            </div>
                            <div>
                                <h2>{{ $package->name }}</h2>
                                <div class="sub">
                                    {{ $tier }} &bull; AL-HAYYU MUNAZZAM (PVT) LTD &bull; MAKTAB: {{ $maktab }}
                                </div>
                            </div>
                        </div>

                        <div class="ah-banner-right">
                            <div class="ah-pkg-code-box">
                                <div class="lbl">PKG CODE</div>
                                <div class="val">{{ $package->code }}</div>
                            </div>
                            <div class="ah-duration-box">
                                <div class="days-title">{{ $days }} Days Package</div>
                                <div class="meta-badges">
                                    <span>HAJJ {{ $year }}</span>
                                    <span>1448 HIJRI</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DAY-BY-DAY ITINERARY & ACCOMMODATION TABLE -->
                    <table class="ah-table">
                        <thead>
                            <tr>
                                <th style="width: 55px;">DAY</th>
                                <th style="width: 110px;">DATE (AD)</th>
                                <th style="width: 110px;">DATE (HIJRI)</th>
                                <th style="width: 120px;">CITY</th>
                                <th>ACCOMMODATION / STAY DETAILS</th>
                            </tr>
                            <tr>
                                <th colspan="4" style="background: #F1F5F9; color: #003D73;">SCHEDULE</th>
                                <th class="sub-header">ACCOMMODATION &amp; HOTEL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($accommodations->count() > 0)
                                @foreach ($accommodations as $idx => $acc)
                                    @php
                                        $placeStr = strtoupper($acc->place instanceof \BackedEnum ? $acc->place->value : ($acc->place ?? 'MAKKAH'));
                                        $isMina = str_contains($placeStr, 'MINA') || str_contains($placeStr, 'ARAFAT');
                                    @endphp
                                    <tr class="{{ $isMina ? 'mina-row' : '' }}">
                                        <td><strong>{{ str_pad($idx + 1, 2, '0', STR_PAD_LEFT) }}</strong></td>
                                        <td>{{ $acc->check_in ?? 'TBA' }}</td>
                                        <td>1448 H</td>
                                        <td>{{ $placeStr }}</td>
                                        <td>
                                            <strong>{{ $acc->hotel_name ?? $acc->hotel ?? 'Hotel Accommodation' }}</strong>
                                            @if ($acc->nights || $acc->no_of_nights)
                                                ({{ $acc->nights ?? $acc->no_of_nights }} Nights)
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                @for ($d = 1; $d <= $days; $d++)
                                    @php
                                        $isMina = ($d >= 5 && $d <= 8 && $days >= 10);
                                        $isDeparture = ($d === $days);
                                        $city = $isDeparture ? 'Departure' : ($isMina ? 'Mina / Arafat' : ($d > $days - 4 ? 'Madinah' : 'Makkah / Azizia'));
                                        $stay = $isDeparture
                                            ? 'DEPARTURE TO AIRPORT'
                                            : ($isMina
                                                ? "Maktab {$maktab} — Air-Conditioned Camp & Mashair Services"
                                                : ($city === 'Madinah'
                                                    ? 'Madinah Hotel Accommodation (Full Board Asian Meal)'
                                                    : 'Makkah / Azizia Accommodation (Full Board Asian Meal)'));
                                    @endphp
                                    <tr class="{{ $isDeparture ? 'departure-row' : ($isMina ? 'mina-row' : '') }}">
                                        <td><strong>{{ str_pad($d, 2, '0', STR_PAD_LEFT) }}</strong></td>
                                        <td>Day {{ $d }}</td>
                                        <td>Zil Hajj 1448</td>
                                        <td>{{ $city }}</td>
                                        <td>{{ $stay }}</td>
                                    </tr>
                                @endfor
                            @endif
                        </tbody>
                    </table>

                    <!-- NOTE STRIP -->
                    <div class="ah-note-strip">
                        <span>MORA Lic #0601 &bull; Saudi Munazzam #20568</span>
                        <span class="note-pill">
                            NOTE: ALL ACCOMMODATIONS &amp; TRANSFERS ARE SUBJECT TO HAJJ {{ $year }} SCHEDULE
                        </span>
                    </div>

                    <!-- PRICING TABLE -->
                    <table class="ah-price-table">
                        <thead>
                            <tr>
                                <th>Package Tier</th>
                                <th>Maktab / Zone</th>
                                <th>Duration</th>
                                <th>Package Price (PKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold">{{ $tier }}</td>
                                <td>{{ $maktab }}</td>
                                <td>{{ $days }} Days</td>
                                <td class="price-val">PKR {{ number_format($pricePkr) }}/-</td>
                            </tr>
                        </tbody>
                    </table>

                </div>

            </div>
        </div>
    </div>
@endsection
