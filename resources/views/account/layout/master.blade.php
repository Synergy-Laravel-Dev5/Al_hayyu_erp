<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>@yield('page_title', 'Account Panel | Al-Hayyu Munazzam')</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Al-Hayyu Munazzam - Financial & Accounts Portal" name="description" />
    <meta content="Themesbrand" name="author" />
    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">
    <link href="{{ asset('assets/al_hayyu/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/al_hayyu/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/al_hayyu/libs/select2/css/select2.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/al_hayyu/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/al_hayyu/libs/datatables.net-bs4/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/al_hayyu/libs/datatables.net-buttons-bs4/css/buttons.bootstrap4.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/al_hayyu/libs/bootstrap-datepicker/css/bootstrap-datepicker.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/al_hayyu/libs/toastr/build/toastr.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/al_hayyu/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <script src="{{ asset('assets/al_hayyu/libs/jquery/jquery.min.js') }}"></script>

    <style>
        :root {
            --ah-blue-dark: #00264D;
            --ah-blue: #005293;
            --ah-green: #5E9E47;
            --ah-green-light: #76B85C;
            --primary-navy: #00264D;
            --secondary-navy: #005293;
            --accent-emerald: #5E9E47;
            --accent-emerald-dark: #4B8537;
            --accent-emerald-hover: #3D6E2C;
            --border-subtle: #e2e8f0;
            --bg-body-light: #f8fafc;
        }

        html {
            zoom: 90%;
        }

        body {
            background-color: var(--bg-body-light) !important;
            color: #334155;
        }

        /* ══ Global Automatic Uppercase for Tables, DataDisplays, and Form Inputs ══ */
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

        /* ══ Topbar Custom Styling matching Main ERP Al-Hayyu Brand Theme ══ */
        #page-topbar {
            background: linear-gradient(90deg, var(--ah-blue-dark) 0%, var(--ah-blue) 65%, #0062B0 100%) !important;
            border-bottom: 2px solid var(--ah-green) !important;
            box-shadow: 0 4px 18px rgba(0, 38, 77, 0.18) !important;
            height: 76px !important;
        }
        #page-topbar .navbar-header {
            height: 76px !important;
        }
        #page-topbar .navbar-header .navbar-brand-box {
            background-color: var(--ah-blue-dark) !important;
        }
        #page-topbar .header-item {
            color: #E2E8F0 !important;
        }
        #page-topbar .header-item:hover {
            color: #FFFFFF !important;
        }
        #page-topbar #vertical-menu-btn i,
        #page-topbar #vertical-menu-btn {
            color: #FFFFFF !important;
        }

        /* ══ Sidebar Styling: Al-Hayyu Brand Dark Royal Blue + Brand Green Accent ══ */
        .vertical-menu,
        .vertical-menu .sidebar-scroll-wrapper,
        .vertical-menu .simplebar-wrapper,
        .vertical-menu .simplebar-content-wrapper {
            background: linear-gradient(180deg, var(--ah-blue-dark) 0%, #003566 60%, var(--ah-blue-dark) 100%) !important;
        }
        .vertical-menu {
            border-right: 2px solid var(--ah-green) !important;
            box-shadow: 4px 0 24px rgba(0, 20, 45, 0.22) !important;
        }
        .vertical-menu .sidebar-logo-box {
            background: var(--ah-blue-dark) !important;
            border-bottom: 2px solid var(--ah-green) !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18) !important;
            height: 76px !important;
        }
        .vertical-menu .sidebar-logo-box img {
            max-height: 50px !important;
            width: auto !important;
            filter: none !important;
        }
        .vertical-menu ::-webkit-scrollbar {
            width: 5px !important;
        }
        .vertical-menu ::-webkit-scrollbar-track {
            background: transparent !important;
        }
        .vertical-menu ::-webkit-scrollbar-thumb {
            background: rgba(94, 158, 71, 0.35) !important;
            border-radius: 10px !important;
        }
        .vertical-menu ::-webkit-scrollbar-thumb:hover {
            background: rgba(94, 158, 71, 0.75) !important;
        }
        #sidebar-menu {
            background: transparent !important;
            padding: 10px 0 !important;
        }
        #sidebar-menu ul li.menu-title {
            color: #93C5FD !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            letter-spacing: 0.1em !important;
            text-transform: uppercase !important;
            padding: 12px 20px 4px 20px !important;
        }
        #sidebar-menu ul li a {
            color: #E2E8F0 !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            transition: all 0.2s ease !important;
            border-radius: 10px !important;
            margin: 3px 8px !important;
            padding: 9px 12px !important;
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
        }
        #sidebar-menu ul li a i {
            color: #7DD3FC !important;
            font-size: 18px !important;
            min-width: 20px !important;
            transition: all 0.2s ease !important;
        }
        #sidebar-menu ul li a:hover,
        #sidebar-menu ul li a:focus {
            color: #FFFFFF !important;
            background: linear-gradient(135deg, rgba(94, 158, 71, 0.9) 0%, rgba(0, 82, 147, 0.9) 100%) !important;
            transform: translateX(4px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25) !important;
        }
        #sidebar-menu ul li a:hover i {
            color: #FFFFFF !important;
        }
        #sidebar-menu ul li.mm-active > a,
        #sidebar-menu ul li a.active {
            color: #FFFFFF !important;
            background: linear-gradient(135deg, var(--ah-green) 0%, var(--ah-blue) 100%) !important;
            font-weight: 600 !important;
            border-radius: 10px !important;
            box-shadow: 0 6px 18px rgba(94, 158, 71, 0.38) !important;
        }
        #sidebar-menu ul li.mm-active > a i,
        #sidebar-menu ul li a.active i {
            color: #FFFFFF !important;
        }

        /* ══ Buttons & Theme Colors ══ */
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-emerald) 0%, var(--accent-emerald-dark) 100%) !important;
            border-color: var(--accent-emerald-dark) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25);
            transition: all 0.25s ease;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
            background: linear-gradient(135deg, var(--accent-emerald-dark) 0%, var(--accent-emerald-hover) 100%) !important;
            border-color: var(--accent-emerald-hover) !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
            color: #ffffff !important;
        }

        .btn-outline-primary {
            color: var(--accent-emerald) !important;
            border-color: var(--accent-emerald) !important;
        }
        .btn-outline-primary:hover {
            background-color: var(--accent-emerald) !important;
            color: #ffffff !important;
        }

        /* ══ DataTables Buttons & Table Styles ══ */
        .toast-success {
            background-color: var(--accent-emerald) !important;
        }

        .dt-button {
            border: none !important;
            background: linear-gradient(135deg, var(--accent-emerald) 0%, var(--accent-emerald-dark) 100%) !important;
            color: #ffffff !important;
            padding: 5px 12px !important;
            border-radius: 6px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            box-shadow: 0 2px 5px rgba(16, 185, 129, 0.2) !important;
            transition: all 0.2s ease !important;
        }

        .dt-button:hover {
            background: var(--primary-navy) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(15, 37, 68, 0.3) !important;
        }

        .dt-paging-button,
        .page-item.active .page-link {
            border: none;
            background: linear-gradient(135deg, var(--accent-emerald) 0%, var(--accent-emerald-dark) 100%) !important;
            border-color: var(--accent-emerald-dark) !important;
            color: white !important;
            padding: 5px 12px;
            border-radius: 6px;
            margin: 0 3px;
        }

        .dataTables_length select,
        .dataTables_filter input {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 5px 10px;
            margin: 0 5px;
            outline: none;
            font-size: 13px;
        }
        .dataTables_filter input:focus,
        .dataTables_length select:focus {
            border-color: var(--accent-emerald);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        /* Table Headers */
        .table thead th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 2px solid #cbd5e1;
            vertical-align: middle;
        }
        .table td {
            vertical-align: middle;
            font-size: 13px;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(16, 185, 129, 0.04) !important;
        }

        /* ══ Table Column Widths & Long Text Truncation ══ */
        .table-responsive {
            overflow-x: auto;
        }
        table.dataTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
        .reason-cell, .table-truncate-cell, td.col-reason {
            max-width: 220px !important;
            min-width: 130px;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            cursor: pointer;
            position: relative;
        }
        .reason-cell:hover, .table-truncate-cell:hover, td.col-reason:hover {
            background-color: rgba(20, 33, 50, 0.08) !important;
            color: #0f172a !important;
            text-decoration: underline dotted #10b981;
        }
        .col-date {
            width: 95px !important;
            min-width: 90px !important;
            white-space: nowrap !important;
        }
        .col-hgo {
            max-width: 170px !important;
            min-width: 120px !important;
            white-space: normal !important;
            word-break: break-word;
        }
        .col-amount {
            width: 115px !important;
            min-width: 95px !important;
            text-align: right !important;
            white-space: nowrap !important;
        }
        .col-proof {
            width: 85px !important;
            min-width: 80px !important;
            text-align: center !important;
            white-space: nowrap !important;
        }
        .col-cheque {
            width: 100px !important;
            min-width: 85px !important;
            white-space: nowrap !important;
        }

        .card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            margin-bottom: 24px;
        }

        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .5; }
        }
    </style>
    @stack('css')
</head>

<body data-sidebar="light" data-topbar="dark">

    <style>
        .circle {
            position: relative;
            width: 140px;
            height: 140px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .circle svg {
            position: absolute;
            top: 0;
            left: 0;
            width: 140px;
            height: 140px;
            fill: none;
            stroke: #10b981;
            stroke-linecap: round;
            stroke-width: 3.5;
            stroke-dasharray: 120;
            stroke-dashoffset: 0;
            animation: stroke-draw 2.5s ease-in-out infinite alternate;
        }

        .circle img {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 85px;
            height: 85px;
            object-fit: contain;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.12));
        }

        @keyframes stroke-draw {
            0% {
                stroke: #10b981;
                stroke-dasharray: 30;
                transform: rotate(0deg);
            }
            50% {
                stroke: #0f2544;
                stroke-dasharray: 120;
            }
            100% {
                stroke: #10b981;
                transform: rotate(360deg);
                stroke-dasharray: 30;
            }
        }

        #page-loader {
            transition: opacity 0.4s ease, visibility 0.4s ease;
        }
    </style>

    <!-- ===== Page Loader Start ===== -->
    <div id="page-loader"
        style="
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 99999;
">
        <div class="circle">
            <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam" />
            <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"
                style="enable-background:new -580 439 577.9 194;" xml:space="preserve">
                <circle cx="50" cy="50" r="40" />
            </svg>
        </div>
    </div>
    <!-- ===== Page Loader End ===== -->
    <script>
        $(window).on('load', function() {
            $('#page-loader').fadeOut(300);
        });
        // Safety timeout to ensure loader never gets stuck
        setTimeout(function() {
            $('#page-loader').fadeOut(300);
        }, 2000);
    </script>

    <!-- layout wrapper -->
    <div id="layout-wrapper">
        @include('account.partials.app_header')
        @include('account.partials.sidebar')
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-left: 4px solid #10b981;">
                            <i class="mdi mdi-check-all me-2 text-success"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert" style="border-left: 4px solid #ef4444;">
                            <i class="mdi mdi-block-helper me-2 text-danger"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @yield('main_section')
                    @yield('content')
                </div>
            </div>
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6 text-muted">
                            &copy; {{ date('Y') }} Al-Hayyu Munazzam PVT LTD.
                        </div>
                        <div class="col-sm-6">
                            <div class="text-sm-end d-none d-sm-block text-muted">
                                Financial & Accounts Management System
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('assets/al_hayyu/libs/toastr/build/toastr.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/metismenu/metisMenu.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/js/app.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/pdfmake/build/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/pdfmake/build/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/datatables.net-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/datatables.net-buttons-bs4/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/datatables.net-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/datatables.net-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/sweetalert2/sweetalert2.min.js') }}"></script>
    <script src="{{ asset('assets/al_hayyu/libs/apexcharts/apexcharts.min.js') }}"></script>

    <script>
        // High performance global defaults for DataTables
        $.fn.dataTable.ext.errMode = 'none';
        $.extend(true, $.fn.dataTable.defaults, {
            "pageLength": 25,
            "lengthMenu": [[25, 50, 100, 500, 1000, -1], [25, 50, 100, 500, 1000, "All"]],
            "deferRender": true,
            "autoWidth": false,
            "scrollX": true,
            "scrollCollapse": true,
            "stateSave": false,
            "order": []
        });

        // Universal fast Auto-Initializer for DataTables
        $(document).ready(function() {
            $('table').each(function() {
                var $table = $(this);
                if ($table.hasClass('no-datatable') || $table.hasClass('table-borderless') || $table.closest('.modal').length) {
                    return;
                }
                if (!$table.find('thead').length || !$table.find('tbody').length) {
                    return;
                }
                if ($.fn.DataTable.isDataTable($table)) {
                    return;
                }
                var id = ($table.attr('id') || '').trim();
                var isTarget = id.indexOf('datatable') !== -1 ||
                               id === 'transactionTable' ||
                               id === 'transactionsTable' ||
                               $table.hasClass('dt-responsive') ||
                               ($table.hasClass('table-bordered') && $table.closest('.card-body, .table-responsive').length);

                if (isTarget) {
                    var thCount = $table.find('thead tr:first th, thead tr:first td').length;
                    var hasInvalidRow = false;
                    $table.find('tbody tr').each(function() {
                        var tdCount = $(this).children('td, th').length;
                        if (tdCount !== thCount) {
                            hasInvalidRow = true;
                            return false;
                        }
                    });

                    if (hasInvalidRow) {
                        var $rows = $table.find('tbody tr');
                        if ($rows.length === 1 && $rows.find('td[colspan]').length) {
                            $table.find('tbody').empty();
                        } else {
                            return;
                        }
                    }

                    try {
                        $table.DataTable({
                            deferRender: true,
                            autoWidth: false,
                            scrollX: true,
                            scrollCollapse: true,
                            dom: "<'row mb-2'<'col-sm-12 col-md-4'l><'col-sm-12 col-md-4 text-center'B><'col-sm-12 col-md-4 text-md-end'f>>" +
                                 "<'row'<'col-sm-12'tr>>" +
                                 "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                            buttons: [
                                { extend: 'copy', className: 'dt-button', text: 'Copy', footer: true },
                                { extend: 'csv', className: 'dt-button', text: 'CSV', footer: true, title: 'Al-Hayyu Munazzam' },
                                { extend: 'excel', className: 'dt-button', text: 'Excel', footer: true, title: 'Al-Hayyu Munazzam' },
                                { extend: 'pdf', className: 'dt-button', text: 'PDF', footer: true, title: 'Al-Hayyu Munazzam' },
                                { extend: 'print', className: 'dt-button', text: 'Print', footer: true, title: 'Al-Hayyu Munazzam' }
                            ]
                        });
                    } catch(e) {
                        console.warn('DataTables init skipped for table:', id, e);
                    }
                }
            });

            // Fast Dynamic HGO Filter
            setTimeout(function() {
                $.fn.dataTable.tables({ api: true }).each(function() {
                    var api = this;
                    var hgoColIndex = -1;

                    api.columns().every(function(index) {
                        var headerText = $(this.header()).text().trim().toLowerCase();
                        if (headerText === 'hgo' || headerText === 'munazzam user' || headerText === 'agent') {
                            hgoColIndex = index;
                        }
                    });

                    if (hgoColIndex !== -1) {
                        var filterContainer = $(api.table().container()).find('.dataTables_filter');
                        if (filterContainer.length && !filterContainer.find('.hgo-filter-select').length) {
                            var select = $('<select class="form-select form-select-sm d-inline-block me-2 hgo-filter-select" style="width: 180px; vertical-align: middle;"><option value="">-- All HGOs --</option></select>');

                            var hgoValues = [];
                            api.column(hgoColIndex).data().each(function(d) {
                                var cleanText = $('<div>').html(d).text().trim();
                                if (cleanText && hgoValues.indexOf(cleanText) === -1) {
                                    hgoValues.push(cleanText);
                                }
                            });

                            hgoValues.sort().forEach(function(hgoName) {
                                select.append('<option value="' + hgoName + '">' + hgoName + '</option>');
                            });

                            select.on('change', function() {
                                var val = $.fn.dataTable.util.escapeRegex($(this).val());
                                api.column(hgoColIndex).search(val ? '^' + val + '$' : '', true, false).draw();
                            });

                            filterContainer.prepend(select);
                        }
                    }
                });
            }, 200);
        });
    </script>

    @session('success')
        <script>
            toastr.success("{{ session('success') }}");
        </script>
    @endsession
    @session('error')
        <script>
            toastr.error("{{ session('error') }}");
        </script>
    @endsession

    <script>
        $('form').each(function() {
            $(this).on('submit', function() {
                var button = $(this).find('button[type="submit"]');
                if (button.length) {
                    button.prop('disabled', true).html(`
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                        &nbsp;&nbsp;...
                    `);
                }
                return true;
            });
        });

        $(document).on("click", ".btn-delete", function(e) {
            e.preventDefault();
            var form = $(this).closest("form");

            Swal.fire({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#10b981",
                cancelButtonColor: "#ef4444",
                confirmButtonText: "Yes, delete it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        $(document).on("click", ".btn-cancel", function(e) {
            e.preventDefault();
            var form = $(this).closest("form");

            Swal.fire({
                title: "Are you sure?",
                text: "You won't Accept This Request!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#10b981",
                cancelButtonColor: "#ef4444",
                confirmButtonText: "Yes, Reject it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        $(document).on("click", ".btn-accept", function(e) {
            e.preventDefault();
            var form = $(this).closest("form");

            Swal.fire({
                title: "Are you sure?",
                text: "You will Accept This Request!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#10b981",
                cancelButtonColor: "#ef4444",
                confirmButtonText: "Yes, Accept it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        function initTableTooltips() {
            if (window.bootstrap && bootstrap.Tooltip) {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl, { container: 'body' });
                });
            }
        }

        $(document).ready(function() {
            if ($('#agent_id').length) {
                $('#agent_id').select2();
            }
            if ($('#vendor_id').length) {
                $('#vendor_id').select2();
            }
            initTableTooltips();
        });

        // Re-initialize tooltips on DataTables redraw
        $(document).on('draw.dt', function() {
            initTableTooltips();
        });

        // Click on Reason / Long Text cells to show full popup modal
        $(document).on('click', '.reason-cell, .table-truncate-cell, td.col-reason, [data-full-text]', function(e) {
            if ($(e.target).is('a, button, input, select') || $(e.target).closest('a, button').length) {
                return;
            }
            var fullText = $(this).attr('data-full-text') || $(this).attr('data-bs-original-title') || $(this).attr('title') || $(this).text().trim();
            if (fullText && fullText.length > 20 && fullText !== '-' && fullText !== '—' && fullText !== 'N/A') {
                Swal.fire({
                    title: '<span style="font-size: 16px; font-weight: 600; color: #142132;"><i class="mdi mdi-information-outline me-1 text-primary"></i> Reason / Narration</span>',
                    html: `<div class="text-start p-3 bg-light rounded-3 border mt-2" style="font-size: 13.5px; line-height: 1.6; max-height: 350px; overflow-y: auto; word-break: break-word; color: #334155;">${fullText}</div>`,
                    confirmButtonText: 'Close',
                    confirmButtonColor: '#142132'
                });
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

    @stack('scripts')
    @yield('scripts')
</body>

</html>
