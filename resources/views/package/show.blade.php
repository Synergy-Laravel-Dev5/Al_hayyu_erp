@extends('layout.master')

@section('title', ($package->package_title ?: $package->name) . ' | Al-Hayyu Munazzam')

@section('content')
    <style>
        .pkg-wrap {
            max-width: 1280px;
            margin: 0 auto 40px;
            padding: 0 12px;
        }

        /* Top Action Bar (Pirwani Portal Style) */
        .pkg-portal-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 18px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }

        .pkg-portal-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .pkg-portal-brand img {
            height: 40px;
            width: auto;
            object-fit: contain;
            border-radius: 8px;
        }

        .pkg-portal-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .pkg-portal-sub {
            font-size: 11.5px;
            color: #64748b;
        }

        .pkg-portal-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .pkg-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            text-decoration: none;
            transition: all 0.15s ease;
            cursor: pointer;
        }

        .pkg-btn:hover {
            background: #f8fafc;
            color: #0f172a;
            border-color: #94a3b8;
        }

        .pkg-btn-gold {
            background: #c9a84c;
            border-color: #b59238;
            color: #111827;
        }

        .pkg-btn-gold:hover {
            background: #b8963b;
            color: #111827;
            border-color: #9e7e2d;
        }

        .pkg-btn-navy {
            background: #0d2137;
            border-color: #0d2137;
            color: #ffffff;
        }

        .pkg-btn-navy:hover {
            background: #163354;
            color: #ffffff;
        }

        /* Hero Banner */
        .pkg-hero {
            background: linear-gradient(135deg, #091829 0%, #0d2137 55%, #163656 100%);
            border-radius: 16px 16px 0 0;
            padding: 26px 28px;
            color: #ffffff;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-bottom: 3px solid #c9a84c;
        }

        .pkg-hero-left {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .pkg-avatar {
            width: 62px;
            height: 62px;
            border-radius: 14px;
            background: linear-gradient(135deg, #c9a84c 0%, #9b7824 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 800;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        .pkg-hero-name {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 0.3px;
            margin: 0 0 4px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .pkg-hero-meta {
            font-size: 12.5px;
            color: #cbd5e1;
            margin-bottom: 10px;
        }

        .pkg-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .pkg-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .pkg-badge-gold {
            background: rgba(201, 168, 76, 0.22);
            border: 1px solid rgba(201, 168, 76, 0.6);
            color: #f4d88c;
        }

        .pkg-badge-green {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(52, 211, 153, 0.5);
            color: #6ee7b7;
        }

        .pkg-badge-dark {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #e2e8f0;
        }

        /* 5-Column KPI Strip */
        .pkg-kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: none;
            border-radius: 0 0 16px 16px;
            margin-bottom: 20px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }

        .pkg-kpi-cell {
            padding: 16px 20px;
            border-right: 1px solid #e2e8f0;
        }

        .pkg-kpi-cell:last-child {
            border-right: none;
        }

        .pkg-kpi-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .pkg-kpi-val {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }

        .pkg-kpi-sub {
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
        }

        /* Cards */
        .pkg-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 18px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }

        .pkg-card-head {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .pkg-card-title {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #0d2137;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }

        .pkg-card-body {
            padding: 18px;
        }

        .pkg-hotel-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #c9a84c;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 10px;
        }

        .pkg-hotel-item:last-child {
            margin-bottom: 0;
        }

        .pkg-list {
            margin: 0;
            padding-left: 18px;
            font-size: 13px;
            color: #334155;
            line-height: 1.75;
        }

        @media (max-width: 992px) {
            .pkg-kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .pkg-kpi-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .pkg-portal-actions,
            .left-side-menu,
            .navbar-custom {
                display: none !important;
            }
            .pkg-wrap {
                max-width: 100%;
                margin: 0;
            }
        }
    </style>

    @php
        $title = $package->package_title ?: $package->name;
        $tier = strtoupper($package->camp_category ? 'MAKTAB ' . $package->camp_category : ($package->category ?? $package->package_type ?? 'STANDARD'));
        $zone = $package->camp_zone ? 'ZONE ' . $package->camp_zone : ($package->maktab ?? $package->maktab_number ?? 'Standard');
        $days = max(1, (int) ($package->stay_duration ?? $package->days ?? 14));
        $year = $package->gregorian_year ?? $package->year ?? '2027';
        $hijri = $package->hijri_year ?? '1448';
        $code = $package->code ?? ('PKG-' . $package->id);
        $stayType = strtoupper($package->stay_type ?? 'PACKAGE');
        $companyName = $package->company?->company_name ?? 'Al-Hayyu Munazzam';

        $prices = array_filter([
            (float) ($package->package_amount ?? 0),
            (float) ($package->adult_pkr ?? 0),
            (float) ($package->maktab_c_quad_pkr ?? 0),
            (float) ($package->maktab_a_quad_pkr ?? 0),
            (float) ($package->azizia_quad_pkr ?? 0),
        ], fn($v) => $v > 0);
        $startingPkr = !empty($prices) ? min($prices) : 0;

        $parseList = function ($val) {
            if (is_array($val)) {
                return array_values(array_filter(array_map('trim', $val)));
            }
            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($val ?? '')))));
        };
        $includedPoints = $parseList($package->package_included_points ?? null);
        $instructionPoints = $parseList($package->instructions_points ?? null);

        $accommodations = $package->accommodations ?? collect();
        $flights = $package->transportFlights ?? collect();
        $trains = $package->transportTrains ?? collect();
        $transports = $package->transports ?? collect();

        $tariffs = [
            ['label' => 'Maktab C', 'q_pkr' => $package->maktab_c_quad_pkr, 'q_usd' => $package->maktab_c_quad_usd, 't_pkr' => $package->maktab_c_triple_pkr, 't_usd' => $package->maktab_c_triple_usd, 'd_pkr' => $package->maktab_c_double_pkr, 'd_usd' => $package->maktab_c_double_usd],
            ['label' => 'Maktab A', 'q_pkr' => $package->maktab_a_quad_pkr, 'q_usd' => $package->maktab_a_quad_usd, 't_pkr' => $package->maktab_a_triple_pkr, 't_usd' => $package->maktab_a_triple_usd, 'd_pkr' => $package->maktab_a_double_pkr, 'd_usd' => $package->maktab_a_double_usd],
            ['label' => 'Azizia',   'q_pkr' => $package->azizia_quad_pkr,   'q_usd' => $package->azizia_quad_usd,   't_pkr' => $package->azizia_triple_pkr,   't_usd' => $package->azizia_triple_usd,   'd_pkr' => $package->azizia_double_pkr,   'd_usd' => $package->azizia_double_usd],
        ];
        $hasTariffs = collect($tariffs)->contains(fn($r) => $r['q_pkr'] || $r['q_usd'] || $r['t_pkr'] || $r['t_usd'] || $r['d_pkr'] || $r['d_usd']);
    @endphp

    <div class="content-page">
        <div class="content">
            <div class="pkg-wrap pt-3">

                {{-- Top Portal Action Bar --}}
                <div class="pkg-portal-bar">
                    <div class="pkg-portal-brand">
                        <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="{{ $companyName }}"
                             onerror="this.style.display='none'">
                        <div>
                            <div class="pkg-portal-title">{{ $companyName }}</div>
                            <div class="pkg-portal-sub">Package Management &amp; Tariff Portal</div>
                        </div>
                    </div>
                    <div class="pkg-portal-actions">
                        @if (isCompanyUser() ? companyCan('package_edit') : auth('web')->user()?->can('package_edit') || auth('web')->user()?->isAdmin())
                            <a href="{{ route('package.edit', $package->id) }}" class="pkg-btn pkg-btn-gold">
                                <i class="mdi mdi-square-edit-outline"></i> Edit Package
                            </a>
                        @endif
                        <button type="button" onclick="window.print()" class="pkg-btn">
                            <i class="mdi mdi-printer"></i> Print
                        </button>
                        <a href="{{ route('package.pdf', $package->id) }}" class="pkg-btn pkg-btn-navy">
                            <i class="mdi mdi-download"></i> PDF Export
                        </a>
                        <a href="{{ route('package.index') }}" class="pkg-btn">
                            <i class="mdi mdi-arrow-left"></i> Back to Packages
                        </a>
                    </div>
                </div>

                {{-- Dark Navy Hero Banner --}}
                <div class="pkg-hero">
                    <div class="pkg-hero-left">
                        <div class="pkg-avatar">
                            {{ strtoupper(substr($title ?: 'P', 0, 1)) }}
                        </div>
                        <div>
                            <h1 class="pkg-hero-name">{{ $title }}</h1>
                            <div class="pkg-hero-meta">
                                <i class="mdi mdi-domain me-1"></i> {{ $companyName }}
                                @if ($package->departure_sector || $package->arrival_sector)
                                    &nbsp;&bull;&nbsp; <i class="mdi mdi-airplane-takeoff me-1"></i>
                                    {{ $package->departure_sector ?? 'DEP' }} &rarr; {{ $package->arrival_sector ?? 'ARR' }}
                                @endif
                                @if ($package->departure_date_str || $package->arrival_date_str)
                                    &nbsp;&bull;&nbsp; {{ $package->departure_date_str ?? 'TBA' }} to {{ $package->arrival_date_str ?? 'TBA' }}
                                @endif
                            </div>
                            <div class="pkg-badges">
                                <span class="pkg-badge pkg-badge-gold">
                                    <i class="mdi mdi-calendar"></i> HAJJ {{ $year }} ({{ $hijri }} H)
                                </span>
                                <span class="pkg-badge pkg-badge-green">
                                    <i class="mdi mdi-check-circle-outline"></i> {{ $stayType }}
                                </span>
                                <span class="pkg-badge pkg-badge-dark">
                                    <i class="mdi mdi-tent"></i> {{ $tier }} ({{ $zone }})
                                </span>
                                <span class="pkg-badge pkg-badge-dark">
                                    <i class="mdi mdi-pound"></i> CODE: {{ $code }}
                                </span>
                                <span class="pkg-badge pkg-badge-dark">
                                    <i class="mdi mdi-clock-outline"></i> {{ $days }} DAYS
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5-Column KPI Strip --}}
                <div class="pkg-kpi-grid">
                    <div class="pkg-kpi-cell">
                        <div class="pkg-kpi-label">Starting Package Rate</div>
                        <div class="pkg-kpi-val" style="color:#0d2137;">
                            {{ $startingPkr > 0 ? 'PKR ' . number_format($startingPkr) : 'On Request' }}
                        </div>
                        <div class="pkg-kpi-sub">Per Person Official Rate</div>
                    </div>
                    <div class="pkg-kpi-cell">
                        <div class="pkg-kpi-label">Stay Duration</div>
                        <div class="pkg-kpi-val" style="color:#059669;">{{ $days }} Days</div>
                        <div class="pkg-kpi-sub">{{ $stayType }}</div>
                    </div>
                    <div class="pkg-kpi-cell">
                        <div class="pkg-kpi-label">Camp &amp; Zone</div>
                        <div class="pkg-kpi-val" style="color:#b45309;">{{ $tier }}</div>
                        <div class="pkg-kpi-sub">{{ $zone }}</div>
                    </div>
                    <div class="pkg-kpi-cell">
                        <div class="pkg-kpi-label">Travel Sectors</div>
                        <div class="pkg-kpi-val" style="font-size:16px;">
                            {{ $package->departure_sector ?: 'TBA' }} &rarr; {{ $package->arrival_sector ?: 'TBA' }}
                        </div>
                        <div class="pkg-kpi-sub">
                            {{ $package->departure_date_str ?: 'Dates TBA' }}
                        </div>
                    </div>
                    <div class="pkg-kpi-cell">
                        <div class="pkg-kpi-label">Qurbani</div>
                        <div class="pkg-kpi-val" style="font-size:15px;">
                            {{ $package->qurbani_status ?: 'Standard' }}
                        </div>
                        <div class="pkg-kpi-sub">
                            {{ $package->qurbani_charges ? 'PKR ' . number_format((float) $package->qurbani_charges) : ($package->qurbani_note ?: 'Included / Optional') }}
                        </div>
                    </div>
                </div>

                {{-- Room Tariff Matrix --}}
                @if ($hasTariffs)
                    <div class="pkg-card">
                        <div class="pkg-card-head">
                            <h5 class="pkg-card-title">
                                <i class="mdi mdi-cash-multiple text-warning"></i> Package Tariff &amp; Room Sharing Rates
                            </h5>
                            <span class="badge bg-dark">PKR / USD</span>
                        </div>
                        <div class="pkg-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tier / Maktab</th>
                                            <th class="text-end">Quad (PKR / USD)</th>
                                            <th class="text-end">Triple (PKR / USD)</th>
                                            <th class="text-end">Double (PKR / USD)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($tariffs as $row)
                                            @if ($row['q_pkr'] || $row['q_usd'] || $row['t_pkr'] || $row['t_usd'] || $row['d_pkr'] || $row['d_usd'])
                                                <tr>
                                                    <td class="fw-bold text-dark">{{ $row['label'] }}</td>
                                                    <td class="text-end">
                                                        @if ($row['q_pkr']) <strong>PKR {{ number_format((float) $row['q_pkr']) }}</strong> @endif
                                                        @if ($row['q_usd']) <div class="text-muted small">USD {{ number_format((float) $row['q_usd']) }}</div> @endif
                                                        @if (!$row['q_pkr'] && !$row['q_usd']) — @endif
                                                    </td>
                                                    <td class="text-end">
                                                        @if ($row['t_pkr']) <strong>PKR {{ number_format((float) $row['t_pkr']) }}</strong> @endif
                                                        @if ($row['t_usd']) <div class="text-muted small">USD {{ number_format((float) $row['t_usd']) }}</div> @endif
                                                        @if (!$row['t_pkr'] && !$row['t_usd']) — @endif
                                                    </td>
                                                    <td class="text-end">
                                                        @if ($row['d_pkr']) <strong>PKR {{ number_format((float) $row['d_pkr']) }}</strong> @endif
                                                        @if ($row['d_usd']) <div class="text-muted small">USD {{ number_format((float) $row['d_usd']) }}</div> @endif
                                                        @if (!$row['d_pkr'] && !$row['d_usd']) — @endif
                                                    </td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="row g-3">
                    {{-- Left: Accommodations & Transport --}}
                    <div class="col-lg-6">
                        <div class="pkg-card">
                            <div class="pkg-card-head">
                                <h5 class="pkg-card-title">
                                    <i class="mdi mdi-office-building-marker-outline text-primary"></i> Accommodations &amp; Stay
                                </h5>
                                <span class="badge bg-primary">{{ $accommodations->count() }} Hotels</span>
                            </div>
                            <div class="pkg-card-body">
                                @forelse ($accommodations as $acc)
                                    @php
                                        $placeStr = strtoupper($acc->place instanceof \BackedEnum ? $acc->place->value : ($acc->place ?? 'MAKKAH'));
                                    @endphp
                                    <div class="pkg-hotel-item">
                                        <span class="badge bg-dark mb-1">{{ $placeStr }}</span>
                                        <div class="fw-bold text-dark">{{ $acc->hotel_name ?? $acc->hotel ?? 'Hotel Accommodation' }}</div>
                                        <div class="text-muted small">
                                            @if ($acc->nights || $acc->no_of_nights)
                                                <span>{{ $acc->nights ?? $acc->no_of_nights }} Nights</span> &bull;
                                            @endif
                                            <span>{{ $acc->check_in ?? 'TBA' }} &rarr; {{ $acc->check_out ?? 'TBA' }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-muted small">No accommodations added for this package yet.</div>
                                @endforelse
                            </div>
                        </div>

                        @if ($flights->count() > 0 || $trains->count() > 0 || $transports->count() > 0)
                            <div class="pkg-card">
                                <div class="pkg-card-head">
                                    <h5 class="pkg-card-title">
                                        <i class="mdi mdi-airplane text-info"></i> Transport, Flights &amp; Trains
                                    </h5>
                                </div>
                                <div class="pkg-card-body">
                                    @foreach ($flights as $fl)
                                        <div class="pkg-hotel-item">
                                            <span class="badge bg-info text-dark mb-1">FLIGHT</span>
                                            <div class="fw-bold text-dark">{{ $fl->airline ?? $fl->flight_no ?? 'Flight' }}</div>
                                            <div class="text-muted small">{{ $fl->departure_sector ?? '' }} &rarr; {{ $fl->arrival_sector ?? '' }}</div>
                                        </div>
                                    @endforeach
                                    @foreach ($trains as $tr)
                                        <div class="pkg-hotel-item">
                                            <span class="badge bg-success mb-1">TRAIN</span>
                                            <div class="fw-bold text-dark">{{ $tr->train_name ?? $tr->name ?? 'Haramain Train' }}</div>
                                        </div>
                                    @endforeach
                                    @foreach ($transports as $tp)
                                        <div class="pkg-hotel-item">
                                            <span class="badge bg-secondary mb-1">TRANSPORT</span>
                                            <div class="fw-bold text-dark">{{ $tp->vehicle_type ?? $tp->title ?? 'Ground Transport' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Right: Package Included & Important Instructions --}}
                    <div class="col-lg-6">
                        <div class="pkg-card">
                            <div class="pkg-card-head">
                                <h5 class="pkg-card-title">
                                    <i class="mdi mdi-check-decagram-outline text-success"></i> Package Included
                                </h5>
                            </div>
                            <div class="pkg-card-body">
                                @if (count($includedPoints) > 0)
                                    <ul class="pkg-list">
                                        @foreach ($includedPoints as $pt)
                                            <li>{{ $pt }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="text-muted small">No included points added yet.</div>
                                @endif
                            </div>
                        </div>

                        <div class="pkg-card">
                            <div class="pkg-card-head">
                                <h5 class="pkg-card-title">
                                    <i class="mdi mdi-information-outline text-warning"></i> Important Instructions
                                </h5>
                            </div>
                            <div class="pkg-card-body">
                                @if (count($instructionPoints) > 0)
                                    <ul class="pkg-list">
                                        @foreach ($instructionPoints as $pt)
                                            <li>{{ $pt }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="text-muted small">No instructions added yet.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
