@extends('layout.master')

@section('title', 'Packages')

@section('content')
    <style>
        .pkg-hero-header {
            background: linear-gradient(135deg, #003D73 0%, #005293 55%, #5E9E47 100%);
            border-radius: 16px;
            padding: 22px 26px;
            color: #ffffff;
            margin-bottom: 20px;
            box-shadow: 0 10px 28px rgba(0, 61, 115, 0.16);
        }

        .pkg-stat-pill {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 12px;
            padding: 10px 16px;
            backdrop-filter: blur(8px);
            min-width: 110px;
        }

        .pkg-stat-pill .num {
            font-size: 20px;
            font-weight: 800;
            line-height: 1.1;
        }

        .pkg-stat-pill .lbl {
            font-size: 11.5px;
            opacity: 0.85;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .pkg-filter-btn {
            border-radius: 999px;
            padding: 6px 16px;
            font-size: 13px;
            font-weight: 600;
            border: 1.5px solid #E2E8F0;
            background: #FFFFFF;
            color: #475569;
            transition: all 0.2s ease;
        }

        .pkg-filter-btn.active,
        .pkg-filter-btn:hover {
            background: linear-gradient(135deg, #005293 0%, #5E9E47 100%);
            border-color: transparent;
            color: #FFFFFF;
        }

        .pkg-card {
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            background: #FFFFFF;
            overflow: hidden;
            transition: all 0.25s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .pkg-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 34px rgba(0, 82, 147, 0.12);
            border-color: #CBD5E1;
        }

        .pkg-card-top {
            height: 5px;
            background: linear-gradient(90deg, #005293 0%, #5E9E47 100%);
        }

        .pkg-card-top.tier-premium {
            background: linear-gradient(90deg, #D97706 0%, #F59E0B 100%);
        }

        .pkg-card-top.tier-economy {
            background: linear-gradient(90deg, #059669 0%, #10B981 100%);
        }

        .pkg-tier-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .tier-badge-premium {
            background: #FEF3C7;
            color: #B45309;
        }

        .tier-badge-standard {
            background: #E0F2FE;
            color: #0369A1;
        }

        .tier-badge-economy {
            background: #D1FAE5;
            color: #047857;
        }

        .pkg-price-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 10px 14px;
            margin-top: auto;
        }

        .pkg-price-val {
            font-size: 18px;
            font-weight: 800;
            color: #005293;
        }

        .pkg-meta-item {
            font-size: 12.5px;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pkg-meta-item i {
            color: #5E9E47;
            font-size: 15px;
        }
    </style>

    @php
        $totalCount = $packages->count();
        $premiumCount = $packages->filter(fn($p) => stripos($p->category ?? $p->package_type ?? '', 'premium') !== false)->count();
        $standardCount = $packages->filter(fn($p) => stripos($p->category ?? $p->package_type ?? '', 'standard') !== false)->count();
        $economyCount = $packages->filter(fn($p) => stripos($p->category ?? $p->package_type ?? '', 'economy') !== false)->count();
    @endphp

    <div class="content-page">
        <div class="content">
            <div class="container-fluid pt-3">

                <!-- HERO HEADER -->
                <div class="pkg-hero-header d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <h4 class="fs-20 fw-bold mb-1 text-white">Hajj Packages</h4>
                        <p class="mb-0 opacity-75" style="font-size: 13px;">
                            Al-Hayyu Munazzam (Pvt) Ltd &bull; Manage &amp; View All Packages
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="pkg-stat-pill">
                            <div class="num">{{ $totalCount }}</div>
                            <div class="lbl">Total</div>
                        </div>
                        <div class="pkg-stat-pill">
                            <div class="num">{{ $premiumCount }}</div>
                            <div class="lbl">Premium</div>
                        </div>
                        <div class="pkg-stat-pill">
                            <div class="num">{{ $standardCount }}</div>
                            <div class="lbl">Standard</div>
                        </div>
                        <div class="pkg-stat-pill">
                            <div class="num">{{ $economyCount }}</div>
                            <div class="lbl">Economy</div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        @if ((isCompanyUser() && companyCan('package_create')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('package_create')))
                            <a href="{{ route('package.create') }}" class="btn btn-light btn-sm fw-bold px-3 rounded-pill text-primary">
                                + Add Package
                            </a>
                        @endif
                        @if ((isCompanyUser() && companyCan('package_trash_view')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('package_trash_view')))
                            <a href="{{ route('package.trash') }}" class="btn btn-danger btn-sm px-3 rounded-pill">
                                <i class="mdi mdi-delete-outline"></i> Trash
                                <span class="badge bg-white text-danger ms-1">{{ $trashCount }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- FILTER & VIEW TOGGLE BAR -->
                <div class="card mb-3 border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap gap-2" id="tierFilters">
                            <button type="button" class="pkg-filter-btn active" data-tier="all">All ({{ $totalCount }})</button>
                            <button type="button" class="pkg-filter-btn" data-tier="premium">Premium ({{ $premiumCount }})</button>
                            <button type="button" class="pkg-filter-btn" data-tier="standard">Standard ({{ $standardCount }})</button>
                            <button type="button" class="pkg-filter-btn" data-tier="economy">Economy ({{ $economyCount }})</button>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <input type="text" id="pkgSearchInput" class="form-control form-control-sm"
                                placeholder="Search package..." style="width: 210px; border-radius: 999px;">

                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-primary active" id="btnCardView" title="Card View">
                                    <i class="mdi mdi-view-grid-outline"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="btnTableView" title="Table View">
                                    <i class="mdi mdi-table"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CARDS VIEW -->
                <div id="pkgCardsView" class="row g-3 mb-4">
                    @forelse ($packages as $package)
                        @php
                            $tierRaw = strtolower($package->category ?? $package->package_type ?? 'standard');
                            $tierClass = str_contains($tierRaw, 'premium') ? 'premium' : (str_contains($tierRaw, 'economy') ? 'economy' : 'standard');
                            $tierLabel = ucfirst($tierClass);
                            $priceVal = ($package->maktab_c_quad_pkr > 0)
                                ? $package->maktab_c_quad_pkr
                                : (($package->maktab_a_quad_pkr > 0) ? $package->maktab_a_quad_pkr : ($package->package_amount ?? $package->adult_pkr ?? 0));
                        @endphp
                        <div class="col-xl-3 col-lg-4 col-md-6 pkg-card-col"
                            data-tier="{{ $tierClass }}"
                            data-search="{{ strtolower(($package->name ?? '') . ' ' . ($package->code ?? '') . ' ' . ($package->maktab ?? '')) }}">
                            <div class="pkg-card">
                                <div class="pkg-card-top tier-{{ $tierClass }}"></div>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="pkg-tier-badge tier-badge-{{ $tierClass }}">{{ $tierLabel }}</span>
                                        <span class="text-muted fw-semibold" style="font-size: 11.5px;">
                                            #{{ $package->code }}
                                        </span>
                                    </div>

                                    <h5 class="fw-bold mb-2" style="font-size: 15.5px; color: #0F172A; line-height: 1.35;">
                                        {{ $package->name }}
                                    </h5>

                                    <div class="d-flex flex-column gap-1 mb-3">
                                        <div class="pkg-meta-item">
                                            <i class="mdi mdi-calendar-clock"></i>
                                            <span><strong>{{ $package->days ?? '—' }}</strong> Days &bull; Hajj {{ $package->year ?? '2027' }}</span>
                                        </div>
                                        @if ($package->maktab)
                                            <div class="pkg-meta-item">
                                                <i class="mdi mdi-tent"></i>
                                                <span>Maktab: <strong>{{ $package->maktab }}</strong></span>
                                            </div>
                                        @endif
                                        @if ($package->company?->company_name)
                                            <div class="pkg-meta-item">
                                                <i class="mdi mdi-office-building-outline"></i>
                                                <span class="text-truncate">{{ $package->company->company_name }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    @php
                                        $qPrice = ($package->maktab_c_quad_pkr > 0) ? $package->maktab_c_quad_pkr : (($package->maktab_a_quad_pkr > 0) ? $package->maktab_a_quad_pkr : ($package->package_amount ?? $package->adult_pkr ?? 0));
                                        $tPrice = ($package->maktab_c_triple_pkr > 0) ? $package->maktab_c_triple_pkr : ($package->maktab_a_triple_pkr ?? 0);
                                        $dPrice = ($package->maktab_c_double_pkr > 0) ? $package->maktab_c_double_pkr : ($package->maktab_a_double_pkr ?? 0);
                                    @endphp
                                    <div class="pkg-price-box mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted" style="font-size: 11.5px; font-weight: 600;">Quad / Sharing</span>
                                            <span class="fw-bold" style="color: #005293; font-size: 13.5px;">PKR {{ number_format((float) $qPrice) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted" style="font-size: 11.5px; font-weight: 600;">Triple</span>
                                            <span class="fw-bold" style="color: #005293; font-size: 13.5px;">PKR {{ number_format((float) $tPrice) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted" style="font-size: 11.5px; font-weight: 600;">Double</span>
                                            <span class="fw-bold" style="color: #005293; font-size: 13.5px;">PKR {{ number_format((float) $dPrice) }}</span>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between gap-1 pt-2 border-top">
                                        <a href="{{ route('package.show', $package->id) }}"
                                            class="btn btn-sm btn-primary flex-grow-1 rounded-pill">
                                            <i class="mdi mdi-eye-outline me-1"></i> View
                                        </a>

                                        @if ((isCompanyUser() && companyCan('package_edit')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('package_edit')))
                                            <a href="{{ route('package.edit', $package->id) }}"
                                                class="btn btn-sm btn-outline-success rounded-circle" title="Edit">
                                                <i class="mdi mdi-pencil"></i>
                                            </a>
                                        @endif
                                        @if ((isCompanyUser() && companyCan('package_trash')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('package_trash')))
                                            <form action="{{ route('package.delete', $package->id) }}"
                                                method="POST" onsubmit="return confirm('Move to trash?')" class="m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Delete">
                                                    <i class="mdi mdi-delete-outline"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="card border-0 shadow-sm text-center py-5">
                                <p class="text-muted mb-0">No packages found.</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                <!-- TABLE VIEW (TOGGLEABLE) -->
                <div id="pkgTableView" class="card d-none">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="datatable" class="table table-bordered dt-responsive nowrap align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>S:NO</th>
                                        <th>Package Name</th>
                                        <th>Package Code</th>
                                        <th>Tier</th>
                                        <th>Maktab</th>
                                        <th>Days</th>
                                        <th>Price (PKR)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($packages as $package)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td><strong>{{ $package->name }}</strong></td>
                                            <td>{{ $package->code }}</td>
                                            <td>{{ $package->category ?? $package->package_type }}</td>
                                            <td>{{ $package->maktab }}</td>
                                            <td>{{ $package->days }}</td>
                                            <td>{{ number_format((float) (($package->maktab_c_quad_pkr > 0) ? $package->maktab_c_quad_pkr : (($package->maktab_a_quad_pkr > 0) ? $package->maktab_a_quad_pkr : ($package->package_amount ?? $package->adult_pkr ?? 0)))) }}</td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    @if ((isCompanyUser() && companyCan('package_edit')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('package_edit')))
                                                        <a href="{{ route('package.edit', $package->id) }}"
                                                            class="btn btn-sm btn-outline-success" title="Edit">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                    @endif

                                                    <a href="{{ route('package.show', $package->id) }}"
                                                        class="btn btn-sm btn-outline-primary" title="View">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>

                                                    @if ((isCompanyUser() && companyCan('package_trash')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('package_trash')))
                                                        <form action="{{ route('package.delete', $package->id) }}"
                                                            method="POST" onsubmit="return confirm('Move to trash?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No packages found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filterBtns = document.querySelectorAll('#tierFilters .pkg-filter-btn');
            const searchInput = document.getElementById('pkgSearchInput');
            const cardCols = document.querySelectorAll('.pkg-card-col');
            let currentTier = 'all';

            function applyFilters() {
                const q = (searchInput.value || '').toLowerCase().trim();
                cardCols.forEach(col => {
                    const tier = col.dataset.tier || '';
                    const text = col.dataset.search || '';
                    const matchTier = currentTier === 'all' || tier === currentTier;
                    const matchSearch = !q || text.includes(q);
                    col.style.display = (matchTier && matchSearch) ? '' : 'none';
                });
            }

            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentTier = this.dataset.tier;
                    applyFilters();
                });
            });

            searchInput.addEventListener('input', applyFilters);

            const btnCard = document.getElementById('btnCardView');
            const btnTable = document.getElementById('btnTableView');
            const cardsView = document.getElementById('pkgCardsView');
            const tableView = document.getElementById('pkgTableView');

            btnCard.addEventListener('click', function() {
                cardsView.classList.remove('d-none');
                tableView.classList.add('d-none');
                btnCard.classList.add('btn-primary', 'active');
                btnCard.classList.remove('btn-outline-secondary');
                btnTable.classList.remove('btn-primary', 'active');
                btnTable.classList.add('btn-outline-secondary');
            });

            btnTable.addEventListener('click', function() {
                tableView.classList.remove('d-none');
                cardsView.classList.add('d-none');
                btnTable.classList.add('btn-primary', 'active');
                btnTable.classList.remove('btn-outline-secondary');
                btnCard.classList.remove('btn-primary', 'active');
                btnCard.classList.add('btn-outline-secondary');
            });
        });
    </script>
@endsection
