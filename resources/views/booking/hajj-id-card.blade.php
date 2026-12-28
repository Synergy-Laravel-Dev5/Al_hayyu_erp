<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hajj ID Card - {{ $booking->booking_number ?? ('BK-' . $booking->id) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e9eff5;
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
        .toolbar-title h2 { font-size: 17px; font-weight: 800; color: #081b33; }
        .toolbar-title p { font-size: 12px; color: #64748b; margin-top: 2px; }
        .toolbar-actions { display: flex; gap: 10px; align-items: center; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px;
            border-radius: 8px; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; border: none;
        }
        .btn-back { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .btn-print { background: linear-gradient(135deg, #081b33, #0b4d3e); color: #ffffff; }

        .cards-wrapper { max-width: 1100px; margin: 0 auto; display: flex; flex-direction: column; gap: 28px; }
        .pilgrim-pair {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 28px;
            box-shadow: 0 8px 26px rgba(15, 23, 42, 0.06);
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* VIP HAJJ ID CARD */
        .id-card {
            width: 72mm;
            min-height: 112mm;
            background: #fdfcf8;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #c9a84c;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            box-shadow: 0 12px 28px rgba(8, 27, 51, 0.18);
        }

        .card-bg-watermark {
            position: absolute;
            inset: 0;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.045;
            z-index: 0;
        }

        .card-top-band {
            position: relative;
            z-index: 1;
            background: linear-gradient(155deg, #061426 0%, #0a2847 48%, #0a4a3a 100%);
            padding: 8px 10px 30px 10px;
            text-align: center;
            color: #ffffff;
            border-bottom: 3px solid #d4af37;
            background-image:
                radial-gradient(circle at 15% 20%, rgba(212, 175, 55, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 85% 30%, rgba(212, 175, 55, 0.12) 0%, transparent 40%),
                linear-gradient(155deg, #061426 0%, #0a2847 48%, #0a4a3a 100%);
        }

        .lanyard-slot {
            width: 34px;
            height: 5px;
            background: #e9eff5;
            border: 1px solid rgba(212, 175, 55, 0.8);
            border-radius: 999px;
            margin: 0 auto 8px auto;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.35);
        }

        .dual-logos {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }

        .logo-box {
            background: #ffffff;
            border-radius: 8px;
            padding: 4px 7px;
            height: 38px;
            min-width: 58px;
            max-width: 48%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.28);
            border: 1px solid rgba(212, 175, 55, 0.55);
        }

        .logo-box img {
            max-height: 30px;
            max-width: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            image-rendering: -webkit-optimize-contrast;
        }

        .logo-initials {
            font-size: 11px;
            font-weight: 800;
            color: #081b33;
        }

        .company-title {
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.4px;
            line-height: 1.25;
            color: #ffffff;
            text-transform: uppercase;
        }

        .gold-ribbon {
            display: inline-block;
            margin-top: 4px;
            background: linear-gradient(90deg, #b88c28, #e6c667, #b88c28);
            color: #081b33;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 8px;
            font-weight: 900;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
        }

        /* Overlapping Photo Frame */
        .photo-wrap {
            position: relative;
            z-index: 2;
            margin-top: -26px;
            text-align: center;
            padding: 0 10px;
        }

        .photo-frame {
            width: 72px;
            height: 82px;
            margin: 0 auto;
            border-radius: 12px;
            border: 2.5px solid #d4af37;
            outline: 2px solid #ffffff;
            background: #ffffff;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(6, 20, 38, 0.28);
        }

        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-initials {
            font-size: 22px;
            font-weight: 900;
            color: #081b33;
            background: linear-gradient(135deg, #fdf6e3, #f3e0b5);
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pilgrim-name {
            font-size: 13px;
            font-weight: 900;
            color: #081b33;
            margin-top: 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.2;
        }

        .pilgrim-sub {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
            font-weight: 600;
        }

        .id-badges {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 6px;
            padding-bottom: 6px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.35);
        }

        .id-pill {
            background: #081b33;
            color: #f4d88c;
            border: 1px solid #c9a84c;
            padding: 2px 9px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.3px;
        }

        .id-pill.hb {
            background: #0b4d3e;
            color: #ffffff;
            border-color: #0b4d3e;
        }

        /* 2-Column Info Grid */
        .info-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 8px 10px 6px 10px;
        }

        .info-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 2.5px solid #c9a84c;
            border-radius: 6px;
            padding: 4px 7px;
        }

        .info-lbl {
            font-size: 7.5px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .info-val {
            font-size: 9.2px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 1px;
            word-break: break-word;
        }

        .maktab-bar {
            position: relative;
            z-index: 1;
            margin: 2px 10px 8px 10px;
            background: linear-gradient(90deg, #ecfdf5, #f0fdf4);
            border: 1px solid #86efac;
            border-radius: 7px;
            padding: 5px 8px;
            text-align: center;
            font-size: 9px;
            font-weight: 800;
            color: #065f46;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .card-footer {
            position: relative;
            z-index: 1;
            background: linear-gradient(90deg, #07172b, #0b4d3e);
            color: #f4d88c;
            text-align: center;
            padding: 5px 8px;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            border-top: 2px solid #c9a84c;
        }

        /* BACK SIDE */
        .back-header {
            padding-bottom: 10px !important;
        }

        .back-section {
            position: relative;
            z-index: 1;
            padding: 8px 10px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 7px;
            font-size: 9px;
        }

        .back-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 2px solid #0b4d3e;
            border-radius: 8px;
            padding: 6px 8px;
        }

        .back-box-title {
            font-size: 8.2px;
            font-weight: 800;
            color: #081b33;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .back-line {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 2px;
        }

        .back-line:last-child { margin-bottom: 0; }
        .detail-label { color: #64748b; font-weight: 600; white-space: nowrap; }
        .detail-val { color: #0f172a; font-weight: 700; text-align: right; word-break: break-word; }

        .qr-box {
            background: #ffffff;
            border: 1.5px solid #c9a84c;
            border-radius: 8px;
            padding: 6px;
            text-align: center;
        }

        .qr-box img {
            width: 82px;
            height: 82px;
            border-radius: 5px;
            border: 1px solid #e2e8f0;
            padding: 2px;
            background: #ffffff;
        }

        .emergency-note {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 7px;
            padding: 5px 8px;
            font-size: 8px;
            text-align: center;
            line-height: 1.35;
            font-weight: 600;
        }

        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none !important; }
            .pilgrim-pair { border: none; box-shadow: none; padding: 8px 0; margin-bottom: 12px; }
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
        $companyLogoUrl = ($company && !empty($company->company_logo))
            ? getMediaUrl($company->company_logo)
            : null;
        $munazzamLogoUrl = asset('assets/images/al_hayyu.png');
        $companyInitials = collect(preg_split('/\s+/', trim($companyName)))->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('');

        $hajjYear = $booking->package_year ?? '2027';
        $campLabel = $booking->camp ?: ($booking->package->camp_category ?? 'Standard');
        $campZone = $booking->package->camp_zone ?? null;
        $maktabNo = $booking->package->maktab_number ?? null;
        $maktabAddress = $booking->package?->maktabAddress?->maktab_address ?? null;
        $companyPrefix = \App\Models\BookingPerson::getCompanyPrefix($booking->id, $booking->company_id);
        $yearSuffix = substr((string) $hajjYear, -2);

        $personsList = $booking->persons->count() > 0
            ? $booking->persons
            : collect([(object) [
                'id' => 0,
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
                    <div class="card-bg-watermark">
                        <svg width="160" height="160" viewBox="0 0 100 100" fill="#081b33">
                            <rect x="22" y="28" width="56" height="54" rx="2"/>
                            <rect x="22" y="40" width="56" height="8" fill="#c9a84c"/>
                            <rect x="44" y="54" width="12" height="28" fill="#c9a84c"/>
                        </svg>
                    </div>

                    <div>
                        <div class="card-top-band">
                            <div class="lanyard-slot"></div>
                            <div class="dual-logos">
                                <div class="logo-box" title="{{ $companyName }}">
                                    @if ($companyLogoUrl)
                                        <img src="{{ $companyLogoUrl }}" alt="{{ $companyName }}" onerror="this.style.display='none';this.nextElementSibling.style.display='inline';">
                                        <span class="logo-initials" style="display:none;">{{ $companyInitials ?: 'CO' }}</span>
                                    @else
                                        <span class="logo-initials">{{ $companyInitials ?: 'CO' }}</span>
                                    @endif
                                </div>
                                <div class="logo-box" title="Al-Hayyu Munazzam">
                                    <img src="{{ $munazzamLogoUrl }}" alt="Al-Hayyu Munazzam">
                                </div>
                            </div>
                            <div class="company-title">{{ $companyName }}</div>
                            <div class="gold-ribbon">OFFICIAL HAJJ {{ $hajjYear }} PILGRIM ID</div>
                        </div>

                        <div class="photo-wrap">
                            <div class="photo-frame">
                                @if ($photoUrl)
                                    <img src="{{ $photoUrl }}" alt="{{ $pName }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <span class="photo-initials" style="display:none;">{{ $initials }}</span>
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

                        <div class="info-grid">
                            <div class="info-box">
                                <div class="info-lbl">Passport No</div>
                                <div class="info-val">{{ $person->passport_number ?: '—' }}</div>
                            </div>
                            <div class="info-box">
                                <div class="info-lbl">CNIC No</div>
                                <div class="info-val">{{ $person->cnic ? formatCnic($person->cnic) : '—' }}</div>
                            </div>
                            <div class="info-box">
                                <div class="info-lbl">Gender</div>
                                <div class="info-val">{{ $person->gender ?: '—' }}</div>
                            </div>
                            <div class="info-box">
                                <div class="info-lbl">Contact</div>
                                <div class="info-val">{{ $person->phone ?: ($booking->phone ?? '—') }}</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="maktab-bar">
                            <i class="mdi mdi-tent"></i> MAKTAB {{ strtoupper($campLabel) }}{{ $campZone ? ' • ZONE ' . $campZone : '' }}{{ $maktabNo ? ' (#' . $maktabNo . ')' : '' }}
                        </div>
                        <div class="card-footer">
                            {{ $companyName }} &bull; MORA #0601
                        </div>
                    </div>
                </div>

                {{-- BACK SIDE --}}
                <div class="id-card">
                    <div>
                        <div class="card-top-band back-header">
                            <div class="lanyard-slot"></div>
                            <div class="company-title">TRAVEL &amp; ACCOMMODATION</div>
                            <div class="gold-ribbon">{{ $booking->booking_number ?? ('BK-' . $booking->id) }}</div>
                        </div>

                        <div class="back-section">
                            <div class="back-box">
                                <div class="back-box-title"><i class="mdi mdi-office-building-marker"></i> Hotel &amp; Room</div>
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
                                <div class="back-box-title"><i class="mdi mdi-airplane"></i> Flight Schedule</div>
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
                                    <div class="back-box-title"><i class="mdi mdi-tent"></i> Maktab &amp; Emergency</div>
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

                            <div class="qr-box">
                                <div class="back-box-title" style="justify-content:center;border:none;margin-bottom:4px;">
                                    <i class="mdi mdi-qrcode-scan"></i> Scan for Live E-Pass
                                </div>
                                <img src="{{ $qrImgUrl }}" alt="Live E-Pass QR">
                                <div style="font-size:7.5px;color:#64748b;margin-top:3px;">Scan QR to view live hotels, flights &amp; maktab details</div>
                            </div>

                            <div class="emergency-note">
                                <strong>Important:</strong> Keep this ID card visible at all times during Hajj. If found, please contact <strong>{{ $companyName }}</strong>.
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        Package: {{ $booking->package?->code ?: ('BK-' . $booking->id) }} &bull; Al-Hayyu Munazzam
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
