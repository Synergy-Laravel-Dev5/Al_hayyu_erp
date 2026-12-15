@extends('layout.master')

@section('title', 'Bookings')
@section('header-title', 'Bookings')

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- PAGE TITLE -->
                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Booking Management</h4>
                    </div>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <!-- EXPORT EXCEL -->
                        <button type="button" id="btnExportExcel" onclick="exportBookingsExcel()"
                            class="btn btn-success btn-sm d-flex gap-1 align-items-center shadow-sm">
                            <i class="mdi mdi-file-excel me-1"></i> <span id="excelBtnText">Export Excel (All)</span>
                        </button>

                        <!-- EXPORT PDF -->
                        <button type="button" id="btnExportPDF" onclick="exportBookingsPDF()"
                            class="btn btn-danger btn-sm d-flex gap-1 align-items-center shadow-sm">
                            <i class="mdi mdi-file-pdf-box me-1"></i> <span id="pdfBtnText">Export PDF (All)</span>
                        </button>

                        <!-- SELECTION BADGE -->
                        <span id="selectedCountBadge" class="badge bg-primary fs-12 px-2 py-1 align-items-center" style="display:none;">
                            0 Selected
                        </span>

                        @if (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('booking_create')))
                            <a href="{{ route('booking.create') }}"
                                class="btn btn-primary btn-sm d-flex gap-1 align-items-center">
                                <i class="mdi mdi-plus-circle me-1"></i> Add Booking
                            </a>
                        @endif
                        @if (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('booking_trash_view')))
                            <a href="{{ route('booking.trash') }}"
                                class="btn btn-outline-danger btn-sm d-flex gap-1 align-items-center">
                                <i class="mdi mdi-delete-outline me-1"></i> Trash <span>{{ $trashCount ?? 0 }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- STATUS FILTER TABS -->
                @php
                    $currentStatus = request()->get('status', 'all');
                @endphp
                <div class="row mb-3">
                    <div class="col-12">
                        <ul class="nav nav-pills nav-justified bg-light p-1 rounded border">
                            <li class="nav-item">
                                <a class="nav-link {{ $currentStatus === 'all' ? 'active bg-dark text-white' : 'text-dark' }} py-1 fs-13 fw-semibold"
                                   href="{{ route('booking.index', array_merge(request()->query(), ['status' => 'all'])) }}">
                                    <i class="mdi mdi-view-list me-1"></i> All Bookings
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $currentStatus === 'pending' ? 'active bg-warning text-dark' : 'text-dark' }} py-1 fs-13 fw-semibold"
                                   href="{{ route('booking.index', array_merge(request()->query(), ['status' => 'pending'])) }}">
                                    <i class="mdi mdi-clock-outline me-1"></i> Pending
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ in_array($currentStatus, ['first_approved', 'first_approval', '1st_approved']) ? 'active bg-info text-white' : 'text-dark' }} py-1 fs-13 fw-semibold"
                                   href="{{ route('booking.index', array_merge(request()->query(), ['status' => 'first_approved'])) }}">
                                    <i class="mdi mdi-check me-1"></i> 1st Approval
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $currentStatus === 'approved' ? 'active bg-success text-white' : 'text-dark' }} py-1 fs-13 fw-semibold"
                                   href="{{ route('booking.index', array_merge(request()->query(), ['status' => 'approved'])) }}">
                                    <i class="mdi mdi-check-decagram me-1"></i> Approved
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $currentStatus === 'rejected' ? 'active bg-danger text-white' : 'text-dark' }} py-1 fs-13 fw-semibold"
                                   href="{{ route('booking.index', array_merge(request()->query(), ['status' => 'rejected'])) }}">
                                    <i class="mdi mdi-close-circle me-1"></i> Rejected
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $currentStatus === 'cancelled' ? 'active bg-secondary text-white' : 'text-dark' }} py-1 fs-13 fw-semibold"
                                   href="{{ route('booking.index', array_merge(request()->query(), ['status' => 'cancelled'])) }}">
                                    <i class="mdi mdi-cancel me-1"></i> Cancelled
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                @if (!isCompanyUser())
                    <!-- FILTER BAR (COMPANY) -->
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body py-2 px-3">
                            <div class="row align-items-center g-2">
                                <div class="col-md-5 col-lg-4 col-sm-8">
                                    <label class="form-label fw-semibold fs-12 mb-1 text-muted">
                                        <i class="mdi mdi-office-building me-1 text-success"></i> Filter by Company:
                                    </label>
                                    <select id="filter_company_id" class="form-select form-select-sm select2">
                                        <option value="all">-- All Companies ({{ isset($companies) ? $companies->count() : 0 }}) --</option>
                                        @if(isset($companies))
                                            @foreach ($companies as $comp)
                                                <option value="{{ $comp->id }}" {{ (string)($selectedCompanyId ?? 'all') === (string)$comp->id ? 'selected' : '' }}>
                                                    {{ $comp->company_name ?? $comp->name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>

                                <div class="col-md-3 col-lg-2 col-sm-4 d-flex align-items-end">
                                    <button type="button" id="btnResetAllFilters" class="btn btn-sm btn-outline-secondary w-100" style="margin-top: 20px;">
                                        <i class="mdi mdi-refresh me-1"></i> Reset Filters
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">

                            <!-- BODY -->
                            <div class="card-body">

                                <div class="table-responsive">
                                    <table id="bookings-server-table" class="table table-bordered table-hover align-middle fs-13 mb-0" style="width: 100%;">

                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 32px;" class="text-center" data-orderable="false">
                                                    <input type="checkbox" id="selectAllBookings" class="form-check-input" onchange="toggleSelectAllBookings(this)" title="Select All Visible">
                                                </th>
                                                <th style="width: 45px;" data-orderable="false">#</th>
                                                <th style="min-width: 140px;">Booking No</th>
                                                <th style="min-width: 130px;">Booking Status</th>
                                                <th style="min-width: 180px;">Pilgrim / Passenger</th>
                                                <th style="min-width: 180px;">Company / Client</th>
                                                <th style="min-width: 140px;">CNIC No</th>
                                                <th style="min-width: 130px;">Passport No</th>
                                                <th style="min-width: 150px;">Package Name</th>
                                                <th style="min-width: 90px;">Package Code</th>
                                                <th style="min-width: 120px;">Total Amount</th>
                                                <th style="min-width: 120px;">Received Amount</th>
                                                <th style="min-width: 120px;">Balance Amount</th>
                                                <th class="text-center" data-orderable="false" style="min-width: 230px;">Action</th>
                                            </tr>
                                            <tr class="table-search-row bg-light border-top">
                                                <th class="p-1 text-center align-middle">
                                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1" onclick="clearAllColumnFilters()" title="Reset column searches" style="font-size: 11px;">
                                                        <i class="mdi mdi-filter-remove"></i>
                                                    </button>
                                                </th>
                                                <th class="p-1 align-middle"></th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="2" placeholder="Search No..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <select class="form-select form-select-sm dt-col-search" data-col="3" style="font-size: 11.5px; height: 28px;">
                                                        <option value="">All Status</option>
                                                        <option value="pending">Pending</option>
                                                        <option value="first_approved">1st Approved</option>
                                                        <option value="approved">Approved</option>
                                                        <option value="rejected">Rejected</option>
                                                        <option value="cancelled">Cancelled</option>
                                                    </select>
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="4" placeholder="Search Pilgrim..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="5" placeholder="Search Company..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="6" placeholder="Search CNIC..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="7" placeholder="Search Passport..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="8" placeholder="Search Package..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="9" placeholder="Search Code..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="10" placeholder="Search Total..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="11" placeholder="Search Recv..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 align-middle">
                                                    <input type="text" class="form-control form-control-sm dt-col-search" data-col="12" placeholder="Search Bal..." style="font-size: 11.5px; height: 28px;">
                                                </th>
                                                <th class="p-1 text-center align-middle">
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 w-100" onclick="clearAllColumnFilters()" title="Reset Filters" style="font-size: 11px; height: 28px;">
                                                        <i class="mdi mdi-refresh me-1"></i>Reset
                                                    </button>
                                                </th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            {{-- Populated dynamically via Server-Side DataTables (Instant & Lightweight) --}}
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        const selectedBookingIds = new Set();
        let bookingsTable = null;

        function onBookingSelectChange(checkbox) {
            if (!checkbox) return;
            const id = parseInt(checkbox.value);
            if (checkbox.checked) {
                selectedBookingIds.add(id);
            } else {
                selectedBookingIds.delete(id);
            }
            updateSelectionUI();
        }

        function toggleSelectAllBookings(master) {
            const isChecked = master.checked;
            document.querySelectorAll('.booking-select-cb').forEach(cb => {
                const id = parseInt(cb.value);
                cb.checked = isChecked;
                if (isChecked) {
                    selectedBookingIds.add(id);
                } else {
                    selectedBookingIds.delete(id);
                }
            });
            updateSelectionUI();
        }

        function clearSelection() {
            selectedBookingIds.clear();
            const master = document.getElementById('selectAllBookings');
            if (master) master.checked = false;
            document.querySelectorAll('.booking-select-cb').forEach(cb => {
                cb.checked = false;
            });
            updateSelectionUI();
        }

        function syncCheckboxesWithState() {
            const visibleCbs = document.querySelectorAll('.booking-select-cb');
            let allChecked = visibleCbs.length > 0;
            visibleCbs.forEach(cb => {
                const id = parseInt(cb.value);
                cb.checked = selectedBookingIds.has(id);
                if (!cb.checked) {
                    allChecked = false;
                }
            });
            const master = document.getElementById('selectAllBookings');
            if (master) {
                master.checked = allChecked && visibleCbs.length > 0;
            }
        }

        function updateSelectionUI() {
            const count = selectedBookingIds.size;
            const badge = document.getElementById('selectedCountBadge');
            const excelBtnText = document.getElementById('excelBtnText');
            const pdfBtnText = document.getElementById('pdfBtnText');

            if (count > 0) {
                if (badge) {
                    badge.style.display = 'inline-flex';
                    badge.innerHTML = `<i class="mdi mdi-checkbox-marked-circle-outline me-1"></i>${count} Selected <a href="javascript:void(0)" onclick="clearSelection()" class="text-white text-decoration-underline ms-1 fw-bold" style="font-size:11px;">(Clear)</a>`;
                }
                if (excelBtnText) excelBtnText.textContent = `Export Excel (${count})`;
                if (pdfBtnText) pdfBtnText.textContent = `Export PDF (${count})`;
            } else {
                if (badge) {
                    badge.style.display = 'none';
                }
                if (excelBtnText) excelBtnText.textContent = 'Export Excel (All)';
                if (pdfBtnText) pdfBtnText.textContent = 'Export PDF (All)';
            }

            const visibleCbs = document.querySelectorAll('.booking-select-cb');
            const master = document.getElementById('selectAllBookings');
            if (master && visibleCbs.length > 0) {
                let allChecked = true;
                visibleCbs.forEach(cb => {
                    if (!cb.checked) allChecked = false;
                });
                master.checked = allChecked;
            }
        }

        // Clear all individual column filters
        function clearAllColumnFilters() {
            $('.dt-col-search').val('');
            if (bookingsTable) {
                bookingsTable.columns().search('').draw();
            }
        }

        // Initialize Server-Side DataTables on Document Ready
        $(document).ready(function() {
            // Select2 initialization
            if ($.fn.select2 && $('#filter_company_id').length) {
                $('#filter_company_id').select2({
                    placeholder: '-- All Companies --',
                    allowClear: true,
                    width: '100%'
                });
            }

            bookingsTable = $('#bookings-server-table').DataTable({
                processing: true,
                serverSide: true,
                orderCellsTop: true,
                searchDelay: 400,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                order: [[1, 'desc']],
                ajax: {
                    url: "{{ route('booking.index') }}",
                    type: 'GET',
                    data: function(d) {
                        d.status = "{{ $currentStatus }}";
                        d.company_id = $('#filter_company_id').length ? ($('#filter_company_id').val() || 'all') : 'all';

                        // Explicit column search parameters
                        d.col_booking_number  = $('input.dt-col-search[data-col="2"]').val() || '';
                        d.col_status          = $('select.dt-col-search[data-col="3"]').val() || '';
                        d.col_passenger       = $('input.dt-col-search[data-col="4"]').val() || '';
                        d.col_company         = $('input.dt-col-search[data-col="5"]').val() || '';
                        d.col_cnic            = $('input.dt-col-search[data-col="6"]').val() || '';
                        d.col_passport        = $('input.dt-col-search[data-col="7"]').val() || '';
                        d.col_package_name    = $('input.dt-col-search[data-col="8"]').val() || '';
                        d.col_package_code    = $('input.dt-col-search[data-col="9"]').val() || '';
                        d.col_total_amount    = $('input.dt-col-search[data-col="10"]').val() || '';
                        d.col_received_amount = $('input.dt-col-search[data-col="11"]').val() || '';
                        d.col_balance_amount  = $('input.dt-col-search[data-col="12"]').val() || '';
                    }
                },
                columns: [
                    { data: 'checkbox', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'index', orderable: false, searchable: false },
                    { data: 'booking_number', name: 'booking_number' },
                    { data: 'status', name: 'status' },
                    { data: 'passenger', name: 'passenger' },
                    { data: 'company', name: 'company' },
                    { data: 'cnic', name: 'cnic' },
                    { data: 'passport', name: 'passport_number' },
                    { data: 'package_name', name: 'package_name' },
                    { data: 'package_code', name: 'package_code' },
                    { data: 'total_amount', name: 'total_amount' },
                    { data: 'received_amount', name: 'total_received' },
                    { data: 'balance_amount', name: 'balance' },
                    { data: 'action', orderable: false, searchable: false, className: 'text-center' }
                ],
                drawCallback: function() {
                    syncCheckboxesWithState();
                },
                language: {
                    processing: '<div class="p-2 text-primary fw-semibold"><span class="spinner-border spinner-border-sm me-1" role="status"></span> Loading bookings...</div>',
                    emptyTable: 'No bookings found',
                    zeroRecords: 'No matching bookings found',
                    info: 'Showing _START_ to _END_ of _TOTAL_ bookings',
                    infoEmpty: 'Showing 0 to 0 of 0 bookings',
                    infoFiltered: '(filtered from _MAX_ total)',
                    search: 'Search Bookings:'
                }
            });

            // Top Filter Change Triggers
            $('#filter_company_id').on('change', function() {
                if (bookingsTable) {
                    bookingsTable.ajax.reload();
                }
            });

            // Reset All Filters (Top bar + Columns)
            $('#btnResetAllFilters').on('click', function(e) {
                e.preventDefault();
                if ($('#filter_company_id').length) {
                    $('#filter_company_id').val('all').trigger('change');
                }
                clearAllColumnFilters();
            });

            // Column Search with Debounce (Keyup & Change)
            let colSearchTimeout = null;
            $(document).on('keyup change', '.dt-col-search', function(e) {
                const el = this;
                const colIdx = parseInt($(el).data('col'));
                const val = el.value;

                if (e.keyCode === 13) {
                    clearTimeout(colSearchTimeout);
                    if (bookingsTable) {
                        bookingsTable.column(colIdx).search(val).draw();
                    }
                    return;
                }

                clearTimeout(colSearchTimeout);
                colSearchTimeout = setTimeout(function() {
                    if (bookingsTable) {
                        bookingsTable.column(colIdx).search(val).draw();
                    }
                }, 400);
            });

            // Stop click bubbling on search inputs so header sorting isn't triggered
            $(document).on('click mousedown', '.table-search-row th, .dt-col-search', function(e) {
                e.stopPropagation();
            });

            updateSelectionUI();
        });

        // ══════════════════════════════════════════════
        //  FETCH EXPORT DATA ON-DEMAND (FAST & LIGHT)
        // ══════════════════════════════════════════════
        async function fetchExportData(specificIds) {
            let url = "{{ route('booking.export-data') }}";
            const params = new URLSearchParams();

            if (specificIds && specificIds.length > 0) {
                params.append('ids', specificIds.join(','));
            } else if (selectedBookingIds.size > 0) {
                params.append('ids', Array.from(selectedBookingIds).join(','));
            } else {
                params.append('status', "{{ $currentStatus }}");
                const compVal = $('#filter_company_id').length ? $('#filter_company_id').val() : 'all';
                if (compVal && compVal !== 'all') {
                    params.append('company_id', compVal);
                }
            }

            const response = await fetch(url + '?' + params.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to fetch export data from server.');
            }

            return await response.json();
        }

        // ══════════════════════════════════════════════
        //  EXCEL EXPORT (ALL OR SELECTED)
        // ══════════════════════════════════════════════
        async function exportBookingsExcel() {
            if (typeof XLSX === 'undefined') {
                alert('Excel library not loaded. Please refresh the page and try again.');
                return;
            }

            const btn = document.getElementById('btnExportExcel');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Preparing Excel...';
            }

            try {
                const exportList = await fetchExportData();

                if (!exportList || exportList.length === 0) {
                    alert('No bookings available to export.');
                    return;
                }

                generateBookingsWorkbook(exportList);
            } catch (err) {
                console.error('Export Excel Error:', err);
                alert('Failed to generate Excel. Please try again.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    updateSelectionUI();
                }
            }
        }

        function generateBookingsWorkbook(exportList, filename) {
            const wb = XLSX.utils.book_new();

            // ── Sheet 1: Bookings List ──
            const bookingsHeaders = [
                "#",
                "Booking No",
                "Date",
                "Status",
                "Company / Client",
                "Package Name",
                "Package Code",
                "Pax Count",
                "Main Pilgrim",
                "CNIC No",
                "Passport No",
                "Total Amount (PKR)",
                "Received Amount (PKR)",
                "Balance Amount (PKR)"
            ];

            let totalBilled = 0;
            let totalPaid = 0;
            let totalBal = 0;
            let totalPaxSum = 0;

            const bookingsRows = exportList.map((b, idx) => {
                totalBilled += Number(b.total_amount) || 0;
                totalPaid += Number(b.received_amount) || 0;
                totalBal += Number(b.balance_amount) || 0;
                totalPaxSum += Number(b.total_pax) || 0;

                return [
                    idx + 1,
                    b.booking_number,
                    b.date,
                    b.status,
                    b.company_or_client,
                    b.package_name,
                    b.package_code,
                    b.total_pax,
                    b.main_pax_name,
                    b.main_pax_cnic,
                    b.main_pax_passport,
                    b.total_amount,
                    b.received_amount,
                    b.balance_amount
                ];
            });

            bookingsRows.push([
                "TOTAL",
                "",
                "",
                "",
                "",
                "",
                "",
                totalPaxSum,
                "",
                "",
                "",
                totalBilled,
                totalPaid,
                totalBal
            ]);

            const wsBookings = XLSX.utils.aoa_to_sheet([bookingsHeaders, ...bookingsRows]);
            wsBookings['!cols'] = [
                { wch: 6 },
                { wch: 20 },
                { wch: 14 },
                { wch: 14 },
                { wch: 28 },
                { wch: 24 },
                { wch: 14 },
                { wch: 10 },
                { wch: 24 },
                { wch: 18 },
                { wch: 16 },
                { wch: 20 },
                { wch: 20 },
                { wch: 20 }
            ];
            XLSX.utils.book_append_sheet(wb, wsBookings, "Bookings");

            // ── Sheet 2: All Pilgrims Detail ──
            const pilgrimHeaders = [
                "Booking No",
                "Company / Client",
                "Package",
                "Pax #",
                "Pilgrim Name",
                "Father Name",
                "Gender",
                "CNIC No",
                "Passport No",
                "Passport Expiry",
                "DOB",
                "Phone",
                "Nominee Name",
                "Nominee Mobile",
                "City",
                "Blood Group",
                "Booking Status"
            ];

            const pilgrimRows = [];
            exportList.forEach(b => {
                if (b.pilgrims && b.pilgrims.length > 0) {
                    b.pilgrims.forEach(p => {
                        pilgrimRows.push([
                            b.booking_number,
                            b.company_or_client,
                            b.package_name,
                            p.index,
                            p.name,
                            p.father_name,
                            p.gender,
                            p.cnic,
                            p.passport,
                            p.passport_expiry,
                            p.dob,
                            p.phone,
                            p.nominee_name,
                            p.nominee_mobile,
                            p.city,
                            p.blood_group,
                            b.status
                        ]);
                    });
                }
            });

            const wsPilgrims = XLSX.utils.aoa_to_sheet([pilgrimHeaders, ...pilgrimRows]);
            wsPilgrims['!cols'] = [
                { wch: 20 },
                { wch: 28 },
                { wch: 22 },
                { wch: 8 },
                { wch: 26 },
                { wch: 22 },
                { wch: 10 },
                { wch: 18 },
                { wch: 16 },
                { wch: 16 },
                { wch: 14 },
                { wch: 16 },
                { wch: 22 },
                { wch: 16 },
                { wch: 16 },
                { wch: 12 },
                { wch: 14 }
            ];
            XLSX.utils.book_append_sheet(wb, wsPilgrims, "All Pilgrims Detail");

            // ── Sheet 3: Financial Summary ──
            const summaryData = [
                ["Al-Hayyu Munazzam - BOOKINGS REPORT SUMMARY"],
                [],
                ["Export Date", new Date().toLocaleString()],
                ["Total Bookings Exported", exportList.length],
                ["Total Pilgrims (Pax)", totalPaxSum],
                ["Total Booking Amount (PKR)", totalBilled],
                ["Total Received Amount (PKR)", totalPaid],
                ["Total Remaining Balance (PKR)", totalBal]
            ];
            const wsSummary = XLSX.utils.aoa_to_sheet(summaryData);
            wsSummary['!cols'] = [{ wch: 32 }, { wch: 28 }];
            XLSX.utils.book_append_sheet(wb, wsSummary, "Summary");

            const exportFileName = filename || (selectedBookingIds.size > 0 
                ? `Selected_Bookings_${exportList.length}_${new Date().toISOString().slice(0, 10)}.xlsx`
                : `All_Bookings_${new Date().toISOString().slice(0, 10)}.xlsx`);

            XLSX.writeFile(wb, exportFileName);
        }

        // ══════════════════════════════════════════════
        //  EXCEL EXPORT (SINGLE BOOKING)
        // ══════════════════════════════════════════════
        async function exportSingleBookingExcel(bookingId) {
            if (typeof XLSX === 'undefined') {
                alert('Excel library not loaded.');
                return;
            }

            try {
                const list = await fetchExportData([bookingId]);
                if (!list || list.length === 0) {
                    alert('Booking details not found.');
                    return;
                }
                const b = list[0];

                const wb = XLSX.utils.book_new();

                const details = [
                    ["Al-Hayyu Munazzam - BOOKING DETAIL"],
                    [],
                    ["Booking Number", b.booking_number],
                    ["Booking Date", b.date],
                    ["Booking Status", b.status],
                    ["Company / Client", b.company_or_client],
                    ["Package Name", b.package_name + " (" + b.package_code + ")"],
                    ["Package Type / Year", b.package_type + " — " + b.package_year],
                    ["Total Pilgrims (Pax)", b.total_pax],
                    [],
                    ["FINANCIAL DETAILS"],
                    ["Total Amount (PKR)", b.total_amount],
                    ["Received Amount (PKR)", b.received_amount],
                    ["Balance Amount (PKR)", b.balance_amount],
                    ["Discount", b.discount ? (b.discount + (b.discount_reason ? " (" + b.discount_reason + ")" : "")) : "0"],
                    [],
                    ["PILGRIMS / PASSENGERS LIST"],
                    [
                        "Pax #", "Pilgrim Name", "Father Name", "Gender", "CNIC No", "Passport No",
                        "Passport Expiry", "DOB", "Phone", "Nominee Name", "Nominee Mobile", "City", "Blood Group"
                    ]
                ];

                if (b.pilgrims && b.pilgrims.length > 0) {
                    b.pilgrims.forEach(p => {
                        details.push([
                            p.index,
                            p.name,
                            p.father_name,
                            p.gender,
                            p.cnic,
                            p.passport,
                            p.passport_expiry,
                            p.dob,
                            p.phone,
                            p.nominee_name,
                            p.nominee_mobile,
                            p.city,
                            p.blood_group
                        ]);
                    });
                }

                const ws = XLSX.utils.aoa_to_sheet(details);
                ws['!cols'] = [
                    { wch: 22 },
                    { wch: 26 },
                    { wch: 22 },
                    { wch: 10 },
                    { wch: 18 },
                    { wch: 16 },
                    { wch: 16 },
                    { wch: 14 },
                    { wch: 16 },
                    { wch: 20 },
                    { wch: 16 },
                    { wch: 16 },
                    { wch: 12 }
                ];
                XLSX.utils.book_append_sheet(wb, ws, "Booking Detail");

                XLSX.writeFile(wb, `${b.booking_number}_Export_${new Date().toISOString().slice(0, 10)}.xlsx`);
            } catch (err) {
                console.error('Export Single Booking Error:', err);
                alert('Failed to download booking Excel.');
            }
        }

        // ══════════════════════════════════════════════
        //  PDF EXPORT (ALL OR SELECTED)
        // ══════════════════════════════════════════════
        async function exportBookingsPDF() {
            const jsPDFClass = (window.jspdf && window.jspdf.jsPDF) ? window.jspdf.jsPDF : (typeof jsPDF !== 'undefined' ? jsPDF : null);
            if (!jsPDFClass) {
                alert('PDF export library not loaded. Please refresh the page and try again.');
                return;
            }

            const btn = document.getElementById('btnExportPDF');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Preparing PDF...';
            }

            try {
                const exportList = await fetchExportData();

                if (!exportList || exportList.length === 0) {
                    alert('No bookings available to export.');
                    return;
                }

                const doc = new jsPDFClass('landscape', 'pt', 'a4');

                // Header Title
                doc.setFontSize(15);
                doc.setTextColor(15, 23, 42);
                doc.text("Al-Hayyu Munazzam - BOOKINGS REPORT", 38, 34);

                doc.setFontSize(8.5);
                doc.setTextColor(100, 116, 139);
                const dateStr = new Date().toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                const countInfo = selectedBookingIds.size > 0 
                    ? `Selected Bookings: ${exportList.length}` 
                    : `All Bookings: ${exportList.length}`;
                doc.text(`Generated: ${dateStr}   |   ${countInfo}`, 38, 48);

                // Calculate Totals
                let totalBilled = 0;
                let totalPaid = 0;
                let totalBal = 0;
                let totalPaxSum = 0;

                const rows = exportList.map((b, idx) => {
                    totalBilled += Number(b.total_amount) || 0;
                    totalPaid += Number(b.received_amount) || 0;
                    totalBal += Number(b.balance_amount) || 0;
                    totalPaxSum += Number(b.total_pax) || 0;

                    let paxDisplay = b.main_pax_name;
                    if (b.total_pax > 1) {
                        paxDisplay += `\n(+${b.total_pax - 1} Pax)`;
                    }

                    return [
                        idx + 1,
                        b.booking_number,
                        b.date,
                        b.status,
                        paxDisplay,
                        b.main_pax_cnic,
                        b.main_pax_passport,
                        b.company_or_client,
                        b.package_name + " (" + b.package_code + ")",
                        Number(b.total_amount).toLocaleString(),
                        Number(b.received_amount).toLocaleString(),
                        Number(b.balance_amount).toLocaleString()
                    ];
                });

                const footerRow = [
                    "",
                    "TOTAL",
                    "",
                    "",
                    `${totalPaxSum} Pax`,
                    "",
                    "",
                    "",
                    "",
                    totalBilled.toLocaleString(),
                    totalPaid.toLocaleString(),
                    totalBal.toLocaleString()
                ];

                doc.autoTable({
                    startY: 58,
                    head: [[
                        "#",
                        "Booking No",
                        "Date",
                        "Status",
                        "Pilgrim / Pax",
                        "CNIC No",
                        "Passport No",
                        "Company / Client",
                        "Package",
                        "Total (PKR)",
                        "Paid (PKR)",
                        "Balance (PKR)"
                    ]],
                    body: rows,
                    foot: [footerRow],
                    theme: 'striped',
                    styles: {
                        fontSize: 7.5,
                        cellPadding: 3.5,
                        textColor: [33, 37, 41]
                    },
                    headStyles: {
                        fillColor: [30, 41, 59],
                        textColor: [255, 255, 255],
                        fontStyle: 'bold',
                        halign: 'center'
                    },
                    footStyles: {
                        fillColor: [241, 245, 249],
                        textColor: [15, 23, 42],
                        fontStyle: 'bold',
                        halign: 'right'
                    },
                    columnStyles: {
                        0: { halign: 'center', cellWidth: 22 },
                        1: { halign: 'center', cellWidth: 70 },
                        2: { halign: 'center', cellWidth: 55 },
                        3: { halign: 'center', cellWidth: 55 },
                        4: { cellWidth: 105 },
                        5: { halign: 'center', cellWidth: 75 },
                        6: { halign: 'center', cellWidth: 60 },
                        7: { cellWidth: 95 },
                        8: { cellWidth: 75 },
                        9: { halign: 'right', cellWidth: 58 },
                        10: { halign: 'right', cellWidth: 58 },
                        11: { halign: 'right', cellWidth: 58 }
                    },
                    margin: { left: 38, right: 38 },
                    didDrawPage: function (data) {
                        const str = "Page " + doc.internal.getNumberOfPages();
                        doc.setFontSize(8);
                        doc.setTextColor(150);
                        doc.text(str, doc.internal.pageSize.width - 60, doc.internal.pageSize.height - 15);
                    }
                });

                const pdfFileName = selectedBookingIds.size > 0 
                    ? `Selected_Bookings_${exportList.length}_${new Date().toISOString().slice(0, 10)}.pdf`
                    : `All_Bookings_${new Date().toISOString().slice(0, 10)}.pdf`;

                doc.save(pdfFileName);
            } catch (err) {
                console.error('Export PDF Error:', err);
                alert('Failed to generate PDF. Please try again.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    updateSelectionUI();
                }
            }
        }
    </script>

@endsection
