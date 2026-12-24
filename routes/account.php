<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AgentController;
use App\Http\Controllers\Account\AgentTransactionController;
use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Account\BankController;
use App\Http\Controllers\Account\BankTransactionController;
use App\Http\Controllers\Account\ClientController;
use App\Http\Controllers\Account\ClientReportController;
use App\Http\Controllers\Account\ExpenseController;
use App\Http\Controllers\Account\ExpenseTransactionController;
use App\Http\Controllers\Account\FoodDocumentController;
use App\Http\Controllers\Account\HajjSeasonController;
use App\Http\Controllers\Account\HGODocumentController;
use App\Http\Controllers\Account\HgoRequestController;
use App\Http\Controllers\Account\JournalVoucherController;
use App\Http\Controllers\Account\LedgerReportController;
use App\Http\Controllers\Account\MunazzamController;
use App\Http\Controllers\Account\MunazzamExpenseController;
use App\Http\Controllers\Account\MunazzamExpenseHeadController;
use App\Http\Controllers\Account\OpapController;
use App\Http\Controllers\Account\OpapRequestController;
use App\Http\Controllers\Account\OtherdDocumentController;
use App\Http\Controllers\Account\PkrMunazzamController;
use App\Http\Controllers\Account\PkrMunazzamRequestController;
use App\Http\Controllers\Account\TransportationDocumentController;
use App\Http\Controllers\Account\UserActivityController;
use App\Http\Controllers\Account\UserController;
use App\Http\Controllers\Account\VendorController;
use App\Http\Controllers\Account\VendorLedgerController;
use App\Http\Controllers\Account\VendortypeController;
use App\Http\Controllers\Account\VendorWalletController;
use App\Http\Controllers\Account\WalletController;
use App\Http\Controllers\Account\WalletMunazzamController;
use App\Http\Controllers\Account\WalletMunazzamRequestController;
use App\Http\Controllers\Account\WalletRequestController;

Route::prefix('account')->name('account.')->group(function () {

    Route::get('/', function () {
        return redirect()->route('account.login');
    });

    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'Submitlogin']);
    Route::post('/submit-login', [AuthController::class, 'Submitlogin'])->name('submit.login');
    Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('account.auth')->group(function () {
        Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
        Route::get('/home', [AuthController::class, 'home'])->name('home');
        Route::get('/home/organizers-summary-pdf', [AuthController::class, 'downloadOrganizersSummaryPdf'])->name('home.organizers.pdf');
        Route::get('/home/clients-summary-pdf', [AuthController::class, 'downloadClientsSummaryPdf'])->name('home.clients.pdf');
        Route::get('/change/password', [AuthController::class, 'changepassword'])->name('change.password');
        Route::post('/change/password', [AuthController::class, 'updatePassword'])->name('update.password');

        // Hajj Season Routes
        Route::get('/select-season', [HajjSeasonController::class, 'selectSeason'])->name('select-season');
        Route::get('/set-season/{id}', [HajjSeasonController::class, 'setSeason'])->name('set-season');
        Route::get('/hajj-seasons', [HajjSeasonController::class, 'index'])->name('hajj-seasons.index');
        Route::post('/hajj-seasons/store', [HajjSeasonController::class, 'store'])->name('hajj-seasons.store');
        Route::put('/hajj-seasons/update/{id}', [HajjSeasonController::class, 'update'])->name('hajj-seasons.update');
        Route::get('/hajj-seasons/set-active/{id}', [HajjSeasonController::class, 'setActive'])->name('hajj-seasons.set-active');
        Route::delete('/hajj-seasons/destroy/{id}', [HajjSeasonController::class, 'destroy'])->name('hajj-seasons.destroy');

        // Munazzam Expense Routes
        Route::get('/munazzam-expenses', [MunazzamExpenseController::class, 'index'])->name('munazzam-expenses.index');
        Route::get('/munazzam-expenses/create', [MunazzamExpenseController::class, 'create'])->name('munazzam-expenses.create');
        Route::post('/munazzam-expenses/store', [MunazzamExpenseController::class, 'store'])->name('munazzam-expenses.store');
        Route::get('/munazzam-expenses/{id}/edit', [MunazzamExpenseController::class, 'edit'])->name('munazzam-expenses.edit');
        Route::put('/munazzam-expenses/{id}/update', [MunazzamExpenseController::class, 'update'])->name('munazzam-expenses.update');
        Route::delete('/munazzam-expenses/{id}', [MunazzamExpenseController::class, 'destroy'])->name('munazzam-expenses.destroy');
        Route::get('/munazzam-expense-report', [MunazzamExpenseController::class, 'report'])->name('munazzam-expenses.report');
        // Munazzam Expense Head — Manual Routes
        Route::get('munazzam-expense-heads', [MunazzamExpenseHeadController::class, 'index'])->name('munazzam-expense-heads.index');
        Route::get('munazzam-expense-heads/create', [MunazzamExpenseHeadController::class, 'create'])->name('munazzam-expense-heads.create');
        Route::post('munazzam-expense-heads', [MunazzamExpenseHeadController::class, 'store'])->name('munazzam-expense-heads.store');
        Route::get('munazzam-expense-heads/{id}', [MunazzamExpenseHeadController::class, 'show'])->name('munazzam-expense-heads.show');
        Route::get('munazzam-expense-heads/{id}/edit', [MunazzamExpenseHeadController::class, 'edit'])->name('munazzam-expense-heads.edit');
        Route::put('munazzam-expense-heads/{id}', [MunazzamExpenseHeadController::class, 'update'])->name('munazzam-expense-heads.update');
        Route::delete('munazzam-expense-heads/{id}', [MunazzamExpenseHeadController::class, 'destroy'])->name('munazzam-expense-heads.destroy');
        // Bank Routes
        Route::get('/bank-report', [BankController::class, 'report'])->name('banks.report');
        Route::get('/bank-report/{id}/statement', [BankController::class, 'statement'])->name('banks.statement');
        Route::get('/bank-transfers', [BankController::class, 'transferIndex'])->name('banks.transfer.index');
        Route::get('/bank-transfers/create', [BankController::class, 'transferCreate'])->name('banks.transfer.create');
        Route::post('/bank-transfers/store', [BankController::class, 'transferStore'])->name('banks.transfer.store');
        Route::delete('/bank-transfers/{reference_no}', [BankController::class, 'transferDestroy'])->name('banks.transfer.destroy');
        // Bank management routes
        Route::get('/banks', [BankController::class, 'index'])->name('banks.index');
        Route::post('/banks/store', [BankController::class, 'store'])->name('banks.store');
        Route::put('/banks/update/{id}', [BankController::class, 'update'])->name('banks.update');
        Route::delete('/banks/destroy/{id}', [BankController::class, 'destroy'])->name('banks.destroy');



        // Clients
        Route::prefix('clients')->name('clients.')->group(function () {
            Route::get('/trash', [ClientController::class, 'trash'])->name('trash');
            Route::get('/restore/{id}', [ClientController::class, 'restore'])->name('restore');
            Route::delete('/force-delete/{id}', [ClientController::class, 'forceDelete'])->name('forceDelete');
            Route::post('/{id}/additional-facility', [ClientController::class, 'storeAdditionalFacility'])->name('additional-facility.store');
        });
        Route::resource('clients', ClientController::class);

        // Transactions & Accounts
        Route::resource('account-transactions', BankTransactionController::class);
        Route::resource('accounts', AccountController::class);
        Route::resource('ledgers', LedgerReportController::class);
        Route::get('ledger-report', [LedgerReportController::class, 'index'])->name('ledger.report');

        // Opap
        Route::resource('opap', OpapController::class)->except(['update']);
        Route::put('opap/update', [OpapController::class, 'update'])->name('opap.update');
        Route::get('agent_transactions/search', [OpapController::class, 'search'])->name('opap.search');
        Route::get('wallet/search', [WalletController::class, 'search'])->name('wallet.search');

        Route::get('opap/request/show', [OpapRequestController::class, 'requestView'])->name('request.pap');
        Route::get('opap/request/admin', [OpapRequestController::class, 'requestViewAdmin'])->name('request.pap.admin');
        Route::post('opap/request/reject/{id}', [OpapRequestController::class, 'requestReject'])->name('request.opap.reject');
        Route::post('opap/request/accept/{id}', [OpapRequestController::class, 'requestAccept'])->name('request.opap.accept');

        Route::get('wallet/request/admin', [WalletRequestController::class, 'requestAdmin'])->name('request.wallet.admin');
        Route::post('wallet/request/reject/{id}', [OpapRequestController::class, 'requestReject'])->name('request.wallet.reject');
        Route::post('wallet/request/accept/{id}', [OpapRequestController::class, 'requestAccept'])->name('request.wallet.accept');

        // Agent Controller extra routes
        Route::controller(AgentController::class)->group(function () {
            Route::get('user/balance/{id}', 'balanceedit')->name('balance.edit');
            Route::post('user/update', 'balanceupdate')->name('balance.update');
            Route::get('user/show', 'showuser')->name('show.user');
            Route::get('user/trash', 'trash')->name('trash');
            Route::get('user/restore/{id}', 'restore')->name('restore.user');
            Route::get('agent/trash', 'agenttrash')->name('agent.trash');
            Route::get('/agent/restore/{id}', 'agentrestore')->name('restore.agent');
            Route::get('/agents/edit/{agent}', 'edit')->name('agents.edit');
            Route::delete('/agents/{agent}', 'destroy')->name('agents.destroy');
            Route::post('/agents', 'store')->name('agents.store');
            Route::get('agent/list', 'index')->name('agent.list');   // ← YAHAN FIX
            Route::put('/agents/update/{id}', 'update')->name('agents.update');

            Route::delete('/agent/force-delete/{id}', 'forceDeleteAgent')->name('force.delete.agent');
            Route::post('/agents/toggle-status/{id}', 'toggleStatus')->name('agents.toggle-status');
            Route::post('/agents/update-mora/{id}', 'updateMoraPercentage')->name('agents.update-mora');
            Route::get('/revenue-management', 'revenueManagement')->name('revenue.management');
            Route::post('/revenue-management/store-payment', 'storeQuotaPayment')->name('revenue.store-payment');
            Route::delete('/revenue-management/delete-payment/{id}', 'destroyQuotaPayment')->name('revenue.delete-payment');
            Route::get('/quota-ledger', 'quotaLedgerIndex')->name('quota-ledger.index');
            Route::post('/quota-ledger/report', 'quotaLedgerReport')->name('quota-ledger.report');
            Route::get('/quota-payments', 'quotaPaymentsIndex')->name('quota-payments.index');
            Route::post('/quota-payments/update/{id}', 'updateQuotaPayment')->name('quota-payments.update');
        });
        // Agent Transactions
        Route::controller(AgentTransactionController::class)->group(function () {
            Route::get('agent-transactions', 'index')->name('agent-transactions.index');
            Route::get('agent-transactions/create', 'create')->name('agent-transactions.create');
            Route::get('client-transactions', 'clientIndex')->name('client-transactions.index');
            Route::get('payment-plan-transactions', 'paymentPlanTransactions')->name('payment-plan-transactions.index');
            Route::get('client-transactions/create', 'clientCreate')->name('client-transactions.create');
            Route::get('client-transactions/edit/{id}', 'clientEdit')->name('client-transactions.edit');
            Route::put('client-transactions/update/{id}', 'clientUpdate')->name('client-transactions.update');
            Route::get('client-transactions/refund', 'clientRefundCreate')->name('client-transactions.refund');
            Route::post('client-transactions/refund/store', 'clientRefundStore')->name('client-transactions.refund.store');
            Route::post('agent-transactions/store', 'store')->name('agent-transactions.store');
            Route::get('agent-transactions/edit/{id}', 'edit')->name('agent-transactions.edit');
            Route::put('agent-transactions/update/{id}', 'update')->name('agent-transactions.update');
            Route::put('agent-transactions/update-alt/{id}', 'update')->name('agent-transaction.update');
            Route::post('agent-transactions/{id}', 'agentTransactions')->name('agent-transactions.show');
            Route::get('agent-transactions/request', 'agentrequest')->name('agent-transactions.request');
            Route::delete('agent-transactions/destroy/{id}', 'destroy')->name('agent-transactions.destroy');
            Route::get('agent-transactions/detail/{id}', 'detail')->name('agent-transactions.detail');
        });

        Route::get('/get-agent-info/{id}', [AgentTransactionController::class, 'getAgentInfo'])->name('agent.info');
        Route::get('/get-agent-balance/{userId}/{accountId}', [AgentTransactionController::class, 'getAgentBalance'])->name('get.agent.balance');
        Route::get('/get-wallet-balance/{userId}', [WalletController::class, 'getWalletBalance'])->name('get.wallet.balance');
        Route::get('/get-clients-by-agent/{agentId?}', [ClientReportController::class, 'getClientsByAgent'])->name('get-clients-by-agent');
        Route::get('/get-client-details/{clientId}', [AgentTransactionController::class, 'getClientDetails'])->name('get-client-details');

        Route::get('/client-report', [ClientReportController::class, 'index'])->name('client-report.index');
        Route::get('/client-report/search', [ClientReportController::class, 'search'])->name('client-report.search');
        Route::get('/client-report/detail/{id}', [ClientReportController::class, 'detail'])->name('client-report.detail');
        Route::get('/client-report/package-wise', [ClientReportController::class, 'packageWise'])->name('client-report.package-wise');
        Route::get('/client-report/package-wise/search', [ClientReportController::class, 'packageWiseSearch'])->name('client-report.package-wise.search');
        Route::get('/mora-guarantee-report', [ClientReportController::class, 'moraGuaranteeReport'])->name('mora-guarantee-report.index');
        Route::get('/active-client-report', [ClientReportController::class, 'activeClientReport'])->name('active-client-report.index');
        Route::get('/active-client-report/pdf', [ClientReportController::class, 'activeClientReportPdf'])->name('active-client-report.pdf');
        Route::get('/active-client-report/excel', [ClientReportController::class, 'activeClientReportExcel'])->name('active-client-report.excel');
        Route::get('/get-packages-by-agent/{agentId?}', [ClientReportController::class, 'getPackagesByAgent'])->name('get-packages-by-agent');

        // Wallets
        Route::controller(WalletController::class)->group(function () {
            Route::get('wallets', 'index')->name('wallet.index');
            Route::get('wallets/create', 'create')->name('wallet.create');
            Route::post('wallets/store', 'store')->name('wallet.store');
            Route::get('wallets/show/{id}', 'show')->name('wallet.show');
            Route::get('wallets/edit/{id}', 'edit')->name('wallet.edit');
            Route::put('wallets/update/{id}', 'update')->name('wallet.update');
            Route::delete('wallets/destroy/{id}', 'destroy')->name('wallet.destroy');
        });

        // Vendor Types & Vendors
        Route::controller(VendortypeController::class)->group(function () {
            Route::get('vendortypes', 'index')->name('vendortype.index');
            Route::post('vendortypes/store', 'store')->name('vendortype.store');
            Route::get('vendortypes/edit/{id}', 'edit')->name('vendor_type.edit');
            Route::put('vendortypes/update/{id}', 'update')->name('vendor_type.update');
            Route::delete('vendortypes/delete/{id}', 'delete')->name('vendor_type.delete');
        });

        Route::controller(VendorController::class)->group(function () {
            Route::get('vendors', 'index')->name('vendor.index');
            Route::get('vendor/create', 'create')->name('vendor.create');
            Route::post('vendor/store', 'store')->name('vendor.store');
            Route::get('vendor/edit/{id}', 'edit')->name('vendor.edit');
            Route::put('vendor/update/{id}', 'update')->name('vendor.update');
            Route::delete('vendor/delete/{id}', 'delete')->name('vendor.delete');
        });

        Route::controller(VendorWalletController::class)->group(function () {
            Route::prefix('vendor/transaction')->group(function () {
                Route::get('wallets', 'index')->name('vendor_wallet.index');
                Route::get('create', 'create')->name('vendor_wallet.create');
                Route::post('store', 'store')->name('vendor_wallet.store');
                Route::get('edit/{id}', 'edit')->name('vendor_wallet.edit');
                Route::put('update/{id}', 'update')->name('vendor_wallet.update');
                Route::delete('delete/{id}', 'delete')->name('vendor_wallet.destroy');

                Route::get('/agent-transactions/filter', 'getFilteredRecords')->name('agent-transactions.filter');
            });
        });

        Route::controller(VendorLedgerController::class)->group(function () {
            Route::get('vendor/ledger', 'index')->name('vendor_ledger.index');
            Route::get('transactions/request', 'request')->name('transactions.request');
            Route::post('transactions/request/reject/{id}', 'reject')->name('transactions.reject');
            Route::post('transactions/request/processing/{id}', 'processing')->name('transactions.processing');
            Route::post('transactions/request/approve-refund/{id}', 'approveRefund')->name('transactions.approveRefund');
            Route::post('transactions/request/accept/{id}', 'accept')->name('transactions.accept');
            Route::post('transactions/request/update-date/{id}', 'updateTransactionDate')->name('transactions.updateDate');
            Route::get('wallet/request', 'walletrequest')->name('transactions.walletrequest');
            Route::post('walletrequest/request/reject/{id}', 'walletreject')->name('walletrequest.reject');
            Route::post('walletrequest/request/accept/{id}', 'walletaccept')->name('walletrequest.accept');
            Route::get('/agent-transactions/filter', 'getFilteredRecords')->name('agent-transactions.filter');
        });
        Route::get('/vendors/{typeId}', [VendorWalletController::class, 'getVendorsByType'])->name('vendors.by-type');

        // Munazzam / Expenses
        Route::controller(MunazzamController::class)->group(function () {
            Route::prefix('munazzam')->group(function () {
                Route::get('show', 'show')->name('munazzam.show');
                Route::get('create', 'create')->name('munazzam.create');
                Route::post('store', 'store')->name('munazzam.store');
                Route::get('edit/{id}', 'edit')->name('munazzam.edit');
                Route::put('update/{id}', 'update')->name('munazzam.update');
                Route::delete('destroy/{id}', 'destroy')->name('munazzam.destroy');
            });
        });

        Route::controller(ExpenseController::class)->group(function () {
            Route::prefix('expense')->group(function () {
                Route::get('show', 'show')->name('expense.show');
                Route::get('ledeger', 'ledeger')->name('expense.ledeger');
                Route::get('create', 'create')->name('expense.create');
                Route::post('store', 'store')->name('expense.store');
                Route::get('edit/{id}', 'edit')->name('expense.edit');
                Route::put('update/{id}', 'update')->name('expense.update');
                Route::delete('destroy/{id}', 'destroy')->name('expense.delete');
                Route::get('expense/filter', 'getFilteredRecords')->name('expense.report');
            });
        });

        Route::controller(ExpenseTransactionController::class)->group(function () {
            Route::prefix('expense_transaction')->group(function () {
                Route::get('show', 'show')->name('expense_transaction.show');
                Route::get('create', 'create')->name('expense_transaction.create');
                Route::post('store', 'store')->name('expense_transaction.store');
                Route::get('edit/{id}', 'edit')->name('expense_transaction.edit');
                Route::put('update/{id}', 'update')->name('expense_transaction.update');
                Route::delete('destroy/{id}', 'destroy')->name('expense_transaction.delete');
                Route::get('detail/{id}', 'detail')->name('expense_transaction.detail');
            });
        });

        Route::controller(JournalVoucherController::class)->group(function () {
            Route::prefix('journal_voucher')->group(function () {
                Route::get('show', 'show')->name('journal_voucher.show');
                Route::get('create', 'create')->name('journal_voucher.create');
                Route::post('store', 'store')->name('journal_voucher.store');
                Route::get('edit/{id}', 'edit')->name('journal_voucher.edit');
                Route::put('update/{id}', 'update')->name('journal_voucher.update');
                Route::delete('destroy/{id}', 'destroy')->name('journal_voucher.destroy');
            });
        });

        Route::controller(WalletMunazzamController::class)->group(function () {
            Route::prefix('wallet_munazzam')->group(function () {
                Route::get('show', 'show')->name('wallet_munazzam.show');
                Route::get('create', 'create')->name('wallet_munazzam.create');
                Route::post('store', 'store')->name('wallet_munazzam.store');
                Route::get('edit/{id}', 'edit')->name('wallet_munazzam.edit');
                Route::put('update/{id}', 'update')->name('wallet_munazzam.update');
                Route::delete('destroy/{id}', 'destroy')->name('wallet_munazzam.destroy');
            });
        });

        // E-Wallet To HGO Requests
        Route::get('wallet_munazzam/request/show', [WalletMunazzamRequestController::class, 'requestView'])->name('wallet_munazzam.request');
        Route::post('wallet_munazzam/request/reject/{id}', [WalletMunazzamRequestController::class, 'requestReject'])->name('wallet_munazzam.reject');
        Route::post('wallet_munazzam/request/accept/{id}', [WalletMunazzamRequestController::class, 'requestAccept'])->name('wallet_munazzam.accept');

        // HGO To HGO (PKR) Routes
        Route::controller(PkrMunazzamController::class)->group(function () {
            Route::prefix('pkr_munazzam')->group(function () {
                Route::get('show', 'show')->name('pkr_munazzam.show');
                Route::get('create', 'create')->name('pkr_munazzam.create');
                Route::post('store', 'store')->name('pkr_munazzam.store');
                Route::get('edit/{id}', 'edit')->name('pkr_munazzam.edit');
                Route::put('update/{id}', 'update')->name('pkr_munazzam.update');
                Route::delete('destroy/{id}', 'destroy')->name('pkr_munazzam.destroy');
            });
        });

        // HGO To HGO (PKR) Requests
        Route::get('pkr_munazzam/request/show', [PkrMunazzamRequestController::class, 'requestView'])->name('pkr_munazzam.request');
        Route::post('pkr_munazzam/request/reject/{id}', [PkrMunazzamRequestController::class, 'requestReject'])->name('pkr_munazzam.reject');
        Route::post('pkr_munazzam/request/accept/{id}', [PkrMunazzamRequestController::class, 'requestAccept'])->name('pkr_munazzam.accept');

        // HGO Documents
        Route::controller(HGODocumentController::class)->group(function () {
            Route::prefix('hgo_document')->group(function () {
                Route::get('show', 'show')->name('hgo_document.show');
                Route::get('create', 'create')->name('hgo_document.create');
                Route::post('store', 'store')->name('accommodation_document.store');
                Route::get('edit/{user_id}/{hajj_season_id}', 'edit')->name('hgo_document.edit');
                Route::put('update/{user_id}/{hajj_season_id}', 'update')->name('hgo_document.update');
                Route::delete('hgo_document/delete/{user_id}/{hajj_season_id}', [HGODocumentController::class, 'destroy'])
                    ->name('hgo_document.destroy');
                Route::get('show', 'show')->name('hgo_document.show');
            });
        });

        // User Activities Route
        Route::get('/user-activities', [UserActivityController::class, 'index'])->name('user-activities.index');

        // HGO Requests Routes
        Route::controller(HgoRequestController::class)->group(function () {
            Route::get('/hgo-requests', 'index')->name('hgo-requests.index');
            Route::get('/hgo-requests/create', 'create')->name('hgo-requests.create');
            Route::get('/hgo-requests/detail/{type}/{id}', 'show')->name('hgo-requests.show');
            Route::post('/hgo-requests/mark-seen/{type}/{id}', 'markAsSeen')->name('hgo-requests.mark-seen');
            Route::post('/hgo-requests/hotel', 'storeHotel')->name('hgo-requests.hotel.store');
            Route::delete('/hgo-requests/hotel/{id}', 'destroyHotel')->name('hgo-requests.hotel.destroy');
            Route::post('/hgo-requests/transport', 'storeTransport')->name('hgo-requests.transport.store');
            Route::delete('/hgo-requests/transport/{id}', 'destroyTransport')->name('hgo-requests.transport.destroy');
            Route::post('/hgo-requests/food', 'storeFood')->name('hgo-requests.food.store');
            Route::delete('/hgo-requests/food/{id}', 'destroyFood')->name('hgo-requests.food.destroy');
        });
    });
});

// Backward compatibility alias for route('home')
Route::middleware(['account.auth'])->group(function () {
    Route::get('/home', [AuthController::class, 'home'])->name('home');
});
