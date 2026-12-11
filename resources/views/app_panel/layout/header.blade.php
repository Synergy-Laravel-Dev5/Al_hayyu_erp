@php
    $appUser = Auth::guard('app_user')->user() ?? Auth::guard('tsl')->user();
    $userName = $appUser->name ?? 'App Admin';
@endphp

<!-- Topbar Start -->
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
                    <h5 class="mb-0">
                        {{ $userName }}
                    </h5>
                </li>
            </ul>

            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">

                {{-- Back to Main ERP Button --}}
                <li class="d-flex align-items-center me-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm" style="background: linear-gradient(135deg, #142132 0%, #1e3a8a 100%); border: none; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="mdi mdi-view-dashboard-outline" style="font-size: 15px;"></i> Main ERP
                    </a>
                </li>

                {{-- Accounts Panel Button --}}
                <li class="d-flex align-items-center me-2">
                    <a href="{{ route('account.login') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="mdi mdi-calculator-variant-outline" style="font-size: 15px;"></i> Accounts Panel
                    </a>
                </li>

                {{-- Dedicated Chat & Chatbot System Button --}}
                <li class="d-flex align-items-center me-3">
                    <a href="{{ route('chat.index') }}" class="btn btn-sm text-white fw-bold px-3 py-1 rounded-pill shadow-sm" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border: none; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;" title="Open Chat System">
                        <i class="mdi mdi-robot-happy-outline" style="font-size: 16px;"></i> Chat & Bot
                    </a>
                </li>

                <li class="dropdown notification-list topbar-dropdown">
                    <a class="nav-link dropdown-toggle nav-user me-0" data-bs-toggle="dropdown" href="#"
                        role="button" aria-haspopup="false" aria-expanded="false">
                        <img src="{{ asset('assets/images/users/user-5.jpg') }}" alt="user-image"
                            class="rounded-circle">
                        <span class="pro-user-name ms-1">
                            {{ $userName }}
                            <i class="mdi mdi-chevron-down"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end profile-dropdown ">
                        <!-- item-->
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0">Welcome !</h6>
                        </div>

                        <div class="dropdown-divider"></div>

                        <!-- item-->
                        <form action="{{ route('app.logout') }}" method="POST" style="display:inline;">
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
<!-- end Topbar -->

<!-- Left Sidebar Start -->
<div class="app-sidebar-menu">
    <div class="h-100" data-simplebar>

        <div id="sidebar-menu">

            <!-- LOGO -->
            <div class="logo-box text-center">
                <a class="logo logo-dark" href="{{ route('app.dashboard') }}">
                    <span class="logo-lg">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="Al-Afuw Munazzam" class="sidebar-logo-full">
                    </span>
                </a>
            </div>

            <ul id="side-menu" style="margin-top: 0;">

                <li class="menu-title">Menu</li>

                <li>
                    <a href="{{ route('app.dashboard') }}">
                        <i data-feather="home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @if(!$appUser || !$appUser->isHgo())
                <li>
                    <a href="#sidebarUserManagement" data-bs-toggle="collapse">
                        <i data-feather="users"></i>
                        <span>User Management</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="sidebarUserManagement">
                        <ul class="nav-second-level">
                            <li>
                                <a class="tp-link" href="{{ route('app.user.index') }}">Users</a>
                            </li>
                            <li>
                                <a class="tp-link" href="{{ route('app.hgo.index') }}">HGO</a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endif

                <li>
                    <a href="#sidebarPackageManagement" data-bs-toggle="collapse">
                        <i data-feather="package"></i>
                        <span>Packages</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="sidebarPackageManagement">
                        <ul class="nav-second-level">
                            <li>
                                <a class="tp-link" href="{{ route('app.hajj-package.index') }}">Hajj Packages</a>
                            </li>
                            <li>
                                <a class="tp-link" href="{{ route('app.umrah-package.index') }}">Umrah Packages</a>
                            </li>
                            <li>
                                <a class="tp-link" href="{{ route('app.domestic-package.index') }}">Domestic Packages</a>
                            </li>
                            <li>
                                <a class="tp-link" href="{{ route('app.international-package.index') }}">International Packages</a>
                            </li>
                            <li>
                                <a class="tp-link" href="{{ route('app.package-booking.index') }}">Package Bookings & Requests</a>
                            </li>
                        </ul>
                    </div>
                </li>

                @if(!$appUser || !$appUser->isHgo())
                <li>
                    <a class="tp-link" href="{{ route('app.visa-application.index') }}">
                        <i data-feather="file-text"></i>
                        <span>Visas</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.visa-country.index') }}">
                        <i data-feather="globe"></i>
                        <span>Visa Countries</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.hotel.index') }}">
                        <i data-feather="briefcase"></i>
                        <span>Hotels</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.meal-type.index') }}">
                        <i data-feather="coffee"></i>
                        <span>Meal Types</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.city.index') }}">
                        <i data-feather="map-pin"></i>
                        <span>Cities</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.hotel-booking.index') }}">
                        <i data-feather="calendar"></i>
                        <span>Hotel Bookings</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.transportation-route.index') }}">
                        <i data-feather="map"></i>
                        <span>Transportation Routes</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.tutorial.index') }}">
                        <i data-feather="video"></i>
                        <span>Tutorials</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.terms.edit') }}">
                        <i data-feather="file-text"></i>
                        <span>Terms & Conditions</span>
                    </a>
                </li>

                <li>
                    <a class="tp-link" href="{{ route('app.privacy.edit') }}">
                        <i data-feather="shield"></i>
                        <span>Privacy Policy</span>
                    </a>
                </li>
                @endif

            </ul>
        </div>
        <div class="clearfix"></div>

    </div>
</div>
