<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hotel Check-In &amp; Pilgrim Manifest Report - Pirwani Hajj Group</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 8mm 10mm 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header-banner {
            background-color: #1a2b42;
            color: #ffffff;
            padding: 9px 14px;
            border-bottom: 3px solid #D4AF37;
            margin-bottom: 8px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .brand-title {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            color: #D4AF37;
            margin: 0;
        }
        .report-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #ffffff;
            margin: 2px 0 0 0;
        }
        .meta-info {
            text-align: right;
            font-size: 7pt;
            color: #e2e8f0;
            line-height: 1.4;
        }
        .kpi-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .kpi-strip td {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 4px 8px;
            text-align: center;
        }
        .kpi-label {
            font-size: 6pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            display: block;
        }
        .kpi-val {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1a2b42;
        }
        .filter-bar {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 4px 8px;
            margin-bottom: 7px;
            font-size: 7pt;
            color: #334155;
        }
        table.manifest {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        table.manifest thead th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: bold;
            font-size: 6.5pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid #475569;
            padding: 5px 3px;
            text-align: center;
            vertical-align: middle;
        }
        table.manifest td {
            border: 1px solid #94a3b8;
            padding: 3px 4px;
            vertical-align: middle;
            font-size: 7pt;
            word-wrap: break-word;
        }
        table.manifest tbody tr.room-divider-row td {
            border-top: 1.5px solid #1e293b;
        }
        /* Seamless merged cells (never use DomPDF rowspan) */
        td.merged-box-top {
            border-top: 1.5px solid #1e293b !important;
            border-bottom: 1px solid #ffffff !important;
            background-color: #ffffff;
            vertical-align: middle !important;
        }
        td.merged-box-mid {
            border-top: 1px solid #ffffff !important;
            border-bottom: 1px solid #ffffff !important;
            background-color: #ffffff;
            vertical-align: middle !important;
        }
        td.merged-box-bot {
            border-top: 1px solid #ffffff !important;
            border-bottom: 1px solid #94a3b8 !important;
            background-color: #ffffff;
            vertical-align: middle !important;
        }
        td.merged-box-single {
            background-color: #ffffff;
            vertical-align: middle !important;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: bold; }
        .text-uppercase { text-transform: uppercase; }
        .small-muted { font-size: 6pt; color: #64748b; }

        .pilgrim-photo {
            width: 28px;
            height: 32px;
            object-fit: cover;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            display: block;
            margin: 0 auto;
        }
        .photo-placeholder {
            width: 28px;
            height: 32px;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            background-color: #f8fafc;
            color: #94a3b8;
            font-size: 7pt;
            font-weight: bold;
            line-height: 30px;
            text-align: center;
            margin: 0 auto;
        }
        .hb-badge {
            display: inline-block;
            background-color: #1e293b;
            color: #ffffff;
            font-weight: bold;
            font-size: 6.5pt;
            padding: 1.5px 4px;
            border-radius: 3px;
        }
        .head-badge {
            display: inline-block;
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            font-size: 5.5pt;
            font-weight: bold;
            padding: 0.5px 3px;
            border-radius: 2px;
            margin-left: 2px;
        }
        .gender-male {
            color: #1e3a8a;
            font-weight: bold;
        }
        .gender-female {
            color: #9d174d;
            font-weight: bold;
        }
        .badge-loc {
            display: inline-block;
            font-size: 6pt;
            font-weight: bold;
            padding: 1px 4px;
            border-radius: 2px;
            margin-top: 2px;
        }
        .loc-makkah { background-color: #15803d; color: #ffffff; }
        .loc-madinah { background-color: #0284c7; color: #ffffff; }
        .loc-azizia { background-color: #eab308; color: #1e293b; }
        .loc-mina { background-color: #1e293b; color: #ffffff; }
        .loc-jeddah { background-color: #1d4ed8; color: #ffffff; }
        .loc-default { background-color: #64748b; color: #ffffff; }

        .badge-phase {
            display: inline-block;
            background-color: #fef9c3;
            color: #854d0e;
            border: 1px solid #fde047;
            font-size: 5.5pt;
            font-weight: bold;
            padding: 0.5px 3px;
            border-radius: 2px;
            margin-top: 2px;
        }
        .badge-room {
            display: inline-block;
            background-color: #1e293b;
            color: #ffffff;
            font-size: 6.5pt;
            font-weight: bold;
            padding: 1px 4px;
            border-radius: 3px;
        }
        .badge-room-no {
            display: inline-block;
            background-color: #dc2626;
            color: #ffffff;
            font-size: 7pt;
            font-weight: bold;
            padding: 1.5px 5px;
            border-radius: 3px;
        }
        .badge-room-pending {
            display: inline-block;
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
            font-size: 6pt;
            font-weight: bold;
            padding: 1px 4px;
            border-radius: 3px;
        }
        .badge-nights {
            display: inline-block;
            background-color: #f8fafc;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            font-size: 6.5pt;
            font-weight: bold;
            padding: 1px 4px;
            border-radius: 3px;
        }
        .badge-maktab {
            display: inline-block;
            background-color: #facc15;
            color: #1e293b;
            font-size: 6pt;
            font-weight: bold;
            padding: 1px 4px;
            border-radius: 3px;
        }
        .badge-pkg {
            display: inline-block;
            background-color: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            font-size: 6pt;
            font-weight: bold;
            padding: 1px 4px;
            border-radius: 3px;
        }
        .badge-voucher {
            display: inline-block;
            background-color: #1d4ed8;
            color: #ffffff;
            font-size: 6pt;
            font-weight: bold;
            padding: 1.5px 4px;
            border-radius: 3px;
        }
        .badge-status {
            display: inline-block;
            font-size: 6pt;
            font-weight: bold;
            padding: 1.5px 4px;
            border-radius: 3px;
        }
        .status-today { background-color: #dc2626; color: #ffffff; }
        .status-tomorrow { background-color: #f59e0b; color: #1e293b; }
        .status-upcoming { background-color: #0284c7; color: #ffffff; }
        .status-inhouse { background-color: #16a34a; color: #ffffff; }
        .status-out { background-color: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
        .status-sched { background-color: #e2e8f0; color: #334155; }

        /* Consolidated stay slot colors */
        .th-makkah { background-color: #dcfce7 !important; color: #14532d !important; }
        .th-azizia { background-color: #fef9c3 !important; color: #713f12 !important; }
        .th-mina { background-color: #e2e8f0 !important; color: #1e293b !important; }
        .th-madinah { background-color: #dbeafe !important; color: #1e3a8a !important; }

        .cell-makkah { background-color: #f0fdf4; }
        .cell-azizia { background-color: #fefce8; }
        .cell-mina { background-color: #f8fafc; }
        .cell-madinah { background-color: #eff6ff; }

        .slot-hotel { font-weight: bold; font-size: 6.8pt; color: #0f172a; }
        .slot-meta { font-size: 6pt; color: #334155; margin-top: 1px; }
        .slot-room { font-weight: bold; color: #b91c1c; }
        .slot-dates { font-size: 5.8pt; color: #475569; margin-top: 1px; }

        .footer {
            position: fixed;
            bottom: -6mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 6.5pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 2px;
        }
        .page-number:after {
            content: "Page " counter(page) " of " counter(pages);
        }
    </style>
</head>
<body>
@php
    $isConsolidated = ($viewMode ?? 'stays') === 'consolidated';

    if ($isConsolidated) {
        $defaultCols = ['sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'gender', 'passport', 'makkah', 'azizia1', 'mina', 'azizia2', 'madinah', 'package', 'voucher'];
    } else {
        $defaultCols = ['sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'gender', 'passport', 'hotel', 'room', 'room-no', 'checkin', 'checkout', 'nights', 'maktab', 'package', 'voucher', 'status'];
    }

    $activeCols = (isset($visibleColumns) && is_array($visibleColumns)) ? $visibleColumns : $defaultCols;
    $showCol = fn(string $key) => in_array($key, $activeCols, true);

    $locationLabel = !empty($locationFilter) && $locationFilter !== 'all'
        ? strtoupper($locationFilter) . ($locationFilter === 'azizia' && !empty($aziziaPhase) && $aziziaPhase !== 'all' ? ' (' . strtoupper($aziziaPhase) . ' PHASE)' : '')
        : 'ALL LOCATIONS (CONSOLIDATED)';
    $hotelLabel = !empty($hotelFilter) && $hotelFilter !== 'all' ? strtoupper($hotelFilter) : 'All Hotels';
    $pkgLabel = 'All Packages';
    if (!empty($packageFilter) && $packageFilter !== 'all' && isset($packages)) {
        $matchedPkg = $packages->firstWhere('id', $packageFilter);
        if ($matchedPkg) {
            $pkgLabel = $matchedPkg->package_title ?: ($matchedPkg->name ?: 'Package #' . $matchedPkg->id);
        }
    }

    $renderPhoto = function ($person) {
        $thumb = $person->thumb_photo ?? null;
        if (!empty($thumb) && file_exists($thumb)) {
            return $thumb;
        }
        $raw = $person->photo ?? null;
        if (!empty($raw)) {
            $rel = ltrim($raw, '/');
            $pub = public_path($rel);
            if (file_exists($pub)) {
                return $pub;
            }
            $st = storage_path('app/public/' . $rel);
            if (file_exists($st)) {
                return $st;
            }
        }
        return null;
    };
@endphp

    <div class="header-banner">
        <table class="header-table">
            <tr>
                <td style="width: 65%;">
                    <div class="brand-title">PIRWANI HAJJ GROUP</div>
                    <div class="report-title">
                        {{ $isConsolidated ? 'CONSOLIDATED PILGRIM STAY & HOTEL CHECK-IN MANIFEST' : 'HOTEL CHECK-IN & GUEST MANIFEST REPORT' }}
                    </div>
                </td>
                <td class="meta-info" style="width: 35%;">
                    <div><strong>Location:</strong> {{ $locationLabel }}</div>
                    <div><strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}</div>
                    <div><strong>Columns:</strong> {{ count($activeCols) }} selected</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="filter-bar">
        <strong>Active Filters:</strong>
        Location: <strong>{{ $locationLabel }}</strong> |
        Hotel: <strong>{{ $hotelLabel }}</strong> |
        Package: <strong>{{ $pkgLabel }}</strong>
        @if(!empty($maktabFilter) && $maktabFilter !== 'all')
            | Maktab: <strong>{{ $maktabFilter }}</strong>
        @endif
        @if(!empty($quickFilter) && $quickFilter !== 'all')
            | View Filter: <strong>{{ strtoupper($quickFilter) }}</strong>
        @endif
        @if(!empty($fromDate) || !empty($toDate))
            | Dates: <strong>{{ $fromDate ?: 'Any' }} to {{ $toDate ?: 'Any' }}</strong>
        @endif
        @if(!empty($search))
            | Search: <strong>"{{ $search }}"</strong>
        @endif
    </div>

    <table class="kpi-strip">
        <tr>
            <td>
                <span class="kpi-label">Total Pilgrims</span>
                <span class="kpi-val">{{ $totalPilgrims ?? 0 }}</span>
            </td>
            <td>
                <span class="kpi-label">Total Rooms</span>
                <span class="kpi-val">{{ $totalRooms ?? 0 }}</span>
            </td>
            <td>
                <span class="kpi-label">Hotel Stays</span>
                <span class="kpi-val">{{ $totalStays ?? 0 }}</span>
            </td>
            <td>
                <span class="kpi-label">Today Check-Ins</span>
                <span class="kpi-val">{{ $todayCheckins ?? 0 }}</span>
            </td>
            <td>
                <span class="kpi-label">Upcoming (7 Days)</span>
                <span class="kpi-val">{{ $upcoming7Days ?? 0 }}</span>
            </td>
            <td>
                <span class="kpi-label">Active In-House</span>
                <span class="kpi-val">{{ $activeInHouse ?? 0 }}</span>
            </td>
        </tr>
    </table>

    @if($isConsolidated)
        {{-- ================= CONSOLIDATED MODE (All Locations Overview) ================= --}}
        <table class="manifest">
            <thead>
                <tr>
                    @if($showCol('sr'))<th style="width: 24px;">SR</th>@endif
                    @if($showCol('picture'))<th style="width: 34px;">PICTURE</th>@endif
                    @if($showCol('hajj-id'))<th style="width: 54px;">HAJJ ID</th>@endif
                    @if($showCol('hb'))<th style="width: 48px;">HB #</th>@endif
                    @if($showCol('pilgrim'))<th class="text-left" style="min-width: 115px;">PILGRIM NAME</th>@endif
                    @if($showCol('gender'))<th style="width: 44px;">GENDER</th>@endif
                    @if($showCol('passport'))<th style="width: 68px;">PASSPORT</th>@endif
                    @if($showCol('makkah'))<th class="th-makkah" style="min-width: 85px;">MAKKAH</th>@endif
                    @if($showCol('azizia1'))<th class="th-azizia" style="min-width: 85px;">1ST AZIZIA</th>@endif
                    @if($showCol('mina'))<th class="th-mina" style="min-width: 70px;">MINA</th>@endif
                    @if($showCol('azizia2'))<th class="th-azizia" style="min-width: 85px;">2ND AZIZIA</th>@endif
                    @if($showCol('madinah'))<th class="th-madinah" style="min-width: 85px;">MADINAH</th>@endif
                    @if($showCol('package'))<th style="min-width: 72px;">PACKAGE</th>@endif
                    @if($showCol('voucher'))<th style="width: 54px;">VOUCHER</th>@endif
                </tr>
            </thead>
            <tbody>
                @php $sr = 1; @endphp
                @forelse($consolidatedPilgrims ?? [] as $row)
                    @php
                        $person = $row->person ?? null;
                        $booking = $row->booking ?? null;
                        $genderStr = strtoupper($row->gender ?? ($person->gender ?? ''));
                        $isFemale = $genderStr === 'FEMALE';
                        $imgPath = $person ? $renderPhoto($person) : null;

                        $renderSlot = function ($slot, $isMina = false) use ($booking) {
                            if (!$slot) {
                                return '<span class="small-muted">—</span>';
                            }
                            $hotelName = strtoupper($slot->hotel_name ?: ($isMina ? 'MINA CAMP' : 'HOTEL'));
                            $roomType = ucfirst($slot->room_type ?: 'Standard');
                            $roomNo = trim((string) ($slot->room_number ?? ''));
                            $ci = $slot->check_in ? \Carbon\Carbon::parse($slot->check_in)->format('d M') : '';
                            $co = $slot->check_out ? \Carbon\Carbon::parse($slot->check_out)->format('d M') : '';
                            $nights = $slot->no_of_nights ?: ($slot->check_in && $slot->check_out ? \Carbon\Carbon::parse($slot->check_in)->diffInDays(\Carbon\Carbon::parse($slot->check_out)) : 0);

                            $html = '<div class="slot-hotel">' . e($hotelName) . '</div>';
                            if ($isMina) {
                                $camp = $booking?->camp ?: ($booking?->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : null);
                                if ($camp) {
                                    $html .= '<div><span class="badge-maktab">' . e($camp) . '</span></div>';
                                }
                            } else {
                                $roomLine = e($roomType);
                                if ($roomNo !== '') {
                                    $roomLine .= ' • <span class="slot-room">Rm ' . e($roomNo) . '</span>';
                                }
                                $html .= '<div class="slot-meta">' . $roomLine . '</div>';
                            }
                            if ($ci || $co) {
                                $html .= '<div class="slot-dates">' . e($ci) . ($co ? ' - ' . e($co) : '') . ($nights > 0 ? ' (' . (int) $nights . 'N)' : '') . '</div>';
                            }
                            return $html;
                        };
                    @endphp
                    <tr>
                        @if($showCol('sr'))
                            <td class="text-center fw-bold">{{ $sr++ }}</td>
                        @endif
                        @if($showCol('picture'))
                            <td class="text-center">
                                @if($imgPath)
                                    <img src="{{ $imgPath }}" class="pilgrim-photo" alt="Photo">
                                @else
                                    <div class="photo-placeholder">{{ $isFemale ? 'F' : 'M' }}</div>
                                @endif
                            </td>
                        @endif
                        @if($showCol('hajj-id'))
                            <td class="text-center fw-bold text-uppercase">{{ $row->hajj_id ?: '—' }}</td>
                        @endif
                        @if($showCol('hb'))
                            <td class="text-center">
                                @if(!empty($row->hb_number))
                                    <span class="hb-badge">{{ $row->hb_number }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        @if($showCol('pilgrim'))
                            <td class="text-left">
                                <span class="fw-bold text-uppercase">{{ $row->client_name ?: ($person->full_name ?? '—') }}</span>
                                @if(!empty($person?->is_family_head))
                                    <span class="head-badge">Head</span>
                                @endif
                            </td>
                        @endif
                        @if($showCol('gender'))
                            <td class="text-center {{ $isFemale ? 'gender-female' : ($genderStr === 'MALE' ? 'gender-male' : '') }}">
                                {{ $genderStr ?: '—' }}
                            </td>
                        @endif
                        @if($showCol('passport'))
                            <td class="text-center fw-bold text-uppercase">{{ $row->passport ?: '—' }}</td>
                        @endif
                        @if($showCol('makkah'))
                            <td class="text-left cell-makkah">{!! $renderSlot($row->makkah ?? null) !!}</td>
                        @endif
                        @if($showCol('azizia1'))
                            <td class="text-left cell-azizia">{!! $renderSlot($row->azizia1 ?? null) !!}</td>
                        @endif
                        @if($showCol('mina'))
                            <td class="text-center cell-mina">{!! $renderSlot($row->mina ?? null, true) !!}</td>
                        @endif
                        @if($showCol('azizia2'))
                            <td class="text-left cell-azizia">{!! $renderSlot($row->azizia2 ?? null) !!}</td>
                        @endif
                        @if($showCol('madinah'))
                            <td class="text-left cell-madinah">{!! $renderSlot($row->madinah ?? null) !!}</td>
                        @endif
                        @if($showCol('package'))
                            <td class="text-left">
                                @if($booking?->package)
                                    <span class="badge-pkg">{{ $booking->package->package_title ?: ($booking->package->name ?: 'Pkg #' . $booking->package->id) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        @if($showCol('voucher'))
                            <td class="text-center">
                                @if($booking)
                                    <span class="badge-voucher">{{ $booking->voucher_number ?? 'UB' . str_pad($booking->id ?? 0, 6, '0', STR_PAD_LEFT) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ max(1, count($activeCols)) }}" class="text-center" style="padding: 18px; color: #64748b;">
                            No consolidated pilgrim records found matching current filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        {{-- ================= STAYS MODE (Filtered by Location / Hotel) ================= --}}
        @php
            $globalSr = 1;
            $stayChunks = collect($hotelStays ?? [])->chunk(empty($isChromePdf) ? 80 : 100000);
        @endphp
        @forelse($stayChunks as $chunkIdx => $stayChunk)
        <table class="manifest" @if($chunkIdx > 0) style="page-break-before: always;" @endif>
            <thead>
                <tr>
                    @if($showCol('sr'))<th style="width: 24px;">SR</th>@endif
                    @if($showCol('picture'))<th style="width: 34px;">PICTURE</th>@endif
                    @if($showCol('hajj-id'))<th style="width: 52px;">HAJJ ID</th>@endif
                    @if($showCol('hb'))<th style="width: 46px;">HB #</th>@endif
                    @if($showCol('pilgrim'))<th class="text-left" style="min-width: 110px;">PILGRIM NAME</th>@endif
                    @if($showCol('given-name'))<th class="text-left">GIVEN NAME</th>@endif
                    @if($showCol('surname'))<th class="text-left">SURNAME</th>@endif
                    @if($showCol('father-name'))<th class="text-left">FATHER / HUSBAND</th>@endif
                    @if($showCol('gender'))<th style="width: 44px;">GENDER</th>@endif
                    @if($showCol('passport'))<th style="width: 64px;">PASSPORT</th>@endif
                    @if($showCol('passport-doi'))<th style="width: 56px;">DOI</th>@endif
                    @if($showCol('passport-exp'))<th style="width: 56px;">EXPIRY</th>@endif
                    @if($showCol('hotel'))<th class="text-left" style="min-width: 105px;">HOTEL / LOCATION</th>@endif
                    @if($showCol('room'))<th style="width: 58px;">ROOM TYPE</th>@endif
                    @if($showCol('room-no'))<th style="width: 48px;">ROOM NO</th>@endif
                    @if($showCol('checkin'))<th style="width: 60px;">CHECK-IN</th>@endif
                    @if($showCol('checkout'))<th style="width: 60px;">CHECK-OUT</th>@endif
                    @if($showCol('nights'))<th style="width: 36px;">NIGHTS</th>@endif
                    @if($showCol('maktab'))<th style="width: 58px;">MAKTAB</th>@endif
                    @if($showCol('package'))<th class="text-left" style="min-width: 72px;">PACKAGE</th>@endif
                    @if($showCol('voucher'))<th style="width: 52px;">VOUCHER #</th>@endif
                    @if($showCol('client'))<th class="text-left">CLIENT / GROUP</th>@endif
                    @if($showCol('status'))<th style="width: 58px;">STATUS</th>@endif
                </tr>
            </thead>
            @foreach($stayChunk as $stay)
                @php
                    $booking = $stay->booking;
                    $persons = $booking?->persons ?? collect();
                    $totalPax = $persons->count();
                    $midIdx = $totalPax > 0 ? (int) floor(($totalPax - 1) / 2) : 0;

                    $checkIn = $stay->check_in ? \Carbon\Carbon::parse($stay->check_in) : null;
                    $checkOut = $stay->check_out ? \Carbon\Carbon::parse($stay->check_out) : null;
                    $nights = $stay->no_of_nights ?: ($checkIn && $checkOut ? $checkIn->diffInDays($checkOut) : 0);

                    $statusText = 'Scheduled';
                    $statusCls = 'status-sched';
                    if ($checkIn) {
                        if ($checkIn->isToday()) {
                            $statusText = 'Today';
                            $statusCls = 'status-today';
                        } elseif ($checkIn->isTomorrow()) {
                            $statusText = 'Tomorrow';
                            $statusCls = 'status-tomorrow';
                        } elseif ($checkIn->isFuture()) {
                            $statusText = 'Upcoming';
                            $statusCls = 'status-upcoming';
                        } elseif ($checkOut && $checkOut->isPast()) {
                            $statusText = 'Checked Out';
                            $statusCls = 'status-out';
                        } elseif ($checkIn->isPast() && ($checkOut ? $checkOut->isFuture() || $checkOut->isToday() : true)) {
                            $statusText = 'In-House';
                            $statusCls = 'status-inhouse';
                        }
                    }

                    $loc = strtolower(trim($stay->location ?? ''));
                    $locCls = match ($loc) {
                        'makkah' => 'loc-makkah',
                        'madinah' => 'loc-madinah',
                        'azizia' => 'loc-azizia',
                        'mina' => 'loc-mina',
                        'jeddah' => 'loc-jeddah',
                        default => 'loc-default',
                    };
                    $campVal = $booking?->camp ?: ($booking?->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : null);
                    $pkgName = $booking?->package ? ($booking->package->package_title ?: ($booking->package->name ?: 'Package #' . $booking->package->id)) : null;
                    $voucherNo = $booking ? ($booking->voucher_number ?? 'UB' . str_pad($booking->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—';
                    $clientGroup = $booking?->client?->name ?? ($booking?->company?->company_name ?? '—');

                    $keepTogether = $totalPax <= 10;
                @endphp
                <tbody @if($keepTogether) style="page-break-inside: avoid;" @endif>
                    @if($totalPax === 0)
                        <tr class="room-divider-row">
                            @if($showCol('sr'))<td class="text-center fw-bold">{{ $globalSr++ }}</td>@endif
                            @if($showCol('picture'))<td class="text-center">—</td>@endif
                            @if($showCol('hajj-id'))<td class="text-center">—</td>@endif
                            @if($showCol('hb'))<td class="text-center">—</td>@endif
                            @if($showCol('pilgrim'))<td class="text-left fw-bold">{{ $booking?->client?->name ?? 'Direct Pilgrim' }}</td>@endif
                            @if($showCol('given-name'))<td class="text-left">—</td>@endif
                            @if($showCol('surname'))<td class="text-left">—</td>@endif
                            @if($showCol('father-name'))<td class="text-left">—</td>@endif
                            @if($showCol('gender'))<td class="text-center">—</td>@endif
                            @if($showCol('passport'))<td class="text-center fw-bold">{{ $booking?->passport_number ?: '—' }}</td>@endif
                            @if($showCol('passport-doi'))<td class="text-center">—</td>@endif
                            @if($showCol('passport-exp'))<td class="text-center">—</td>@endif

                            @if($showCol('hotel'))
                                <td class="text-left merged-box-single">
                                    <div class="fw-bold text-uppercase">{{ strtoupper($stay->hotel_name ?: 'Hotel Not Specified') }}</div>
                                    <span class="badge-loc {{ $locCls }}">{{ strtoupper($stay->location ?: 'Location') }}</span>
                                    @if($loc === 'azizia' && !empty($stay->azizia_phase_label))
                                        <div><span class="badge-phase">{{ $stay->azizia_phase_label }}</span></div>
                                    @endif
                                </td>
                            @endif
                            @if($showCol('room'))
                                <td class="text-center merged-box-single">
                                    <span class="badge-room">{{ ucfirst($stay->room_type ?: 'Standard') }}</span>
                                    <div class="small-muted" style="margin-top: 1px;">{{ $stay->no_of_rooms ?: 1 }} Room(s)</div>
                                </td>
                            @endif
                            @if($showCol('room-no'))
                                <td class="text-center merged-box-single">
                                    @if(!empty($stay->room_number))
                                        <span class="{{ strtoupper($stay->room_number) === 'PENDING' ? 'badge-room-pending' : 'badge-room-no' }}">{{ $stay->room_number }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            @if($showCol('checkin'))
                                <td class="text-center merged-box-single">
                                    <div class="fw-bold">{{ $checkIn ? $checkIn->format('d M Y') : '—' }}</div>
                                    <div class="small-muted">{{ $checkIn ? $checkIn->format('l') : '' }}</div>
                                </td>
                            @endif
                            @if($showCol('checkout'))
                                <td class="text-center merged-box-single">
                                    <div class="fw-bold">{{ $checkOut ? $checkOut->format('d M Y') : '—' }}</div>
                                    <div class="small-muted">{{ $checkOut ? $checkOut->format('l') : '' }}</div>
                                </td>
                            @endif
                            @if($showCol('nights'))
                                <td class="text-center merged-box-single"><span class="badge-nights">{{ $nights }} N</span></td>
                            @endif
                            @if($showCol('maktab'))
                                <td class="text-center merged-box-single">
                                    @if($campVal)<span class="badge-maktab">{{ $campVal }}</span>@else — @endif
                                </td>
                            @endif
                            @if($showCol('package'))
                                <td class="text-left merged-box-single">
                                    @if($pkgName)<span class="badge-pkg">{{ $pkgName }}</span>@else — @endif
                                </td>
                            @endif
                            @if($showCol('voucher'))
                                <td class="text-center merged-box-single"><span class="badge-voucher">{{ $voucherNo }}</span></td>
                            @endif
                            @if($showCol('client'))
                                <td class="text-left merged-box-single">{{ $clientGroup }}</td>
                            @endif
                            @if($showCol('status'))
                                <td class="text-center merged-box-single"><span class="badge-status {{ $statusCls }}">{{ $statusText }}</span></td>
                            @endif
                        </tr>
                    @else
                        @foreach($persons as $oIdx => $person)
                            @php
                                $boxCls = $totalPax === 1
                                    ? 'merged-box-single'
                                    : ($oIdx === 0 ? 'merged-box-top' : ($oIdx === $totalPax - 1 ? 'merged-box-bot' : 'merged-box-mid'));
                                $isMid = ($oIdx === $midIdx);
                                $genderStr = strtoupper($person->gender ?? '');
                                $isFemale = $genderStr === 'FEMALE';
                                $imgPath = $renderPhoto($person);
                            @endphp
                            <tr class="{{ $oIdx === 0 ? 'room-divider-row' : '' }}">
                                @if($showCol('sr'))
                                    <td class="text-center fw-bold">{{ $globalSr++ }}</td>
                                @endif
                                @if($showCol('picture'))
                                    <td class="text-center">
                                        @if($imgPath)
                                            <img src="{{ $imgPath }}" class="pilgrim-photo" alt="Photo">
                                        @else
                                            <div class="photo-placeholder">{{ $isFemale ? 'F' : 'M' }}</div>
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('hajj-id'))
                                    <td class="text-center fw-bold text-uppercase">{{ !empty($person->hajj_id) ? $person->hajj_id : '—' }}</td>
                                @endif
                                @if($showCol('hb'))
                                    <td class="text-center">
                                        @if(!empty($person->hb_number))
                                            <span class="hb-badge">{{ $person->hb_number }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('pilgrim'))
                                    <td class="text-left">
                                        <span class="fw-bold text-uppercase">{{ $person->full_name ?: '—' }}</span>
                                        @if(!empty($person->is_family_head))
                                            <span class="head-badge">Head</span>
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('given-name'))
                                    <td class="text-left text-uppercase">{{ $person->given_name ?: '—' }}</td>
                                @endif
                                @if($showCol('surname'))
                                    <td class="text-left text-uppercase">{{ $person->surname ?: '—' }}</td>
                                @endif
                                @if($showCol('father-name'))
                                    <td class="text-left text-uppercase">{{ $person->father_name ?? ($person->husband_or_father_name ?? '—') }}</td>
                                @endif
                                @if($showCol('gender'))
                                    <td class="text-center {{ $isFemale ? 'gender-female' : ($genderStr === 'MALE' ? 'gender-male' : '') }}">
                                        {{ $genderStr ?: '—' }}
                                    </td>
                                @endif
                                @if($showCol('passport'))
                                    <td class="text-center fw-bold text-uppercase">{{ $person->passport_number ?: '—' }}</td>
                                @endif
                                @if($showCol('passport-doi'))
                                    <td class="text-center">{{ !empty($person->date_of_issue) ? date('d/m/Y', strtotime($person->date_of_issue)) : '—' }}</td>
                                @endif
                                @if($showCol('passport-exp'))
                                    <td class="text-center">{{ !empty($person->passport_expiry_date) ? date('d/m/Y', strtotime($person->passport_expiry_date)) : '—' }}</td>
                                @endif

                                {{-- Stay Columns: seamless vertical box, text placed on midIdx --}}
                                @if($showCol('hotel'))
                                    <td class="text-left {{ $boxCls }}">
                                        @if($isMid)
                                            <div class="fw-bold text-uppercase">{{ strtoupper($stay->hotel_name ?: 'Hotel Not Specified') }}</div>
                                            <span class="badge-loc {{ $locCls }}">{{ strtoupper($stay->location ?: 'Location') }}</span>
                                            @if($loc === 'azizia' && !empty($stay->azizia_phase_label))
                                                <div><span class="badge-phase">{{ $stay->azizia_phase_label }}</span></div>
                                            @endif
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('room'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)
                                            <span class="badge-room">{{ ucfirst($stay->room_type ?: 'Standard') }}</span>
                                            <div class="small-muted" style="margin-top: 1px;">{{ $stay->no_of_rooms ?: 1 }} Room(s)</div>
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('room-no'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)
                                            @if(!empty($stay->room_number))
                                                <span class="{{ strtoupper($stay->room_number) === 'PENDING' ? 'badge-room-pending' : 'badge-room-no' }}">{{ $stay->room_number }}</span>
                                            @else
                                                —
                                            @endif
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('checkin'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)
                                            <div class="fw-bold">{{ $checkIn ? $checkIn->format('d M Y') : '—' }}</div>
                                            <div class="small-muted">{{ $checkIn ? $checkIn->format('l') : '' }}</div>
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('checkout'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)
                                            <div class="fw-bold">{{ $checkOut ? $checkOut->format('d M Y') : '—' }}</div>
                                            <div class="small-muted">{{ $checkOut ? $checkOut->format('l') : '' }}</div>
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('nights'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)<span class="badge-nights">{{ $nights }} N</span>@endif
                                    </td>
                                @endif
                                @if($showCol('maktab'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)
                                            @if($campVal)<span class="badge-maktab">{{ $campVal }}</span>@else — @endif
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('package'))
                                    <td class="text-left {{ $boxCls }}">
                                        @if($isMid)
                                            @if($pkgName)<span class="badge-pkg">{{ $pkgName }}</span>@else — @endif
                                        @endif
                                    </td>
                                @endif
                                @if($showCol('voucher'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)<span class="badge-voucher">{{ $voucherNo }}</span>@endif
                                    </td>
                                @endif
                                @if($showCol('client'))
                                    <td class="text-left {{ $boxCls }}">
                                        @if($isMid){{ $clientGroup }}@endif
                                    </td>
                                @endif
                                @if($showCol('status'))
                                    <td class="text-center {{ $boxCls }}">
                                        @if($isMid)<span class="badge-status {{ $statusCls }}">{{ $statusText }}</span>@endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            @endforeach
        </table>
        @empty
        <table class="manifest">
            <tbody>
                <tr>
                    <td colspan="{{ max(1, count($activeCols)) }}" class="text-center" style="padding: 18px; color: #64748b;">
                        No hotel stay records found matching current filters.
                    </td>
                </tr>
            </tbody>
        </table>
        @endforelse
    @endif

    <div class="footer">
        Pirwani Hajj Group &mdash; Official Hotel Check-In &amp; Pilgrim Manifest &bull; <span class="page-number"></span>
    </div>
</body>
</html>
