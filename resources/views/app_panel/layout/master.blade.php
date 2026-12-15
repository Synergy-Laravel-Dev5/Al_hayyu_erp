<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8" />
    <title>App Panel | Al-Hayyu Munazzam</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Al-Hayyu Munazzam App Admin Panel" />
    <meta name="author" content="Al-Hayyu Munazzam" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">

    <!-- App css -->
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" id="app-style" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css">
    <!-- Icons -->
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

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@700;800&display=swap" rel="stylesheet">

    <!-- Summernote Lite CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">

    <style>
        /* ══ Header / Topbar Styling with #142132 ══ */
        .topbar-custom {
            background-color: #142132 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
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

        /* ══ Sidebar Hover & Active Styling ══ */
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
        #sidebar-menu ul li a.active i,
        #sidebar-menu ul li a.active svg,
        #sidebar-menu ul li.menuitem-active > a i,
        #sidebar-menu ul li.menuitem-active > a svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
        }
        .nav-second-level li a:hover,
        .nav-second-level li.menuitem-active > a,
        .nav-second-level li a.active {
            background-color: #142132 !important;
            color: #ffffff !important;
            border-radius: 6px;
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
        body[data-sidebar="hidden"] .content-page {
            margin-left: 0 !important;
        }
    </style>
</head>

<!-- body start -->

<body data-menu-color="light" data-sidebar="default">
    <div id="app-layout">

        @include('app_panel.layout.header')

        <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

        @yield('content')

        @include('app_panel.layout.footer')

        <!-- Baaki libraries -->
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

        <!-- Apexcharts JS -->
        <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>

        <!-- for basic area chart -->
        <script src="{{ asset('assets/apexcharts.com/samples/assets/stock-prices.js') }}"></script>

        <!-- Widgets Init Js -->
        <script src="{{ asset('assets/js/pages/crm-dashboard.init.js') }}"></script>

        <!-- App js-->
        <script src="{{ asset('assets/js/app.js') }}"></script>

        <!-- Datatable Demo App Js -->
        <script src="{{ asset('assets/js/pages/datatable.init.js') }}"></script>

        <script>
            document.addEventListener("DOMContentLoaded", function() {
                if (typeof feather !== "undefined") {
                    feather.replace();
                }

                if (typeof $ !== "undefined" && $.fn.summernote) {
                    $('.summernote').summernote({
                        placeholder: 'Type content here...',
                        tabsize: 2,
                        height: 150,
                        toolbar: [
                            ['style', ['style']],
                            ['font', ['bold', 'underline', 'clear']],
                            ['color', ['color']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['table', ['table']],
                            ['insert', ['link']],
                            ['view', ['fullscreen', 'codeview']]
                        ]
                    });
                }
            });
        </script>
    </div>
</body>

</html>
