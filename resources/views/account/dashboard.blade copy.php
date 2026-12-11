@extends('layout.master')
@section('main_section')
    <!-- Start page title -->
    <div class="row">
        <div class="col-12 mb-2">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h3 class="mb-sm-0 fw-semibold font-size-18">Dashboard</h3>
            </div>
        </div>
    </div>

    <!-- Start table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Agent Wise Summary</h4>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table id="datatable" class="table table-striped table-bordered mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>S.No</th>
                                    <th>Agent</th>
                                    <th> Munazzam (PKR)</th>
                                    <th> Munazzam (USD)</th>

                                    <th>OPAP</th>
                                    <th>E Wallet</th>
                                    <th>Vendor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $totalPKR = 0;
                                    $totalUSD = 0;
                                    $totalOPAP = 0;
                                    $totalEWallet = 0;
                                    $totalVendor = 0;
                                    $totalPKRmanoo = 0;
                                    $totalUSDmanoo = 0;
                                @endphp

                                @foreach ($agents as $agent)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $agent->name }}</td>

                                        <td>
                                            @php
                                                $openingBalance = 0;

                                                foreach ($agent->transactions->where('account_id', 1) as $transaction) {
                                                    if (!empty($transaction->from_account)) {
                                                        continue;
                                                    }

                                                    // Check if the transaction is a Debit or Credit
                                                    if($transaction->transaction_type == 'Debit') { // Changed from Credit to Debit
                                                        $adjustedAmount = ($transaction->amount * $transaction->roe);
                                                        // Add to the opening balance for debit
                                                        $openingBalance += $adjustedAmount;
                                                    } else {
                                                        $adjustedAmount = ($transaction->amount * $transaction->roe) ;
                                                        // $adjustedAmount = ($transaction->amount * $transaction->roe) + (float)($transaction->tax ?? 0) + (float)($transaction->remittance_tax ?? 0) + (float)($transaction->third_party ?? 0);
                                                        // Subtract from the opening balance for credit
                                                        $openingBalance -= $adjustedAmount;
                                                    }

                                                    // Process related transactions
                                                    foreach ($transaction->relatedTransactions as $relatedTransaction) {
                                                        if ($transaction->account_id == 1) {
                                                            // Adjust based on related transaction types
                                                            if ($relatedTransaction->transaction_type == 'Debit') { // Changed from Credit to Debit
                                                                $openingBalance += $relatedTransaction->amount;
                                                            } elseif ($relatedTransaction->transaction_type == 'Credit') { // Changed from Debit to Credit
                                                                $openingBalance -= $relatedTransaction->amount;
                                                            }
                                                        }
                                                    }
                                                }
                                                $netAmount = $openingBalance;
                                                $totalPKR += $netAmount; // Accumulate total for PKR
                                            @endphp
                                            PKR {{ number_format($netAmount, 2) }}
                                        </td>


                                        <td>
                                            @php
                                                $openingBalance = 0;

                                                foreach ($agent->transactions->where('account_id', 2) as $transaction) {
                                                    if (!empty($transaction->from_account)) {
                                                        continue; // Skip this iteration
                                                    }

                                                    // Handle PKR and USD separately
                                                    if ($transaction->currency == 'PKR') {
                                                        if ($transaction->transaction_type == 'Debit') {
                                                            // Add tax for Debit transactions
                                                            $adjustedAmount = ($transaction->amount / $transaction->roe) + (float)($transaction->tax ?? 0) + (float)($transaction->remittance_tax ?? 0) + (float)($transaction->third_party ?? 0);
                                                        } elseif ($transaction->transaction_type == 'Credit') {
                                                            // Subtract tax for Credit transactions
                                                            $adjustedAmount = ($transaction->amount / $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->remittance_tax ?? 0) - (float)($transaction->third_party ?? 0);
                                                        }
                                                    } elseif ($transaction->currency == 'USD') {
                                                        if ($transaction->transaction_type == 'Debit') {
                                                            // Add tax for Debit transactions
                                                            $adjustedAmount = ($transaction->amount * $transaction->roe) + (float)($transaction->tax ?? 0) + (float)($transaction->remittance_tax ?? 0) + (float)($transaction->third_party ?? 0);
                                                        } elseif ($transaction->transaction_type == 'Credit') {
                                                            // Subtract tax for Credit transactions
                                                            $adjustedAmount = ($transaction->amount * $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->remittance_tax ?? 0) - (float)($transaction->third_party ?? 0);
                                                        }
                                                    } else {
                                                        $adjustedAmount = 0;
                                                    }
                                                    // Update opening balance based on transaction type
                                                    if ($transaction->transaction_type == 'Credit') {
                                                        $openingBalance += $adjustedAmount;
                                                        // dump($openingBalance);
                                                    } elseif ($transaction->transaction_type == 'Debit') {
                                                        $openingBalance -= $adjustedAmount;
                                                    }
                                                    // dump($openingBalance);
                                                }
                                                $netAmounts = $openingBalance;
                                                $totalUSD += $netAmounts;
                                            @endphp
                                            USD {{ number_format($netAmounts, 2) }}
                                        </td>


                                        <td>
                                            @php
                                                $openingBalance = 0;

                                                // Loop through agent's transactions
                                                foreach ($agent->transactions->where('from_account', 3) as $transaction) {
                                                    $adjustedAmount = $transaction->amount;
                                                    if ($transaction->transaction_type == 'Debit') {
                                                        $openingBalance += $adjustedAmount;
                                                    } elseif ($transaction->transaction_type == 'Credit') {
                                                        $openingBalance -= $adjustedAmount;
                                                    }

                                                    foreach ($transaction->relatedTransactions as $relatedTransaction) {
                                                        if ($transaction->account_id == 4) {
                                                            // Logic for when account_id is 4
                                                            if ($relatedTransaction->transaction_type == 'Debit') {
                                                                $openingBalance += $relatedTransaction->amount;
                                                            } elseif ($relatedTransaction->transaction_type == 'Credit') {
                                                                $openingBalance -= $relatedTransaction->amount; // Adjust balance for Debit transactions
                                                            }
                                                        }
                                                    }
                                                }

                                                // Store the amount for the OPAP calculation
                                                $opapAmount = $openingBalance;
                                                $totalOPAP += $opapAmount;
                                            @endphp
                                            SAR {{ number_format($opapAmount, 2) }}
                                        </td>



                                        <td>
                                            @php
                                                $openingBalance = 0;
                                                foreach ($agent->transactions->where('from_account', 4) as $transaction) {
                                                    $adjustedAmount = $transaction->amount;

                                                    if ($transaction->transaction_type == 'Debit') {
                                                        $openingBalance += $adjustedAmount;
                                                    } elseif ($transaction->transaction_type == 'Credit') {
                                                        $openingBalance -= $adjustedAmount;
                                                    }
                                                }
                                                // dump($openingBalance);

                                                $eWalletAmount = $openingBalance; // Calculate total for E Wallet
                                                $totalEWallet += $eWalletAmount; // Accumulate total for E Wallet
                                            @endphp
                                          SAR  {{ number_format($eWalletAmount, 2) }} <!-- Format number -->
                                        </td>
                                          <!-- Vendor Amount from vendor_wallets table -->
                                        <td>
                                            @php
                                                $vendorAmount = $agent->vendorWallets->sum('amount'); // Sum all vendor_wallet amounts for this agent
                                                $totalVendor += $vendorAmount; // Accumulate total for Vendor
                                            @endphp
                                           SAR {{ number_format($vendorAmount, 2) }} <!-- Format vendor amount -->
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr class="">
                                    <th colspan="2">Total</th>
                                    <th>PKR {{ number_format($totalPKR, 2) }}</th>
                                    <th>USD {{ number_format($totalUSD, 2) }}</th>

                                    <th>SAR {{ number_format($totalOPAP, 2) }}</th>
                                    <th>SAR {{ number_format($totalEWallet, 2) }}</th>
                                    <th>SAR {{ number_format($totalVendor, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End table -->

@endsection
