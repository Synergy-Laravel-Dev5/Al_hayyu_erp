@php
    $isCompany = isCompanyUser();
    if ($isCompany) {
        $comp = getAuthCompany();
        $displayName = $comp ? $comp->company_name ?? ($comp->name ?? 'Company User') : 'Company User';
    } else {
        $user = Auth::guard('web')->user() ?? Auth::guard('account')->user();
        $displayName = $user->name ?? 'Admin User';
    }
@endphp

<div class="topbar-custom">
    <div class="container-fluid">
        <div class="d-flex justify-content-between">
            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">
                <li>
                    <button class="button-toggle-menu nav-link">
                        <i data-feather="menu" class="noti-icon"></i>
                    </button>
                </li>
                <li class="d-none d-lg-block">
                    <div class="d-flex align-items-center">
                        <h5 class="mb-0">
                            {{ $displayName }}
                        </h5>
                        @if ($isCompany)
                            <span class="badge ms-2 px-2 py-1"
                                style="background: rgba(94, 158, 71, 0.25); border: 1px solid rgba(118, 184, 82, 0.55); color: #E2F5D8; font-size: 11px; font-weight: 600; border-radius: 999px;">
                                Cluster: Al-Hayyu Munazzam
                            </span>
                        @endif
                    </div>
                </li>
            </ul>

            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">

                {{-- App Panel Button --}}
                {{-- <li class="d-flex align-items-center me-2">
                    <a href="{{ route('app.login') }}"
                        class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm"
                        style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); border: none; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="mdi mdi-cellphone-link" style="font-size: 15px;"></i> App Panel
                    </a>
                </li> --}}

                {{-- Accounts Panel Button --}}
                {{-- <li class="d-flex align-items-center me-3">
                    <a href="{{ route('account.login') }}"
                        class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm"
                        style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="mdi mdi-calculator-variant-outline" style="font-size: 15px;"></i> Accounts Panel
                    </a>
                </li> --}}

                {{-- Notification Dropdown --}}
                @php
                    $unreadCount = getAuthUnreadNotificationsCount();
                    $recentNotifications = getAuthRecentNotifications(5);
                @endphp
                <li class="dropdown notification-list topbar-dropdown me-2">
                    <a class="nav-link dropdown-toggle position-relative d-flex align-items-center"
                        data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false"
                        aria-expanded="false" title="Notifications">
                        <i data-feather="bell" class="noti-icon" style="width: 20px; height: 20px;"></i>
                        @if ($unreadCount > 0)
                            <span class="badge bg-danger rounded-circle noti-icon-badge position-absolute"
                                style="top: 14px; right: 4px; font-size: 10px; min-width: 17px; height: 17px; display: inline-flex; align-items: center; justify-content: center; padding: 0 4px;">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-lg py-0 shadow-lg border-0"
                        style="min-width: 320px; max-width: 360px; border-radius: 12px; overflow: hidden;">
                        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="m-0 fs-14 fw-bold text-dark">
                                <i class="mdi mdi-bell-outline me-1"></i> Notifications
                                @if ($unreadCount > 0)
                                    <span class="badge bg-primary rounded-pill ms-1 fs-11">{{ $unreadCount }}
                                        New</span>
                                @endif
                            </h6>
                            @if ($unreadCount > 0)
                                <form action="{{ route('notifications.markAllRead') }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit"
                                        class="btn btn-link p-0 text-muted fs-12 text-decoration-none">
                                        Mark all as read
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="noti-scroll" style="max-height: 300px; overflow-y: auto;">
                            @forelse ($recentNotifications as $noti)
                                <a href="{{ route('notifications.read', $noti->id) }}"
                                    class="dropdown-item py-2 px-3 border-bottom d-flex align-items-start gap-2 {{ !$noti->is_read ? 'bg-light bg-opacity-50' : '' }}"
                                    style="white-space: normal;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                                        style="width: 32px; height: 32px; background: {{ $noti->type === 'success' ? '#dcfce7' : ($noti->type === 'danger' ? '#fee2e2' : ($noti->type === 'warning' ? '#fef3c7' : '#e0e7ff')) }}; color: {{ $noti->type === 'success' ? '#16a34a' : ($noti->type === 'danger' ? '#dc2626' : ($noti->type === 'warning' ? '#d97706' : '#4f46e5')) }}; font-size: 15px;">
                                        <i class="mdi {{ $noti->icon ?? 'mdi-bell' }}"></i>
                                    </div>
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <div class="d-flex justify-content-between align-items-baseline">
                                            <span class="fw-semibold text-dark fs-13 text-truncate d-inline-block"
                                                style="max-width: 160px;">{{ $noti->title }}</span>
                                            <small
                                                class="text-muted fs-11 ms-1 flex-shrink-0">{{ $noti->created_at->diffForHumans(null, true, true) }}</small>
                                        </div>
                                        <p class="mb-0 text-muted fs-12 text-truncate" style="line-height: 1.3;">
                                            {{ $noti->message }}</p>
                                    </div>
                                </a>
                            @empty
                                <div class="text-center py-4 px-3 text-muted">
                                    <i class="mdi mdi-bell-off-outline fs-24 d-block mb-1"></i>
                                    <span class="fs-13">No notifications right now</span>
                                </div>
                            @endforelse
                        </div>

                        <div class="text-center border-top p-2 bg-white">
                            <a href="{{ route('notifications.index') }}"
                                class="text-primary fw-semibold fs-13 d-block text-decoration-none">
                                View All Notifications <i class="mdi mdi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </li>

                <li class="dropdown notification-list topbar-dropdown">
                    <a class="nav-link dropdown-toggle nav-user me-0" data-bs-toggle="dropdown" href="#"
                        role="button" aria-haspopup="false" aria-expanded="false">
                        <span class="pro-user-name ms-1">
                            {{ $displayName }}
                            <i class="mdi mdi-chevron-down"></i>
                        </span>
                    </a>

                    <div class="dropdown-menu dropdown-menu-end profile-dropdown">

                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0">
                                Welcome {{ $displayName }}
                            </h6>
                        </div>

                        <div class="dropdown-divider"></div>

                        @unless ($isCompany)
                            <a href="{{ route('change.password') }}" class="dropdown-item notify-item">
                                <i class="mdi mdi-lock-reset fs-16 align-middle"></i>
                                <span>Change Password</span>
                            </a>
                        @endunless

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item notify-item border-0 bg-transparent">
                                <i class="mdi mdi-location-exit fs-16 align-middle"></i>
                                <span>Logout</span>
                            </button>
                        </form>

                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>
<div class="app-sidebar-menu">
    <div class="h-100" data-simplebar>
        <div id="sidebar-menu">
            @php
                $hasCompanyLogo = $isCompany && isset($comp) && $comp && $comp->company_logo;
                $sidebarLogo = $hasCompanyLogo
                    ? getMediaUrl($comp->company_logo, 'assets/images/al_hayyu_white_text.png')
                    : asset('assets/images/al_hayyu_white_text.png');
                $sidebarLogoAlt = ($isCompany && isset($displayName)) ? $displayName : 'Al-Hayyu Munazzam';
            @endphp
            <div class="logo-box text-center">
                <a class="logo logo-dark" href="{{ route('dashboard') }}">
                    <span class="logo-lg {{ $hasCompanyLogo ? 'company-logo-pill' : '' }}">
                        <img src="{{ $sidebarLogo }}" alt="{{ $sidebarLogoAlt }}"
                            class="{{ $hasCompanyLogo ? 'company-sidebar-logo' : 'sidebar-logo-full' }}">
                    </span>
                </a>
            </div>
            <ul id="side-menu" style="margin-top: 0;">
                <li class="menu-title">Menu</li>
                <li class="{{ request()->routeIs('dashboard') ? 'menuitem-active' : '' }}">
                    <a href="{{ route('dashboard') }}"
                        class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i data-feather="home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                @php
                    $isWebAuth = auth('web')->check();
                    $webUser = $isWebAuth ? auth('web')->user() : null;
                    $canMenu = function (string $perm, bool $companyDefault = false) use ($isWebAuth, $webUser, $isCompany): bool {
                        if ($isWebAuth && $webUser) {
                            return $webUser->can($perm);
                        }
                        if ($isCompany) {
                            return $companyDefault ? true : companyCan($perm);
                        }
                        return false;
                    };
                @endphp

                @if ($isWebAuth && $webUser && ($webUser->can('role_view') || $webUser->can('user_view') || $webUser->can('user_activity_view')))
                    @php
                        $isUserMgmtActive = request()->routeIs('role.*', 'user.*', 'user_activity.*');
                    @endphp
                    <li class="{{ $isUserMgmtActive ? 'menuitem-active' : '' }}">
                        <a href="#sidebarUserManagement" data-bs-toggle="collapse"
                            class="{{ $isUserMgmtActive ? 'active' : '' }}"
                            aria-expanded="{{ $isUserMgmtActive ? 'true' : 'false' }}">
                            <i data-feather="users"></i>
                            <span>User Management</span>
                            <span class="menu-arrow"></span>
                        </a>

                        <div class="collapse {{ $isUserMgmtActive ? 'show' : '' }}" id="sidebarUserManagement">
                            <ul class="nav-second-level">

                                @if ($webUser->can('role_view'))
                                    <li class="{{ request()->routeIs('role.*') ? 'menuitem-active' : '' }}">
                                        <a class="tp-link {{ request()->routeIs('role.*') ? 'active' : '' }}"
                                            href="{{ route('role.index') }}">
                                            <i data-feather="shield"></i>
                                            <span>Role</span>
                                        </a>
                                    </li>
                                @endif

                                @if ($webUser->can('user_view'))
                                    <li class="{{ request()->routeIs('user.*') ? 'menuitem-active' : '' }}">
                                        <a class="tp-link {{ request()->routeIs('user.*') ? 'active' : '' }}"
                                            href="{{ route('user.index') }}">
                                            <i data-feather="user"></i>
                                            <span>User</span>
                                        </a>
                                    </li>
                                @endif
                                @if ($webUser->can('user_activity_view'))
                                    <li class="{{ request()->routeIs('user_activity.*') ? 'menuitem-active' : '' }}">
                                        <a class="tp-link {{ request()->routeIs('user_activity.*') ? 'active' : '' }}"
                                            href="{{ route('user_activity.index') }}">
                                            <i data-feather="activity"></i>
                                            <span>User Activity</span>
                                        </a>
                                    </li>
                                @endif

                            </ul>
                        </div>
                    </li>
                @endif

                @if ($canMenu('company_view', true))
                    <li class="{{ request()->routeIs('company.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('company.index') }}"
                            class="{{ request()->routeIs('company.*') ? 'active' : '' }}">
                            <i data-feather="briefcase"></i>
                            <span>{{ $isCompany ? 'My Company' : 'Companies' }}</span>
                        </a>
                    </li>
                @endif

                @if ($canMenu('client_view', true))
                    <li class="{{ request()->routeIs('client.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('client.index') }}"
                            class="{{ request()->routeIs('client.*') ? 'active' : '' }}">
                            <i data-feather="user-check"></i>
                            <span>Clients</span>
                        </a>
                    </li>
                @endif

                @php
                    $showPkgMgmt = $canMenu('package_view')
                        || $canMenu('hotel_view')
                        || $canMenu('airline_view')
                        || $canMenu('flight_view')
                        || $canMenu('train_view')
                        || $canMenu('vehicle_view')
                        || $canMenu('route_view')
                        || $canMenu('travel_route_view');
                    $isPkgMgmtActive = request()->routeIs(
                        'package.*',
                        'hotel.*',
                        'airline.*',
                        'flight.*',
                        'train.*',
                        'vehicle.*',
                        'route.*',
                        'travel-route.*',
                        'training-session.*',
                        'city.*',
                    );
                @endphp
                @if ($showPkgMgmt)
                <li class="{{ $isPkgMgmtActive ? 'menuitem-active' : '' }}">
                    <a href="#sidebarPackageManagement" data-bs-toggle="collapse"
                        class="{{ $isPkgMgmtActive ? 'active' : '' }}"
                        aria-expanded="{{ $isPkgMgmtActive ? 'true' : 'false' }}">
                        <i data-feather="package"></i>
                        <span>Package Management</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse {{ $isPkgMgmtActive ? 'show' : '' }}" id="sidebarPackageManagement">
                        <ul class="nav-second-level">
                            @if ($canMenu('package_view'))
                                <li
                                    class="{{ request()->routeIs('package.index', 'package.create', 'package.edit', 'package.show') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('package.index', 'package.create', 'package.edit', 'package.show') ? 'active' : '' }}"
                                        href="{{ route('package.index') }}">
                                        <i data-feather="package"></i>
                                        <span>Packages</span>
                                    </a>
                                </li>
                            @endif
                            {{-- <li class="{{ request()->routeIs('package.report') ? 'menuitem-active' : '' }}">
                                <a class="tp-link {{ request()->routeIs('package.report') ? 'active' : '' }}"
                                    href="{{ route('package.report') }}">
                                    <i data-feather="file-text"></i>
                                    <span>Package Report</span>
                                </a>
                            </li> --}}
                            @if (($isCompany && companyCan('hotel_view')) || (auth('web')->check() && auth('web')->user()->can('hotel_view')))
                                <li class="{{ request()->routeIs('hotel.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('hotel.*') ? 'active' : '' }}"
                                        href="{{ route('hotel.index') }}">
                                        <i data-feather="home"></i>
                                        <span>Hotels</span>
                                    </a>
                                </li>
                            @endif
                            <li class="{{ request()->routeIs('city.*') ? 'menuitem-active' : '' }}">
                                <a class="tp-link {{ request()->routeIs('city.*') ? 'active' : '' }}"
                                    href="{{ route('city.index') }}">
                                    <i data-feather="globe"></i>
                                    <span>Cities</span>
                                </a>
                            </li>
                            @if (($isCompany && companyCan('airline_view')) || (auth('web')->check() && auth('web')->user()->can('airline_view')))
                                <li class="{{ request()->routeIs('airline.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('airline.*') ? 'active' : '' }}"
                                        href="{{ route('airline.index') }}">
                                        <i data-feather="send"></i>
                                        <span>Airlines</span>
                                    </a>
                                </li>
                            @endif
                            @if (($isCompany && companyCan('flight_view')) || (auth('web')->check() && auth('web')->user()->can('flight_view')))
                                <li class="{{ request()->routeIs('flight.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('flight.*') ? 'active' : '' }}"
                                        href="{{ route('flight.index') }}">
                                        <i data-feather="navigation"></i>
                                        <span>Flights</span>
                                    </a>
                                </li>
                            @endif
                            @if (($isCompany && companyCan('train_view')) || (auth('web')->check() && auth('web')->user()->can('train_view')))
                                <li class="{{ request()->routeIs('train.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('train.*') ? 'active' : '' }}"
                                        href="{{ route('train.index') }}">
                                        <i data-feather="terminal"></i>
                                        <span>Trains</span>
                                    </a>
                                </li>
                            @endif
                            @if (($isCompany && companyCan('vehicle_view')) || (auth('web')->check() && auth('web')->user()->can('vehicle_view')))
                                <li class="{{ request()->routeIs('vehicle.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('vehicle.*') ? 'active' : '' }}"
                                        href="{{ route('vehicle.index') }}">
                                        <i data-feather="truck"></i>
                                        <span>Vehicles</span>
                                    </a>
                                </li>
                            @endif
                            @if (($isCompany && companyCan('route_view')) || (auth('web')->check() && auth('web')->user()->can('route_view')))
                                <li class="{{ request()->routeIs('route.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('route.*') ? 'active' : '' }}"
                                        href="{{ route('route.index') }}">
                                        <i data-feather="map-pin"></i>
                                        <span>Routes</span>
                                    </a>
                                </li>
                            @endif
                            @if (($isCompany && companyCan('travel_route_view')) || (auth('web')->check() && auth('web')->user()->can('travel_route_view')))
                                <li class="{{ request()->routeIs('travel-route.*') ? 'menuitem-active' : '' }}">
                                    <a class="tp-link {{ request()->routeIs('travel-route.*') ? 'active' : '' }}"
                                        href="{{ route('travel-route.index') }}">
                                        <i data-feather="map"></i>
                                        <span>Travel Routes</span>
                                    </a>
                                </li>
                            @endif
                            <li class="{{ request()->routeIs('training-session.*') ? 'menuitem-active' : '' }}">
                                <a class="tp-link {{ request()->routeIs('training-session.*') ? 'active' : '' }}"
                                    href="{{ route('training-session.index') }}">
                                    <i data-feather="book-open"></i>
                                    <span>Training Sessions</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif
                @if ($canMenu('booking_view'))
                    <li class="{{ request()->routeIs('booking.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('booking.index') }}"
                            class="{{ request()->routeIs('booking.*') ? 'active' : '' }}">
                            <i data-feather="calendar"></i>
                            <span>Booking</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('care_of_report_view', true))
                    <li class="{{ request()->routeIs('report.care-of-person*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.care-of-person') }}"
                            class="{{ request()->routeIs('report.care-of-person*') ? 'active' : '' }}">
                            <i data-feather="users"></i>
                            <span>Care of Persons Report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('person_report_view', true))
                    <li class="{{ request()->routeIs('report.person*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.person') }}"
                            class="{{ request()->routeIs('report.person*') ? 'active' : '' }}">
                            <i data-feather="user-check"></i>
                            <span>Person Report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('flight_report_view', true))
                    <li class="{{ request()->routeIs('report.flight*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.flight') }}"
                            class="{{ request()->routeIs('report.flight*') ? 'active' : '' }}">
                            <i data-feather="navigation"></i>
                            <span>Flight Report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('rooming_list_report_view', true))
                    <li class="{{ request()->routeIs('report.rooming-list*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.rooming-list') }}"
                            class="{{ request()->routeIs('report.rooming-list*') ? 'active' : '' }}">
                            <i data-feather="grid"></i>
                            <span>Room Allocation Report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('bus_assignment_view', true))
                    <li class="{{ request()->routeIs('transport.bus-assignment*', 'report.bus-assignment*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('transport.bus-assignment') }}"
                            class="{{ request()->routeIs('transport.bus-assignment*', 'report.bus-assignment*') ? 'active' : '' }}">
                            <i data-feather="truck"></i>
                            <span>Bus Assignment & Manifest</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('check_in_report_view', true))
                    <li class="{{ request()->routeIs('report.check-in*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.check-in') }}"
                            class="{{ request()->routeIs('report.check-in*') ? 'active' : '' }}">
                            <i data-feather="check-square"></i>
                            <span>Check-In Report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('hotel_person_report_view', true))
                    <li class="{{ request()->routeIs('report.hotel-person*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.hotel-person') }}"
                            class="{{ request()->routeIs('report.hotel-person*') ? 'active' : '' }}">
                            <i data-feather="home"></i>
                            <span>Hotel Person Report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('maktab_report_view', true))
                    <li class="{{ request()->routeIs('report.maktab*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('report.maktab') }}"
                            class="{{ request()->routeIs('report.maktab*') ? 'active' : '' }}">
                            <i data-feather="layers"></i>
                            <span>Maktab - report</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('arrival_group_view'))
                    <li class="{{ request()->routeIs('arrival-group.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('arrival-group.index') }}"
                            class="{{ request()->routeIs('arrival-group.*') ? 'active' : '' }}">
                            <i data-feather="arrow-down-left"></i>
                            <span>Arrival Groups</span>
                        </a>
                    </li>
                @endif
                @if ($canMenu('departure_group_view'))
                    <li class="{{ request()->routeIs('departure-group.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('departure-group.index') }}"
                            class="{{ request()->routeIs('departure-group.*') ? 'active' : '' }}">
                            <i data-feather="arrow-up-right"></i>
                            <span>Departure Groups</span>
                        </a>
                    </li>
                @endif

                @if ($canMenu('client_Transactions_view'))
                    <li
                        class="{{ request()->routeIs('transaction.index', 'transaction.create', 'transaction.edit', 'transaction.show') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('transaction.index') }}"
                            class="{{ request()->routeIs('transaction.index', 'transaction.create', 'transaction.edit', 'transaction.show') ? 'active' : '' }}">
                            <i data-feather="list"></i>
                            <span>Transactions</span>
                        </a>
                    </li>
                @endif

                @if ($canMenu('ledger_filter_view'))
                    <li class="{{ request()->routeIs('transaction.ledger.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('transaction.ledger.filter') }}"
                            class="{{ request()->routeIs('transaction.ledger.*') ? 'active' : '' }}">
                            <i data-feather="filter"></i>
                            <span>Client Ledger Filter</span>
                        </a>
                    </li>

                    <li class="{{ request()->routeIs('transaction.company-ledger.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('transaction.company-ledger.filter') }}"
                            class="{{ request()->routeIs('transaction.company-ledger.*') ? 'active' : '' }}">
                            <i data-feather="filter"></i>
                            <span>Company Ledger Filter</span>
                        </a>
                    </li>
                @endif

                @unless ($isCompany)
                    @if (auth('web')->check() && auth('web')->user()->can('expense_view'))
                        <li
                            class="{{ request()->routeIs('expense.index', 'expense.create', 'expense.edit', 'expense.trash') ? 'menuitem-active' : '' }}">
                            <a href="{{ route('expense.index') }}"
                                class="{{ request()->routeIs('expense.index', 'expense.create', 'expense.edit', 'expense.trash') ? 'active' : '' }}">
                                <i data-feather="dollar-sign"></i>
                                <span>Add Expense</span>
                            </a>
                        </li>
                    @endif
                    @if (auth('web')->check() && auth('web')->user()->can('expense_transaction_view'))
                        <li
                            class="{{ request()->routeIs('expense.transaction.index', 'expense.transaction.create', 'expense.transaction.edit') ? 'menuitem-active' : '' }}">
                            <a href="{{ route('expense.transaction.index') }}"
                                class="{{ request()->routeIs('expense.transaction.index', 'expense.transaction.create', 'expense.transaction.edit') ? 'active' : '' }}">
                                <i data-feather="credit-card"></i>
                                <span>Expense Transactions</span>
                            </a>
                        </li>
                    @endif
                    @if ($canMenu('expense_view') || $canMenu('expense_transaction_view'))
                        <li class="{{ request()->routeIs('expense.transaction.report.*') ? 'menuitem-active' : '' }}">
                            <a href="{{ route('expense.transaction.report.filter') }}"
                                class="{{ request()->routeIs('expense.transaction.report.*') ? 'active' : '' }}">
                                <i data-feather="filter"></i>
                                <span>Expense Filter</span>
                            </a>
                        </li>
                    @endif
                @endunless

                {{-- @unless ($isCompany)
                    <li class="{{ request()->routeIs('user_activity.*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('user_activity.index') }}" class="{{ request()->routeIs('user_activity.*') ? 'active' : '' }}">
                            <i data-feather="activity"></i>
                            <span>Activity Logs</span>
                        </a>
                    </li>
                @endunless --}}
            </ul>
        </div>
        <div class="clearfix"></div>
    </div>
</div>
