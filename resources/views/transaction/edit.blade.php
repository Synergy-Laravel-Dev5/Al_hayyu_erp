@extends('layout.master')

@section('title', 'Edit Transaction')

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- TOP BAR -->
                <div class="py-3 d-flex align-items-center justify-content-between">
                    <h4 class="fs-18 fw-semibold m-0">Edit Transaction</h4>
                    <a href="{{ route('transaction.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back
                    </a>
                </div>

                <!-- ERRORS -->
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-body">

                        <form action="{{ route('transaction.update', $transaction->id) }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="row">

                                @php
                                    $currentBookingFor = old(
                                        'booking_for',
                                        $transaction->company_id ? 'company' : 'client',
                                    );
                                @endphp

                                @if (isCompanyUser())
                                    <input type="hidden" name="booking_for" id="booking_for" value="company">
                                    <input type="hidden" name="company_id" id="company_id" value="{{ getAuthCompanyId() }}">
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Company</label>
                                        <input type="text" class="form-control bg-light" value="{{ optional(getAuthCompany())->company_name ?? (optional(getAuthCompany())->name ?? 'My Company') }}" readonly>
                                    </div>
                                @else
                                    <!-- Booking For -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-medium">Booking For <span
                                                class="text-danger">*</span></label>
                                        <select name="booking_for" id="booking_for"
                                            class="form-select @error('booking_for') is-invalid @enderror" required>
                                            <option value="client" {{ $currentBookingFor == 'client' ? 'selected' : '' }}>
                                                Client</option>
                                            <option value="company" {{ $currentBookingFor == 'company' ? 'selected' : '' }}>
                                                Company</option>
                                        </select>
                                        @error('booking_for')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Client -->
                                    <div class="col-md-6 mb-3" id="client_wrapper">
                                        <label class="form-label fw-medium">Client <span class="text-danger">*</span></label>
                                        <select name="client_id" id="client_id"
                                            class="form-select @error('client_id') is-invalid @enderror">
                                            <option value="">-- Select Client --</option>
                                            @foreach ($clients as $client)
                                                <option value="{{ $client->id }}"
                                                    {{ old('client_id', $transaction->client_id) == $client->id ? 'selected' : '' }}>
                                                    {{ $client->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('client_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Company -->
                                    <div class="col-md-6 mb-3 d-none" id="company_wrapper">
                                        <label class="form-label fw-medium">Company <span class="text-danger">*</span></label>
                                        <select name="company_id" id="company_id"
                                            class="form-select @error('company_id') is-invalid @enderror">
                                            <option value="">-- Select Company --</option>
                                            @foreach ($companies as $company)
                                                <option value="{{ $company->id }}"
                                                    {{ old('company_id', $transaction->company_id) == $company->id ? 'selected' : '' }}>
                                                    {{ $company->company_name ?? $company->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('company_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif

                                <!-- Booking Selector: NOW VISIBLE, user must manually pick which booking this payment belongs to -->
                                <div class="col-md-6 mb-3" id="booking_wrapper">
                                    <label class="form-label fw-medium">
                                        Select Booking <span class="text-danger">*</span>
                                        <small class="text-muted d-block">Choose the specific booking this payment is
                                            for</small>
                                    </label>
                                    <select name="booking_id" id="booking_id"
                                        class="form-select @error('booking_id') is-invalid @enderror" required>
                                        <option value="">-- Select Client/Company first --</option>
                                    </select>
                                    @error('booking_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Live Booking Financial Breakdown Card -->
                                <div class="col-12 mb-3 d-none" id="booking_financial_card">
                                    <div class="card border border-primary border-opacity-25 bg-light-subtle shadow-sm mb-0">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom flex-wrap gap-2">
                                                <div>
                                                    <span class="fw-bold text-primary">
                                                        <i class="mdi mdi-calculator me-1"></i> Booking Payment Summary: <span id="info_booking_no" class="text-dark">-</span>
                                                    </span>
                                                    <div id="info_client_details" class="small text-muted mt-1"></div>
                                                </div>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" id="info_package_name">-</span>
                                            </div>
                                            <div class="row g-2 text-center">
                                                <div class="col-6 col-md-3">
                                                    <div class="p-2 border rounded bg-white shadow-xs">
                                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 11px;">Total Booking Amount</div>
                                                        <div class="fs-15 fw-bold text-dark mt-1" id="info_total_amount">PKR 0</div>
                                                    </div>
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <div class="p-2 border rounded bg-white shadow-xs">
                                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 11px;">Advance / Initial Paid</div>
                                                        <div class="fs-15 fw-bold text-success mt-1" id="info_advance_amount">PKR 0</div>
                                                    </div>
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <div class="p-2 border rounded bg-white shadow-xs">
                                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 11px;">Current Remaining</div>
                                                        <div class="fs-15 fw-bold text-danger mt-1" id="info_current_balance">PKR 0</div>
                                                    </div>
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <div class="p-2 border rounded bg-white shadow-xs" id="info_new_balance_box" style="border-width: 2px !important;">
                                                        <div class="text-muted small text-uppercase fw-semibold" style="font-size: 11px;">New Remaining (After This)</div>
                                                        <div class="fs-15 fw-bold text-primary mt-1" id="info_new_balance">PKR 0</div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div id="overpayment_warning" class="alert alert-warning py-1 px-2 mt-2 mb-0 d-none small">
                                                <i class="mdi mdi-alert-circle-outline me-1"></i>
                                                <span id="overpayment_text">Entered amount exceeds remaining balance.</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Hidden source list of all bookings, used by JS to build the visible dropdown above -->
                                <div style="display:none;">
                                    <select id="all_bookings_source">
                                        @foreach ($bookings as $booking)
                                            @php
                                                $bParty = $booking->company->company_name ?? ($booking->company->name ?? ($booking->client->name ?? 'Booking'));
                                                $bPkgName = $booking->package->name ?? ($booking->package_name ?? ($booking->package_type . ' ' . $booking->package_year));
                                                $bBal = (float) ($booking->balance ?? 0);
                                                $bTotal = (float) ($booking->total_amount ?? 0);
                                                $bRec = (float) ($booking->total_received ?? 0);
                                                $bNo = $booking->booking_number ?? ('#' . $booking->id);

                                                // Extract Client / Pilgrim / Passport Info
                                                $pilgrimNames = [];
                                                $passportNumbers = [];

                                                if ($booking->client && !empty($booking->client->name)) {
                                                    $pilgrimNames[] = $booking->client->name;
                                                }
                                                if (!empty($booking->passport_number)) {
                                                    $passportNumbers[] = $booking->passport_number;
                                                }

                                                if ($booking->persons && $booking->persons->count() > 0) {
                                                    foreach ($booking->persons as $person) {
                                                        $pName = trim($person->full_name ?: (($person->given_name ?? '') . ' ' . ($person->surname ?? '')));
                                                        if (!empty($pName) && !in_array($pName, $pilgrimNames)) {
                                                            $pilgrimNames[] = $pName;
                                                        }
                                                        if (!empty($person->passport_number) && !in_array($person->passport_number, $passportNumbers)) {
                                                            $passportNumbers[] = $person->passport_number;
                                                        }
                                                    }
                                                }

                                                $namesSummary = !empty($pilgrimNames) ? implode(', ', array_slice($pilgrimNames, 0, 2)) . (count($pilgrimNames) > 2 ? ' +' . (count($pilgrimNames) - 2) : '') : '';
                                                $passSummary = !empty($passportNumbers) ? implode(', ', array_slice($passportNumbers, 0, 2)) . (count($passportNumbers) > 2 ? ' +' . (count($passportNumbers) - 2) : '') : '';

                                                $detailsParts = [];
                                                if (!empty($namesSummary)) {
                                                    $detailsParts[] = 'Client/Pax: ' . $namesSummary;
                                                }
                                                if (!empty($passSummary)) {
                                                    $detailsParts[] = 'Pass: ' . $passSummary;
                                                }
                                                $detailsStr = !empty($detailsParts) ? ' — ' . implode(' | ', $detailsParts) : '';
                                            @endphp
                                            <option value="{{ $booking->id }}"
                                                data-client-id="{{ $booking->client_id }}"
                                                data-company-id="{{ $booking->company_id }}"
                                                data-booking-no="{{ $bNo }}"
                                                data-package="{{ $bPkgName }}"
                                                data-party="{{ $bParty }}"
                                                data-client-name="{{ $namesSummary }}"
                                                data-passport="{{ $passSummary }}"
                                                data-total="{{ $bTotal }}"
                                                data-advance="{{ $bRec }}"
                                                data-balance="{{ $bBal }}">
                                                {{ $bNo }} — {{ $bParty }}{{ $detailsStr }} ({{ $bPkgName }}) | Total: PKR {{ number_format($bTotal, 0) }} | Remaining: PKR {{ number_format($bBal, 0) }}{{ $bBal <= 0 ? ' (Fully Paid)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Payment Type -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Payment Type <span
                                            class="text-danger">*</span></label>
                                    <select name="payment_type"
                                        class="form-select @error('payment_type') is-invalid @enderror" required>
                                        <option value="">-- Select --</option>
                                        <option value="cash"
                                            {{ old('payment_type', $transaction->payment_type) == 'cash' ? 'selected' : '' }}>
                                            Cash</option>
                                        <option value="bank_transfer"
                                            {{ old('payment_type', $transaction->payment_type) == 'bank_transfer' ? 'selected' : '' }}>
                                            Bank Transfer</option>
                                        <option value="cheque"
                                            {{ old('payment_type', $transaction->payment_type) == 'cheque' ? 'selected' : '' }}>
                                            Cheque</option>
                                        <option value="online"
                                            {{ old('payment_type', $transaction->payment_type) == 'online' ? 'selected' : '' }}>
                                            Online</option>
                                    </select>
                                    @error('payment_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Amount -->
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label fw-medium mb-0">Amount (PKR) <span class="text-danger">*</span></label>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none d-none" id="btn_fill_remaining" style="font-size: 11px; font-weight: 600;">
                                            <i class="mdi mdi-check-all me-1"></i> Pay Full Remaining (<span id="fill_remaining_label">0</span>)
                                        </button>
                                    </div>
                                    <input type="number" name="amount" id="amount_input" value="{{ old('amount', $transaction->amount) }}"
                                        class="form-control @error('amount') is-invalid @enderror" placeholder="0"
                                        min="1" required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Payment Date -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Payment Date <span
                                            class="text-danger">*</span></label>
                                    <input type="date" name="payment_date"
                                        value="{{ old('payment_date', \Carbon\Carbon::parse($transaction->payment_date)->format('Y-m-d')) }}"
                                        class="form-control @error('payment_date') is-invalid @enderror" required>
                                    @error('payment_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Reference Number -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Reference / Cheque No</label>
                                    <input type="text" name="reference_number"
                                        value="{{ old('reference_number', $transaction->reference_number) }}"
                                        class="form-control @error('reference_number') is-invalid @enderror"
                                        placeholder="TXN-123 / Cheque No">
                                    @error('reference_number')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Proof of Payment -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">
                                        Proof of Payment
                                        <small class="text-muted">(JPG, PNG, PDF — Max 2MB)</small>
                                    </label>

                                    @if ($transaction->proof_of_payment)
                                        <div class="mb-2">
                                            <small class="text-muted">Current file: </small>
                                            @php $ext = pathinfo($transaction->proof_of_payment, PATHINFO_EXTENSION); @endphp
                                            @if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png']))
                                                <a href="{{ asset('assets/images/transaction_proofs/' . $transaction->proof_of_payment) }}"
                                                    target="_blank">
                                                    <img src="{{ asset('assets/images/transaction_proofs/' . $transaction->proof_of_payment) }}"
                                                        height="50" class="rounded border">
                                                </a>
                                            @else
                                                <a href="{{ asset('assets/images/transaction_proofs/' . $transaction->proof_of_payment) }}"
                                                    target="_blank" class="btn btn-sm btn-outline-secondary">
                                                    <i class="mdi mdi-file-pdf-box me-1"></i> View PDF
                                                </a>
                                            @endif
                                        </div>
                                    @endif

                                    <input type="file" name="proof_of_payment"
                                        class="form-control @error('proof_of_payment') is-invalid @enderror"
                                        accept=".jpg,.jpeg,.png,.pdf">
                                    <small class="text-muted">Uploading a new file will replace the current one</small>
                                    @error('proof_of_payment')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Status -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Status <span class="text-danger">*</span></label>
                                    @if (isCompanyUser())
                                        <input type="hidden" name="status" value="{{ $transaction->status }}">
                                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between">
                                            <div>
                                                @if ($transaction->status === 'confirmed')
                                                    <span class="badge bg-success"><i class="mdi mdi-check-circle me-1"></i> Confirmed (Approved by Admin)</span>
                                                @elseif ($transaction->status === 'rejected')
                                                    <span class="badge bg-danger"><i class="mdi mdi-close-circle me-1"></i> Rejected</span>
                                                @else
                                                    <span class="badge bg-warning text-dark"><i class="mdi mdi-clock-outline me-1"></i> Pending (Awaiting Admin Approval)</span>
                                                @endif
                                                <div class="text-muted small mt-1" style="font-size: 11px;">
                                                    Status can only be modified by System Administrators.
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <select name="status" class="form-select @error('status') is-invalid @enderror"
                                            required>
                                            <option value="confirmed"
                                                {{ old('status', $transaction->status) == 'confirmed' ? 'selected' : '' }}>
                                                Confirmed</option>
                                            <option value="pending"
                                                {{ old('status', $transaction->status) == 'pending' ? 'selected' : '' }}>
                                                Pending</option>
                                            <option value="rejected"
                                                {{ old('status', $transaction->status) == 'rejected' ? 'selected' : '' }}>
                                                Rejected</option>
                                        </select>
                                        @error('status')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <!-- Notes -->
                                <div class="col-12 mb-4">
                                    <label class="form-label fw-medium">Notes</label>
                                    <textarea name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror"
                                        placeholder="Optional remarks...">{{ old('notes', $transaction->notes) }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-content-save me-1"></i> Update Transaction
                                </button>
                                <a href="{{ route('transaction.index') }}" class="btn btn-outline-secondary">
                                    Cancel
                                </a>
                            </div>

                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isCompanyUser     = {{ isCompanyUser() ? 'true' : 'false' }};
            const authCompanyId     = "{{ getAuthCompanyId() }}";
            const bookingForSelect  = document.getElementById('booking_for');
            const clientWrapper     = document.getElementById('client_wrapper');
            const companyWrapper    = document.getElementById('company_wrapper');
            const clientSelect      = document.getElementById('client_id');
            const companySelect     = document.getElementById('company_id');
            const bookingSelect     = document.getElementById('booking_id');
            const sourceSelect      = document.getElementById('all_bookings_source');
            const amountInput       = document.getElementById('amount_input');
            const financialCard     = document.getElementById('booking_financial_card');
            const btnFillRemaining  = document.getElementById('btn_fill_remaining');
            const fillRemainingLabel= document.getElementById('fill_remaining_label');

            const originalTxnAmount     = parseFloat("{{ $transaction->amount }}") || 0;
            const originalTxnStatus     = "{{ $transaction->status }}";
            const originalTxnBookingId  = "{{ $transaction->booking_id }}";

            // Build a rich JS array of all bookings from the hidden source select
            const allBookings = Array.from(sourceSelect.options).map(opt => ({
                value: opt.value,
                clientId: opt.dataset.clientId ? String(opt.dataset.clientId) : '',
                companyId: opt.dataset.companyId ? String(opt.dataset.companyId) : '',
                bookingNo: opt.dataset.bookingNo || ('#' + opt.value),
                packageName: opt.dataset.package || 'Booking',
                party: opt.dataset.party || '',
                clientName: opt.dataset.clientName || '',
                passport: opt.dataset.passport || '',
                total: parseFloat(opt.dataset.total) || 0,
                advance: parseFloat(opt.dataset.advance) || 0,
                balance: parseFloat(opt.dataset.balance) || 0,
                label: opt.textContent.trim(),
            }));

            // The booking already saved on this transaction (or the old() value if validation failed)
            const existingBookingId = "{{ old('booking_id', $transaction->booking_id) }}";

            function updateFinancialCard(selectedBookingId) {
                if (!selectedBookingId) {
                    if (financialCard) financialCard.classList.add('d-none');
                    if (btnFillRemaining) btnFillRemaining.classList.add('d-none');
                    return;
                }

                const booking = allBookings.find(b => String(b.value) === String(selectedBookingId));
                if (!booking) {
                    if (financialCard) financialCard.classList.add('d-none');
                    if (btnFillRemaining) btnFillRemaining.classList.add('d-none');
                    return;
                }

                financialCard.classList.remove('d-none');

                const total = booking.total;
                const advance = booking.advance;
                // If this is the current booking of this confirmed transaction,
                // the database balance currently includes this transaction's deduction.
                // We add it back to find the base remaining before this transaction.
                const isCurrentTxnBooking = String(selectedBookingId) === String(originalTxnBookingId) && originalTxnStatus === 'confirmed';
                const baseRemaining = isCurrentTxnBooking ? (booking.balance + originalTxnAmount) : booking.balance;
                const enteredAmount = parseFloat(amountInput.value) || 0;
                const newRemaining = baseRemaining - enteredAmount;

                document.getElementById('info_booking_no').textContent = booking.bookingNo;
                document.getElementById('info_package_name').textContent = booking.packageName;
                document.getElementById('info_total_amount').textContent = 'PKR ' + total.toLocaleString('en-US');
                document.getElementById('info_advance_amount').textContent = 'PKR ' + advance.toLocaleString('en-US');
                document.getElementById('info_current_balance').textContent = 'PKR ' + baseRemaining.toLocaleString('en-US');

                const clientDetailsEl = document.getElementById('info_client_details');
                if (clientDetailsEl) {
                    let parts = [];
                    if (booking.clientName) {
                        parts.push('<i class="mdi mdi-account me-1"></i><strong>' + booking.clientName + '</strong>');
                    }
                    if (booking.passport) {
                        parts.push('<i class="mdi mdi-passport me-1"></i>Passport: <strong>' + booking.passport + '</strong>');
                    }
                    clientDetailsEl.innerHTML = parts.join('&nbsp;&nbsp;|&nbsp;&nbsp;');
                }

                const newBalanceEl = document.getElementById('info_new_balance');
                const newBalanceBox = document.getElementById('info_new_balance_box');
                const warningBox = document.getElementById('overpayment_warning');
                const warningText = document.getElementById('overpayment_text');

                if (newRemaining <= 0 && baseRemaining > 0 && enteredAmount >= baseRemaining) {
                    newBalanceEl.textContent = 'PKR 0 (Fully Paid)';
                    newBalanceEl.className = 'fs-15 fw-bold text-success mt-1';
                    newBalanceBox.className = 'p-2 border border-success rounded bg-success-subtle';
                } else if (newRemaining < 0) {
                    newBalanceEl.textContent = 'PKR 0 (Overpaid by ' + Math.abs(newRemaining).toLocaleString('en-US') + ')';
                    newBalanceEl.className = 'fs-15 fw-bold text-warning mt-1';
                    newBalanceBox.className = 'p-2 border border-warning rounded bg-warning-subtle';
                } else {
                    newBalanceEl.textContent = 'PKR ' + Math.max(0, newRemaining).toLocaleString('en-US');
                    newBalanceEl.className = 'fs-15 fw-bold text-primary mt-1';
                    newBalanceBox.className = 'p-2 border border-primary rounded bg-primary-subtle';
                }

                if (enteredAmount > baseRemaining && baseRemaining > 0) {
                    warningBox.classList.remove('d-none');
                    warningText.textContent = `Warning: Payment amount (PKR ${enteredAmount.toLocaleString('en-US')}) exceeds remaining balance (PKR ${baseRemaining.toLocaleString('en-US')}) by PKR ${(enteredAmount - baseRemaining).toLocaleString('en-US')}.`;
                } else {
                    warningBox.classList.add('d-none');
                }

                // Quick-fill remaining button
                if (baseRemaining > 0 && baseRemaining !== enteredAmount) {
                    btnFillRemaining.classList.remove('d-none');
                    fillRemainingLabel.textContent = 'PKR ' + baseRemaining.toLocaleString('en-US');
                } else {
                    btnFillRemaining.classList.add('d-none');
                }
            }

            // Rebuild the visible booking dropdown based on selected client/company.
            function filterBookings(type, id, preserveExisting) {
                bookingSelect.innerHTML = '';

                if (!id) {
                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = type === 'company' ? '-- Select Company first --' : '-- Select Client first --';
                    bookingSelect.appendChild(placeholder);
                    updateFinancialCard(null);
                    return;
                }

                const strId = String(id);
                const matches = allBookings.filter(b =>
                    type === 'company' ? b.companyId === strId : b.clientId === strId
                );

                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = matches.length ?
                    '-- Select Booking --' :
                    '-- No booking found for this selection --';
                bookingSelect.appendChild(placeholder);

                matches.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.value;
                    opt.textContent = b.label;
                    bookingSelect.appendChild(opt);
                });

                if (preserveExisting && existingBookingId && matches.some(b => String(b.value) === String(existingBookingId))) {
                    bookingSelect.value = existingBookingId;
                } else if (matches.length === 1) {
                    bookingSelect.value = matches[0].value;
                }

                updateFinancialCard(bookingSelect.value);
            }

            function toggleFields(preserveExisting) {
                if (isCompanyUser) {
                    filterBookings('company', authCompanyId, preserveExisting);
                    return;
                }

                if (bookingForSelect && bookingForSelect.value === 'company') {
                    if (clientWrapper) clientWrapper.classList.add('d-none');
                    if (companyWrapper) companyWrapper.classList.remove('d-none');
                    if (clientSelect) clientSelect.removeAttribute('required');
                    if (companySelect) companySelect.setAttribute('required', 'required');

                    if (companySelect && companySelect.options.length === 2 && !companySelect.value) {
                        companySelect.selectedIndex = 1;
                    }

                    if (companySelect) filterBookings('company', companySelect.value, preserveExisting);
                } else {
                    if (companyWrapper) companyWrapper.classList.add('d-none');
                    if (clientWrapper) clientWrapper.classList.remove('d-none');
                    if (companySelect) companySelect.removeAttribute('required');
                    if (clientSelect) clientSelect.setAttribute('required', 'required');
                    if (clientSelect) filterBookings('client', clientSelect.value, preserveExisting);
                }
            }

            if (bookingForSelect) {
                bookingForSelect.addEventListener('change', function() {
                    toggleFields(false);
                });
            }
            if (clientSelect) {
                clientSelect.addEventListener('change', function() {
                    filterBookings('client', this.value, false);
                });
            }
            if (companySelect) {
                companySelect.addEventListener('change', function() {
                    filterBookings('company', this.value, false);
                });
            }
            if (bookingSelect) {
                bookingSelect.addEventListener('change', function() {
                    updateFinancialCard(this.value);
                });
            }
            if (amountInput) {
                amountInput.addEventListener('input', function() {
                    updateFinancialCard(bookingSelect.value);
                });
            }
            if (btnFillRemaining) {
                btnFillRemaining.addEventListener('click', function() {
                    const booking = allBookings.find(b => String(b.value) === String(bookingSelect.value));
                    if (booking) {
                        const isCurrentTxnBooking = String(booking.value) === String(originalTxnBookingId) && originalTxnStatus === 'confirmed';
                        const baseRemaining = isCurrentTxnBooking ? (booking.balance + originalTxnAmount) : booking.balance;
                        if (baseRemaining > 0) {
                            amountInput.value = baseRemaining;
                            updateFinancialCard(bookingSelect.value);
                        }
                    }
                });
            }

            toggleFields(true);
        });
    </script>

@endsection
