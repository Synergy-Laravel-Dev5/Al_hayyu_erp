<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Al-Hayyu Munazzam</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-canvas: #F8FAFC;
            --card-bg: #FFFFFF;
            --brand-primary: #0F172A;
            --gold-accent: #D4AF37;
            --gold-dark: #B8860B;
            --emerald-accent: #10B981;
            --text-main: #0F172A;
            --text-muted: #64748B;
            --border-color: #E2E8F0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-canvas);
            background-image: 
                radial-gradient(at 0% 0%, rgba(212, 175, 55, 0.05) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(15, 23, 42, 0.04) 0px, transparent 50%);
            min-height: 100vh;
            color: var(--text-main);
            display: flex;
            flex-direction: column;
        }

        /* Top Navbar */
        .top-navbar {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            padding: 12px 32px;
        }

        .logo-box {
            height: 40px;
            width: auto;
            border-radius: 8px;
            background: #fff;
            padding: 2px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        }

        .brand-title {
            font-weight: 800;
            font-size: 1.05rem;
            color: var(--brand-primary);
            letter-spacing: -0.3px;
        }

        .brand-tag {
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--gold-dark);
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .date-chip {
            background: #F1F5F9;
            color: #475569;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
        }

        .btn-logout {
            background: #FFFFFF;
            color: #64748B;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 6px 16px;
            border-radius: 20px;
            border: 1px solid var(--border-color);
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: #FEF2F2;
            color: #EF4444;
            border-color: #FCA5A5;
        }

        /* Hero Section */
        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #FEF3C7;
            color: #92400E;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 4px 14px;
            border-radius: 20px;
            text-transform: uppercase;
            border: 1px solid #FDE68A;
        }

        .hero-heading {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--brand-primary);
            letter-spacing: -0.5px;
        }

        .hero-sub {
            color: var(--text-muted);
            font-size: 0.95rem;
            max-width: 480px;
            margin: 0 auto;
        }

        /* Sleek Compact Season Card */
        .season-card {
            background: var(--card-bg);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            max-width: 360px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }

        .season-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
            border-color: #CBD5E1;
        }

        .season-card.active-season {
            border-color: var(--gold-accent);
            box-shadow: 0 8px 20px rgba(212, 175, 55, 0.12);
        }

        .card-accent-bar {
            height: 4px;
            width: 100%;
            background: linear-gradient(90deg, var(--gold-accent) 0%, var(--brand-primary) 100%);
        }

        .card-inner {
            padding: 20px 22px;
        }

        .season-title {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--brand-primary);
            margin-bottom: 4px;
        }

        .season-year-badge {
            background: #F1F5F9;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 6px;
        }

        .status-badge-active {
            background: #ECFDF5;
            color: #047857;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
            border: 1px solid #A7F3D0;
        }

        .status-badge-default {
            background: #F8FAFC;
            color: #64748B;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
        }

        .season-desc {
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-top: 10px;
            margin-bottom: 18px;
            line-height: 1.45;
        }

        .btn-enter-workspace {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.85rem;
            height: 42px;
            border-radius: 10px;
            border: none;
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-enter-workspace:hover {
            background: linear-gradient(135deg, #1E293B 0%, #334155 100%);
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }

        .active-season .btn-enter-workspace {
            background: linear-gradient(135deg, #B8860B 0%, #9A6F06 100%);
        }

        .active-season .btn-enter-workspace:hover {
            background: linear-gradient(135deg, #D4AF37 0%, #B8860B 100%);
            box-shadow: 0 4px 12px rgba(184, 134, 11, 0.3);
        }
    </style>
</head>
<body>

    <!-- Top Navigation Header -->
    <header class="top-navbar">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu" class="logo-box" style="height: 50px; object-fit: contain;">
                <div>
                    <div class="brand-title">Al-Hayyu Munazzam PVT LTD</div>
                    <div class="brand-tag">Hajj Operations Portal</div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <div class="date-chip d-none d-sm-block">
                    <i class="far fa-calendar-alt me-1 text-warning"></i> {{ date('d M Y') }}
                </div>
                <a href="{{ route('account.logout') }}" class="btn btn-logout">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="container my-auto py-4">
        <!-- Hero Header -->
        <div class="text-center mb-4">
            <div class="hero-pill mb-2">
                <i class="fas fa-layer-group font-size-11"></i> Select Season Workspace
            </div>
            <h2 class="hero-heading">Welcome, {{ Auth::guard('account')->user()->name }}</h2>
            <p class="hero-sub">
                Select a Hajj season to access transactions, ledgers, and financial reports.
            </p>
        </div>

        <!-- Sleek Compact Cards Grid -->
        <div class="row g-3 justify-content-center">
            @forelse($seasons as $season)
                @php
                    $isActive = $season->is_active;
                @endphp
                <div class="col-sm-10 col-md-6 col-lg-4 col-xl-3">
                    <div class="season-card {{ $isActive ? 'active-season' : '' }}" style="cursor: pointer;" onclick="window.location.href='{{ route('account.set-season', $season->id) }}';">
                        <div class="card-accent-bar"></div>
                        <div class="card-inner text-center">
                            
                            <!-- Badges -->
                            <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                                <span class="season-year-badge">{{ $season->year }}</span>
                                @if($isActive)
                                    <span class="status-badge-active">
                                        <i class="fas fa-check-circle me-1"></i> Active Default
                                    </span>
                                @else
                                    <span class="status-badge-default">Configured</span>
                                @endif
                            </div>

                            <!-- Season Title -->
                            <h3 class="season-title">{{ $season->name }}</h3>

                            <!-- Short Description -->
                            <p class="season-desc">
                                Separate ledgers & automatic carry-forward balances.
                            </p>

                            <!-- Enter Action Button -->
                            <a href="{{ route('account.set-season', $season->id) }}" class="btn-enter-workspace">
                                <span>Enter Workspace</span>
                                <i class="fas fa-arrow-right font-size-11"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-md-6 text-center py-4">
                    <div class="p-4 bg-white rounded-4 border">
                        <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                        <h5>No Hajj Seasons Found</h5>
                        <p class="text-muted small mb-3">Please ask administrator to create a Hajj season.</p>
                        <a href="{{ route('account.dashboard') }}" class="btn btn-dark btn-sm rounded-pill px-4">
                            Enter Dashboard
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </main>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
