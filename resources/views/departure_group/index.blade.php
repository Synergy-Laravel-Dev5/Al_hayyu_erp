@extends('layout.master')

@section('title', 'Departure Groups')
@section('header-title', 'Departure Groups')

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- PAGE TITLE -->
                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">
                            <i class="mdi mdi-airplane-takeoff text-primary me-1"></i> Departure Groups
                        </h4>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="card">

                            <!-- HEADER -->
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <h5 class="mb-0">Departure Groups Listing</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <button onclick="exportExcel()" class="btn btn-success btn-sm d-flex align-items-center gap-1 px-3">
                                        <i class="mdi mdi-microsoft-excel"></i> Export Excel
                                    </button>
                                    <button onclick="exportPDF()" class="btn btn-danger btn-sm d-flex align-items-center gap-1 px-3">
                                        <i class="mdi mdi-file-pdf-box"></i> Export PDF
                                    </button>
                                    <a href="{{ route('departure-group.create') }}" class="btn btn-primary btn-sm d-flex gap-1 align-items-center">
                                        <i class="mdi mdi-plus"></i> Add Departure Group
                                    </a>
                                </div>
                            </div>

                            <!-- BODY -->
                            <div class="card-body">

                                <form method="GET" action="{{ route('departure-group.index') }}" class="row g-2 mb-3">
                                    <div class="col-md-4">
                                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by Group Name, Flight No, PNR..." value="{{ request('search') }}">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-sm btn-primary">Search</button>
                                        @if(request('search'))
                                            <a href="{{ route('departure-group.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
                                        @endif
                                    </div>
                                </form>

                                <div class="table-responsive">
                                    <table class="table table-bordered dt-responsive nowrap align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>S:NO</th>
                                                <th>Group Name</th>
                                                <th>Company</th>
                                                <th>Airline / Flight</th>
                                                <th>Flight Date & Time</th>
                                                <th>PNR</th>
                                                <th>Route (From - To)</th>
                                                <th>Passengers</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($groups as $group)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        <strong class="text-primary fs-14">{{ $group->group_name }}</strong>
                                                        <span class="badge bg-primary ms-1" style="font-size: 10px;">Departure</span>
                                                    </td>
                                                    <td>
                                                        @if($group->company)
                                                            <span class="badge bg-soft-info text-dark fs-12 fw-semibold">
                                                                <i class="mdi mdi-office-building me-1 text-primary"></i>{{ $group->company->company_name ?? $group->company->name }}
                                                            </span>
                                                        @elseif($group->persons->isNotEmpty() && $group->persons->first()->booking && $group->persons->first()->booking->company)
                                                            <span class="badge bg-soft-secondary text-dark fs-12">
                                                                <i class="mdi mdi-office-building me-1 text-muted"></i>{{ $group->persons->first()->booking->company->company_name }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $group->airline->name ?? 'N/A' }}
                                                        @if($group->flight_number)
                                                            <br><span class="badge bg-info text-dark">{{ $group->flight_number }}</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $group->flight_date ? $group->flight_date->format('d M Y') : 'N/A' }}
                                                        @if($group->flight_time)
                                                            <br><small class="text-muted"><i class="mdi mdi-clock-outline"></i> {{ date('h:i A', strtotime($group->flight_time)) }}</small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($group->pnr)
                                                            <span class="badge bg-dark fw-bold">{{ $group->pnr }}</span>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $group->departure_city ?? '—' }} <i class="mdi mdi-arrow-right text-muted"></i> {{ $group->arrival_city ?? '—' }}
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success rounded-pill px-3 py-1 fs-12">
                                                            <i class="mdi mdi-account-group me-1"></i> {{ $group->persons->count() }} Pax
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-1">
                                                            <a href="{{ route('departure-group.show', $group->id) }}" class="btn btn-sm btn-outline-primary" title="View VIP Sheet">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                            <a href="{{ route('departure-group.edit', $group->id) }}" class="btn btn-sm btn-outline-success" title="Edit Group">
                                                                <i class="mdi mdi-pencil"></i>
                                                            </a>
                                                            <form action="{{ route('departure-group.delete', $group->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this Departure Group?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                                    <i class="mdi mdi-delete"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="9" class="text-center py-4 text-muted">
                                                        No Departure Groups found. Click <strong>Add Departure Group</strong> to create one.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-3">
                                    {{ $groups->links() }}
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @php
        $exportDepartureGroups = $groups->map(function ($g, $i) {
            $companyName = $g->company ? ($g->company->company_name ?? $g->company->name) : ($g->persons->isNotEmpty() && $g->persons->first()->booking && $g->persons->first()->booking->company ? $g->persons->first()->booking->company->company_name : '—');
            return [
                'sno'          => $i + 1,
                'group_name'   => $g->group_name,
                'company'      => $companyName,
                'airline'      => $g->airline->name ?? 'N/A',
                'flight_no'    => $g->flight_number ?? '—',
                'flight_date'  => $g->flight_date ? $g->flight_date->format('d M Y') : '—',
                'flight_time'  => $g->flight_time ?? '—',
                'pnr'          => $g->pnr ?? '—',
                'sector'       => ($g->departure_city ?? '—') . ' -> ' . ($g->arrival_city ?? '—'),
                'passengers'   => $g->persons->count(),
                'persons'      => $g->persons->map(function ($p, $pi) use ($g) {
                    return [
                        'sno'         => $pi + 1,
                        'group_name'  => $g->group_name,
                        'name'        => $p->full_name,
                        'city'        => $p->city ?? '—',
                        'cnic'        => $p->cnic ?? '—',
                        'passport'    => $p->passport_number ?? '—',
                        'phone'       => $p->phone ?? '—',
                        'booking_no'  => $p->booking->booking_number ?? ('BK-' . $p->booking_id),
                        'company'     => $p->booking->company->company_name ?? $p->booking->company->name ?? ($p->booking->client->name ?? '—'),
                    ];
                })->values()->toArray()
            ];
        })->values()->toArray();
    @endphp

    <script>
        const departureGroupsData = @json($exportDepartureGroups);

        // ══════════════════════════════════════════════
        //  EXCEL EXPORT
        // ══════════════════════════════════════════════
        function exportExcel() {
            if (typeof XLSX === 'undefined') {
                alert('Excel library not loaded. Please refresh the page and try again.');
                return;
            }

            if (!departureGroupsData || departureGroupsData.length === 0) {
                alert('No Departure Groups data available to export.');
                return;
            }

            const wb = XLSX.utils.book_new();

            // ── Sheet 1: Departure Groups Summary ──
            const summaryRows = [
                ["Al-Hayyu Munazzam - DEPARTURE GROUPS REPORT"],
                ["Generated On:", new Date().toLocaleString()],
                [],
                ["#", "Group Name", "Company", "Airline", "Flight No", "Flight Date", "Flight Time", "PNR", "Sector Route", "Passengers"]
            ];

            let totalPax = 0;
            departureGroupsData.forEach(g => {
                totalPax += parseInt(g.passengers) || 0;
                summaryRows.push([
                    g.sno,
                    g.group_name,
                    g.company,
                    g.airline,
                    g.flight_no,
                    g.flight_date,
                    g.flight_time,
                    g.pnr,
                    g.sector,
                    g.passengers
                ]);
            });

            summaryRows.push([]);
            summaryRows.push(["TOTAL DEPARTURE GROUPS:", departureGroupsData.length, "", "", "", "", "", "", "TOTAL PASSENGERS:", totalPax]);

            const ws1 = XLSX.utils.aoa_to_sheet(summaryRows);
            ws1['!cols'] = [
                { wch: 6 },
                { wch: 28 },
                { wch: 24 },
                { wch: 20 },
                { wch: 14 },
                { wch: 14 },
                { wch: 12 },
                { wch: 14 },
                { wch: 26 },
                { wch: 14 }
            ];
            XLSX.utils.book_append_sheet(wb, ws1, "Departure Groups");

            // ── Sheet 2: All Passengers Detail ──
            const paxRows = [
                ["Al-Hayyu Munazzam - DEPARTURE PASSENGERS MANIFEST"],
                ["Generated On:", new Date().toLocaleString()],
                [],
                ["#", "Group Name", "Passenger Name", "City", "CNIC / ID", "Passport Number", "Phone Number", "Booking Reference", "Company"]
            ];

            let paxCounter = 1;
            departureGroupsData.forEach(g => {
                if (g.persons && g.persons.length > 0) {
                    g.persons.forEach(p => {
                        paxRows.push([
                            paxCounter++,
                            p.group_name,
                            p.name,
                            p.city,
                            p.cnic,
                            p.passport,
                            p.phone,
                            p.booking_no,
                            p.company
                        ]);
                    });
                }
            });

            const ws2 = XLSX.utils.aoa_to_sheet(paxRows);
            ws2['!cols'] = [
                { wch: 6 },
                { wch: 25 },
                { wch: 25 },
                { wch: 16 },
                { wch: 18 },
                { wch: 16 },
                { wch: 16 },
                { wch: 18 },
                { wch: 25 }
            ];
            XLSX.utils.book_append_sheet(wb, ws2, "Passengers Manifest");

            const dateStr = new Date().toISOString().slice(0, 10);
            XLSX.writeFile(wb, `Departure_Groups_Report_${dateStr}.xlsx`);
        }

        // ══════════════════════════════════════════════
        //  PDF EXPORT
        // ══════════════════════════════════════════════
        function exportPDF() {
            if (typeof window.jspdf === 'undefined') {
                alert('PDF library not loaded. Please refresh the page and try again.');
                return;
            }

            if (!departureGroupsData || departureGroupsData.length === 0) {
                alert('No Departure Groups data available to export.');
                return;
            }

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'landscape',
                unit: 'mm',
                format: 'a4'
            });
            const pageW = doc.internal.pageSize.getWidth();

            // Header Banner (Blue for Departure)
            doc.setFillColor(30, 64, 175);
            doc.rect(0, 0, pageW, 24, 'F');
            doc.setTextColor(255, 255, 255);
            doc.setFontSize(16);
            doc.setFont(undefined, 'bold');
            doc.text("Al-Hayyu Munazzam - DEPARTURE GROUPS REPORT", 14, 11);
            doc.setFontSize(9);
            doc.setFont(undefined, 'normal');
            doc.text("VIP Airport Departure Manifests Summary", 14, 18);
            doc.text("Generated: " + new Date().toLocaleString(), pageW - 14, 18, { align: 'right' });

            const pdfRows = [];
            let totalPax = 0;
            departureGroupsData.forEach(g => {
                totalPax += parseInt(g.passengers) || 0;
                pdfRows.push([
                    g.sno,
                    g.group_name,
                    g.company,
                    g.airline + (g.flight_no !== '—' ? ' (' + g.flight_no + ')' : ''),
                    g.flight_date + (g.flight_time !== '—' ? ' ' + g.flight_time : ''),
                    g.pnr,
                    g.sector,
                    g.passengers + ' Pax'
                ]);
            });

            pdfRows.push([
                "",
                "TOTAL (" + departureGroupsData.length + " Groups)",
                "",
                "",
                "",
                "",
                "",
                totalPax + " Pax"
            ]);

            const footerRowIndex = pdfRows.length - 1;

            doc.autoTable({
                startY: 30,
                head: [
                    ["#", "Group Name", "Company", "Airline / Flight", "Flight Date & Time", "PNR", "Sector Route", "Passengers"]
                ],
                body: pdfRows,
                theme: 'striped',
                headStyles: {
                    fillColor: [30, 64, 175],
                    textColor: 255,
                    fontSize: 8.5,
                    fontStyle: 'bold'
                },
                bodyStyles: {
                    fontSize: 8
                },
                columnStyles: {
                    0: { halign: 'center', cellWidth: 10 },
                    7: { halign: 'center', cellWidth: 24 }
                },
                margin: { left: 14, right: 14 },
                didParseCell: function(data) {
                    if (data.section === 'body' && data.row.index === footerRowIndex) {
                        data.cell.styles.fontStyle = 'bold';
                        data.cell.styles.fillColor = [219, 234, 254];
                        data.cell.styles.textColor = [30, 58, 138];
                    }
                }
            });

            const dateStr = new Date().toISOString().slice(0, 10);
            doc.save(`Departure_Groups_Report_${dateStr}.pdf`);
        }
    </script>
@endsection
