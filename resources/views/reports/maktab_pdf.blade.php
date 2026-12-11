<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Official Maktab Report & Manifest</title>
    <style>
        @page {
            margin: 8mm 6mm 8mm 6mm;
            size: A4 landscape;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            color: #111;
            margin: 0;
            padding: 0;
            background: #fff;
        }
        .header-box {
            text-align: center;
            margin-bottom: 6px;
            padding-bottom: 4px;
            border-bottom: 2px solid #000;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 2px 0;
            color: #000;
        }
        .header-subtitle {
            font-size: 9.5px;
            font-weight: bold;
            color: #444;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }
        .header-meta {
            font-size: 8px;
            color: #555;
        }
        .kpi-table {
            width: 100%;
            margin-bottom: 7px;
            border-collapse: collapse;
        }
        .kpi-table td {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 7.5px;
            text-align: center;
        }
        .kpi-table td strong {
            font-size: 9.5px;
            color: #000;
        }
        thead {
            display: table-header-group;
        }
        tfoot {
            display: table-footer-group;
        }
        .manifest-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
            table-layout: fixed;
        }
        .manifest-table th {
            background-color: #1e293b;
            color: #fff;
            font-size: 7.5px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            padding: 4px 3px;
            border: 1px solid #000;
            text-transform: uppercase;
            overflow: hidden;
        }
        .manifest-table td {
            padding: 3px 3px;
            vertical-align: middle;
            font-size: 7.8px;
            border: 0.75px solid #334155;
            word-wrap: break-word;
            word-break: break-word;
            overflow: hidden;
        }
        .booking-divider-top td {
            border-top: 1.5px solid #000;
        }
        .haji-photo {
            width: 26px;
            height: 30px;
            object-fit: cover;
            border-radius: 2px;
            border: 0.75px solid #64748b;
            display: block;
            margin: 0 auto;
        }
        .gender-male {
            color: #1e3a8a;
            font-weight: bold;
        }
        .gender-female {
            color: #9d174d;
            font-weight: bold;
        }
        .maktab-badge-a {
            background-color: #fef9c3;
            color: #854d0e;
            font-weight: bold;
            padding: 2px 4px;
            border: 0.75px solid #fde047;
            border-radius: 2px;
            display: inline-block;
            font-size: 7px;
        }
        .maktab-badge-c {
            background-color: #d1fae5;
            color: #065f46;
            font-weight: bold;
            padding: 2px 4px;
            border: 0.75px solid #6ee7b7;
            border-radius: 2px;
            display: inline-block;
            font-size: 7px;
        }
        .center {
            text-align: center;
        }
        .fw-bold {
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="header-box">
        <div class="header-title">PIRWANI HAJJ GROUP (PVT) LTD.</div>
        <div class="header-subtitle">Official Maktab Report &amp; Manifest</div>
        <div class="header-meta">
            Generated: <strong>{{ date('d M Y, h:i A') }}</strong>
            @if(!empty($maktabFilter) && strtolower($maktabFilter) !== 'all')
                &nbsp;|&nbsp; Maktab: <strong>{{ strtoupper(str_replace('_', ' ', $maktabFilter)) }}</strong>
            @endif
            @if(!empty($locationFilter) && strtolower($locationFilter) !== 'all')
                &nbsp;|&nbsp; Location: <strong>{{ strtoupper($locationFilter) }}</strong>
            @endif
            @if(!empty($genderFilter) && strtolower($genderFilter) !== 'all')
                &nbsp;|&nbsp; Gender: <strong>{{ strtoupper($genderFilter) }}</strong>
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td>{{ (empty($locationFilter) || strtolower($locationFilter) === 'all') ? 'Total Bookings' : 'Total Stays' }}<br><strong>{{ number_format($totalStays) }}</strong></td>
            <td>Total Rooms<br><strong>{{ number_format($totalRooms) }}</strong></td>
            <td>Total Pilgrims (Pax)<br><strong>{{ number_format($totalPilgrims) }}</strong></td>
            <td>Male Pilgrims<br><strong>{{ number_format($totalMalePilgrims) }}</strong></td>
            <td>Female Pilgrims<br><strong>{{ number_format($totalFemalePilgrims) }}</strong></td>
            <td>Active In-House<br><strong>{{ number_format($activeInHouse) }}</strong></td>
        </tr>
    </table>

    @php
        $defaultCols = ['sr', 'picture', 'hajj-id', 'pilgrim', 'gender', 'passport', 'hotel', 'room', 'maktab', 'package', 'voucher', 'status'];
        $showCol = function ($key) use ($visibleColumns, $defaultCols) {
            if ($visibleColumns === null) {
                return in_array($key, $defaultCols);
            }
            return in_array($key, $visibleColumns);
        };

        $colWeights = [
            'sr'           => 4,
            'picture'      => 6,
            'hajj-id'      => 8,
            'hb'           => 7,
            'pilgrim'      => 18,
            'given-name'   => 12,
            'surname'      => 12,
            'gender'       => 7,
            'passport'     => 10,
            'passport-doi' => 9,
            'passport-exp' => 9,
            'hotel'        => 18,
            'room'         => 13,
            'maktab'       => 12,
            'package'      => 14,
            'voucher'      => 9,
            'client'       => 13,
            'status'       => 8,
        ];

        $totalActiveWeight = 0;
        $colCount = 0;
        foreach ($colWeights as $k => $w) {
            if ($showCol($k)) {
                $totalActiveWeight += $w;
                $colCount++;
            }
        }
        if ($colCount === 0) {
            foreach ($defaultCols as $dk) {
                $totalActiveWeight += $colWeights[$dk];
                $colCount++;
            }
        }
        $getWidth = function ($key) use ($colWeights, $totalActiveWeight) {
            if ($totalActiveWeight <= 0 || !isset($colWeights[$key])) {
                return 'auto';
            }
            return round(($colWeights[$key] / $totalActiveWeight) * 100, 1) . '%';
        };
    @endphp

    <table class="manifest-table">
        <thead>
            <tr>
                @if($showCol('sr')) <th style="width: {{ $getWidth('sr') }};">#</th> @endif
                @if($showCol('picture')) <th style="width: {{ $getWidth('picture') }};">PHOTO</th> @endif
                @if($showCol('hajj-id')) <th style="width: {{ $getWidth('hajj-id') }};">HAJJ ID</th> @endif
                @if($showCol('hb')) <th style="width: {{ $getWidth('hb') }};">HB #</th> @endif
                @if($showCol('pilgrim')) <th style="width: {{ $getWidth('pilgrim') }}; text-align: left; padding-left: 5px;">PILGRIM FULL NAME</th> @endif
                @if($showCol('given-name')) <th style="width: {{ $getWidth('given-name') }}; text-align: left; padding-left: 4px;">GIVEN NAME</th> @endif
                @if($showCol('surname')) <th style="width: {{ $getWidth('surname') }}; text-align: left; padding-left: 4px;">SURNAME</th> @endif
                @if($showCol('gender')) <th style="width: {{ $getWidth('gender') }};">GENDER</th> @endif
                @if($showCol('passport')) <th style="width: {{ $getWidth('passport') }};">PASSPORT</th> @endif
                @if($showCol('passport-doi')) <th style="width: {{ $getWidth('passport-doi') }};">DOI</th> @endif
                @if($showCol('passport-exp')) <th style="width: {{ $getWidth('passport-exp') }};">EXPIRY</th> @endif
                @if($showCol('hotel')) <th style="width: {{ $getWidth('hotel') }}; text-align: left; padding-left: 5px;">HOTEL &amp; LOCATION</th> @endif
                @if($showCol('room')) <th style="width: {{ $getWidth('room') }};">ROOM DETAILS</th> @endif
                @if($showCol('maktab')) <th style="width: {{ $getWidth('maktab') }};">MAKTAB / CAMP</th> @endif
                @if($showCol('package')) <th style="width: {{ $getWidth('package') }}; text-align: left; padding-left: 5px;">PACKAGE</th> @endif
                @if($showCol('voucher')) <th style="width: {{ $getWidth('voucher') }};">VOUCHER #</th> @endif
                @if($showCol('client')) <th style="width: {{ $getWidth('client') }}; text-align: left; padding-left: 4px;">CLIENT / GROUP</th> @endif
                @if($showCol('status')) <th style="width: {{ $getWidth('status') }};">STATUS</th> @endif
            </tr>
        </thead>
        <tbody>
            @php
                $sr = 1;
                $isAllLoc = empty($locationFilter) || strtolower($locationFilter) === 'all';
            @endphp
            @forelse($hotelStays as $stay)
                @php
                    $booking  = $stay->booking;
                    $persons  = $booking ? $booking->persons : collect([]);
                    $totalPax = $persons->count();
                    $rowspan  = max(1, $totalPax);

                    $campName  = $booking ? ($booking->camp ?: ($booking->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : 'Standard Camp')) : '—';
                    $isMaktabA = str_contains(strtolower($campName), 'a') || str_contains(strtolower($campName), 'zone 1') || str_contains(strtolower($campName), 'zone 2');

                    $voucherNo  = $booking ? ($booking->voucher_number ?: ('UB' . str_pad($booking->id, 6, '0', STR_PAD_LEFT))) : '—';
                    $pkgTitle   = $booking && $booking->package ? ($booking->package->package_title ?: ($booking->package->name ?: 'Package')) : ($booking ? strtoupper($booking->package_type ?? 'Hajj / Umrah') : '—');
                    $clientName = $booking ? ($booking->booking_for === 'company' ? ($booking->company->company_name ?? 'N/A') : ($booking->client->name ?? 'Direct')) : 'Direct';
                    $allStays   = $stay->all_stays ?? collect([$stay]);

                    $checkIn    = $stay->check_in ? \Carbon\Carbon::parse($stay->check_in) : null;
                    $checkOut   = $stay->check_out ? \Carbon\Carbon::parse($stay->check_out) : null;
                    $statusText = 'Scheduled';
                    if ($checkIn) {
                        if ($checkIn->isToday()) $statusText = 'Checking In';
                        elseif ($checkIn->isTomorrow()) $statusText = 'Tomorrow';
                        elseif ($checkOut && $checkOut->isPast()) $statusText = 'Checked Out';
                        elseif ($checkIn->isPast() && ($checkOut ? ($checkOut->isFuture() || $checkOut->isToday()) : true)) $statusText = 'In-House';
                        elseif ($checkIn->isFuture()) $statusText = 'Upcoming';
                    }
                @endphp

                @if($totalPax === 0)
                    <tr class="booking-divider-top">
                        @if($showCol('sr')) <td class="center fw-bold">{{ $sr++ }}</td> @endif
                        @if($showCol('picture')) <td class="center">—</td> @endif
                        @if($showCol('hajj-id')) <td class="center">—</td> @endif
                        @if($showCol('hb')) <td class="center">—</td> @endif
                        @if($showCol('pilgrim')) <td style="padding-left: 5px;"><strong>{{ $booking?->client?->name ?? 'Direct Pilgrim' }}</strong></td> @endif
                        @if($showCol('given-name')) <td>—</td> @endif
                        @if($showCol('surname')) <td>—</td> @endif
                        @if($showCol('gender')) <td class="center">—</td> @endif
                        @if($showCol('passport')) <td class="center fw-bold">{{ $booking?->passport_number ?: '—' }}</td> @endif
                        @if($showCol('passport-doi')) <td class="center">—</td> @endif
                        @if($showCol('passport-exp')) <td class="center">—</td> @endif
                        @if($showCol('hotel'))
                            <td style="padding-left: 5px;">
                                @if($isAllLoc)
                                    @foreach($allStays as $st)
                                        <div><strong>{{ strtoupper($st->location ?: 'LOC') }}:</strong> {{ strtoupper($st->hotel_name ?: 'Hotel') }}</div>
                                    @endforeach
                                @else
                                    <strong>{{ strtoupper($stay->hotel_name ?: 'Hotel Not Specified') }}</strong>
                                    <div style="font-size: 7px; color: #555;">Location: {{ strtoupper($stay->location ?: 'Location') }}</div>
                                @endif
                            </td>
                        @endif
                        @if($showCol('room'))
                            <td class="center">
                                @if($isAllLoc)
                                    @foreach($allStays as $st)
                                        <div>{{ ucfirst($st->room_type ?: 'Standard') }} ({{ $st->no_of_rooms ?: 1 }} R)</div>
                                    @endforeach
                                @else
                                    <strong>{{ ucfirst($stay->room_type ?: 'Standard') }}</strong>
                                    <div style="font-size: 7px; color: #555;">{{ $stay->no_of_rooms ?: 1 }} Room(s)</div>
                                @endif
                            </td>
                        @endif
                        @if($showCol('maktab')) <td class="center"><span class="{{ $isMaktabA ? 'maktab-badge-a' : 'maktab-badge-c' }}">{{ $campName }}</span></td> @endif
                        @if($showCol('package')) <td style="padding-left: 5px;">{{ $pkgTitle }}</td> @endif
                        @if($showCol('voucher')) <td class="center fw-bold">{{ $voucherNo }}</td> @endif
                        @if($showCol('client')) <td style="padding-left: 4px;">{{ $clientName }}</td> @endif
                        @if($showCol('status')) <td class="center fw-bold" style="color: #2563eb;">{{ $statusText }}</td> @endif
                    </tr>
                @else
                    @foreach($persons as $occIdx => $p)
                        @php
                            $pGender     = strtoupper($p->gender ?: 'MALE');
                            $isFemale    = ($pGender === 'FEMALE');
                            $genderClass = $isFemale ? 'gender-female' : 'gender-male';
                            $hbFormatted = \App\Models\BookingPerson::formatHbNumber($p->hb_number);
                            $rawDoi      = $p->date_of_issue ?: $p->passport_issue_date;
                            $doiStr      = '—';
                            if (!empty($rawDoi)) {
                                try { $doiStr = \Carbon\Carbon::parse($rawDoi)->format('d M Y'); } catch (\Exception $e) {}
                            }
                            $expStr = '—';
                            if (!empty($p->passport_expiry_date)) {
                                try { $expStr = \Carbon\Carbon::parse($p->passport_expiry_date)->format('d M Y'); } catch (\Exception $e) {}
                            }
                            $photoSrc = $p->thumb_photo ?? null;
                            if (!$photoSrc && !empty($p->photo)) {
                                $clean = ltrim($p->photo, '/\\');
                                if (file_exists(public_path($clean))) {
                                    $photoSrc = public_path($clean);
                                } elseif (file_exists($p->photo)) {
                                    $photoSrc = $p->photo;
                                }
                            }
                        @endphp
                        <tr class="{{ $occIdx === 0 ? 'booking-divider-top' : '' }}">
                            @if($showCol('sr')) <td class="center fw-bold">{{ $sr++ }}</td> @endif
                            @if($showCol('picture'))
                                <td class="center">
                                    @if($photoSrc && file_exists($photoSrc))
                                        <img src="{{ $photoSrc }}" class="haji-photo" alt="P">
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            @if($showCol('hajj-id')) <td class="center fw-bold">{{ $p->hajj_id ?: '—' }}</td> @endif
                            @if($showCol('hb')) <td class="center fw-bold">{{ $hbFormatted ?: '—' }}</td> @endif
                            @if($showCol('pilgrim'))
                                <td style="padding-left: 5px;">
                                    <strong style="text-transform: uppercase;">{{ $p->full_name ?: trim(($p->given_name ?? '') . ' ' . ($p->surname ?? '')) }}</strong>
                                </td>
                            @endif
                            @if($showCol('given-name')) <td style="padding-left: 4px;">{{ strtoupper($p->given_name ?: '—') }}</td> @endif
                            @if($showCol('surname')) <td style="padding-left: 4px;">{{ strtoupper($p->surname ?: '—') }}</td> @endif
                            @if($showCol('gender')) <td class="center {{ $genderClass }}">{{ $pGender }}</td> @endif
                            @if($showCol('passport')) <td class="center fw-bold">{{ $p->passport_number ?: '—' }}</td> @endif
                            @if($showCol('passport-doi')) <td class="center">{{ $doiStr }}</td> @endif
                            @if($showCol('passport-exp')) <td class="center">{{ $expStr }}</td> @endif

                            @if($showCol('hotel'))
                                <td style="padding-left: 5px;">
                                    @if($isAllLoc)
                                        @foreach($allStays as $st)
                                            <div style="margin-bottom: 1px;">
                                                <strong>{{ strtoupper($st->location ?: 'LOC') }}:</strong>
                                                {{ strtoupper($st->hotel_name ?: 'Hotel') }}
                                            </div>
                                        @endforeach
                                    @else
                                        <strong style="text-transform: uppercase;">{{ $stay->hotel_name ?: 'Hotel Not Specified' }}</strong>
                                        <div style="font-size: 7px; color: #555;">Location: {{ strtoupper($stay->location ?: 'Location') }}</div>
                                    @endif
                                </td>
                            @endif
                            @if($showCol('room'))
                                <td class="center">
                                    @if($isAllLoc)
                                        @foreach($allStays as $st)
                                            <div>{{ ucfirst($st->room_type ?: 'Standard') }} ({{ $st->no_of_rooms ?: 1 }} R)</div>
                                        @endforeach
                                    @else
                                        <strong>{{ ucfirst($stay->room_type ?: 'Standard') }}</strong>
                                        <div style="font-size: 7px; color: #555;">{{ $stay->no_of_rooms ?: 1 }} Room(s)</div>
                                    @endif
                                </td>
                            @endif
                            @if($showCol('maktab'))
                                <td class="center">
                                    <span class="{{ $isMaktabA ? 'maktab-badge-a' : 'maktab-badge-c' }}">
                                        {{ $campName }}
                                    </span>
                                </td>
                            @endif
                            @if($showCol('package'))
                                <td style="padding-left: 5px;">
                                    <span class="fw-bold">{{ $pkgTitle }}</span>
                                </td>
                            @endif
                            @if($showCol('voucher'))
                                <td class="center fw-bold">{{ $voucherNo }}</td>
                            @endif
                            @if($showCol('client'))
                                <td style="padding-left: 4px;">{{ $clientName }}</td>
                            @endif
                            @if($showCol('status'))
                                <td class="center">
                                    <span style="font-size: 7.5px; font-weight: bold; color: #2563eb;">{{ $statusText }}</span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr>
                    <td colspan="{{ $colCount }}" class="center" style="padding: 20px; font-style: italic; color: #888;">
                        No records match the selected Maktab, Location, or Gender criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
