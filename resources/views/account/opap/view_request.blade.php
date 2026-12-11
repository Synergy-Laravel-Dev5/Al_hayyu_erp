@extends('account.layout.master')

@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <hr>

                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Account</th>
                                <th>HGO</th>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Remittance Tax</th>
                                <th>Currency</th>
                                <th>Reason</th>
                                   <th>Remarks</th>
                                <th>Proof of Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($opaps as $opap)
                                <tr>
                                    <td>{{ $opap->transaction_date }}</td>
                                    <td>
                                        {{ $opap->account_id == 1 ? 'Collection Account (PKR)' : 'Munazzam (USD)' }}
                                    </td>
                                    <td>{{ $opap->agent->name ?? 'N/A' }}</td>
                                    <td>{{ $opap->reference_no }}</td>
                                    <td>{{ number_format($opap->amount, 2) }}</td>
                                    <td>{{ number_format($opap->opap_tax, 2) }}</td>
                                    <td>{{ $opap->currency }}</td>
                                    <td>{{ $opap->reason }}</td>
                                     <td>{{ $opap->remarks ?? '-' }}</td>

                                 <td>
                                    @if($opap->image)
                                    <a href="{{ asset('assets/agent_transactions/' . $opap->image) }}" target="_blank">View Proof</a>
                                    @else
                                    <p>No Proof Found</p>
                                    @endif
                                </td>
                                 @if(empty($opap->remarks))
                                    <td>
                                        @if(Auth::guard('account')->user()->user_role == 0)
                                            <form action="{{ route('account.opap.destroy', $opap->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>

                                            {{-- Edit/Search Button --}}
                                            <form action="{{ route('account.opap.search') }}" method="GET" class="d-inline">
                                                <input type="hidden" name="reference_no" value="{{ $opap->reference_no }}">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>
                                @else
                                    <td>
                                        <span class="text-muted">N/A</span>
                                    </td>
                                @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
