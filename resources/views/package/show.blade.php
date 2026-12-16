@extends('layout.master')

@section('title', $package->name . ' | Al-Hayyu Munazzam')

@section('content')
    <style>
        .ah-toolbar {
            max-width: 960px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ah-flyer {
            max-width: 960px;
            margin: 0 auto 40px;
            background: #FFFFFF;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 24px 65px rgba(0, 61, 115, 0.18);
            border: 1px solid #E2E8F0;
        }

        /* HERO FLYER BANNER WITH KAABA BG */
        .ah-flyer-hero {
            position: relative;
            background: url("{{ asset('assets/images/logo/bg.jpg') }}") center center / cover no-repeat;
            padding: 34px 36px;
            color: #FFFFFF;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .ah-flyer-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0, 53, 102, 0.90) 0%, rgba(0, 82, 147, 0.82) 55%, rgba(62, 122, 44, 0.85) 100%);
            z-index: 1;
        }

        .ah-flyer-hero > * {
            position: relative;
            z-index: 2;
        }

        .ah-flyer-logo {
            background: #FFFFFF;
            padding: 10px 16px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22);
            display: inline-flex;
            align-items: center;
        }

        .ah-flyer-logo img {
            height: 62px;
            width: auto;
            object-fit: contain;
        }

        .ah-flyer-badge {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(118, 184, 82, 0.28);
            border: 1px solid rgba(155, 225, 125, 0.65);
            color: #E2F5D8;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .ah-price-callout {
            background: rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1.5px solid rgba(255, 255, 255, 0.32);
            border-radius: 16px;
            padding: 16px 24px;
            text-align: center;
            min-width: 220px;
        }

        .ah-price-callout .lbl {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            opacity: 0.88;
        }

        .ah-price-callout .amt {
            font-size: 26px;
            font-weight: 800;
            color: #9BE17D;
            line-height: 1.2;
        }

        .ah-price-callout .sub {
            font-size: 12px;
            opacity: 0.85;
            margin-top: 2px;
        }

        /* QUICK SPECS BAR */
        .ah-specs-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            background: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
        }

        .ah-spec-cell {
            padding: 14px 18px;
            text-align: center;
            border-right: 1px solid #E2E8F0;
        }

        .ah-spec-cell:last-child {
            border-right: none;
        }

        .ah-spec-cell .k {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748B;
        }

        .ah-spec-cell .v {
            font-size: 15px;
            font-weight: 800;
            color: #003D73;
            margin-top: 2px;
        }

        /* FLYER BODY */
        .ah-flyer-body {
            padding: 30px 36px;
        }

        .ah-sec-head {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 800;
            color: #003D73;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 2px solid #5E9E47;
        }

        .ah-hotel-card {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-left: 4px solid #005293;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 12px;
        }

        .ah-hotel-card .place-tag {
            display: inline-block;
            background: #005293;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 999px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .ah-bullet-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 18px 20px;
        }

        .ah-bullet-box ul {
            margin: 0;
            padding-left: 18px;
            font-size: 13.5px;
            color: #334155;
            line-height: 1.75;
        }

        .ah-flyer-footer {
            background: linear-gradient(90deg, #003D73 0%, #005293 65%, #5E9E47 100%);
            color: #FFFFFF;
            padding: 16px 36px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 12.5px;
        }

        @media (max-width: 768px) {
            .ah-specs-bar {
                grid-template-columns: repeat(2, 1fr);
            }
            .ah-flyer-hero,
            .ah-flyer-body,
            .ah-flyer-footer {
                padding: 22px 20px;
            }
        }

        @media print {
            .ah-toolbar,
            .left-side-menu,
            .navbar-custom {
                display: none !important;
            }
            .ah-flyer {
                box-shadow: none;
                border: none;
                margin: 0;
            }
        }
    </style>

    @php
        $tier = strtoupper($package->category ?? $package->package_type ?? 'STANDARD');
        $days = max(1, (int) ($package->days ?? 14));
        $year = $package->year ?? '2027';
        $maktab = $package->maktab ?? $package->maktab_number ?? 'Standard';
        $pricePkr = (float) ($package->package_amount ?? $package->adult_pkr ?? 0);
        $accommodations = $package->accommodations ?? collect();

        $includedPoints = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($package->package_included_points ?? ''))));
        $instructionPoints = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($package->instructions_points ?? ''))));
    @endphp

    <div class="content-page">
        <div class="content">
            <div class="container-fluid pt-3">

                <!-- TOOLBAR -->
                <div class="ah-toolbar">
                    <a href="{{ route('package.index') }}" class="btn btn-dark btn-sm rounded-pill px-3">
                        &larr; Back to Packages
                    </a>

                    <div class="d-flex flex-wrap gap-2">
                        @unless (isCompanyUser())
                            @can('package_edit')
                                <a href="{{ route('package.edit', $package->id) }}" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                    <i class="mdi mdi-pencil me-1"></i> Edit Package
                                </a>
                            @endcan
                        @endunless
                        <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="mdi mdi-printer me-1"></i> Print Brochure
                        </button>
                        <a href="{{ route('package.pdf', $package->id) }}" class="btn btn-primary btn-sm rounded-pill px-3">
                            <i class="mdi mdi-download me-1"></i> Download PDF
                        </a>
                    </div>
                </div>

                <!-- BROCHURE FLYER -->
                <div class="ah-flyer">

                    <!-- HERO -->
                    <div class="ah-flyer-hero">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ah-flyer-logo">
                                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam">
                            </div>
                            <div>
                                <div class="ah-flyer-badge">{{ $tier }} &bull; HAJJ {{ $year }} (1448 H)</div>
                                <h1 class="fw-bold text-white mb-1" style="font-size: 26px;">{{ $package->name }}</h1>
                                <div style="font-size: 13px; opacity: 0.88;">
                                    Package Code: <strong>#{{ $package->code }}</strong>
                                    @if ($package->company?->company_name)
                                        &nbsp;&bull;&nbsp; {{ $package->company->company_name }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="ah-price-callout">
                            <div class="lbl">Starting Package Price</div>
                            <div class="amt">PKR {{ number_format($pricePkr) }}</div>
                            <div class="sub">Per Person &bull; {{ $days }} Days</div>
                        </div>
                    </div>

                    <!-- SPECS BAR -->
                    <div class="ah-specs-bar">
                        <div class="ah-spec-cell">
                            <div class="k">Duration</div>
                            <div class="v">{{ $days }} Days</div>
                        </div>
                        <div class="ah-spec-cell">
                            <div class="k">Maktab / Zone</div>
                            <div class="v">{{ $maktab }}</div>
                        </div>
                        <div class="ah-spec-cell">
                            <div class="k">Category</div>
                            <div class="v">{{ $tier }}</div>
                        </div>
                        <div class="ah-spec-cell">
                            <div class="k">Hajj Season</div>
                            <div class="v">{{ $year }} (1448 H)</div>
                        </div>
                    </div>

                    <!-- BODY -->
                    <div class="ah-flyer-body">
                        <div class="row g-4">

                            <!-- LEFT: ACCOMMODATIONS -->
                            <div class="col-lg-6">
                                <div class="ah-sec-head">
                                    <i class="mdi mdi-office-building-marker-outline"></i>
                                    Accommodations &amp; Stay
                                </div>

                                @if ($accommodations->count() > 0)
                                    @foreach ($accommodations as $acc)
                                        @php
                                            $placeStr = strtoupper($acc->place instanceof \BackedEnum ? $acc->place->value : ($acc->place ?? 'MAKKAH'));
                                        @endphp
                                        <div class="ah-hotel-card">
                                            <span class="place-tag">{{ $placeStr }}</span>
                                            <h6 class="fw-bold mb-1" style="color: #0F172A;">
                                                {{ $acc->hotel_name ?? $acc->hotel ?? 'Hotel Accommodation' }}
                                            </h6>
                                            <div class="text-muted" style="font-size: 12.5px;">
                                                @if ($acc->nights || $acc->no_of_nights)
                                                    <span>{{ $acc->nights ?? $acc->no_of_nights }} Nights</span> &bull;
                                                @endif
                                                <span>{{ $acc->check_in ?? 'TBA' }} &rarr; {{ $acc->check_out ?? 'TBA' }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="ah-bullet-box text-muted" style="font-size: 13px;">
                                        No accommodations added for this package yet.
                                    </div>
                                @endif
                            </div>

                            <!-- RIGHT: INCLUDED & INSTRUCTIONS -->
                            <div class="col-lg-6">
                                <div class="ah-sec-head">
                                    <i class="mdi mdi-check-decagram-outline"></i>
                                    Package Included
                                </div>
                                <div class="ah-bullet-box mb-4">
                                    @if (count($includedPoints) > 0)
                                        <ul>
                                            @foreach ($includedPoints as $pt)
                                                <li>{{ $pt }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-muted" style="font-size: 13px;">No included points added yet.</span>
                                    @endif
                                </div>

                                <div class="ah-sec-head">
                                    <i class="mdi mdi-information-outline"></i>
                                    Important Instructions
                                </div>
                                <div class="ah-bullet-box">
                                    @if (count($instructionPoints) > 0)
                                        <ul>
                                            @foreach ($instructionPoints as $pt)
                                                <li>{{ $pt }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-muted" style="font-size: 13px;">No instructions added yet.</span>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- FOOTER -->
                    <div class="ah-flyer-footer">
                        <div>
                            <strong>AL-HAYYU MUNAZZAM (PVT) LTD</strong> &bull; MORA Lic #0601 &bull; Saudi Munazzam #20568
                        </div>
                        <div>
                            0300-9877890 &bull; alhayyu2024@gmail.com &bull; alhayyu.pk
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
@endsection
