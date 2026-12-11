<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Official Booking Flight Report & Schedule</title>
    <style>
        @page {
            margin: 8mm 6mm 8mm 6mm;
            size: A4 {{ $paperOrientation ?? 'landscape' }};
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
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 2px solid #000;
        }
        .header-title {
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 2px 0;
            color: #000;
        }
        .header-subtitle {
            font-size: 10px;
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
            margin-bottom: 8px;
            border-collapse: collapse;
        }
        .kpi-table td {
            background-color: #f8fafc;
            border: 1px solid #ccc;
            padding: 4px 6px;
            font-size: 8px;
            text-align: center;
        }
        .kpi-table td strong {
            font-size: 9.5px;
            color: #000;
        }
        
        /* Official Manifest Table */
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
        }
        .manifest-table th {
            background-color: #f1f5f9;
            color: #000;
            font-size: 7.5px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            padding: 4px 3px;
            border: 1.5px solid #000;
            text-transform: uppercase;
        }
        .manifest-table td {
            padding: 3.5px 3px;
            vertical-align: middle;
            font-size: 7.5px;
            border: 1px solid #000;
        }
        .haji-photo {
            width: 28px;
            height: 32px;
            object-fit: cover;
            border-radius: 3px;
            border: 1px solid #999;
            display: block;
            margin: 0 auto;
        }
        .gender-male {
            color: #1e3a8a;
            font-weight: bold;
            text-align: center;
        }
        .gender-female {
            color: #9d174d;
            font-weight: bold;
            text-align: center;
        }
        .booking-divider-top td {
            border-top: 2px solid #000 !important;
        }
        .booking-sub-row td {
            border-top: 0.5px solid #aaa !important;
        }
        td.merged-box-top {
            border-top: 2px solid #000 !important;
            border-bottom: 1px solid #fff !important;
            background-color: #fff;
            vertical-align: middle !important;
        }
        td.merged-box-mid {
            border-top: 1px solid #fff !important;
            border-bottom: 1px solid #fff !important;
            background-color: #fff;
            vertical-align: middle !important;
        }
        td.merged-box-bot {
            border-top: 1px solid #fff !important;
            border-bottom: 1px solid #000 !important;
            background-color: #fff;
            vertical-align: middle !important;
        }
        td.merged-box-single {
            background-color: #fff;
            vertical-align: middle !important;
        }
        tr {
            page-break-inside: avoid;
        }
        .page-num:after {
            content: counter(page);
        }
    </style>
</head>
<body>

    {{-- Official Report Header --}}
    <div class="header-box">
        <div class="header-title">PIRWANI HAJJ GROUP</div>
        <div class="header-subtitle">Official Booking Flight Report & Schedule Manifest</div>
        <div class="header-meta">
            <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}
            &bull; <strong>Airline:</strong> {{ strtoupper($airline ?: 'ALL') }}
            &bull; <strong>Status / Type:</strong> {{ strtoupper($flightType ?: 'ALL') }}
            &bull; <strong>Ticket:</strong> {{ (!empty($ticketStatus) && $ticketStatus !== 'all') ? strtoupper($ticketStatus) : 'ALL' }}
            &bull; <strong>Date Range:</strong> {{ $fromDate ? date('d/m/Y', strtotime($fromDate)) : 'ALL' }} to {{ $toDate ? date('d/m/Y', strtotime($toDate)) : 'ALL' }}
            &bull; Page <span class="page-num"></span>
        </div>
    </div>

    {{-- KPI Summary Ribbon --}}
    <table class="kpi-table">
        <tr>
            <td>FLIGHT GROUPS: <strong>{{ number_format($totalBookings) }}</strong></td>
            <td>PASSENGERS: <strong>{{ number_format($totalPassengers) }}</strong></td>
            <td>DEPARTURES: <strong>{{ number_format($departuresScheduled) }}</strong></td>
            <td>RETURN FLIGHTS: <strong>{{ number_format($returnsScheduled) }}</strong></td>
            <td>PNRS ISSUED: <strong>{{ number_format($pnrsIssued) }}</strong></td>
            <td>FLIGHT CHARGES: <strong>PKR {{ number_format($totalFlightCharges) }}</strong></td>
        </tr>
    </table>

    {{-- Flight Manifest Table --}}
    @php
        $defaultCols = ['sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'gender', 'passport', 'voucher', 'dep-flight', 'ret-flight', 'duration', 'package', 'charges', 'status'];
        $showCol = function($key) use ($visibleColumns, $defaultCols) {
            if ($visibleColumns === null) {
                return in_array($key, $defaultCols, true);
            }
            return in_array($key, $visibleColumns, true);
        };
        $allKeys = ['sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'given-name', 'surname', 'father-name', 'gender', 'passport', 'passport-doi', 'passport-exp', 'voucher', 'dep-flight', 'dep-pnr', 'ret-flight', 'ret-pnr', 'duration', 'package', 'maktab', 'client', 'charges', 'status'];
        $colCount = 0;
        foreach ($allKeys as $k) {
            if ($showCol($k)) $colCount++;
        }
        if ($colCount === 0) $colCount = 1;
    @endphp
    <table class="manifest-table">
        <thead>
            <tr>
                @if($showCol('sr')) <th style="width: 22px;">SR</th> @endif
                @if($showCol('picture')) <th style="width: 34px;">PICTURE</th> @endif
                @if($showCol('hajj-id')) <th style="width: 52px;">HAJJ ID</th> @endif
                @if($showCol('hb')) <th style="width: 44px;">HB #</th> @endif
                @if($showCol('pilgrim')) <th style="text-align: left; padding-left: 4px;">PASSENGER FULL NAME</th> @endif
                @if($showCol('given-name')) <th style="text-align: left; padding-left: 4px;">GIVEN NAME</th> @endif
                @if($showCol('surname')) <th style="text-align: left; padding-left: 4px;">SURNAME</th> @endif
                @if($showCol('father-name')) <th style="text-align: left; padding-left: 4px;">HUSBAND / FATHER NAME</th> @endif
                @if($showCol('gender')) <th style="width: 42px;">GENDER</th> @endif
                @if($showCol('passport')) <th style="width: 58px;">PASSPORT NO</th> @endif
                @if($showCol('passport-doi')) <th style="width: 52px;">DOI</th> @endif
                @if($showCol('passport-exp')) <th style="width: 52px;">EXPIRY</th> @endif
                @if($showCol('voucher')) <th style="width: 68px;">VOUCHER &amp; BOOKING #</th> @endif
                @if($showCol('dep-flight')) <th style="text-align: left; padding-left: 4px;">DEPARTURE FLIGHT</th> @endif
                @if($showCol('dep-pnr')) <th style="width: 52px;">DEP PNR</th> @endif
                @if($showCol('ret-flight')) <th style="text-align: left; padding-left: 4px;">RETURN FLIGHT</th> @endif
                @if($showCol('ret-pnr')) <th style="width: 52px;">RET PNR</th> @endif
                @if($showCol('duration')) <th style="width: 46px;">DURATION</th> @endif
                @if($showCol('package')) <th style="text-align: left; padding-left: 4px;">PACKAGE</th> @endif
                @if($showCol('maktab')) <th style="width: 60px;">MAKTAB</th> @endif
                @if($showCol('client')) <th style="text-align: left; padding-left: 4px;">CLIENT / GROUP</th> @endif
                @if($showCol('charges')) <th style="width: 56px;">CHARGES</th> @endif
                @if($showCol('status')) <th style="width: 62px;">STATUS</th> @endif
            </tr>
        </thead>
        @php $globalSr = 1; @endphp
        @forelse($bookings as $b)
            @php
                $persons = $b->persons;
                $totalPax = $persons->count();
                $midIdx = $totalPax > 0 ? (int) floor(($totalPax - 1) / 2) : 0;

                $depDate = $b->departure_date ? \Carbon\Carbon::parse($b->departure_date) : null;
                $arrDate = $b->arrival_date ? \Carbon\Carbon::parse($b->arrival_date) : null;
                $durationDays = ($depDate && $arrDate) ? $depDate->diffInDays($arrDate) : null;

                $statusText = 'Pending Flight';
                if ($depDate) {
                    if ($depDate->isToday()) $statusText = 'Departing Today';
                    elseif ($depDate->isTomorrow()) $statusText = 'Tomorrow';
                    elseif ($arrDate && $arrDate->isPast()) $statusText = 'Returned';
                    elseif ($depDate->isPast() && ($arrDate ? $arrDate->isFuture() || $arrDate->isToday() : true)) $statusText = 'Travelling';
                    elseif ($depDate->isFuture()) $statusText = 'Upcoming (' . $depDate->diffForHumans() . ')';
                }

                $depSector = trim(($b->departure_from ?? '') . ($b->departure_to ? ' → ' . $b->departure_to : ''));
                $retSector = trim(($b->arrival_from ?? '') . ($b->arrival_to ? ' → ' . $b->arrival_to : ''));
                $pkgTitle = $b->package?->package_title ?? ($b->package?->name ?? '—');
                $campVal = $b->camp ?: ($b->package?->camp_category ? 'Maktab ' . $b->package->camp_category : null);
                $clientName = $b->client?->name ?? ($b->company?->company_name ?? 'Direct Passenger');
                $voucherStr = $b->voucher_number ?: ('UB' . str_pad($b->id, 6, '0', STR_PAD_LEFT));
                $bookingNoStr = 'Booking #' . ($b->booking_number ?? $b->id);
                $keepTogether = $totalPax > 1 && $totalPax <= 10;
            @endphp
            <tbody @if($keepTogether) style="page-break-inside: avoid;" @endif>
                @if($totalPax === 0)
                    <tr class="booking-divider-top">
                        @if($showCol('sr')) <td style="text-align: center;">{{ $globalSr++ }}</td> @endif
                        @if($showCol('picture')) <td style="text-align: center;">—</td> @endif
                        @if($showCol('hajj-id')) <td style="text-align: center;">—</td> @endif
                        @if($showCol('hb')) <td style="text-align: center;">—</td> @endif
                        @if($showCol('pilgrim'))
                            <td style="text-align: left; padding-left: 4px; font-weight: bold;">{{ $clientName }}</td>
                        @endif
                        @if($showCol('given-name')) <td style="text-align: left; padding-left: 4px;">{{ $b->given_name ?? '—' }}</td> @endif
                        @if($showCol('surname')) <td style="text-align: left; padding-left: 4px;">{{ $b->sur_name ?? '—' }}</td> @endif
                        @if($showCol('father-name')) <td style="text-align: center;">—</td> @endif
                        @if($showCol('gender')) <td style="text-align: center;">—</td> @endif
                        @if($showCol('passport')) <td style="text-align: center; font-weight: bold;">{{ $b->passport_number ?: '—' }}</td> @endif
                        @if($showCol('passport-doi')) <td style="text-align: center;">—</td> @endif
                        @if($showCol('passport-exp')) <td style="text-align: center;">—</td> @endif

                        @if($showCol('voucher'))
                            <td class="merged-box-single" style="text-align: center;">
                                <strong>{{ $voucherStr }}</strong><br>
                                <span style="font-size: 6.5px; color: #555;">{{ $bookingNoStr }}</span>
                            </td>
                        @endif
                        @if($showCol('dep-flight'))
                            <td class="merged-box-single" style="text-align: left; padding-left: 4px;">
                                @if($depDate || !empty($b->departure_flight) || !empty($b->departure_airline))
                                    <strong>{{ trim(implode(' | ', array_filter([$b->departure_airline, $b->departure_flight]))) }}</strong>
                                    @if(!empty($depSector))<br>{{ $depSector }}@endif
                                    <br><span style="color: #444;">{{ $depDate ? $depDate->format('d M Y') : '—' }}{{ !empty($b->departure_time) ? ' (' . $b->departure_time . ')' : '' }}</span>
                                @else
                                    <span style="color: #666;">Departure Pending</span>
                                @endif
                            </td>
                        @endif
                        @if($showCol('dep-pnr')) <td class="merged-box-single" style="text-align: center; font-weight: bold;">{{ $b->departure_pnr ?: '—' }}</td> @endif
                        @if($showCol('ret-flight'))
                            <td class="merged-box-single" style="text-align: left; padding-left: 4px;">
                                @if($arrDate || !empty($b->arrival_flight) || !empty($b->arrival_airline))
                                    <strong>{{ trim(implode(' | ', array_filter([$b->arrival_airline, $b->arrival_flight]))) }}</strong>
                                    @if(!empty($retSector))<br>{{ $retSector }}@endif
                                    <br><span style="color: #444;">{{ $arrDate ? $arrDate->format('d M Y') : '—' }}{{ !empty($b->arrival_time) ? ' (' . $b->arrival_time . ')' : '' }}</span>
                                @else
                                    <span style="color: #666;">Return Pending</span>
                                @endif
                            </td>
                        @endif
                        @if($showCol('ret-pnr')) <td class="merged-box-single" style="text-align: center; font-weight: bold;">{{ $b->arrival_pnr ?: '—' }}</td> @endif
                        @if($showCol('duration'))
                            <td class="merged-box-single" style="text-align: center;">
                                @if($durationDays !== null)
                                    <strong>{{ $durationDays }} Days</strong><br><span style="font-size: 6.5px; color: #555;">{{ $durationDays - 1 }} Nights</span>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        @if($showCol('package')) <td class="merged-box-single" style="text-align: left; padding-left: 4px;">{{ $pkgTitle }}</td> @endif
                        @if($showCol('maktab')) <td class="merged-box-single" style="text-align: center; font-weight: bold;">{{ $campVal ?: '—' }}</td> @endif
                        @if($showCol('client')) <td class="merged-box-single" style="text-align: left; padding-left: 4px;">{{ $clientName }}</td> @endif
                        @if($showCol('charges')) <td class="merged-box-single" style="text-align: center;">{{ ($b->flight_charges ?? 0) > 0 ? 'PKR ' . number_format($b->flight_charges) : 'Included' }}</td> @endif
                        @if($showCol('status')) <td class="merged-box-single" style="text-align: center;">{{ $statusText }}</td> @endif
                    </tr>
                @else
                    @foreach($persons as $oIdx => $person)
                        @php
                            $photoSrc = (!empty($person->thumb_photo) && file_exists($person->thumb_photo)) ? $person->thumb_photo : null;
                            $rawDoi = $person->date_of_issue ?: ($person->passport_issue_date ?? null);
                            $boxCls = $totalPax === 1
                                ? 'merged-box-single'
                                : ($oIdx === 0 ? 'merged-box-top' : ($oIdx === $totalPax - 1 ? 'merged-box-bot' : 'merged-box-mid'));
                            $isMid = ($oIdx === $midIdx);
                        @endphp
                        <tr class="{{ $oIdx === 0 ? 'booking-divider-top' : 'booking-sub-row' }}">
                            @if($showCol('sr')) <td style="text-align: center; font-weight: bold;">{{ $globalSr++ }}</td> @endif
                            @if($showCol('picture'))
                                <td style="text-align: center;">
                                    @if($photoSrc)
                                        <img src="{{ $photoSrc }}" class="haji-photo" alt="">
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            @if($showCol('hajj-id')) <td style="text-align: center; font-weight: bold;">{{ !empty($person->hajj_id) ? $person->hajj_id : '—' }}</td> @endif
                            @if($showCol('hb')) <td style="text-align: center; font-weight: bold;">{{ !empty($person->hb_number) ? $person->hb_number : '—' }}</td> @endif
                            @if($showCol('pilgrim'))
                                <td style="text-align: left; padding-left: 4px; font-weight: bold; text-transform: uppercase;">
                                    {{ $person->full_name }}
                                    @if(!empty($person->is_family_head))
                                        <span style="font-size: 6.5px; color: #166534; font-weight: bold;">[Head]</span>
                                    @endif
                                    @if(($person->ticket_status ?? 'on_ticket') === 'without_ticket')
                                        <span style="font-size: 6.5px; color: #dc2626; font-weight: bold;">[Without Ticket]</span>
                                    @else
                                        <span style="font-size: 6.5px; color: #166534; font-weight: normal;">[On Ticket]</span>
                                    @endif
                                </td>
                            @endif
                            @if($showCol('given-name')) <td style="text-align: left; padding-left: 4px;">{{ $person->given_name ?? '—' }}</td> @endif
                            @if($showCol('surname')) <td style="text-align: left; padding-left: 4px;">{{ $person->surname ?? '—' }}</td> @endif
                            @if($showCol('father-name')) <td style="text-align: left; padding-left: 4px;">{{ $person->father_name ?? ($person->husband_or_father_name ?? '—') }}</td> @endif
                            @if($showCol('gender'))
                                <td class="{{ strtoupper($person->gender ?? '') === 'FEMALE' ? 'gender-female' : 'gender-male' }}">
                                    {{ strtoupper($person->gender ?? '—') }}
                                </td>
                            @endif
                            @if($showCol('passport')) <td style="text-align: center; font-weight: bold;">{{ $person->passport_number ?: '—' }}</td> @endif
                            @if($showCol('passport-doi')) <td style="text-align: center;">{{ !empty($rawDoi) ? date('d/m/Y', strtotime($rawDoi)) : '—' }}</td> @endif
                            @if($showCol('passport-exp')) <td style="text-align: center;">{{ !empty($person->passport_expiry_date) ? date('d/m/Y', strtotime($person->passport_expiry_date)) : '—' }}</td> @endif

                            @if($showCol('voucher'))
                                <td class="{{ $boxCls }}" style="text-align: center;">
                                    @if($isMid)
                                        <strong>{{ $voucherStr }}</strong><br>
                                        <span style="font-size: 6.5px; color: #555;">{{ $bookingNoStr }}</span><br>
                                        <span style="font-size: 6.5px; font-weight: bold;">{{ $totalPax }} Pax</span>
                                    @endif
                                </td>
                            @endif

                            @if($showCol('dep-flight'))
                                <td class="{{ $boxCls }}" style="text-align: left; padding-left: 4px;">
                                    @if($isMid)
                                        @if($depDate || !empty($b->departure_flight) || !empty($b->departure_airline))
                                            <strong>{{ trim(implode(' | ', array_filter([$b->departure_airline, $b->departure_flight]))) }}</strong>
                                            @if(!empty($depSector))<br>{{ $depSector }}@endif
                                            <br><span style="color: #444;">{{ $depDate ? $depDate->format('d M Y') : '—' }}{{ !empty($b->departure_time) ? ' (' . $b->departure_time . ')' : '' }}</span>
                                        @else
                                            <span style="color: #666;">Departure Pending</span>
                                        @endif
                                    @endif
                                </td>
                            @endif
                            @if($showCol('dep-pnr')) <td class="{{ $boxCls }}" style="text-align: center; font-weight: bold;">@if($isMid){{ $b->departure_pnr ?: '—' }}@endif</td> @endif

                            @if($showCol('ret-flight'))
                                <td class="{{ $boxCls }}" style="text-align: left; padding-left: 4px;">
                                    @if($isMid)
                                        @if($arrDate || !empty($b->arrival_flight) || !empty($b->arrival_airline))
                                            <strong>{{ trim(implode(' | ', array_filter([$b->arrival_airline, $b->arrival_flight]))) }}</strong>
                                            @if(!empty($retSector))<br>{{ $retSector }}@endif
                                            <br><span style="color: #444;">{{ $arrDate ? $arrDate->format('d M Y') : '—' }}{{ !empty($b->arrival_time) ? ' (' . $b->arrival_time . ')' : '' }}</span>
                                        @else
                                            <span style="color: #666;">Return Pending</span>
                                        @endif
                                    @endif
                                </td>
                            @endif
                            @if($showCol('ret-pnr')) <td class="{{ $boxCls }}" style="text-align: center; font-weight: bold;">@if($isMid){{ $b->arrival_pnr ?: '—' }}@endif</td> @endif

                            @if($showCol('duration'))
                                <td class="{{ $boxCls }}" style="text-align: center;">
                                    @if($isMid)
                                        @if($durationDays !== null)
                                            <strong>{{ $durationDays }} Days</strong><br><span style="font-size: 6.5px; color: #555;">{{ $durationDays - 1 }} Nights</span>
                                        @else
                                            —
                                        @endif
                                    @endif
                                </td>
                            @endif
                            @if($showCol('package')) <td class="{{ $boxCls }}" style="text-align: left; padding-left: 4px;">@if($isMid){{ $pkgTitle }}@endif</td> @endif
                            @if($showCol('maktab')) <td class="{{ $boxCls }}" style="text-align: center; font-weight: bold;">@if($isMid){{ $campVal ?: '—' }}@endif</td> @endif
                            @if($showCol('client')) <td class="{{ $boxCls }}" style="text-align: left; padding-left: 4px;">@if($isMid){{ $clientName }}@endif</td> @endif
                            @if($showCol('charges')) <td class="{{ $boxCls }}" style="text-align: center; font-weight: bold;">@if($isMid){{ ($b->flight_charges ?? 0) > 0 ? 'PKR ' . number_format($b->flight_charges) : 'Included' }}@endif</td> @endif
                            @if($showCol('status')) <td class="{{ $boxCls }}" style="text-align: center;">@if($isMid){{ $statusText }}@endif</td> @endif
                        </tr>
                    @endforeach
                @endif
            </tbody>
        @empty
            <tbody>
                <tr>
                    <td colspan="{{ $colCount }}" style="text-align: center; padding: 20px; color: #777;">No Booking Flight Records Found</td>
                </tr>
            </tbody>
        @endforelse
    </table>

</body>
</html>
