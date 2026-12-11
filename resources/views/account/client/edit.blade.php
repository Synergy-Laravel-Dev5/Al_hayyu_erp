@extends('account.layout.master')
@section('page_title', 'Client Edit')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="card">

        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="card-title fs-4 fw-semibold">Edit Client</h3>
                <a href="{{ route('account.clients.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
            <form action="{{ route('account.clients.update', $client->id) }}" method="POST" id="clientForm">
                @csrf
                @method('PUT')
                <div class="modal-body row">
                    <!-- 1. Name -->
                    <div class="col-4 mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" id="name" name="name"
                            class="form-control @error('name') is-invalid @enderror" placeholder="Enter Name"
                            value="{{ old('name', $client->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 2. Passport # -->
                    <div class="col-4 mb-3">
                        <label for="passport_no" class="form-label">Passport # <span class="text-danger">*</span></label>
                        <input type="text" id="passport_no" name="passport_no"
                            class="form-control @error('passport_no') is-invalid @enderror" placeholder="Enter Passport No"
                            value="{{ old('passport_no', $client->passport_no) }}">
                        @error('passport_no')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 3. CNIC -->
                    <div class="col-4 mb-3">
                        <label for="cnic" class="form-label">CNIC</label>
                        <input type="text" id="cnic" name="cnic"
                            class="form-control @error('cnic') is-invalid @enderror" placeholder="Enter CNIC"
                            value="{{ old('cnic', $client->cnic) }}">
                        @error('cnic')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 4. Hajj Application Number -->
                    <div class="col-4 mb-3">
                        <label for="application_no" class="form-label">Hajj Application Number <span class="text-danger">*</span></label>
                        <input type="text" id="application_no" name="application_no"
                            class="form-control @error('application_no') is-invalid @enderror"
                            placeholder="Enter Application Number"
                            value="{{ old('application_no', $client->application_no) }}">
                        @error('application_no')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 5. Phone Number -->
                    <div class="col-4 mb-3">
                        <label for="phone_number" class="form-label">Phone Number</label>
                        <input type="text" id="phone_number" name="phone_number"
                            class="form-control @error('phone_number') is-invalid @enderror" placeholder="Enter Phone Number"
                            value="{{ old('phone_number', $client->phone_number) }}">
                        @error('phone_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 6. WhatsApp Number -->
                    <div class="col-4 mb-3">
                        <label for="whatsapp_number" class="form-label">WhatsApp Number</label>
                        <input type="text" id="whatsapp_number" name="whatsapp_number"
                            class="form-control @error('whatsapp_number') is-invalid @enderror" placeholder="Enter WhatsApp Number"
                            value="{{ old('whatsapp_number', $client->whatsapp_number) }}">
                        @error('whatsapp_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 7. Package Name -->
                    <div class="col-4 mb-3">
                        <label for="package_name" class="form-label">Package Name</label>
                        <input type="text" id="package_name" name="package_name"
                            class="form-control @error('package_name') is-invalid @enderror" placeholder="Enter Package Name"
                            value="{{ old('package_name', $client->package_name) }}">
                        @error('package_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 8. Package Amount -->
                    <div class="col-4 mb-3">
                        <label for="package_amount" class="form-label">Package Amount</label>
                        <input type="number" step="0.01" id="package_amount" name="package_amount"
                            class="form-control @error('package_amount') is-invalid @enderror" placeholder="Enter Amount"
                            value="{{ old('package_amount', $client->package_amount) }}">
                        @error('package_amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 8b. Mora Guarantee Amount (Fixed by HGO Configuration) -->
                    <div class="col-4 mb-3">
                        <label for="mora_guarantee" class="form-label">
                            Mora Guarantee Amount 
                            <span class="badge bg-soft-primary text-primary small" id="mora_badge_info">Guarantee Amount</span>
                        </label>
                        <div class="input-group">
                            <input type="number" step="0.01" id="mora_guarantee" name="mora_guarantee"
                                class="form-control bg-light @error('mora_guarantee') is-invalid @enderror" placeholder="0.00"
                                value="{{ old('mora_guarantee', $client->mora_guarantee) }}" readonly>
                            <span class="input-group-text bg-light text-muted fw-bold" id="mora_percent_addon">5%</span>
                        </div>
                        <small class="text-muted" id="mora_help_text">Percentage is fixed by Admin per HGO settings.</small>
                        @error('mora_guarantee')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 9. Package Category -->
                    <div class="col-4 mb-3">
                        <label for="package_category" class="form-label">Package Category</label>
                        <select name="package_category" id="package_category" class="form-select @error('package_category') is-invalid @enderror">
                            <option value="">-- Select Package Category --</option>
                            <option value="Economy" {{ old('package_category', $client->package_category) == 'Economy' ? 'selected' : '' }}>Economy</option>
                            <option value="Standard" {{ old('package_category', $client->package_category) == 'Standard' ? 'selected' : '' }}>Standard</option>
                            <option value="Premium" {{ old('package_category', $client->package_category) == 'Premium' ? 'selected' : '' }}>Premium</option>
                            <option value="Luxury" {{ old('package_category', $client->package_category) == 'Luxury' ? 'selected' : '' }}>Luxury</option>
                        </select>
                        @error('package_category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 10. Package Days -->
                    <div class="col-4 mb-3">
                        <label for="package_days" class="form-label">Package Days</label>
                        <input type="text" id="package_days" name="package_days"
                            class="form-control @error('package_days') is-invalid @enderror" placeholder="e.g. 15 Days / 40 Days"
                            value="{{ old('package_days', $client->package_days) }}">
                        @error('package_days')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 11. Package Duration -->
                    <div class="col-4 mb-3">
                        <label for="package_duration" class="form-label">Package Duration (Long / Short)</label>
                        <select name="package_duration" id="package_duration" class="form-select @error('package_duration') is-invalid @enderror">
                            <option value="">-- Select Duration --</option>
                            <option value="Long" {{ old('package_duration', $client->package_duration) == 'Long' ? 'selected' : '' }}>Long</option>
                            <option value="Short" {{ old('package_duration', $client->package_duration) == 'Short' ? 'selected' : '' }}>Short</option>
                        </select>
                        @error('package_duration')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 12. Payment Plan -->
                    <div class="col-4 mb-3">
                        <label for="payment_plan" class="form-label">Payment Plan <span class="text-danger">*</span></label>
                        <select name="payment_plan" id="payment_plan" class="form-select @error('payment_plan') is-invalid @enderror">
                            <option value="">-- Select Payment Plan --</option>
                            <option value="full payment" {{ old('payment_plan', $client->payment_plan) == 'full payment' ? 'selected' : '' }}>Full Payment</option>
                            <option value="first installment" {{ old('payment_plan', $client->payment_plan) == 'first installment' ? 'selected' : '' }}>First Installment</option>
                            <option value="2nd installment" {{ old('payment_plan', $client->payment_plan) == '2nd installment' ? 'selected' : '' }}>2nd Installment</option>
                            <option value="3rd installment" {{ old('payment_plan', $client->payment_plan) == '3rd installment' ? 'selected' : '' }}>3rd Installment</option>
                        </select>
                        @error('payment_plan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 13. Departure From -->
                    <div class="col-4 mb-3">
                        <label for="departure_from" class="form-label">Departure From</label>
                        <input type="text" id="departure_from" name="departure_from"
                            class="form-control @error('departure_from') is-invalid @enderror" placeholder="Enter Departure City / Airport"
                            value="{{ old('departure_from', $client->departure_from) }}">
                        @error('departure_from')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 14. Arrival From -->
                    <div class="col-4 mb-3">
                        <label for="arrival_from" class="form-label">Arrival From</label>
                        <input type="text" id="arrival_from" name="arrival_from"
                            class="form-control @error('arrival_from') is-invalid @enderror" placeholder="Enter Arrival City / Airport"
                            value="{{ old('arrival_from', $client->arrival_from) }}">
                        @error('arrival_from')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 15. Gender -->
                    <div class="col-4 mb-3">
                        <label for="gender" class="form-label">Gender</label>
                        <select name="gender" id="gender" class="form-select @error('gender') is-invalid @enderror">
                            <option value="">-- Select Gender --</option>
                            <option value="male" {{ old('gender', $client->gender) == 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ old('gender', $client->gender) == 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ old('gender', $client->gender) == 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('gender')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 16. City -->
                    <div class="col-4 mb-3">
                        <label for="city" class="form-label">City</label>
                        <input type="text" id="city" name="city"
                            class="form-control @error('city') is-invalid @enderror" placeholder="Enter City"
                            value="{{ old('city', $client->city) }}">
                        @error('city')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 17. Province -->
                    <div class="col-4 mb-3">
                        <label for="province" class="form-label">Province (Suba)</label>
                        <input type="text" id="province" name="province"
                            class="form-control @error('province') is-invalid @enderror" placeholder="Enter Province"
                            value="{{ old('province', $client->province) }}">
                        @error('province')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 18. Nationality -->
                    <div class="col-4 mb-3">
                        <label for="nationality" class="form-label">Nationality</label>
                        <select name="nationality" id="nationality" class="form-select @error('nationality') is-invalid @enderror">
                            <option value="">-- Select Nationality --</option>
                            <option value="pakistani" {{ old('nationality', $client->nationality) == 'pakistani' ? 'selected' : '' }}>Pakistani</option>
                            <option value="overseas" {{ old('nationality', $client->nationality) == 'overseas' ? 'selected' : '' }}>Overseas</option>
                        </select>
                        @error('nationality')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 19. HGO / Agent -->
                    <div class="col-4 mb-3">
                        <label for="agent_id" class="form-label">HGO</label>
                        <select name="agent_id" id="agent_id" class="form-select @error('agent_id') is-invalid @enderror"
                            required>
                            <option value="" data-mora-percentage="5">-- Select HGO --</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}"
                                    data-mora-percentage="{{ $agent->mora_percentage ?? 5 }}"
                                    {{ old('agent_id', $client->agent_id) == $agent->id || (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id) ? 'selected' : '' }}>
                                    {{ $agent->name }} ({{ ($agent->mora_percentage ?? 5) == 0 ? 'Exempt - 0% Mora' : ($agent->mora_percentage ?? 5) . '% Mora' }})
                                </option>
                            @endforeach
                        </select>
                        @error('agent_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 20. Remarks -->
                    <div class="col-12 mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea id="remarks" name="remarks" class="form-control @error('remarks') is-invalid @enderror"
                            rows="2" placeholder="Enter Remarks">{{ old('remarks', $client->remarks) }}</textarea>
                        @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <div class="col-12 mb-3 text-end">
                        <a href="{{ route('account.clients.index') }}" class="btn btn-light me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary waves-effect waves-light">
                            <i class="fa fa-save me-1"></i> Update Client
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const packageAmountInput = document.getElementById('package_amount');
            const agentSelect = document.getElementById('agent_id');
            const moraGuaranteeInput = document.getElementById('mora_guarantee');
            const moraBadgeInfo = document.getElementById('mora_badge_info');
            const moraPercentAddon = document.getElementById('mora_percent_addon');
            const moraHelpText = document.getElementById('mora_help_text');

            function getSelectedHgoMoraPercentage() {
                if (!agentSelect) return 5;
                const selectedOption = agentSelect.options[agentSelect.selectedIndex];
                if (selectedOption && selectedOption.dataset.moraPercentage !== undefined) {
                    return parseFloat(selectedOption.dataset.moraPercentage) || 0;
                }
                return 5;
            }

            function calculateMoraGuarantee() {
                const hgoMoraPercent = getSelectedHgoMoraPercentage();
                const pkgAmount = parseFloat(packageAmountInput.value) || 0;

                if (hgoMoraPercent === 0) {
                    moraGuaranteeInput.value = '0.00';
                    if (moraBadgeInfo) {
                        moraBadgeInfo.className = 'badge bg-soft-danger text-danger small';
                        moraBadgeInfo.textContent = 'Exempt (0% Mora)';
                    }
                    if (moraPercentAddon) moraPercentAddon.textContent = '0%';
                    if (moraHelpText) moraHelpText.textContent = 'This HGO is marked Exempt (No Mora Guarantee required).';
                } else {
                    const calculated = ((pkgAmount * hgoMoraPercent) / 100).toFixed(2);
                    moraGuaranteeInput.value = pkgAmount > 0 ? calculated : '0.00';
                    if (moraBadgeInfo) {
                        moraBadgeInfo.className = 'badge bg-soft-success text-success small';
                        moraBadgeInfo.textContent = hgoMoraPercent + '% Guarantee';
                    }
                    if (moraPercentAddon) moraPercentAddon.textContent = hgoMoraPercent + '%';
                    if (moraHelpText) moraHelpText.textContent = 'Fixed ' + hgoMoraPercent + '% calculated based on HGO settings.';
                }
            }

            if (packageAmountInput && moraGuaranteeInput) {
                packageAmountInput.addEventListener('input', calculateMoraGuarantee);
                packageAmountInput.addEventListener('change', calculateMoraGuarantee);
                if (agentSelect) {
                    agentSelect.addEventListener('change', calculateMoraGuarantee);
                }
                calculateMoraGuarantee();
            }
        });
    </script>
@endsection
