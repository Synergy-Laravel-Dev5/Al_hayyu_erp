@extends('layout.master')

@section('title', 'Company Ledger - ' . $company->name)

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container">

                <!-- TOP BAR -->
                <div class="py-3 d-flex justify-content-between align-items-center">
                    <h4 class="fs-18 fw-semibold m-0">
                        <i class="fas fa-building text-primary me-2"></i>
                        Company Ledger — {{ $company->name }}
                    </h4>
                    <div class="d-flex gap-2">
                        <button id="exportExcel" onclick="exportExcel()" class="btn btn-success btn-sm shadow-sm">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </button>
                        <button id="exportPDF" class="btn btn-danger btn-sm shadow-sm">
                            <i class="fas fa-file-pdf me-1"></i> Export PDF
                        </button>
                        <a href="{{ route('transaction.company-ledger.filter') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Back
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">

                            <!-- CARD HEADER -->
                            <div class="card-header bg-primary text-white py-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-file-invoice-dollar me-2"></i>
                                    Ledger Summary
                                </h5>
                            </div>

                            <div class="card-body p-4" id="ledgerContent">

                                @if (request('from_date') && request('to_date'))
                                    <div class="alert alert-info py-2 mb-4 shadow-sm rounded-3">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Transactions filtered between
                                        <strong>{{ \Carbon\Carbon::parse(request('from_date'))->format('d M, Y') }}</strong>
                                        and
                                        <strong>{{ \Carbon\Carbon::parse(request('to_date'))->format('d M, Y') }}</strong>.
                                        <br><small>Booking totals reflect all bookings for this company regardless of
                                            date.</small>
                                    </div>
                                @endif

                                {{-- Report Information --}}
                                <div class="border rounded-3 p-3 mb-4 bg-light">
                                    <h6 class="fw-bold text-secondary mb-3">
                                        <i class="fas fa-info-circle me-2"></i> Report Information
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Company:</strong> {{ $company->name }}</p>
                                            <p class="mb-1"><strong>Total Bookings:</strong> {{ $bookingsCount }}</p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Total Pax:</strong> {{ $totalPax }}</p>
                                            <p class="mb-1"><strong>Generated On:</strong>
                                                {{ \Carbon\Carbon::now()->format('d M, Y h:i A') }}</p>
                                        </div>
                                    </div>
                                </div>

                                {{-- Summary Cards --}}
                                <div class="row g-3 mb-4">
                                    <div class="col-6 col-md-3">
                                        <div class="card border-0 shadow-sm h-100 text-center">
                                            <div class="card-body py-3">
                                                <div class="text-muted small mb-1">Total Bookings</div>
                                                <div class="fs-4 fw-bold">{{ $bookingsCount }}</div>
                                                <div class="text-muted small">{{ $totalPax }} pax</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="card border-0 shadow-sm h-100 text-center">
                                            <div class="card-body py-3">
                                                <div class="text-muted small mb-1">Total Booking Amount</div>
                                                <div class="fs-5 fw-bold text-primary">
                                                    PKR {{ number_format($totalBooking, 0) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="card border-0 shadow-sm h-100 text-center">
                                            <div class="card-body py-3">
                                                <div class="text-muted small mb-1">Total Received</div>
                                                <div class="fs-5 fw-bold text-success">
                                                    PKR {{ number_format($totalPaid, 0) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="card border-0 shadow-sm h-100 text-center">
                                            <div class="card-body py-3">
                                                <div class="text-muted small mb-1">Remaining Balance</div>
                                                <div
                                                    class="fs-5 fw-bold {{ $balance > 0 ? 'text-danger' : 'text-success' }}">
                                                    PKR {{ number_format($balance, 0) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Payment Plan Breakdown Summary Cards (Dashboard Style) --}}
                                <div class="row g-3 mb-4">
                                    <!-- Full Payment -->
                                    <div class="col-6 col-md-3">
                                        <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #198754 !important;">
                                            <div class="card-body py-3 px-3">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Full Payment</span>
                                                        <h4 class="fw-bold text-success mb-0">{{ number_format($paymentPlanCounts['full_payment'] ?? 0) }}</h4>
                                                        <small class="text-muted">Bookings / Clients</small>
                                                    </div>
                                                    <div class="bg-success bg-opacity-10 p-2 rounded-circle text-success">
                                                        <i class="fas fa-check-double fa-lg"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 1st Installment -->
                                    <div class="col-6 col-md-3">
                                        <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #0d6efd !important;">
                                            <div class="card-body py-3 px-3">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">1st Payment</span>
                                                        <h4 class="fw-bold text-primary mb-0">{{ number_format($paymentPlanCounts['first_installment'] ?? 0) }}</h4>
                                                        <small class="text-muted">Bookings / Clients</small>
                                                    </div>
                                                    <div class="bg-primary bg-opacity-10 p-2 rounded-circle text-primary">
                                                        <i class="fas fa-file-invoice-dollar fa-lg"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2nd Installment -->
                                    <div class="col-6 col-md-3">
                                        <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #fd7e14 !important;">
                                            <div class="card-body py-3 px-3">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">2nd Payment</span>
                                                        <h4 class="fw-bold mb-0" style="color: #fd7e14 !important;">{{ number_format($paymentPlanCounts['second_installment'] ?? 0) }}</h4>
                                                        <small class="text-muted">Bookings / Clients</small>
                                                    </div>
                                                    <div class="p-2 rounded-circle" style="background-color: rgba(253, 126, 20, 0.1); color: #fd7e14;">
                                                        <i class="fas fa-calendar-check fa-lg"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 3rd Installment -->
                                    <div class="col-6 col-md-3">
                                        <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #6f42c1 !important;">
                                            <div class="card-body py-3 px-3">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">3rd Payment</span>
                                                        <h4 class="fw-bold mb-0" style="color: #6f42c1 !important;">{{ number_format($paymentPlanCounts['third_installment'] ?? 0) }}</h4>
                                                        <small class="text-muted">Bookings / Clients</small>
                                                    </div>
                                                    <div class="p-2 rounded-circle" style="background-color: rgba(111, 66, 193, 0.1); color: #6f42c1;">
                                                        <i class="fas fa-coins fa-lg"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Bookings Table --}}
                                <h6 class="fw-bold text-secondary mb-3">
                                    <i class="fas fa-briefcase me-2"></i> Bookings ({{ $bookingsCount }})
                                </h6>
                                <div class="table-responsive mb-4 shadow-sm rounded-3 border">
                                    <table id="bookingsTable" class="table table-hover align-middle mb-0">
                                        <thead class="table-primary">
                                            <tr>
                                                <th>#</th>
                                                <th>Booking Date</th>
                                                <th>Client Name</th>
                                                <th>Payment Stage</th>
                                                <th>Package</th>
                                                <th>Pax</th>
                                                <th>Total Amount</th>
                                                <th>Received</th>
                                                <th>Balance</th>
                                                <th class="no-pdf text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($bookings as $b)
                                                <tr>
                                                    <td>#{{ $b->id }}</td>
                                                    <td>{{ $b->created_at ? $b->created_at->format('d M, Y') : '-' }}</td>
                                                    <td>
                                                        @php
                                                            $clientNames = [];
                                                            if ($b->client && !empty($b->client->name)) {
                                                                $clientNames[] = $b->client->name;
                                                            }
                                                            if ($b->persons && $b->persons->count() > 0) {
                                                                foreach ($b->persons as $person) {
                                                                    $pName = trim($person->full_name ?: (($person->given_name ?? '') . ' ' . ($person->surname ?? '')));
                                                                    if (!empty($pName) && !in_array($pName, $clientNames)) {
                                                                        $clientNames[] = $pName;
                                                                    }
                                                                }
                                                            }
                                                            $clientDisplay = !empty($clientNames) ? implode(', ', $clientNames) : ($b->contact_person_name ?? '—');
                                                        @endphp
                                                        <span class="fw-medium text-dark">{{ $clientDisplay }}</span>
                                                    </td>
                                                    <td>
                                                        @php
                                                            $bStage = $b->payment_stage ?? 'Pending';
                                                            $bBadgeClass = match($bStage) {
                                                                'Full Payment' => 'bg-success',
                                                                '1st Payment'  => 'bg-primary',
                                                                '2nd Payment'  => 'bg-warning text-dark',
                                                                '3rd Payment'  => 'text-white',
                                                                default        => 'bg-secondary',
                                                            };
                                                            $bCustomStyle = ($bStage === '3rd Payment') ? 'background-color: #6f42c1;' : '';
                                                        @endphp
                                                        <span class="badge {{ $bBadgeClass }}" style="{{ $bCustomStyle }}">{{ $bStage }}</span>
                                                    </td>
                                                    <td>{{ ucfirst($b->package_type ?? '-') }}
                                                        {{ $b->package_name ? '- ' . $b->package_name : '' }}</td>
                                                    <td>{{ $b->no_of_pax ?? '-' }}</td>
                                                    <td>PKR {{ number_format($b->total_amount, 2) }}</td>
                                                    <td class="text-success fw-semibold">
                                                        PKR {{ number_format($b->calculated_received ?? $b->total_received, 2) }}
                                                    </td>
                                                    <td
                                                        class="fw-semibold {{ ($b->calculated_balance ?? $b->balance) > 0 ? 'text-danger' : 'text-success' }}">
                                                        PKR {{ number_format($b->calculated_balance ?? $b->balance, 2) }}
                                                    </td>
                                                    @can('booking_show')
                                                        <td class="text-center no-pdf">
                                                            <a href="{{ route('booking.show', $b->id) }}"
                                                                class="btn btn-sm btn-outline-primary">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                        </td>
                                                    @endcan
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="10" class="text-center text-muted py-4">
                                                        No bookings found for this company.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        @if ($bookingsCount > 0)
                                            <tfoot class="table-light fw-bold">
                                                <tr>
                                                    <td colspan="6">Totals</td>
                                                    <td>PKR {{ number_format($totalBooking, 2) }}</td>
                                                    <td class="text-success">PKR {{ number_format($totalPaid, 2) }}
                                                    </td>
                                                    <td class="{{ $balance > 0 ? 'text-danger' : 'text-success' }}">PKR {{ number_format($balance, 2) }}</td>
                                                    <td class="no-pdf"></td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>

                                {{-- Transactions Table --}}
                                <h6 class="fw-bold text-secondary mb-3">
                                    <i class="fas fa-money-check-alt me-2"></i> Transactions ({{ $transactions->count() }})
                                </h6>
                                <div class="table-responsive mb-4 shadow-sm rounded-3 border">
                                    <table id="transactionsTable" class="table table-hover align-middle mb-0">
                                        <thead class="table-primary">
                                            <tr>
                                                <th>#</th>
                                                <th>Date</th>
                                                <th>Client Name</th>
                                                <th>Booking</th>
                                                <th>Payment Stage</th>
                                                <th>Payment Type</th>
                                                <th>Reference No</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($transactions as $t)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($t->payment_date)->format('d M, Y') }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $tClientName = $t->client->name ?? null;
                                                            if (!$tClientName && $t->booking) {
                                                                if ($t->booking->client && !empty($t->booking->client->name)) {
                                                                    $tClientName = $t->booking->client->name;
                                                                } elseif ($t->booking->persons && $t->booking->persons->count() > 0) {
                                                                    $tPersons = [];
                                                                    foreach ($t->booking->persons as $tp) {
                                                                        $pName = trim($tp->full_name ?: (($tp->given_name ?? '') . ' ' . ($tp->surname ?? '')));
                                                                        if (!empty($pName) && !in_array($pName, $tPersons)) {
                                                                            $tPersons[] = $pName;
                                                                        }
                                                                    }
                                                                    if (!empty($tPersons)) {
                                                                        $tClientName = implode(', ', $tPersons);
                                                                    }
                                                                }
                                                            }
                                                            $tClientName = $tClientName ?: ($t->booking->contact_person_name ?? '—');
                                                        @endphp
                                                        <span class="fw-medium text-dark">{{ $tClientName }}</span>
                                                    </td>
                                                    <td>{{ $t->booking ? '#' . $t->booking->id : '-' }}</td>
                                                    <td>
                                                        @php
                                                            $txStage = $bookingTxnOrders[$t->id] ?? null;
                                                            if (!$txStage) {
                                                                if ($t->status === 'confirmed') {
                                                                    $txStage = 'Payment';
                                                                } elseif ($t->status === 'pending') {
                                                                    $txStage = 'Pending';
                                                                } else {
                                                                    $txStage = ucfirst($t->status);
                                                                }
                                                            }
                                                            $txBadgeClass = match($txStage) {
                                                                'Full Payment' => 'bg-success',
                                                                '1st Payment'  => 'bg-primary',
                                                                '2nd Payment'  => 'bg-warning text-dark',
                                                                '3rd Payment'  => 'text-white',
                                                                'Pending'      => 'bg-secondary',
                                                                default        => 'bg-info text-dark',
                                                            };
                                                            $txCustomStyle = ($txStage === '3rd Payment') ? 'background-color: #6f42c1;' : '';
                                                        @endphp
                                                        <span class="badge {{ $txBadgeClass }}" style="{{ $txCustomStyle }}">{{ $txStage }}</span>
                                                    </td>
                                                    <td>{{ ucfirst(str_replace('_', ' ', $t->payment_type)) }}</td>
                                                    <td>{{ $t->reference_number ?? '-' }}</td>
                                                    <td class="text-success fw-semibold">
                                                        PKR {{ number_format($t->amount, 2) }}
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge {{ ['confirmed' => 'bg-success', 'pending' => 'bg-warning text-dark', 'rejected' => 'bg-danger'][$t->status] ?? 'bg-secondary' }}">
                                                            {{ ucfirst($t->status) }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="9" class="text-center text-muted py-4">
                                                        No transactions found.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        @if ($transactions->count() > 0)
                                            <tfoot class="table-light fw-bold">
                                                <tr>
                                                    <td colspan="7">Confirmed Total</td>
                                                    <td class="text-success">PKR {{ number_format($transactionsPaid, 2) }}
                                                    </td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>

                                {{-- Final Summary --}}
                                <div class="row justify-content-end">
                                    <div class="col-md-6">
                                        <div class="border rounded-3 p-4 bg-light shadow-sm">
                                            <h6 class="fw-bold text-secondary mb-3">
                                                <i class="fas fa-calculator me-2"></i> Final Summary
                                            </h6>
                                            <table class="table table-sm table-borderless mb-0">
                                                <tr>
                                                    <td>Total Booking Amount</td>
                                                    <td class="text-end fw-semibold">PKR {{ number_format($totalBooking, 2) }}</td>
                                                </tr>
                                                @if ($bookingReceived > 0)
                                                    <tr>
                                                        <td>Total Received (Direct Bookings)</td>
                                                        <td class="text-end">PKR {{ number_format($bookingReceived, 2) }}</td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <td>Total Received (Confirmed Transactions)</td>
                                                    <td class="text-end">PKR {{ number_format($transactionsPaid, 2) }}</td>
                                                </tr>
                                                <tr class="fw-bold border-top">
                                                    <td>Grand Total Received</td>
                                                    <td class="text-end text-success">PKR {{ number_format($totalPaid, 2) }}</td>
                                                </tr>
                                                <tr class="fw-bold border-top">
                                                    <td>Remaining Balance</td>
                                                    <td
                                                        class="text-end {{ $balance > 0 ? 'text-danger' : 'text-success' }}">
                                                        PKR {{ number_format($balance, 2) }}
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- PDF Export Scripts --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.getElementById('exportPDF').addEventListener('click', function() {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF();

            const printedOnDateTime = "{{ \Carbon\Carbon::now()->format('d/M/Y h:i A') }}";
            const pageWidth = doc.internal.pageSize.width;

            doc.setFontSize(10);
            doc.setTextColor(128, 128, 128);
            const textWidth = doc.getTextWidth(`PRINTED ON: ${printedOnDateTime}`);
            doc.text(`PRINTED ON: ${printedOnDateTime}`, pageWidth - textWidth - 14, 10);

            doc.setTextColor(0, 0, 0);
            doc.setFontSize(16);
            doc.text("Company Ledger - {{ $company->name }}", 14, 20);

            doc.setFontSize(10);
            doc.text(`Total Bookings: {{ $bookingsCount }}   |   Total Pax: {{ $totalPax }}`, 14, 28);
            doc.text(`Total Amount: PKR {{ number_format($totalBooking, 2) }}   |   Total Received: PKR {{ number_format($totalPaid, 2) }}`, 14, 34);
            doc.text(
                `Remaining Balance: PKR {{ number_format($balance, 2) }}`,
                14, 40);
            doc.text(`Payment Stages: Full Payment: {{ $paymentPlanCounts['full_payment'] ?? 0 }}  |  1st Payment: {{ $paymentPlanCounts['first_installment'] ?? 0 }}  |  2nd Payment: {{ $paymentPlanCounts['second_installment'] ?? 0 }}  |  3rd Payment: {{ $paymentPlanCounts['third_installment'] ?? 0 }}`, 14, 46);

            doc.setFontSize(12);
            doc.text("Bookings", 14, 56);
            doc.autoTable({
                html: '#bookingsTable',
                startY: 60,
                theme: 'grid',
                headStyles: {
                    fillColor: [41, 128, 185]
                },
                styles: {
                    fontSize: 7.5
                },
                columnStyles: {
                    9: {
                        cellWidth: 0
                    }
                },
                didParseCell: function(data) {
                    if (data.column.index === 9) data.cell.text = [];
                }
            });

            let nextY = doc.lastAutoTable.finalY + 10;
            doc.setFontSize(12);
            doc.text("Transactions", 14, nextY);
            doc.autoTable({
                html: '#transactionsTable',
                startY: nextY + 4,
                theme: 'grid',
                headStyles: {
                    fillColor: [41, 128, 185]
                },
                styles: {
                    fontSize: 7.5
                }
            });

            doc.save(
                `Company_Ledger_{{ \Illuminate\Support\Str::slug($company->name) }}_{{ \Carbon\Carbon::now()->format('d_M_Y') }}.pdf`
                );
        });

        // ══════════════════════════════════════════════
        //  EXCEL EXPORT
        // ══════════════════════════════════════════════
        function exportExcel() {
            if (typeof XLSX === 'undefined') {
                alert('Unable to load Excel library. Please check your internet connection and try again.');
                return;
            }

            const wb = XLSX.utils.book_new();

            /* ── Sheet 1: Summary ── */
            const summaryData = [
                ["COMPANY LEDGER REPORT"],
                [],
                ["Company Name", "{{ addslashes($company->name) }}"],
                ["Generated On", "{{ \Carbon\Carbon::now()->format('d M, Y h:i A') }}"],
                @if (request('from_date') && request('to_date'))
                ["Filtered Date Range", "{{ \Carbon\Carbon::parse(request('from_date'))->format('d M, Y') }} to {{ \Carbon\Carbon::parse(request('to_date'))->format('d M, Y') }}"],
                @endif
                [],
                ["────────────────────────────────────────", "──────────────────"],
                ["OVERALL FINANCIAL SUMMARY", ""],
                ["────────────────────────────────────────", "──────────────────"],
                ["Total Bookings", {{ (int) $bookingsCount }}],
                ["Total Pilgrims (Pax)", {{ (int) $totalPax }}],
                ["Total Booking Amount (PKR)", {{ (float) $totalBooking }}],
                ["Total Received (PKR)", {{ (float) $totalPaid }}],
                ["Remaining Balance (PKR)", {{ (float) $balance }}],
                [],
                ["────────────────────────────────────────", "──────────────────"],
                ["PAYMENT STAGES BREAKDOWN", ""],
                ["────────────────────────────────────────", "──────────────────"],
                ["Full Payment Bookings", {{ (int) ($paymentPlanCounts['full_payment'] ?? 0) }}],
                ["1st Payment Bookings", {{ (int) ($paymentPlanCounts['first_installment'] ?? 0) }}],
                ["2nd Payment Bookings", {{ (int) ($paymentPlanCounts['second_installment'] ?? 0) }}],
                ["3rd Payment Bookings", {{ (int) ($paymentPlanCounts['third_installment'] ?? 0) }}],
                ["Pending Payment Bookings", {{ (int) ($paymentPlanCounts['pending'] ?? 0) }}],
            ];

            const wsSummary = XLSX.utils.aoa_to_sheet(summaryData);
            wsSummary['!cols'] = [
                { wch: 35 },
                { wch: 30 }
            ];
            XLSX.utils.book_append_sheet(wb, wsSummary, "Summary");

            /* ── Sheet 2: Bookings ── */
            const bookingHeaders = [
                "#",
                "Booking Date",
                "Booking No",
                "Client Name",
                "Payment Stage",
                "Package",
                "Pax",
                "Total Amount (PKR)",
                "Received (PKR)",
                "Balance (PKR)"
            ];

            const bookingRows = [];
            @foreach ($bookings as $b)
                @php
                    $clientNames = [];
                    if ($b->client && !empty($b->client->name)) {
                        $clientNames[] = $b->client->name;
                    }
                    if ($b->persons && $b->persons->count() > 0) {
                        foreach ($b->persons as $person) {
                            $pName = trim($person->full_name ?: (($person->given_name ?? '') . ' ' . ($person->surname ?? '')));
                            if (!empty($pName) && !in_array($pName, $clientNames)) {
                                $clientNames[] = $pName;
                            }
                        }
                    }
                    $clientDisplay = !empty($clientNames) ? implode(', ', $clientNames) : ($b->contact_person_name ?? '—');
                    $pkgDisplay = ucfirst($b->package_type ?? '-') . ($b->package_name ? ' - ' . $b->package_name : '');
                @endphp
                bookingRows.push([
                    "{{ '#' . $b->id }}",
                    "{{ $b->created_at ? $b->created_at->format('d M, Y') : '-' }}",
                    "{{ $b->booking_number ?? ('BK-' . $b->id) }}",
                    "{{ addslashes($clientDisplay) }}",
                    "{{ $b->payment_stage ?? 'Pending' }}",
                    "{{ addslashes($pkgDisplay) }}",
                    {{ (int) ($b->no_of_pax ?? 0) }},
                    {{ (float) $b->total_amount }},
                    {{ (float) ($b->calculated_received ?? $b->total_received) }},
                    {{ (float) ($b->calculated_balance ?? $b->balance) }}
                ]);
            @endforeach

            @if ($bookingsCount > 0)
                bookingRows.push(["", "", "", "", "", "", "", "", "", ""]);
                bookingRows.push([
                    "Totals",
                    "",
                    "",
                    "",
                    "",
                    "",
                    {{ (int) $totalPax }},
                    {{ (float) $totalBooking }},
                    {{ (float) $totalPaid }},
                    {{ (float) $balance }}
                ]);
            @endif

            const wsBookings = XLSX.utils.aoa_to_sheet([bookingHeaders, ...bookingRows]);
            wsBookings['!cols'] = [
                { wch: 8 },
                { wch: 15 },
                { wch: 18 },
                { wch: 30 },
                { wch: 16 },
                { wch: 25 },
                { wch: 8 },
                { wch: 20 },
                { wch: 18 },
                { wch: 18 },
            ];
            XLSX.utils.book_append_sheet(wb, wsBookings, "Bookings");

            /* ── Sheet 3: Transactions ── */
            const txHeaders = [
                "#",
                "Date",
                "Client Name",
                "Booking No",
                "Payment Stage",
                "Payment Type",
                "Reference No",
                "Amount (PKR)",
                "Status"
            ];

            const txRows = [];
            @foreach ($transactions as $t)
                @php
                    $tClientName = $t->client->name ?? null;
                    if (!$tClientName && $t->booking) {
                        if ($t->booking->client && !empty($t->booking->client->name)) {
                            $tClientName = $t->booking->client->name;
                        } elseif ($t->booking->persons && $t->booking->persons->count() > 0) {
                            $tPersons = [];
                            foreach ($t->booking->persons as $tp) {
                                $pName = trim($tp->full_name ?: (($tp->given_name ?? '') . ' ' . ($tp->surname ?? '')));
                                if (!empty($pName) && !in_array($pName, $tPersons)) {
                                    $tPersons[] = $pName;
                                }
                            }
                            if (!empty($tPersons)) {
                                $tClientName = implode(', ', $tPersons);
                            }
                        }
                    }
                    $tClientName = $tClientName ?: ($t->booking->contact_person_name ?? '—');

                    $txStage = $bookingTxnOrders[$t->id] ?? null;
                    if (!$txStage) {
                        if ($t->status === 'confirmed') {
                            $txStage = 'Payment';
                        } elseif ($t->status === 'pending') {
                            $txStage = 'Pending';
                        } else {
                            $txStage = ucfirst($t->status);
                        }
                    }
                @endphp
                txRows.push([
                    {{ $loop->iteration }},
                    "{{ \Carbon\Carbon::parse($t->payment_date)->format('d M, Y') }}",
                    "{{ addslashes($tClientName) }}",
                    "{{ $t->booking ? ($t->booking->booking_number ?? ('BK-' . $t->booking->id)) : '-' }}",
                    "{{ $txStage }}",
                    "{{ ucfirst(str_replace('_', ' ', $t->payment_type)) }}",
                    "{{ addslashes($t->reference_number ?? '—') }}",
                    {{ (float) $t->amount }},
                    "{{ ucfirst($t->status) }}"
                ]);
            @endforeach

            @if ($transactions->count() > 0)
                txRows.push(["", "", "", "", "", "", "", "", ""]);
                txRows.push([
                    "",
                    "",
                    "",
                    "",
                    "",
                    "Total Confirmed Paid:",
                    "",
                    {{ (float) $transactionsPaid }},
                    ""
                ]);
            @endif

            const wsTx = XLSX.utils.aoa_to_sheet([txHeaders, ...txRows]);
            wsTx['!cols'] = [
                { wch: 6 },
                { wch: 15 },
                { wch: 25 },
                { wch: 18 },
                { wch: 16 },
                { wch: 18 },
                { wch: 20 },
                { wch: 18 },
                { wch: 12 },
            ];
            XLSX.utils.book_append_sheet(wb, wsTx, "Transactions");

            /* ── Download ── */
            const filename = `Company_Ledger_{{ \Illuminate\Support\Str::slug($company->name) }}_{{ \Carbon\Carbon::now()->format('d_M_Y') }}.xlsx`;
            XLSX.writeFile(wb, filename);
        }
    </script>

@endsection
