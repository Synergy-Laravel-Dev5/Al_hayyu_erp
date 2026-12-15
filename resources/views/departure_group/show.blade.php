<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIP Departure Group — {{ $group->group_name }} | Al-Hayyu Munazzam</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/MaterialDesign-Webfont/7.2.96/css/materialdesignicons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Outfit', sans-serif; background: #f4f6f9; color: #1c1c1e; padding: 20px; line-height: 1.5; }
        .sheet-box { max-width: 1000px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #e2e8f0; }
        .sheet-head { background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); color: #fff; padding: 24px 32px; display: flex; justify-content: space-between; align-items: center; }
        .sheet-title h1 { font-size: 24px; font-weight: 700; margin-bottom: 4px; }
        .sheet-title p { font-size: 13px; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px; }
        .sheet-logo img { height: 55px; filter: brightness(1.2); }
        .meta-strip { background: #eff6ff; border-bottom: 2px solid #bfdbfe; padding: 18px 32px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
        .meta-card .meta-label { font-size: 10px; font-weight: 700; color: #1d4ed8; text-transform: uppercase; letter-spacing: 1px; }
        .meta-card .meta-val { font-size: 16px; font-weight: 700; color: #1e3a8a; margin-top: 2px; }
        .sheet-body { padding: 28px 32px; }
        .section-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #1d4ed8; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; }
        .pax-table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 13px; }
        .pax-table th { background: #f8fafc; color: #334155; text-align: left; padding: 10px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #cbd5e1; }
        .pax-table td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .pax-table tr:hover td { background: #f1f5f9; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .badge-dark { background: #1e293b; color: #fff; }
        .badge-primary { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
        .btn-print { background: #2563eb; color: #fff; border: none; padding: 10px 22px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; font-size: 13px; text-decoration: none; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-export-excel { background: #10b981; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-size: 13px; text-decoration: none; }
        .btn-export-excel:hover { background: #059669; }
        .btn-export-pdf { background: #ef4444; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-size: 13px; text-decoration: none; }
        .btn-export-pdf:hover { background: #dc2626; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet-box { box-shadow: none; border: none; width: 100%; max-width: 100%; }
            .no-print { display: none !important; }
            @page { margin: 10mm; }
        }
    </style>
</head>

<body>

    <div class="sheet-box">

        <div class="no-print" style="padding: 14px 32px; background: #fff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <a href="{{ route('departure-group.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px; font-weight: 600;">
                &larr; Back to Departure Groups
            </a>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <button class="btn-export-excel" onclick="exportGroupExcel()">
                    <i class="mdi mdi-microsoft-excel"></i> Export Excel
                </button>
                <button class="btn-export-pdf" onclick="exportGroupPDF()">
                    <i class="mdi mdi-file-pdf-box"></i> Export PDF
                </button>
                <button class="btn-print" onclick="window.print()">
                    <i class="mdi mdi-printer"></i> Print VIP Departure Sheet
                </button>
            </div>
        </div>

        <div class="sheet-head">
            <div class="sheet-title">
                <p><i class="mdi mdi-airplane-takeoff me-1"></i> VIP Airport Handling Manifest</p>
                <h1>{{ $group->group_name }}</h1>
            </div>
            <div class="sheet-logo">
                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Logo" onerror="this.style.display='none'">
            </div>
        </div>

        <div class="meta-strip">
            <div class="meta-card">
                <div class="meta-label">Airline</div>
                <div class="meta-val">{{ $group->airline->name ?? 'N/A' }}</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Flight Number</div>
                <div class="meta-val">{{ $group->flight_number ?? 'N/A' }}</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Departure Date & Time</div>
                <div class="meta-val">
                    {{ $group->flight_date ? $group->flight_date->format('d M Y') : 'N/A' }}
                    @if($group->flight_time) · {{ date('h:i A', strtotime($group->flight_time)) }} @endif
                </div>
            </div>
            <div class="meta-card">
                <div class="meta-label">PNR Number</div>
                <div class="meta-val">{{ $group->pnr ?? 'N/A' }}</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Sector (From - To)</div>
                <div class="meta-val">{{ $group->departure_city ?? '—' }} &rarr; {{ $group->arrival_city ?? '—' }}</div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Total Pilgrims</div>
                <div class="meta-val">{{ $group->persons->count() }} Pax</div>
            </div>
        </div>

        <div class="sheet-body">

            @if($group->notes)
                <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 10px 14px; margin-bottom: 20px; border-radius: 4px; font-size: 13px;">
                    <strong>Group Notes:</strong> {{ $group->notes }}
                </div>
            @endif

            <div class="section-label">
                <span><i class="mdi mdi-account-group me-1"></i> Passengers Manifest ({{ $group->persons->count() }} Pilgrims)</span>
                <span class="badge badge-primary">Departure Handling</span>
            </div>

            <table class="pax-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Passenger Name</th>
                        <th>CNIC / ID Number</th>
                        <th>Passport Number</th>
                        <th>Contact Phone</th>
                        <th>Booking No & Company</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($group->persons as $index => $person)
                        <tr>
                            <td><strong>{{ $index + 1 }}</strong></td>
                            <td>
                                <strong style="font-size: 14px; color: #0f172a;">{{ $person->full_name }}</strong>
                                @if($person->city) <small style="display: block; color: #64748b;">City: {{ $person->city }}</small> @endif
                            </td>
                            <td>{{ $person->cnic ?? '—' }}</td>
                            <td><strong style="color: #2563eb;">{{ $person->passport_number ?? '—' }}</strong></td>
                            <td>{{ $person->phone ?? '—' }}</td>
                            <td>
                                <span class="badge badge-dark">{{ $person->booking->booking_number ?? ('BK-' . $person->booking_id) }}</span>
                                <small style="display: block; color: #475569; margin-top: 2px;">
                                    {{ $person->booking->company->name ?? $person->booking->company->company_name ?? $person->booking->client->name ?? 'Company' }}
                                </small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: #94a3b8;">
                                No passengers assigned to this Departure Group yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 40px; display: flex; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top: 20px; font-size: 12px; color: #64748b;">
                <div><strong>Printed Date:</strong> {{ date('d M Y, h:i A') }}</div>
                <div><strong>Al-Hayyu Munazzam Hajj Management System</strong></div>
            </div>

        </div>

    </div>

    <script>
        // ══════════════════════════════════════════════
        //  EXCEL EXPORT (VIP MANIFEST)
        // ══════════════════════════════════════════════
        function exportGroupExcel() {
            if (typeof XLSX === 'undefined') {
                alert('Excel library not loaded.');
                return;
            }

            const wb = XLSX.utils.book_new();
            const rows = [
                ["Al-Hayyu Munazzam - VIP DEPARTURE GROUP MANIFEST"],
                ["Generated On:", new Date().toLocaleString()],
                [],
                ["GROUP INFORMATION", ""],
                ["Group Name:", "{{ addslashes($group->group_name) }}"],
                ["Company:", "{{ addslashes($group->company->company_name ?? $group->company->name ?? '—') }}"],
                ["Airline:", "{{ addslashes($group->airline->name ?? 'N/A') }}"],
                ["Flight Number:", "{{ addslashes($group->flight_number ?? 'N/A') }}"],
                ["Flight Date & Time:", "{{ $group->flight_date ? $group->flight_date->format('d M Y') : 'N/A' }} {{ $group->flight_time }}"],
                ["PNR Number:", "{{ addslashes($group->pnr ?? 'N/A') }}"],
                ["Sector Route:", "{{ addslashes(($group->departure_city ?? '—') . ' -> ' . ($group->arrival_city ?? '—')) }}"],
                ["Total Pilgrims:", "{{ $group->persons->count() }} Pax"],
                ["Notes:", "{{ addslashes($group->notes ?? '—') }}"],
                [],
                ["PASSENGER MANIFEST", ""],
                ["#", "Passenger Name", "City", "CNIC / ID Number", "Passport Number", "Contact Phone", "Booking No", "Company / Agency"]
            ];

            @foreach($group->persons as $index => $person)
                rows.push([
                    {{ $index + 1 }},
                    "{{ addslashes($person->full_name) }}",
                    "{{ addslashes($person->city ?? '—') }}",
                    "{{ addslashes($person->cnic ?? '—') }}",
                    "{{ addslashes($person->passport_number ?? '—') }}",
                    "{{ addslashes($person->phone ?? '—') }}",
                    "{{ addslashes($person->booking->booking_number ?? ('BK-' . $person->booking_id)) }}",
                    "{{ addslashes($person->booking->company->name ?? $person->booking->company->company_name ?? $person->booking->client->name ?? '—') }}"
                ]);
            @endforeach

            const ws = XLSX.utils.aoa_to_sheet(rows);
            ws['!cols'] = [
                { wch: 6 },
                { wch: 28 },
                { wch: 18 },
                { wch: 18 },
                { wch: 18 },
                { wch: 18 },
                { wch: 18 },
                { wch: 28 }
            ];
            XLSX.utils.book_append_sheet(wb, ws, "Departure Manifest");
            XLSX.writeFile(wb, "Departure_Group_{{ \Illuminate\Support\Str::slug($group->group_name) }}_{{ now()->format('Ymd') }}.xlsx");
        }

        // ══════════════════════════════════════════════
        //  PDF EXPORT (VIP MANIFEST)
        // ══════════════════════════════════════════════
        function exportGroupPDF() {
            if (typeof window.jspdf === 'undefined') {
                alert('PDF library not loaded.');
                return;
            }

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });
            const pageW = doc.internal.pageSize.getWidth();

            // Blue Header Banner
            doc.setFillColor(30, 64, 175);
            doc.rect(0, 0, pageW, 24, 'F');
            doc.setTextColor(255, 255, 255);
            doc.setFontSize(16);
            doc.setFont(undefined, 'bold');
            doc.text("VIP DEPARTURE HANDLING MANIFEST", 14, 11);
            doc.setFontSize(10);
            doc.setFont(undefined, 'normal');
            doc.text("Group: {{ addslashes($group->group_name) }}", 14, 18);
            doc.text("Generated: " + new Date().toLocaleString(), pageW - 14, 18, { align: 'right' });

            // Group Information Table
            doc.autoTable({
                startY: 28,
                head: [["Flight & Sector Details", "Manifest Info"]],
                body: [
                    [
                        "Airline: {{ addslashes($group->airline->name ?? 'N/A') }}\nFlight No: {{ addslashes($group->flight_number ?? 'N/A') }}\nDate: {{ $group->flight_date ? $group->flight_date->format('d M Y') : 'N/A' }} {{ $group->flight_time }}",
                        "PNR: {{ addslashes($group->pnr ?? 'N/A') }}\nSector: {{ addslashes($group->departure_city ?? '—') }} -> {{ addslashes($group->arrival_city ?? '—') }}\nCompany: {{ addslashes($group->company->company_name ?? $group->company->name ?? '—') }}\nTotal Pilgrims: {{ $group->persons->count() }} Pax"
                    ]
                ],
                theme: 'grid',
                headStyles: { fillColor: [30, 64, 175], textColor: 255, fontSize: 8.5, fontStyle: 'bold' },
                bodyStyles: { fontSize: 8, cellPadding: 3 },
                margin: { left: 14, right: 14 }
            });

            const paxY = doc.lastAutoTable.finalY + 6;
            doc.setFontSize(10);
            doc.setFont(undefined, 'bold');
            doc.setTextColor(30, 64, 175);
            doc.text("Passengers Manifest ({{ $group->persons->count() }} Pilgrims)", 14, paxY);

            const paxData = [
                @foreach($group->persons as $index => $person)
                [
                    "{{ $index + 1 }}",
                    "{{ addslashes($person->full_name) }}{{ $person->city ? ' (' . addslashes($person->city) . ')' : '' }}",
                    "{{ addslashes($person->cnic ?? '—') }}",
                    "{{ addslashes($person->passport_number ?? '—') }}",
                    "{{ addslashes($person->phone ?? '—') }}",
                    "{{ addslashes($person->booking->booking_number ?? ('BK-' . $person->booking_id)) }}\n{{ addslashes($person->booking->company->name ?? $person->booking->company->company_name ?? $person->booking->client->name ?? '—') }}"
                ],
                @endforeach
            ];

            doc.autoTable({
                startY: paxY + 3,
                head: [["#", "Passenger Name", "CNIC / ID", "Passport #", "Phone", "Booking & Company"]],
                body: paxData,
                theme: 'striped',
                headStyles: { fillColor: [30, 64, 175], textColor: 255, fontSize: 8, fontStyle: 'bold' },
                bodyStyles: { fontSize: 7.5, cellPadding: 2.5 },
                columnStyles: {
                    0: { halign: 'center', cellWidth: 8 },
                    3: { fontStyle: 'bold', textColor: [30, 64, 175] }
                },
                margin: { left: 14, right: 14 }
            });

            doc.save("Departure_Group_{{ \Illuminate\Support\Str::slug($group->group_name) }}_{{ now()->format('Ymd') }}.pdf");
        }
    </script>
</body>

</html>
