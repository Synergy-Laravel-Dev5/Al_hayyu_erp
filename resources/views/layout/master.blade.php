<!DOCTYPE html>
<html lang="en">

<meta http-equiv="content-type" content="text/html;charset=UTF-8" />

<head>

    <meta charset="utf-8" />
    <title>Dashboard | Al-Hayyu Munazzam</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="A fully featured admin theme which can be used to build , CMS, etc." />
    <meta name="author" content="Zoyothemes" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />

    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">

    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" id="app-style" />

    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/libs/datatables.net-bs5/css/dataTables.bootstrap5.min.css') }}" rel="stylesheet"
        type="text/css" />
    <link href="{{ asset('assets/libs/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css') }}" rel="stylesheet"
        type="text/css" />
    <link href="{{ asset('assets/libs/datatables.net-keytable-bs5/css/keyTable.bootstrap5.min.css') }}" rel="stylesheet"
        type="text/css" />
    <link href="{{ asset('assets/libs/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css') }}"
        rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/libs/datatables.net-select-bs5/css/select.bootstrap5.min.css') }}" rel="stylesheet"
        type="text/css" />

    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" id="app-style" />

    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        /* ══ Al-Hayyu Brand Theme: Royal Blue (#005293) + Brand Green (#5E9E47) ══ */
        :root {
            --ah-blue-dark: #00264D;
            --ah-blue: #005293;
            --ah-green: #5E9E47;
            --ah-green-light: #76B85C;
        }

        /* ══ Header / Topbar Styling (Aligned 76px Height) ══ */
        .topbar-custom {
            height: 76px !important;
            min-height: 76px !important;
            background: linear-gradient(90deg, var(--ah-blue-dark) 0%, var(--ah-blue) 65%, #0062B0 100%) !important;
            border-bottom: 2px solid var(--ah-green) !important;
            box-shadow: 0 4px 18px rgba(0, 38, 77, 0.18) !important;
        }

        .topbar-custom .nav-link,
        .topbar-custom .button-toggle-menu {
            color: #E2E8F0 !important;
        }

        .topbar-custom .nav-link:hover,
        .topbar-custom .button-toggle-menu:hover {
            color: #FFFFFF !important;
        }

        /* ══ Sidebar Container & Logo Box (Exact Header Color + 76px Height) ══ */
        .app-sidebar-menu,
        .app-sidebar-menu .h-100,
        .app-sidebar-menu .simplebar-wrapper,
        .app-sidebar-menu .simplebar-content-wrapper,
        #sidebar-menu {
            background: linear-gradient(180deg, var(--ah-blue-dark) 0%, #003566 60%, var(--ah-blue-dark) 100%) !important;
        }

        #sidebar-menu {
            margin-top: 0 !important;
            padding-top: 10px !important;
        }

        /* ══ Sleek Custom Sidebar Scrollbar ══ */
        .app-sidebar-menu ::-webkit-scrollbar {
            width: 5px !important;
        }

        .app-sidebar-menu ::-webkit-scrollbar-track {
            background: transparent !important;
        }

        .app-sidebar-menu ::-webkit-scrollbar-thumb {
            background: rgba(94, 158, 71, 0.35) !important;
            border-radius: 10px !important;
        }

        .app-sidebar-menu ::-webkit-scrollbar-thumb:hover {
            background: rgba(94, 158, 71, 0.75) !important;
        }

        .app-sidebar-menu * {
            scrollbar-width: thin;
            scrollbar-color: rgba(94, 158, 71, 0.35) transparent;
        }

        .app-sidebar-menu {
            border-right: 2px solid var(--ah-green) !important;
            box-shadow: 4px 0 24px rgba(0, 20, 45, 0.22) !important;
        }

        .app-sidebar-menu .logo-box {
            height: 96px !important;
            min-height: 76px !important;
            background: var(--ah-blue-dark) !important;
            border-bottom: 2px solid var(--ah-green) !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 8px 14px !important;
        }

        .app-sidebar-menu .logo-box a.logo {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: transparent !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }

        .app-sidebar-menu .logo-box img {
            max-height: 50px !important;
            width: auto !important;
            filter: none !important;
        }

        .app-sidebar-menu .menu-title {
            color: #93C5FD !important;
            font-weight: 700 !important;
            font-size: 11px !important;
            letter-spacing: 0.1em !important;
            text-transform: uppercase !important;
            margin-top: 12px !important;
        }

        /* ══ Sidebar Links (Single Line, Crisp White on Dark) ══ */
        #sidebar-menu > ul > li > a {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            color: #E2E8F0 !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            margin: 3px 8px !important;
            padding: 9px 12px !important;
            border-radius: 10px !important;
            transition: all 0.2s ease !important;
        }

        #sidebar-menu > ul > li > a span {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        #sidebar-menu > ul > li > a svg,
        #sidebar-menu > ul > li > a i {
            flex-shrink: 0 !important;
            color: #7DD3FC !important;
            stroke: #7DD3FC !important;
            transition: all 0.2s ease !important;
        }

        #sidebar-menu > ul > li > a:hover,
        #sidebar-menu > ul > li > a:focus {
            background: linear-gradient(135deg, rgba(94, 158, 71, 0.9) 0%, rgba(0, 82, 147, 0.9) 100%) !important;
            color: #FFFFFF !important;
            transform: translateX(4px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25) !important;
        }

        #sidebar-menu > ul > li > a:hover svg,
        #sidebar-menu > ul > li > a:hover i {
            color: #FFFFFF !important;
            stroke: #FFFFFF !important;
        }

        #sidebar-menu > ul > li > a.active,
        #sidebar-menu > ul > li.mm-active > a {
            background: linear-gradient(135deg, var(--ah-green) 0%, var(--ah-blue) 100%) !important;
            color: #FFFFFF !important;
            font-weight: 600 !important;
            box-shadow: 0 6px 18px rgba(94, 158, 71, 0.38) !important;
        }

        #sidebar-menu > ul > li > a.active svg,
        #sidebar-menu > ul > li > a.active i,
        #sidebar-menu > ul > li.mm-active > a svg,
        #sidebar-menu > ul > li.mm-active > a i {
            color: #FFFFFF !important;
            stroke: #FFFFFF !important;
        }

        /* ══ Sidebar Sub-menu Links ══ */
        #sidebar-menu ul li ul.nav-second-level li a {
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            color: #CBD5E1 !important;
            font-size: 13px !important;
            margin: 2px 10px 2px 18px !important;
            padding: 7px 12px !important;
            border-radius: 8px !important;
            transition: all 0.2s ease !important;
        }

        #sidebar-menu ul li ul.nav-second-level li a svg,
        #sidebar-menu ul li ul.nav-second-level li a i {
            width: 15px !important;
            height: 15px !important;
            font-size: 15px !important;
            flex-shrink: 0 !important;
            color: #7DD3FC !important;
            stroke: #7DD3FC !important;
            transition: all 0.2s ease !important;
        }

        #sidebar-menu ul li ul.nav-second-level li a:hover,
        #sidebar-menu ul li ul.nav-second-level li a.active,
        #sidebar-menu ul li ul.nav-second-level li.mm-active > a {
            color: #FFFFFF !important;
            background: rgba(94, 158, 71, 0.28) !important;
            border-left: 3px solid var(--ah-green-light) !important;
            font-weight: 600 !important;
            transform: translateX(3px);
        }

        #sidebar-menu ul li ul.nav-second-level li a:hover svg,
        #sidebar-menu ul li ul.nav-second-level li a:hover i,
        #sidebar-menu ul li ul.nav-second-level li a.active svg,
        #sidebar-menu ul li ul.nav-second-level li a.active i,
        #sidebar-menu ul li ul.nav-second-level li.mm-active > a svg,
        #sidebar-menu ul li ul.nav-second-level li.mm-active > a i {
            color: #86EFAC !important;
            stroke: #86EFAC !important;
        }

        /* ══ Global Primary Buttons & Cards ══ */
        .btn-primary {
            background: linear-gradient(135deg, var(--ah-blue) 0%, var(--ah-green) 100%) !important;
            border: none !important;
            color: #FFFFFF !important;
            box-shadow: 0 4px 12px rgba(0, 82, 147, 0.24) !important;
            transition: transform 0.18s ease, box-shadow 0.2s ease, filter 0.2s ease !important;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(94, 158, 71, 0.32) !important;
            filter: brightness(1.06);
        }

        .card {
            border-radius: 14px !important;
            border: 1px solid rgba(0, 82, 147, 0.08) !important;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04) !important;
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background: linear-gradient(135deg, #003D73 0%, #4E8A39 100%) !important;
            border-color: #003D73 !important;
            color: #ffffff !important;
        }

        /* ══ Clean Global Select2 Styling ══ */
        .select2-container .select2-selection--single {
            height: 42px !important;
            border: 1px solid #ced4da !important;
            border-radius: 8px !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 12px !important;
            position: relative !important;
        }

        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 40px !important;
            padding-left: 0 !important;
            padding-right: 36px !important;
            color: #1e293b !important;
            width: 100%;
            display: block !important;
        }

        .select2-container .select2-selection--single .select2-selection__clear {
            position: absolute !important;
            right: 26px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 16px !important;
            color: #64748b !important;
            margin-right: 0 !important;
        }

        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
            right: 8px !important;
            top: 1px !important;
        }
        .topbar-custom .nav-link,
        .topbar-custom h5,
        .topbar-custom .noti-icon,
        .topbar-custom .pro-user-name {
            color: #ffffff !important;
        }
        .topbar-custom .button-toggle-menu svg,
        .topbar-custom .button-toggle-menu i {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }
        .topbar-custom .topbar-search input {
            background-color: rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
        }
        .topbar-custom .topbar-search input::placeholder {
            color: rgba(255, 255, 255, 0.7) !important;
        }
        .topbar-custom .topbar-search i {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* ══ Sidebar Hover, Active Tab & Click Styling with #142132 ══ */
        #sidebar-menu ul li a:hover,
        #sidebar-menu ul li a:focus,
        #sidebar-menu ul li a:active,
        #sidebar-menu ul li a.active,
        #sidebar-menu ul li.menuitem-active > a {
            background-color: #142132 !important;
            color: #ffffff !important;
            border-radius: 8px;
        }
        #sidebar-menu ul li a:hover i,
        #sidebar-menu ul li a:hover svg,
        #sidebar-menu ul li a:focus i,
        #sidebar-menu ul li a:focus svg,
        #sidebar-menu ul li a.active i,
        #sidebar-menu ul li a.active svg,
        #sidebar-menu ul li.menuitem-active > a i,
        #sidebar-menu ul li.menuitem-active > a svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }
        .nav-second-level li a:hover,
        .nav-second-level li a:focus,
        .nav-second-level li.menuitem-active > a,
        .nav-second-level li a.active {
            background-color: #142132 !important;
            color: #ffffff !important;
            border-radius: 6px;
        }
        .nav-second-level li a:hover i,
        .nav-second-level li a:hover svg,
        .nav-second-level li.menuitem-active > a i,
        .nav-second-level li.menuitem-active > a svg,
        .nav-second-level li a.active i,
        .nav-second-level li a.active svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }

        /* ══ Header / Topbar Styling with #142132 ══ */
        .topbar-custom {
            background-color: #142132 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            position: fixed !important;
            left: 260px !important;
            top: 0 !important;
            right: 0 !important;
            height: 70px !important;
            z-index: 998 !important;
        }

        /* ══ Fixed Logo Box strictly at top-left ══ */
        .logo-box {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 260px !important;
            height: 95px !important;
            background: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 5px 15px !important;
            border-bottom: 1px solid #e2e8f0 !important;
            z-index: 1000 !important;
        }
        .logo-box a,
        .logo-box .logo,
        .logo-box .logo-lg {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            height: 100% !important;
            text-align: center !important;
        }
        .logo-box img,
        .logo-box img.sidebar-logo-full {
            height: 85px !important;
            max-height: 85px !important;
            max-width: 220px !important;
            width: auto !important;
            object-fit: contain !important;
            display: block !important;
            margin: 0 auto !important;
        }
        .logo-box .company-logo-pill {
            background: #ffffff !important;
            border-radius: 12px !important;
            padding: 6px 14px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22) !important;
            border: 1.5px solid rgba(255, 255, 255, 0.35) !important;
            max-height: 68px !important;
            height: auto !important;
            width: auto !important;
            max-width: 215px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .logo-box img.company-sidebar-logo {
            height: auto !important;
            max-height: 54px !important;
            max-width: 185px !important;
            width: auto !important;
            object-fit: contain !important;
            border-radius: 6px !important;
            display: block !important;
            margin: 0 auto !important;
        }

        /* ══ Left Sidebar Menu ══ */
        .app-sidebar-menu {
            width: 260px !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            bottom: 0 !important;
            height: 100vh !important;
            max-height: 100vh !important;
            padding-top: 95px !important;
            background: #ffffff !important;
            z-index: 999 !important;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05) !important;
            overflow: hidden !important;
            transition: all 0.25s ease !important;
        }
        .app-sidebar-menu .h-100,
        .app-sidebar-menu [data-simplebar] {
            height: 100% !important;
            max-height: calc(100vh - 95px) !important;
        }
        .app-sidebar-menu .simplebar-wrapper,
        .app-sidebar-menu .simplebar-mask,
        .app-sidebar-menu .simplebar-offset,
        .app-sidebar-menu .simplebar-content-wrapper {
            height: 100% !important;
            max-height: calc(100vh - 95px) !important;
        }
        .app-sidebar-menu .simplebar-content-wrapper {
            overflow-y: auto !important;
            scrollbar-width: thin !important;
        }
        .app-sidebar-menu #sidebar-menu {
            padding: 8px 10px 40px 10px !important;
            margin-top: 0 !important;
        }
        .app-sidebar-menu #side-menu {
            margin-top: 0 !important;
            padding: 0 !important;
        }
        .app-sidebar-menu #side-menu .menu-title {
            padding: 8px 15px 4px 15px !important;
            margin: 0 !important;
        }
        .app-sidebar-menu .simplebar-content-wrapper::-webkit-scrollbar {
            width: 5px;
        }
        .app-sidebar-menu .simplebar-content-wrapper::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.15);
            border-radius: 4px;
        }

        /* ══ Sidebar Collapsed State ══ */
        body[data-sidebar="hidden"] .logo-box {
            left: -260px !important;
            display: none !important;
        }
        body[data-sidebar="hidden"] .app-sidebar-menu {
            left: -260px !important;
            width: 0 !important;
        }
        body[data-sidebar="hidden"] .topbar-custom {
            left: 0 !important;
        }
        /* ══ Global Automatic Uppercase for Tables, Form Inputs, and Data Displays ══ */
        .table td,
        .table th,
        .dataTable td,
        .dataTable th,
        table td,
        input[type="text"]:not(.keep-case),
        input[type="search"]:not(.keep-case),
        textarea:not(.keep-case) {
            text-transform: uppercase;
        }
    </style>

</head>

<body data-menu-color="light" data-sidebar="default">
    <div id="app-layout">


        @include('layout.header')

        @yield('content')

        @include('layout.footer')

        <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
        <script src="{{ asset('assets/libs/node-waves/waves.min.js') }}"></script>
        <script src="{{ asset('assets/libs/waypoints/lib/jquery.waypoints.min.js') }}"></script>
        <script src="{{ asset('assets/libs/jquery.counterup/jquery.counterup.min.js') }}"></script>
        <script src="{{ asset('assets/libs/feather-icons/feather.min.js') }}"></script>
        <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/libs/datatables.net-bs5/js/dataTables.bootstrap5.min.js') }}"></script>
        <script src="{{ asset('assets/libs/datatables.net-buttons/js/dataTables.buttons.min.js') }}"></script>
        <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
        <script src="{{ asset('assets/libs/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js') }}"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>

        <script src="{{ asset('assets/apexcharts.com/samples/assets/stock-prices.js') }}"></script>

        <script src="{{ asset('assets/js/pages/crm-dashboard.init.js') }}"></script>

        <script src="{{ asset('assets/js/app.js') }}"></script>

        <script src="{{ asset('assets/js/pages/datatable.init.js') }}"></script>

        <script>
            document.addEventListener("DOMContentLoaded", function() {
                if (typeof feather !== "undefined") {
                    feather.replace();
                }
            });

            // Global Pakistani CNIC Formatter (13302-4727133-0 / XXXXX-XXXXXXX-X)
            function formatPakCnic(val) {
                if (!val) return '';
                var digits = val.replace(/\D/g, '').substring(0, 13);
                if (digits.length <= 5) {
                    return digits;
                } else if (digits.length <= 12) {
                    return digits.substring(0, 5) + '-' + digits.substring(5);
                } else {
                    return digits.substring(0, 5) + '-' + digits.substring(5, 12) + '-' + digits.substring(12);
                }
            }

            document.addEventListener('input', function(e) {
                var el = e.target;
                if (!el || el.tagName !== 'INPUT' || el.type === 'file') return;
                var name = (el.name || '').toLowerCase();
                var id = (el.id || '').toLowerCase();
                var ph = (el.placeholder || '').toLowerCase();
                if (name.includes('cnic') || id.includes('cnic') || ph.includes('xxxx-xxxxxxx-x') || ph.includes('xxxxx-xxxxxxx-x')) {
                    var formatted = formatPakCnic(el.value);
                    if (el.value !== formatted) {
                        el.value = formatted;
                    }
                }
            });
        </script>
</body>

</html>
