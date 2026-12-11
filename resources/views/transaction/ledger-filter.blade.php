@extends('layout.master')

@section('title', 'Client Ledger Filter')

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4">

                                <h4 class="fw-bold mb-4"><i class="mdi mdi-account-cash text-primary me-2"></i>Client Ledger
                                    Filter</h4>

                                <form action="{{ route('transaction.ledger.view') }}" method="POST">
                                    @csrf

                                    <div class="row">

                                        <!-- Select Client -->
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-medium">Select Client <span
                                                    class="text-danger">*</span></label>
                                            <select name="client_id" id="client_select" class="form-select" required>
                                                <option value="">-- Select Client --</option>
                                                <option value="all">All Clients</option>
                                                @foreach ($clients as $client)
                                                    @php
                                                        $pkgName =
                                                            $client->package->name ??
                                                            ($client->package->package_name ?? '');
                                                        if (
                                                            !$pkgName &&
                                                            $client->bookings &&
                                                            $client->bookings->isNotEmpty()
                                                        ) {
                                                            $b0 = $client->bookings->first();
                                                            $pkgName =
                                                                $b0->package_name ?:
                                                                $b0->package->name ??
                                                                    ($b0->package->package_name ?? '');
                                                        }
                                                    @endphp
                                                    <option value="{{ $client->id }}">
                                                        {{ $client->name }}{{ $pkgName ? ' — (' . $pkgName . ')' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- Select Booking (Approved Only) -->
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-medium">Select Booking <span
                                                    class="badge bg-success-subtle text-success ms-1">Approved
                                                    Only</span></label>
                                            <select name="booking_id" id="booking_select" class="form-select">
                                                <option value="all">All Approved Bookings</option>
                                            </select>
                                            <small class="text-muted">Select a specific approved booking or leave as "All
                                                Approved Bookings"</small>
                                        </div>

                                        <!-- From Date -->
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label fw-medium">From Date</label>
                                            <input type="date" name="from_date" class="form-control"
                                                value="{{ old('from_date') }}">
                                        </div>

                                        <!-- To Date -->
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label fw-medium">To Date</label>
                                            <input type="date" name="to_date" class="form-control"
                                                value="{{ old('to_date') }}">
                                        </div>

                                    </div>

                                    <div class="mt-4 text-end">
                                        <button type="submit" class="btn btn-primary px-5">Generate Ledger</button>
                                        <a href="{{ route('transaction.index') }}" class="btn btn-secondary px-4">Back</a>
                                    </div>

                                </form>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const clientSelect = document.getElementById('client_select');
            const bookingSelect = document.getElementById('booking_select');
            const approvedBookings = @json($approvedBookings);

            function updateBookingOptions() {
                const clientId = clientSelect.value;
                bookingSelect.innerHTML = '<option value="all">All Approved Bookings</option>';

                if (!clientId) return;

                let filtered = approvedBookings;
                if (clientId !== 'all') {
                    filtered = approvedBookings.filter(b => String(b.client_id) === String(clientId));
                }

                filtered.forEach(b => {
                    const option = document.createElement('option');
                    option.value = b.id;
                    const bNo = b.booking_number || ('#' + b.id);
                    const paxName = (b.persons && b.persons.length > 0 && b.persons[0].full_name) ?
                        b.persons[0].full_name :
                        (b.client ? b.client.name : (b.company ? b.company.company_name : ''));
                    const pkg = b.package_name || (b.package ? (b.package.package_name || b.package.name) :
                        (b.package_type ? b.package_type.toUpperCase() : ''));
                    const amt = b.total_amount ? Number(b.total_amount).toLocaleString() : '0';

                    let label = bNo;
                    if (paxName) {
                        label += ' - ' + paxName;
                    }
                    if (pkg) {
                        label += ' (Hajj Package: ' + pkg + ')';
                    }
                    label += ' — PKR ' + amt;

                    option.textContent = label;
                    bookingSelect.appendChild(option);
                });
            }

            clientSelect.addEventListener('change', updateBookingOptions);
            updateBookingOptions();
        });
    </script>

@endsection
