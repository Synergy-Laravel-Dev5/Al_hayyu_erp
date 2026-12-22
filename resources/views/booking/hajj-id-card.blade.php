<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hajj ID Card - {{ $booking->booking_number ?? ('BK-' . $booking->id) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #eef2f6;
            color: #1e293b;
            padding: 24px;
        }
        .toolbar {
            max-width: 1100px;
            margin: 0 auto 24px auto;
            background: #ffffff;
            border: 1px solid #dbe4ee;
            border-radius: 12px;
            padding: 14px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        .toolbar-title h2 {
            font-size: 17px;
            font-weight: 700;
            color: #00264D;
        }
        .toolbar-title p {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }
        .toolbar-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
        .btn-back {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-print {
            background: linear-gradient(135deg, #003D73, #5E9E47);
            color: #ffffff;
        }
        .cards-wrapper {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 28px;
        }
        .pilgrim-pair {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 24px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .id-card {
            width: 68mm;
            min-height: 106mm;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            border: 1.5px solid #cbd5e1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            box-shadow: 0 6px 18px rgba(0, 38, 77, 0.12);
        }
        .card-header {
            background: linear-gradient(135deg, #00264D 0%, #005293 65%, #5E9E47 100%);
            color: #ffffff;
            padding: 10px 10px 12px 10px;
            text-align: center;
            position: relative;
        }
        .lanyard-slot {
            width: 28px;
            height: 5px;
            background: rgba(255, 255, 255, 0.45);
            border-radius: 999px;
            margin: 0 auto 7px auto;
        }
        .logo-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            border-radius: 8px;
            padding: 3px 10px;
            margin-bottom: 5px;
            max-width: 150px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
        }
        .logo-pill img {
            max-height: 28px;
            max-width: 130px;
            width: auto;
            object-fit: contain;
        }
        .company-title {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.3px;
            line-height: 1.2;
        }
        .hajj-year-badge {
            display: inline-block;
            margin-top: 4px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.35);
            padding: 1px 10px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .photo-section {
            text-align: center;
            padding: 10px 10px 4px 10px;
        }
        .photo-frame {
            width: 72px;
            height: 82px;
            margin: 0 auto;
            border-radius: 8px;
            border: 2px solid #005293;
            overflow: hidden;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .photo-initials {
            font-size: 22px;
            font-weight: 800;
            color: #005293;
        }
        .pilgrim-name {
            font-size: 13px;
            font-weight: 800;
            color: #00264D;
            margin-top: 6px;
            text-transform: uppercase;
            line-height: 1.2;
        }
        .pilgrim-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .id-badges {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 6px;
        }
        .id-pill {
            background: #00264D;
            color: #ffffff;
            padding: 2px 8px;
            border-radius: 5px;
            font-size: 9.5px;
            font-weight: 700;
        }
        .id-pill.hb {
            background: #5E9E47;
        }
        .details-grid {
            padding: 8px 12px;
            font-size: 9.5px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 3px;
            gap: 6px;
        }
        .detail-label {
            color: #64748b;
            font-weight: 600;
            white-space: nowrap;
        }
        .detail-val {
            color: #0f172a;
            font-weight: 700;
            text-align: right;
            word-break: break-word;
        }
        .maktab-bar {
            margin: 0 10px 8px 10px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 5px 8px;
            text-align: center;
            font-size: 9.5px;
            font-weight: 700;
            color: #166534;
        }
        .card-footer {
            background: #00264D;
            color: #e2e8f0;
            text-align: center;
            padding: 5px 8px;
            font-size: 8.5px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .back-section {
            padding: 10px 12px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 9.2px;
        }
        .back-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 6px 8px;
        }
        .back-box-title {
            font-size: 8.5px;
            font-weight: 800;
            color: #005293;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
        }
        .back-line {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 2px;
        }
        .back-line:last-child {
            margin-bottom: 0;
        }
        .emergency-note {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            border-radius: 6px;
            padding: 6px 8px;
            font-size: 8.5px;
            text-align: center;
            line-height: 1.35;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .pilgrim-pair {
                border: none;
                box-shadow: none;
                padding: 8px 0;
                margin-bottom: 12px;
            }
            .id-card {
                box-shadow: none;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    @php
        $company = $booking->company;
        $companyName = $company ? ($company->company_name ?? $company->name) : 'Al-Hayyu Munazzam (Pvt) Ltd';
        $logoUrl = ($company && !empty($company->company_logo))
            ? getMediaUrl($company->company_logo, 'assets/images/al_hayyu.png')
            : asset('assets/images/al_hayyu.png');
        $hajjYear = $booking->package_year ?? date('Y');
        $campLabel = $booking->camp ?: ($booking->package->camp_category ?? 'Standard');
        $maktabNo = $booking->package->maktab_number ?? null;
        $maktabAddress = $booking->package?->maktabAddress?->maktab_address ?? null;
        $companyPrefix = \App\Models\BookingPerson::getCompanyPrefix($booking->id, $booking->company_id);
        $yearSuffix = substr((string) $hajjYear, -2);

        $personsList = $booking->persons->count() > 0
            ? $booking->persons
            : collect([(object) [
                'full_name' => $booking->client->name ?? $booking->given_name ?? 'Pilgrim',
                'father_name' => null,
                'hajj_id' => $companyPrefix . $yearSuffix . str_pad($booking->id, 3, '0', STR_PAD_LEFT),
                'hb_number' => 'HB0001',
                'passport_number' => $booking->passport_number ?? $booking->client->passport_number ?? '—',
                'cnic' => $booking->cnic ?? $booking->client->cnic ?? '—',
                'gender' => '—',
                'phone' => $booking->phone ?? $booking->client->phone ?? '—',
                'blood_group' => null,
                'photo' => null,
                'hotel_name' => null,
                'room_number' => null,
            ]]);
    @endphp

    <div class="toolbar">
        <div class="toolbar-title">
            <h2><i class="mdi mdi-card-account-details-outline"></i> Hajj Pilgrim ID Cards</h2>
            <p>
                Booking #{{ $booking->booking_number ?? ('BK-' . $booking->id) }} &bull;
                {{ $companyName }} &bull;
                {{ $personsList->count() }} Pilgrim(s)
            </p>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-back">
                <i class="mdi mdi-arrow-left"></i> Back to Booking
            </a>
            <button type="button" onclick="window.print()" class="btn btn-print">
                <i class="mdi mdi-printer"></i> Print / Save PDF
            </button>
        </div>
    </div>

    <div class="cards-wrapper">
        @foreach ($personsList as $person)
            @php
                $pName = $person->full_name ?: trim(($person->given_name ?? '') . ' ' . ($person->surname ?? '')) ?: 'Pilgrim';
                $words = preg_split('/\s+/', trim($pName));
                $initials = strtoupper(substr($words[0] ?? 'P', 0, 1) . substr($words[1] ?? '', 0, 1));
                $photoUrl = !empty($person->photo) ? getMediaUrl($person->photo) : null;
                $hajjId = $person->hajj_id ?: '—';
                $hbNo = $person->hb_number ?: '—';
                $primaryHotel = $person->hotel_name ?: ($booking->hotels->first()?->hotel_name ?? '—');
                $primaryRoom = $person->room_number ?: ($booking->hotels->first()?->room_number ?? '—');
                $pId = (int) ($person->id ?? 0);
                $epassToken = hash_hmac('sha256', $booking->id . '|' . $pId, config('app.key'));
                $epassUrl = route('booking.epass', ['booking' => $booking->id, 'person' => $pId, 'token' => $epassToken]);
                $qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=4&data=' . urlencode($epassUrl);
            @endphp

            <div class="pilgrim-pair">
                {{-- FRONT SIDE --}}
                <div class="id-card">
                    <div>
                        <div class="card-header">
                            <div class="lanyard-slot"></div>
                            <div class="logo-pill">
                                <img src="{{ $logoUrl }}" alt="{{ $companyName }}">
                            </div>
                            <div class="company-title">{{ $companyName }}</div>
                            <div class="hajj-year-badge">HAJJ {{ $hajjYear }} &bull; PILGRIM ID</div>
                        </div>

                        <div class="photo-section">
                            <div class="photo-frame">
                                @if ($photoUrl)
                                    <img src="{{ $photoUrl }}" alt="{{ $pName }}">
                                @else
                                    <span class="photo-initials">{{ $initials }}</span>
                                @endif
                            </div>
                            <div class="pilgrim-name">{{ $pName }}</div>
                            @if (!empty($person->father_name))
                                <div class="pilgrim-sub">S/O, D/O, W/O: {{ $person->father_name }}</div>
                            @endif
                            <div class="id-badges">
                                <span class="id-pill">ID: {{ $hajjId }}</span>
                                <span class="id-pill hb">{{ $hbNo }}</span>
                            </div>
                        </div>

                        <div class="details-grid">
                            <div class="detail-row">
                                <span class="detail-label">Passport:</span>
                                <span class="detail-val">{{ $person->passport_number ?: '—' }}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">CNIC:</span>
                                <span class="detail-val">{{ $person->cnic ? formatCnic($person->cnic) : '—' }}</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Gender:</span>
                                <span class="detail-val">{{ $person->gender ?: '—' }}</span>
                            </div>
                            @if (!empty($person->blood_group))
                                <div class="detail-row">
                                    <span class="detail-label">Blood Group:</span>
                                    <span class="detail-val">{{ $person->blood_group }}</span>
                                </div>
                            @endif
                            <div class="detail-row">
                                <span class="detail-label">Contact:</span>
                                <span class="detail-val">{{ $person->phone ?: ($booking->phone ?? '—') }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="maktab-bar">
                            {{ $campLabel }}{{ $maktabNo ? ' (Maktab #' . $maktabNo . ')' : '' }}
                        </div>
                        <div class="card-footer">
                            {{ $companyName }}
                        </div>
                    </div>
                </div>

                {{-- BACK SIDE --}}
                <div class="id-card">
                    <div>
                        <div class="card-header">
                            <div class="lanyard-slot"></div>
                            <div class="company-title">TRAVEL &amp; ACCOMMODATION</div>
                            <div class="hajj-year-badge">{{ $booking->booking_number ?? ('BK-' . $booking->id) }}</div>
                        </div>

                        <div class="back-section">
                            <div class="back-box">
                                <div class="back-box-title">Hotel &amp; Room</div>
                                @if ($booking->hotels->isNotEmpty())
                                    @foreach ($booking->hotels->take(3) as $h)
                                        <div class="back-line">
                                            <span class="detail-label">{{ strtoupper($h->location ?? 'Hotel') }}:</span>
                                            <span class="detail-val">{{ $h->hotel_name ?: '—' }}{{ $h->room_number ? ' (Rm ' . $h->room_number . ')' : '' }}</span>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="back-line">
                                        <span class="detail-label">Hotel:</span>
                                        <span class="detail-val">{{ $primaryHotel }}</span>
                                    </div>
                                    <div class="back-line">
                                        <span class="detail-label">Room:</span>
                                        <span class="detail-val">{{ $primaryRoom }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="back-box">
                                <div class="back-box-title">Flight Schedule</div>
                                <div class="back-line">
                                    <span class="detail-label">Departure:</span>
                                    <span class="detail-val">
                                        {{ $booking->departure_flight ?: '—' }}
                                        {{ $booking->departure_date ? ' (' . \Carbon\Carbon::parse($booking->departure_date)->format('d M') . ')' : '' }}
                                    </span>
                                </div>
                                <div class="back-line">
                                    <span class="detail-label">Return:</span>
                                    <span class="detail-val">
                                        {{ $booking->arrival_flight ?: '—' }}
                                        {{ $booking->arrival_date ? ' (' . \Carbon\Carbon::parse($booking->arrival_date)->format('d M') . ')' : '' }}
                                    </span>
                                </div>
                                @if (!empty($booking->departure_pnr))
                                    <div class="back-line">
                                        <span class="detail-label">PNR:</span>
                                        <span class="detail-val">{{ $booking->departure_pnr }}</span>
                                    </div>
                                @endif
                            </div>

                            @if (!empty($maktabAddress) || !empty($booking->emergency_contact))
                                <div class="back-box">
                                    <div class="back-box-title">Maktab &amp; Emergency</div>
                                    @if (!empty($maktabAddress))
                                        <div class="back-line">
                                            <span class="detail-label">Address:</span>
                                            <span class="detail-val">{{ $maktabAddress }}</span>
                                        </div>
                                    @endif
                                    @if (!empty($booking->emergency_contact))
                                        <div class="back-line">
                                            <span class="detail-label">Emergency:</span>
                                            <span class="detail-val">{{ $booking->emergency_contact }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="back-box" style="text-align:center;">
                                <div class="back-box-title">Scan for Live E-Pass</div>
                                <a href="{{ $epassUrl }}" target="_blank" title="Open Live E-Pass">
                                    <img src="{{ $qrImgUrl }}" alt="Live E-Pass QR" style="width:74px;height:74px;border:1px solid #cbd5e1;border-radius:6px;padding:2px;background:#fff;">
                                </a>
                                <div style="font-size:8px;color:#64748b;margin-top:3px;">Scan QR to view live hotels, flights &amp; maktab details</div>
                            </div>

                            <div class="emergency-note">
                                <strong>Important:</strong> Keep this ID card visible at all times during Hajj. If found, please contact <strong>{{ $companyName }}</strong>.
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        Package: {{ $booking->package->code ?? $booking->package_name ?? 'Hajj Package' }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
