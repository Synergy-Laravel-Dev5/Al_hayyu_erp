<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Hajj E-Pass - {{ $booking->booking_number ?? ('BK-' . $booking->id) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #eef2f6;
            color: #1e293b;
            padding: 16px;
        }
        .epass-container {
            max-width: 520px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(0, 38, 77, 0.14);
            border: 1px solid #dbe4ee;
        }
        .epass-hero {
            background: linear-gradient(135deg, #00264D 0%, #005293 60%, #5E9E47 100%);
            color: #ffffff;
            padding: 20px 18px;
            text-align: center;
        }
        .logo-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            border-radius: 10px;
            padding: 6px 14px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        }
        .logo-pill img {
            max-height: 38px;
            width: auto;
            object-fit: contain;
        }
        .epass-hero h1 {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.4px;
        }
        .epass-hero .sub {
            font-size: 12px;
            opacity: 0.9;
            margin-top: 3px;
        }
        .verified-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
            background: rgba(34, 197, 94, 0.22);
            border: 1px solid rgba(134, 239, 172, 0.65);
            color: #dcfce7;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .pilgrim-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .pilgrim-photo {
            width: 78px;
            height: 90px;
            border-radius: 10px;
            border: 2px solid #005293;
            overflow: hidden;
            background: #ffffff;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 800;
            color: #005293;
        }
        .pilgrim-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .pilgrim-meta h2 {
            font-size: 16px;
            font-weight: 800;
            color: #00264D;
            text-transform: uppercase;
        }
        .pilgrim-meta p {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }
        .badges-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }
        .badge-chip {
            background: #00264D;
            color: #ffffff;
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-chip.green { background: #5E9E47; }
        .badge-chip.blue { background: #0284c7; }
        .section {
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
        }
        .section:last-child { border-bottom: none; }
        .section-title {
            font-size: 12px;
            font-weight: 800;
            color: #005293;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .kv-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 6px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 13px;
        }
        .kv-row:last-child { border-bottom: none; }
        .kv-label { color: #64748b; font-weight: 600; }
        .kv-val { color: #0f172a; font-weight: 700; text-align: right; }
        .card-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
        }
        .card-box:last-child { margin-bottom: 0; }
        .card-box-head {
            font-size: 12.5px;
            font-weight: 700;
            color: #00264D;
            margin-bottom: 4px;
        }
        .card-box-sub {
            font-size: 12px;
            color: #475569;
        }
        .epass-footer {
            background: #00264D;
            color: #cbd5e1;
            text-align: center;
            padding: 12px 16px;
            font-size: 11.5px;
        }
    </style>
</head>
<body>
    @php
        $companyName = $booking->company ? ($booking->company->company_name ?? $booking->company->name) : 'Al-Hayyu Munazzam (Pvt) Ltd';
        $pName = $person ? ($person->full_name ?: trim(($person->given_name ?? '') . ' ' . ($person->surname ?? ''))) : ($booking->client->name ?? 'Pilgrim');
        $words = preg_split('/\s+/', trim($pName));
        $initials = strtoupper(substr($words[0] ?? 'P', 0, 1) . substr($words[1] ?? '', 0, 1));
        $photoUrl = ($person && !empty($person->photo)) ? getMediaUrl($person->photo) : null;
        $campLabel = $booking->camp ?: ($booking->package->camp_category ?? 'Standard');
        $maktabNo = $booking->package->maktab_number ?? null;
        $maktabAddress = $booking->package?->maktabAddress?->maktab_address ?? null;
    @endphp

    <div class="epass-container">
        <div class="epass-hero">
            <div class="logo-pill">
                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam">
            </div>
            <h1>LIVE HAJJ E-PASS</h1>
            <div class="sub">{{ $companyName }} &bull; Hajj {{ $booking->package_year ?? date('Y') }}</div>
            <div class="verified-pill">
                <i class="mdi mdi-check-decagram"></i> VERIFIED PILGRIM PASS
            </div>
        </div>

        <div class="pilgrim-header">
            <div class="pilgrim-photo">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $pName }}">
                @else
                    <span>{{ $initials }}</span>
                @endif
            </div>
            <div class="pilgrim-meta">
                <h2>{{ $pName }}</h2>
                @if ($person && !empty($person->father_name))
                    <p>S/O, D/O, W/O: {{ $person->father_name }}</p>
                @endif
                <div class="badges-row">
                    @if ($person && !empty($person->hajj_id))
                        <span class="badge-chip">ID: {{ $person->hajj_id }}</span>
                    @endif
                    @if ($person && !empty($person->hb_number))
                        <span class="badge-chip green">{{ $person->hb_number }}</span>
                    @endif
                    <span class="badge-chip blue">{{ $booking->booking_number ?? ('BK-' . $booking->id) }}</span>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-title"><i class="mdi mdi-account-details"></i> Pilgrim Information</div>
            <div class="kv-row">
                <span class="kv-label">Passport No</span>
                <span class="kv-val">{{ $person->passport_number ?? $booking->passport_number ?? '—' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">CNIC</span>
                <span class="kv-val">{{ ($person && $person->cnic) ? formatCnic($person->cnic) : ($booking->cnic ? formatCnic($booking->cnic) : '—') }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Gender</span>
                <span class="kv-val">{{ $person->gender ?? '—' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Contact</span>
                <span class="kv-val">{{ $person->phone ?? $booking->phone ?? '—' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Package</span>
                <span class="kv-val">{{ $booking->package->name ?? $booking->package_name ?? 'Hajj Package' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Camp / Maktab</span>
                <span class="kv-val">{{ $campLabel }}{{ $maktabNo ? ' (Maktab #' . $maktabNo . ')' : '' }}</span>
            </div>
            @if (!empty($maktabAddress))
                <div class="kv-row">
                    <span class="kv-label">Maktab Address</span>
                    <span class="kv-val">{{ $maktabAddress }}</span>
                </div>
            @endif
        </div>

        <div class="section">
            <div class="section-title"><i class="mdi mdi-hotel"></i> Hotel &amp; Room Details</div>
            @forelse ($booking->hotels as $h)
                <div class="card-box">
                    <div class="card-box-head">{{ strtoupper($h->location ?? 'Hotel') }} &mdash; {{ $h->hotel_name ?: 'TBA' }}</div>
                    <div class="card-box-sub">
                        Room: <strong>{{ $h->room_number ?: 'TBA' }}</strong> ({{ ucfirst($h->room_type ?? 'Standard') }})
                        @if ($h->check_in || $h->check_out)
                            <br>Check-in: {{ $h->check_in ? \Carbon\Carbon::parse($h->check_in)->format('d M Y') : '—' }}
                            &rarr; Check-out: {{ $h->check_out ? \Carbon\Carbon::parse($h->check_out)->format('d M Y') : '—' }}
                        @endif
                    </div>
                </div>
            @empty
                <div class="card-box">
                    <div class="card-box-sub">Hotel details will appear here once assigned.</div>
                </div>
            @endforelse
        </div>

        <div class="section">
            <div class="section-title"><i class="mdi mdi-airplane"></i> Flight Schedule</div>
            <div class="kv-row">
                <span class="kv-label">Departure</span>
                <span class="kv-val">
                    {{ $booking->departure_airline ? $booking->departure_airline . ' ' : '' }}{{ $booking->departure_flight ?: 'TBA' }}
                    {{ $booking->departure_date ? ' • ' . \Carbon\Carbon::parse($booking->departure_date)->format('d M Y') : '' }}
                </span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Return</span>
                <span class="kv-val">
                    {{ $booking->arrival_airline ? $booking->arrival_airline . ' ' : '' }}{{ $booking->arrival_flight ?: 'TBA' }}
                    {{ $booking->arrival_date ? ' • ' . \Carbon\Carbon::parse($booking->arrival_date)->format('d M Y') : '' }}
                </span>
            </div>
            @if (!empty($booking->departure_pnr))
                <div class="kv-row">
                    <span class="kv-label">PNR</span>
                    <span class="kv-val">{{ $booking->departure_pnr }}</span>
                </div>
            @endif
        </div>

        @if ($booking->transports->isNotEmpty())
            <div class="section">
                <div class="section-title"><i class="mdi mdi-bus"></i> Transport Routes</div>
                @foreach ($booking->transports as $t)
                    <div class="kv-row">
                        <span class="kv-label">{{ ucwords(str_replace('_', ' ', $t->transport_type ?? 'Bus')) }}</span>
                        <span class="kv-val">{{ $t->route }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="epass-footer">
            Cluster: Al-Hayyu Munazzam (Pvt) Ltd &bull; {{ $companyName }}
            @if (!empty($booking->emergency_contact))
                <br>Emergency Contact: <strong>{{ $booking->emergency_contact }}</strong>
            @endif
        </div>
    </div>
</body>
</html>
