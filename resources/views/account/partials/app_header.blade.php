@php
    $accUser = Auth::guard('account')->user();
    $displayName = $accUser->name ?? 'Admin User';
    $seasonYear = session('selected_hajj_season_year', date('Y'));
    $pendingHgoRequestsCount = 0;
    if($accUser && $accUser->role_id == 1) {
        $pendingHgoRequestsCount = \Illuminate\Support\Facades\Cache::remember('pending_hgo_requests_count_' . $seasonYear, 30, function() use ($seasonYear) {
            return \App\Models\HgoHotelRequest::where('status', 'pending')->whereYear('created_at', $seasonYear)->count()
                + \App\Models\HgoTransportRequest::where('status', 'pending')->whereYear('created_at', $seasonYear)->count()
                + \App\Models\HgoFoodRequest::where('status', 'pending')->whereYear('created_at', $seasonYear)->count();
        });
    }
@endphp

<header id="page-topbar">
    <div class="navbar-header">
        <div class="d-flex align-items-center">
            <!-- Sidebar toggle button -->
            <button type="button" class="btn btn-sm px-3 font-size-16 header-item waves-effect" id="vertical-menu-btn">
                <i class="fa fa-fw fa-bars" style="color: #ffffff !important; font-size: 18px;"></i>
            </button>

            <!-- User / Title in Topbar -->
            <h5 class="text-white fw-bold mb-0 ms-2 d-none d-sm-inline-block" style="font-size: 16px; letter-spacing: 0.3px;">
                {{ $displayName }}
            </h5>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- Mobile Search toggle -->
            <div class="dropdown d-inline-block d-lg-none">
                <button type="button" class="btn header-item noti-icon waves-effect" id="page-header-search-dropdown"
                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="mdi mdi-magnify text-white"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0"
                    aria-labelledby="page-header-search-dropdown">
                    <form class="p-3">
                        <div class="form-group m-0">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search ..."
                                    aria-label="Recipient's username">
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit"><i class="mdi mdi-magnify"></i></button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Main ERP Button (Indigo Pill) --}}
            <a href="{{ route('dashboard') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm d-none d-sm-inline-flex align-items-center gap-1"
                style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid rgba(255,255,255,0.25); font-size: 13px;">
                <i class="bx bx-layout" style="font-size: 15px;"></i> Main ERP
            </a>

            {{-- App Panel Button (Blue Pill) --}}
            <a href="{{ route('app.login') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm d-none d-sm-inline-flex align-items-center gap-1"
                style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); border: none; font-size: 13px;">
                <i class="bx bx-window-alt" style="font-size: 15px;"></i> App Panel
            </a>

            {{-- Accounts Panel Button (Emerald Pill) --}}
            <a href="{{ route('account.home') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm d-inline-flex align-items-center gap-1"
                style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; font-size: 13px;">
                <i class="bx bx-spreadsheet" style="font-size: 15px;"></i> Accounts Panel
            </a>

            {{-- Chat & Chatbot System Button --}}
            <a href="{{ route('chat.index') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm d-inline-flex align-items-center gap-1"
                style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border: none; font-size: 13px;" title="Open Chat System">
                <i class="bx bx-bot" style="font-size: 16px;"></i> Chat & Bot
            </a>

            {{-- View HGO Request Button --}}
            @if($accUser)
                <a href="{{ route('account.hgo-requests.index') }}"
                    class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm d-none d-sm-inline-flex align-items-center gap-1"
                    style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); border: none; font-size: 13px;">
                    <i class="bx bx-paper-plane" style="font-size: 14px;"></i>
                    {{ $accUser->role_id == 1 ? 'View HGO Request' : 'HGO Request' }}
                    @if($accUser->role_id == 1 && $pendingHgoRequestsCount > 0)
                        <span class="badge bg-danger rounded-pill ms-1">{{ $pendingHgoRequestsCount }} New</span>
                    @endif
                </a>
            @endif

            {{-- Hajj Season Badge --}}
            @if(session('selected_hajj_season_name'))
                <span class="badge bg-warning text-dark font-size-12 px-2 py-1 rounded-pill d-none d-md-inline-block">
                    <i class="fas fa-calendar-alt me-1"></i> {{ session('selected_hajj_season_name') }}
                </span>
            @endif

            {{-- Notifications Bell --}}
            <div class="dropdown d-inline-block">
                <button type="button" class="btn header-item noti-icon waves-effect position-relative px-2" id="page-header-notifications-dropdown"
                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="bx bx-bell text-white" style="font-size: 20px;"></i>
                    @if($pendingHgoRequestsCount > 0)
                        <span class="badge bg-danger rounded-circle position-absolute"
                            style="top: 18px; right: 2px; font-size: 10px; min-width: 17px; height: 17px; display: inline-flex; align-items: center; justify-content: center; padding: 0 4px;">
                            {{ $pendingHgoRequestsCount > 99 ? '99+' : $pendingHgoRequestsCount }}
                        </span>
                    @endif
                </button>
            </div>

            {{-- User Profile Dropdown --}}
            <div class="dropdown d-inline-block ms-1">
                <button type="button" class="btn header-item waves-effect text-white d-flex align-items-center gap-1 px-2" id="page-header-user-dropdown"
                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="d-none d-xl-inline-block fw-semibold" style="font-size: 14px;">{{ $displayName }}</span>
                    <i class="mdi mdi-chevron-down" style="font-size: 16px;"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-2" style="border-radius: 10px; min-width: 180px;">
                    <div class="px-3 py-2 border-bottom bg-light">
                        <p class="mb-0 fw-bold text-dark font-size-13">{{ $displayName }}</p>
                        <small class="text-muted">{{ $accUser->email ?? '' }}</small>
                    </div>
                    <a class="dropdown-item py-2" href="{{ route('account.change.password') }}">
                        <i class="bx bx-lock font-size-16 align-middle me-2 text-primary"></i>
                        <span>Change Password</span>
                    </a>
                    <a class="dropdown-item py-2" href="{{ route('dashboard') }}">
                        <i class="bx bx-layout font-size-16 align-middle me-2 text-info"></i>
                        <span>Main ERP</span>
                    </a>
                    <div class="dropdown-divider my-1"></div>
                    <a class="dropdown-item py-2 text-danger" href="{{ route('account.logout') }}">
                        <i class="bx bx-power-off font-size-16 align-middle me-2 text-danger"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
