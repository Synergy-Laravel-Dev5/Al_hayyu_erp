@extends('account.layout.master')
@section('main_section')
    <div class="card">
        <div class="card-body">
            <div>
                <h4 class="mb-4 fw-semibold">Ledger Report</h4>
                <form method="GET" action="{{ route('account.agent-transactions.filter', 0) }}">
                    @csrf
                    <div class="row">
                         <div class="col-3 mb-4">
                            <label for="user" class="form-label">HGO</label>
                            <select name="agent_id[]" id="agent_id" class="form-select select2" multiple>
                                @if(Auth::guard('account')->user()->role_id != 2)
                                <option disabled >Select HGO</option>
                                <option value="0">All HGO</option> <!-- Only visible if the user is not an agent -->
                                @endif

                                @foreach ($uniqueAgents as $ad)
                                    <option value="{{ $ad->id }}" {{ (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $ad->id) ? 'selected' : '' }}>{{ $ad->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-3 mb-4">
                            <label for="currency" class="form-label">Vendor Type</label>
                            <select name="vendor_type_id" class="form-select" id="vendor_type_id"  onchange="ProgramData(this.value)">
                                <option value="">Select Vendor Type</option>
                                <!--<option value="0"> All Type</option>-->
                                @foreach ($vendortypes as $vendortype)
                                    <option value="{{ $vendortype->id }}">{{ $vendortype->vendor_type }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-3 mb-3">
                            <label for="vendor_id" class="form-label">Vendor</label>
                            <select name="vendor_id[]" class="form-select select2" id="vendor_id" multiple>
                                <option value="">Select a Vendor</option>
                            </select>
                        </div>

                        <div class="col-3 mb-3">
                            <label for="start_date" class="form-label">From Date</label>
                            <input type="date" name="start_date" class="form-control" id="start_date" value="{{ date('Y-m-d') }}" >
                        </div>

                        <div class="col-3 mb-3">
                            <label for="end_date" class="form-label">To Date</label>
                            <input type="date" name="end_date" class="form-control" id="end_date">
                        </div>

                        <div class="col-6 mt-4">
                            <button class="btn btn-primary">View Report</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    function ProgramData(typeId) {
        // Clear the vendor dropdown
        const vendorSelect = document.getElementById('vendor_id');
        vendorSelect.innerHTML = '<option value="">Select a Vendor</option>';

        if (typeId) {
            // Make an AJAX request to get vendors by type
            fetch("{{ url('account/vendors') }}/" + typeId)
                .then(response => response.json())
                .then(data => {
                    data.forEach(vendor => {
                        const option = document.createElement('option');
                        option.value = vendor.id;
                        option.textContent = vendor.name;
                        vendorSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error fetching vendors:', error));
        }
    }
</script>
@endsection
