<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseTransactionController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserActivityController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\TrainingSessionController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\AirlineController;
use App\Http\Controllers\FlightController;
use App\Http\Controllers\TrainController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\TravelRouteController;
use App\Http\Controllers\ArrivalGroupController;
use App\Http\Controllers\DepartureGroupController;
use App\Http\Controllers\HajiGroupController;
use App\Http\Controllers\RoomInventoryController;
use App\Http\Controllers\RoomAllocationController;
use App\Http\Controllers\AppNotificationController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\HotelAccommodationController;
use App\Http\Controllers\CareOfPersonReportController;
use App\Http\Controllers\PersonReportController;
use App\Http\Controllers\FlightReportController;
use App\Http\Controllers\RoomingListController;
use App\Http\Controllers\BusAssignmentController;
use App\Http\Controllers\CheckInReportController;
use App\Http\Controllers\HotelPersonReportController;
use App\Http\Controllers\MaktabReportController;


Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Clear Cache Route & cPanel Diagnostics
Route::get('/clear-cache', function () {
    $cacheErr = null;
    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');

        // Delete bootstrap/cache PHP files
        $bootstrapCacheDir = base_path('bootstrap/cache');
        if (file_exists($bootstrapCacheDir)) {
            $files = glob($bootstrapCacheDir . '/*.php');
            foreach ($files as $file) {
                if (!in_array(basename($file), ['packages.php', 'services.php'])) {
                    @unlink($file);
                }
            }
        }
    } catch (\Exception $e) {
        $cacheErr = $e->getMessage();
    }

    // Diagnostics
    $dbStatus = 'UNKNOWN';
    $dbError = null;
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbStatus = 'OK (Database: ' . config('database.connections.mysql.database') . ')';
    } catch (\Exception $e) {
        $dbStatus = 'FAILED';
        $dbError = $e->getMessage();
    }

    $sessionsDir = storage_path('framework/sessions');
    if (!file_exists($sessionsDir)) {
        @mkdir($sessionsDir, 0775, true);
    }
    $sessionWritable = is_writable($sessionsDir) ? '<span style="color:green;font-weight:bold;">YES</span>' : '<span style="color:red;font-weight:bold;">NO (Path: ' . $sessionsDir . ')</span>';

    $appUrl = config('app.url');
    $sessionDriver = config('session.driver');
    $userCount = 0;
    try {
        $userCount = \App\Models\User::count();
    } catch (\Exception $e) {}

    return '<div style="font-family:sans-serif; max-width:650px; margin:40px auto; padding:30px; border:1px solid #e2e8f0; border-radius:12px; background:#ffffff; box-shadow:0 10px 25px rgba(0,0,0,0.05);">
        <h2 style="color:#0f2544; margin-top:0;">System Diagnostic & Cache Clear</h2>
        <p style="color:#16a34a; font-weight:bold;">✓ All Caches Cleared Successfully!</p>
        <hr style="border:none; border-top:1px solid #e2e8f0; margin:15px 0;">
        <p><strong>APP_URL:</strong> <code>' . htmlspecialchars($appUrl) . '</code></p>
        <p><strong>SESSION_DRIVER:</strong> <code>' . htmlspecialchars($sessionDriver) . '</code></p>
        <p><strong>Session Directory Writable:</strong> ' . $sessionWritable . '</p>
        <p><strong>Database Status:</strong> ' . htmlspecialchars($dbStatus) . ($dbError ? '<br><span style="color:red;">' . htmlspecialchars($dbError) . '</span>' : '') . '</p>
        <p><strong>Total Users in DB:</strong> ' . $userCount . '</p>
        ' . ($cacheErr ? '<p style="color:red;">Cache warning: ' . htmlspecialchars($cacheErr) . '</p>' : '') . '
        <div style="margin-top:25px; text-align:center;">
            <a href="' . url('/fix-storage') . '" style="display:inline-block; padding:12px 24px; background:#0284c7; color:#fff; text-decoration:none; border-radius:8px; font-weight:bold;">Fix Storage Link</a>
            <a href="' . url('/login') . '" style="display:inline-block; margin-left:10px; padding:12px 24px; background:#001030; color:#fff; text-decoration:none; border-radius:8px; font-weight:bold;">Go to Login Page</a>
            <a href="' . url('/test-smtp') . '" style="display:inline-block; margin-left:10px; padding:12px 24px; background:#10b981; color:#fff; text-decoration:none; border-radius:8px; font-weight:bold;">Test SMTP Email</a>
        </div>
    </div>';
});

// Live SMTP Diagnostic & Email Tester
Route::get('/test-smtp', function (\Illuminate\Http\Request $request) {
    $toEmail = $request->query('to', 'arsalali1234566@gmail.com');
    $mailConfig = [
        'mailer'     => config('mail.default'),
        'host'       => config('mail.mailers.smtp.host'),
        'port'       => config('mail.mailers.smtp.port'),
        'encryption' => config('mail.mailers.smtp.encryption'),
        'username'   => config('mail.mailers.smtp.username'),
        'from'       => config('mail.from.address'),
        'from_name'  => config('mail.from.name'),
    ];

    $sendSuccess = false;
    $errorMessage = null;
    $testOtp = (string) rand(100000, 999999);

    if ($request->has('send')) {
        try {
            \Illuminate\Support\Facades\Mail::send('app_panel.emails.otp', [
                'otp'          => $testOtp,
                'name'         => 'Test User',
                'message_text' => 'This is a live SMTP diagnostic test email from Al-Afuw Munazzam.'
            ], function ($message) use ($toEmail) {
                $message->to($toEmail)->subject('SMTP Diagnostic Test - Al-Afuw Munazzam');
            });
            $sendSuccess = true;
        } catch (\Throwable $e) {
            $errorMessage = $e->getMessage();
        }
    }

    $output = '<div style="font-family:Segoe UI, sans-serif; max-width:680px; margin:40px auto; padding:32px; border:1px solid #e2e8f0; border-radius:12px; background:#ffffff; box-shadow:0 10px 30px rgba(0,0,0,0.06); color:#1e293b;">
        <h2 style="color:#0f2544; margin-top:0; font-size:22px; border-bottom:1px solid #e2e8f0; padding-bottom:14px;">SMTP Mail Diagnostic & Tester</h2>';

    if ($request->has('send')) {
        if ($sendSuccess) {
            $output .= '<div style="background:#ecfdf5; border:1px solid #10b981; color:#065f46; padding:16px; border-radius:8px; margin-bottom:20px;">
                <h4 style="margin:0 0 6px 0; font-size:16px;">✓ Success! Test Email Sent</h4>
                <p style="margin:0; font-size:14px;">Verification OTP email successfully sent to <strong>' . htmlspecialchars($toEmail) . '</strong>. Please check your inbox / spam folder.</p>
            </div>';
        } else {
            $output .= '<div style="background:#fef2f2; border:1px solid #ef4444; color:#991b1b; padding:16px; border-radius:8px; margin-bottom:20px;">
                <h4 style="margin:0 0 6px 0; font-size:16px;">✗ Mail Sending Failed</h4>
                <p style="margin:0; font-size:13px; font-family:monospace; word-break:break-all;">' . htmlspecialchars($errorMessage) . '</p>
            </div>';
        }
    }

    $output .= '<table style="width:100%; border-collapse:collapse; font-size:13.5px; margin-bottom:24px;">
        <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">MAIL_MAILER</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($mailConfig['mailer'] ?? 'null') . '</td></tr>
        <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">MAIL_HOST</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($mailConfig['host'] ?? 'null') . '</td></tr>
        <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">MAIL_PORT</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($mailConfig['port'] ?? 'null') . '</td></tr>
        <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">MAIL_ENCRYPTION</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($mailConfig['encryption'] ?? 'null') . '</td></tr>
        <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">MAIL_USERNAME</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($mailConfig['username'] ?? 'null') . '</td></tr>
        <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">MAIL_FROM_ADDRESS</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($mailConfig['from'] ?? 'null') . '</td></tr>
    </table>';

    $output .= '<form method="GET" action="' . url('/test-smtp') . '" style="background:#f8fafc; padding:20px; border-radius:8px; border:1px solid #e2e8f0;">
        <input type="hidden" name="send" value="1">
        <label style="display:block; font-size:13px; font-weight:700; margin-bottom:8px; color:#334155;">Recipient Email Address:</label>
        <div style="display:flex; gap:10px;">
            <input type="email" name="to" value="' . htmlspecialchars($toEmail) . '" required style="flex:1; padding:10px 14px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
            <button type="submit" style="background:#0d6efd; color:#fff; border:none; padding:10px 24px; border-radius:6px; font-weight:700; cursor:pointer; font-size:14px;">Send Test Email</button>
        </div>
    </form>';

    $output .= '<div style="margin-top:20px; font-size:12.5px; color:#64748b; line-height:1.6;">
        <strong>Recommended .env configuration on cPanel:</strong><br>
        <code>MAIL_MAILER=smtp</code><br>
        <code>MAIL_HOST=mail.alafuwdhc.com</code><br>
        <code>MAIL_PORT=465</code><br>
        <code>MAIL_USERNAME=no-reply@system.alafuwdhc.com</code><br>
        <code>MAIL_PASSWORD=\'*odBX)2tU8MGi!x2\'</code><br>
        <code>MAIL_ENCRYPTION=ssl</code><br>
        <code>MAIL_FROM_ADDRESS="no-reply@system.alafuwdhc.com"</code><br>
        <code>MAIL_FROM_NAME="Al-Afuw Munazzam"</code>
    </div>';

    $output .= '<div style="margin-top:25px; text-align:center;">
        <a href="' . url('/clear-cache') . '" style="display:inline-block; padding:10px 20px; background:#64748b; color:#fff; text-decoration:none; border-radius:6px; font-size:13px; font-weight:600;">Clear Cache</a>
        <a href="' . url('/login') . '" style="display:inline-block; margin-left:10px; padding:10px 20px; background:#0f172a; color:#fff; text-decoration:none; border-radius:6px; font-size:13px; font-weight:600;">Go to Login</a>
    </div>';

    $output .= '</div>';
    return $output;
});

Route::get('/booking/{booking}/hajj-agreement', [BookingController::class, 'agreement'])->middleware('signed')->name('booking.agreement');
Route::get('/hajj-epass/{booking}', [BookingController::class, 'liveEpass'])->name('booking.epass');
Route::post('/save-agreement-signature', [BookingController::class, 'saveAgreementSignature'])->name('save.agreement.signature');
Route::get('/get-wallet-balance/{userId}', [\App\Http\Controllers\Account\WalletController::class, 'getWalletBalance']);
Route::get('/account/get-wallet-balance/{userId}', [\App\Http\Controllers\Account\WalletController::class, 'getWalletBalance']);
Route::middleware(['auth:web,company,account,app_user,tsl'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/organizers-summary-pdf', [DashboardController::class, 'downloadOrganizersSummaryPdf'])->name('dashboard.organizers.pdf');
    Route::get('/dashboard/clients-summary-pdf', [DashboardController::class, 'downloadClientsSummaryPdf'])->name('dashboard.clients.pdf');
    Route::get('/welcome', [DashboardController::class, 'index'])->name('welcome');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password', [AuthController::class, 'changePassword'])->name('change.password');
    Route::post('/change-password', [AuthController::class, 'changePasswordPost'])->name('change.password.post');


    Route::prefix('admin')->group(function () {
        Route::controller(RoleController::class)
            ->prefix('role')
            ->group(function () {
                Route::get('/', 'index')->name('role.index');
                Route::get('create', 'create')->name('role.create');
                Route::post('store', 'store')->name('role.store');
                Route::get('edit/{id}', 'edit')->name('role.edit');
                Route::put('update/{id}', 'update')->name('role.update');
                Route::delete('delete/{id}', 'destroy')->name('role.delete');
                Route::get('trash', 'trash')->name('role.trash');
                Route::put('restore/{id}', 'restore')->name('role.restore');
            });
        Route::controller(UserController::class)
            ->prefix('user')
            ->group(function () {
                Route::get('/', 'index')->name('user.index');
                Route::get('create', 'create')->name('user.create');
                Route::post('store', 'store')->name('user.store');
                Route::get('edit/{id}', 'edit')->name('user.edit');
                Route::put('update/{id}', 'update')->name('user.update');
                Route::delete('delete/{id}', 'destroy')->name('user.delete');
                Route::get('trash', 'trash')->name('user.trash');
                Route::get('restore/{id}', 'restore')->name('user.restore');
            });

        Route::controller(UserActivityController::class)
            ->prefix('user_activity')
            ->group(function () {
                Route::get('/', 'index')->name('user_activity.index');
            });

        Route::controller(ClientController::class)
            ->prefix('client')
            ->group(function () {
                Route::get('/',            'index')->name('client.index');
                Route::get('create',       'create')->name('client.create');
                Route::post('store',       'store')->name('client.store');
                Route::get('edit/{id}',    'edit')->name('client.edit');
                Route::put('update/{id}',  'update')->name('client.update');
                Route::delete('delete/{id}', 'destroy')->name('client.delete');
                Route::get('trash',        'trash')->name('client.trash');
                Route::get('restore/{id}', 'restore')->name('client.restore');
            });

        Route::controller(BookingController::class)
            ->prefix('booking')
            ->group(function () {
                Route::get('/',            'index')->name('booking.index');
                Route::get('export-data',  'exportData')->name('booking.export-data');
                Route::get('create',       'create')->name('booking.create');
                Route::post('store',       'store')->name('booking.store');
                Route::get('show/{id}',    'show')->name('booking.show');
                Route::get('edit/{id}',    'edit')->name('booking.edit');
                Route::put('update/{id}',  'update')->name('booking.update');
                Route::get('edit-details/{id}',   'editDetails')->name('booking.edit-details');
                Route::put('update-details/{id}', 'updateDetails')->name('booking.update-details');
                Route::delete('delete/{id}', 'destroy')->name('booking.delete');
                Route::get('trash',        'trash')->name('booking.trash');
                Route::get('restore/{id}', 'restore')->name('booking.restore');
                Route::get('voucher/{booking}', 'voucher')->name('booking.voucher');
                Route::get('hajj-id-card/{booking}', 'hajjIdCard')->name('booking.hajj-id-card');
                Route::get('pdf/{id}',     'pdf')->name('booking.pdf');
                Route::post('quick-status/{id}', 'quickStatusUpdate')->name('booking.quick-status');
                Route::get('download-doc/{booking}/{person}/{field}', 'downloadDocument')->name('booking.download-document');
                Route::get('download-zip/{booking}', 'downloadZip')->name('booking.download-zip');
            });

        Route::controller(HotelAccommodationController::class)
            ->prefix('hotel-accommodation')
            ->group(function () {
                Route::get('/',                     'index')->name('hotel-accommodation.index');
                Route::get('create',                'create')->name('hotel-accommodation.create');
                Route::post('store',                'store')->name('hotel-accommodation.store');
                Route::get('trash',                 'trash')->name('hotel-accommodation.trash');
                Route::get('restore/{id}',          'restore')->name('hotel-accommodation.restore');
                Route::delete('force-delete/{id}',  'forceDelete')->name('hotel-accommodation.force-delete');
                Route::get('show/{id}',             'show')->name('hotel-accommodation.show');
                Route::get('edit/{id}',             'edit')->name('hotel-accommodation.edit');
                Route::put('update/{id}',           'update')->name('hotel-accommodation.update');
                Route::delete('delete/{id}',        'destroy')->name('hotel-accommodation.delete');
            });

        Route::controller(ArrivalGroupController::class)
            ->prefix('arrival-group')
            ->group(function () {
                Route::get('/',            'index')->name('arrival-group.index');
                Route::get('create',       'create')->name('arrival-group.create');
                Route::post('store',       'store')->name('arrival-group.store');
                Route::get('show/{id}',    'show')->name('arrival-group.show');
                Route::get('edit/{id}',    'edit')->name('arrival-group.edit');
                Route::put('update/{id}',  'update')->name('arrival-group.update');
                Route::delete('delete/{id}', 'destroy')->name('arrival-group.delete');
            });

        Route::controller(DepartureGroupController::class)
            ->prefix('departure-group')
            ->group(function () {
                Route::get('/',            'index')->name('departure-group.index');
                Route::get('create',       'create')->name('departure-group.create');
                Route::post('store',       'store')->name('departure-group.store');
                Route::get('show/{id}',    'show')->name('departure-group.show');
                Route::get('edit/{id}',    'edit')->name('departure-group.edit');
                Route::put('update/{id}',  'update')->name('departure-group.update');
                Route::delete('delete/{id}', 'destroy')->name('departure-group.delete');
            });

        Route::controller(HajiGroupController::class)
            ->prefix('haji-group')
            ->group(function () {
                Route::get('/',            'index')->name('haji-group.index');
                Route::get('create',       'create')->name('haji-group.create');
                Route::get('search-pilgrims', 'searchPilgrims')->name('haji-group.search-pilgrims');
                Route::post('store',       'store')->name('haji-group.store');
                Route::get('show/{id}',    'show')->name('haji-group.show');
                Route::get('edit/{id}',    'edit')->name('haji-group.edit');
                Route::put('update/{id}',  'update')->name('haji-group.update');
                Route::delete('delete/{id}', 'destroy')->name('haji-group.delete');
                Route::post('smart-split/{id}', 'smartSplitBus')->name('haji-group.smart-split-bus');
                Route::post('transfer-persons/{id}', 'transferPersons')->name('haji-group.transfer-persons');
            });

        Route::controller(RoomInventoryController::class)
            ->prefix('room-inventory')
            ->group(function () {
                Route::get('/',            'index')->name('room-inventory.index');
                Route::get('create',       'create')->name('room-inventory.create');
                Route::post('store',       'store')->name('room-inventory.store');
                Route::get('edit/{id}',    'edit')->name('room-inventory.edit');
                Route::put('update/{id}',  'update')->name('room-inventory.update');
                Route::delete('delete/{id}', 'destroy')->name('room-inventory.delete');
            });

        Route::controller(RoomAllocationController::class)
            ->prefix('room-allocation')
            ->group(function () {
                Route::get('/',                    'index')->name('room-allocation.index');
                Route::post('assign',              'assignRoom')->name('room-allocation.assign');
                Route::post('unassign',            'unassignRoom')->name('room-allocation.unassign');
                Route::post('smart-auto-allocate', 'smartAutoAllocate')->name('room-allocation.smart-auto-allocate');
                Route::get('search-pilgrims',      'searchGroupPilgrims')->name('room-allocation.search-pilgrims');
            });

        // ── Pirwani Reports & Bus Assignment ──
        Route::controller(CheckInReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('check-in', 'index')->name('report.check-in');
                Route::get('check-in/export-pdf', 'exportPdf')->name('report.check-in.export-pdf');
                Route::get('check-in/export-excel', 'exportExcel')->name('report.check-in.export-excel');
            });

        Route::controller(HotelPersonReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('hotel-person', 'index')->name('report.hotel-person');
                Route::get('hotel-person/export-pdf', 'exportPdf')->name('report.hotel-person.export-pdf');
                Route::get('hotel-person/export-excel', 'exportExcel')->name('report.hotel-person.export-excel');
            });

        Route::controller(MaktabReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('maktab', 'index')->name('report.maktab');
                Route::get('maktab/export-pdf', 'exportPdf')->name('report.maktab.export-pdf');
                Route::get('maktab/export-excel', 'exportExcel')->name('report.maktab.export-excel');
            });

        Route::controller(PersonReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('persons', 'index')->name('report.person');
                Route::get('persons/export-pdf', 'exportPdf')->name('report.person.export-pdf');
                Route::get('persons/export-excel', 'exportExcel')->name('report.person.export-excel');
            });

        Route::controller(CareOfPersonReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('care-of-person', 'index')->name('report.care-of-person');
                Route::get('care-of-person/export-pdf', 'exportPdf')->name('report.care-of-person.export-pdf');
                Route::get('care-of-person/export-excel', 'exportExcel')->name('report.care-of-person.export-excel');
            });

        Route::controller(FlightReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('flights', 'index')->name('report.flight');
                Route::get('flights/export-pdf', 'exportPdf')->name('report.flight.export-pdf');
                Route::get('flights/export-excel', 'exportExcel')->name('report.flight.export-excel');
            });

        Route::controller(RoomingListController::class)->group(function () {
            Route::prefix('reports')->group(function () {
                Route::get('rooming-list', 'index')->name('report.rooming-list');
                Route::get('rooming-list/export-pdf', 'exportPdf')->name('report.rooming-list.export-pdf');
                Route::get('rooming-list/export-excel', 'exportExcel')->name('report.rooming-list.export-excel');
                Route::post('rooming-list/adjust-bed', 'adjustBed')->name('report.rooming-list.adjust-bed');
                Route::post('rooming-list/assign-room', 'assignRoom')->name('report.rooming-list.assign-room');
                Route::post('rooming-list/unassign-room', 'unassignRoom')->name('report.rooming-list.unassign-room');
                Route::get('rooming-list/lookup-pilgrims', 'lookupPilgrims')->name('report.rooming-list.lookup-pilgrims');
            });
            Route::get('api/hotel-room/check-capacity', 'checkCapacityApi')->name('api.hotel-room.check-capacity');
        });

        Route::controller(BusAssignmentController::class)->group(function () {
            Route::prefix('transport')->group(function () {
                Route::get('bus-assignment', 'index')->name('transport.bus-assignment');
                Route::post('bus-assignment/create-bus', 'createBus')->name('transport.bus-assignment.create-bus');
                Route::post('bus-assignment/assign', 'assignBus')->name('transport.bus-assignment.assign');
                Route::post('bus-assignment/unassign', 'unassignBus')->name('transport.bus-assignment.unassign');
                Route::post('bus-assignment/update-seat', 'updateSeat')->name('transport.bus-assignment.update-seat');
                Route::get('bus-assignment/export-pdf', 'exportPdf')->name('transport.bus-assignment.export-pdf');
                Route::get('bus-assignment/export-excel', 'exportExcel')->name('transport.bus-assignment.export-excel');
            });
            Route::get('reports/bus-assignment', 'index')->name('report.bus-assignment');
        });

        Route::controller(ExpenseController::class)
            ->prefix('expense')
            ->group(function () {

                Route::get('/', 'index')->name('expense.index');
                Route::get('create', 'create')->name('expense.create');
                Route::post('store', 'store')->name('expense.store');

                Route::get('edit/{id}', 'edit')->name('expense.edit');
                Route::put('update/{id}', 'update')->name('expense.update');

                Route::delete('delete/{id}', 'destroy')->name('expense.delete');
                Route::get('trash', 'trash')->name('expense.trash');
                Route::get('restore/{id}', 'restore')->name('expense.restore');
            });

        Route::controller(ExpenseTransactionController::class)
            ->prefix('expense-transaction')
            ->group(function () {
                Route::get('/', 'index')->name('expense.transaction.index');
                Route::get('create', 'create')->name('expense.transaction.create');
                Route::post('store', 'store')->name('expense.transaction.store');
                Route::get('edit/{id}', 'edit')->name('expense.transaction.edit');
                Route::put('update/{id}', 'update')->name('expense.transaction.update');
                Route::delete('delete/{id}', 'destroy')->name('expense.transaction.delete');
                Route::get('report/filter', 'reportFilter')->name('expense.transaction.report.filter');
                Route::post('report', 'report')->name('expense.transaction.report');
            });

        Route::controller(TransactionController::class)
            ->prefix('transaction')
            ->group(function () {
                Route::get('/', 'index')->name('transaction.index');
                Route::get('create', 'create')->name('transaction.create');
                Route::post('store', 'store')->name('transaction.store');
                Route::get('trash', 'trash')->name('transaction.trash');
                Route::post('restore/{id}', 'restore')->name('transaction.restore');
                Route::get('ledger/filter', 'ledgerFilter')->name('transaction.ledger.filter');
                Route::post('ledger/view', 'ledgerView')->name('transaction.ledger.view');
                Route::get('company-ledger/filter', 'companyLedgerFilter')->name('transaction.company-ledger.filter');
                Route::get('company-ledger/view', 'companyLedgerView')->name('transaction.company-ledger.view');
                Route::get('show/{id}', 'show')->name('transaction.show');
                Route::get('edit/{id}', 'edit')->name('transaction.edit');
                Route::put('update/{id}', 'update')->name('transaction.update');
                Route::post('delete/{id}', 'destroy')->name('transaction.destroy');
                Route::post('approve/{id}', 'approve')->name('transaction.approve');
                Route::post('reject/{id}', 'reject')->name('transaction.reject');
                Route::get('invoice/filter', 'invoiceFilter')->name('transaction.invoice.filter');
                Route::get('invoice/{id}', 'invoice')->name('transaction.invoice');
            });

        Route::controller(CompanyController::class)->prefix('company')->group(function () {
            Route::get('/', 'index')->name('company.index');
            Route::get('create', 'create')->name('company.create');
            Route::post('store', 'store')->name('company.store');
            Route::get('show/{id}', 'show')->name('company.show');
            Route::get('edit/{id}', 'edit')->name('company.edit');
            Route::delete('delete/{id}', 'destroy')->name('company.delete');
            Route::put('update/{id}', 'update')->name('company.update');
            Route::get('trash', 'trash')->name('company.trash');
            Route::get('restore/{id}', 'restore')->name('company.restore');
        });

        Route::controller(PackageController::class)
            ->prefix('package')->group(function () {
                Route::get('/', 'index')->name('package.index');
                Route::get('report', 'report')->name('package.report');
                Route::get('create', 'create')->name('package.create');

                Route::get('package/{id}/copy', [PackageController::class, 'copy'])->name('package.copy');
                
                Route::post('store', 'store')->name('package.store');
                Route::get('edit/{id}', 'edit')->name('package.edit');
                Route::get('show/{id}', 'show')->name('package.show');
                Route::get('pdf/{id}', 'pdf')->name('package.pdf');
                Route::post('upload-design-image/{id}', 'uploadDesignImage')->name('package.uploadDesignImage');
                Route::put('update/{id}', 'update')->name('package.update');
                Route::delete('delete/{id}', 'destroy')->name('package.delete');
                Route::get('trash', 'trash')->name('package.trash');
                Route::get('restore/{id}', 'restore')->name('package.restore');
            });

        Route::controller(TrainingSessionController::class)
            ->prefix('training-session')->group(function () {
                Route::get('/', 'index')->name('training-session.index');
                Route::get('create', 'create')->name('training-session.create');
                Route::post('store', 'store')->name('training-session.store');
                Route::get('edit/{id}', 'edit')->name('training-session.edit');
                Route::put('update/{id}', 'update')->name('training-session.update');
                Route::delete('delete/{id}', 'destroy')->name('training-session.delete');
            });

        Route::controller(LeadController::class)->prefix('lead')->group(function () {
            Route::get('/', 'index')->name('lead.index');
            Route::get('create', 'create')->name('lead.create');
            Route::post('store', 'store')->name('lead.store');
            Route::get('show/{lead}', 'show')->name('lead.show');
            Route::get('edit/{lead}', 'edit')->name('lead.edit');
            Route::put('update/{lead}', 'update')->name('lead.update');
            Route::delete('delete/{lead}', 'destroy')->name('lead.delete');
            Route::get('trash', 'trash')->name('lead.trash');
            Route::get('restore/{id}', 'restore')->name('lead.restore');
        });

        Route::controller(HotelController::class)->prefix('hotel')->group(function () {
            Route::get('/', 'index')->name('hotel.index');
            Route::get('create', 'create')->name('hotel.create');
            Route::post('store', 'store')->name('hotel.store');
            Route::get('show/{id}', 'show')->name('hotel.show');
            Route::get('edit/{id}', 'edit')->name('hotel.edit');
            Route::put('update/{id}', 'update')->name('hotel.update');
            Route::delete('delete/{id}', 'destroy')->name('hotel.delete');
            Route::get('trash', 'trash')->name('hotel.trash');
            Route::get('restore/{id}', 'restore')->name('hotel.restore');
        });

        Route::controller(CityController::class)->prefix('city')->group(function () {
            Route::get('/', 'index')->name('city.index');
            Route::get('create', 'create')->name('city.create');
            Route::post('store', 'store')->name('city.store');
            Route::get('edit/{id}', 'edit')->name('city.edit');
            Route::put('update/{id}', 'update')->name('city.update');
            Route::delete('delete/{id}', 'destroy')->name('city.delete');
        });

        Route::controller(AirlineController::class)->prefix('airline')->group(function () {
            Route::get('/', 'index')->name('airline.index');
            Route::get('create', 'create')->name('airline.create');
            Route::post('store', 'store')->name('airline.store');
            Route::get('show/{id}', 'show')->name('airline.show');
            Route::get('edit/{id}', 'edit')->name('airline.edit');
            Route::put('update/{id}', 'update')->name('airline.update');
            Route::delete('delete/{id}', 'destroy')->name('airline.delete');
            Route::get('trash', 'trash')->name('airline.trash');
            Route::get('restore/{id}', 'restore')->name('airline.restore');
        });

        Route::controller(FlightController::class)->prefix('flight')->group(function () {
            Route::get('/', 'index')->name('flight.index');
            Route::get('create', 'create')->name('flight.create');
            Route::post('store', 'store')->name('flight.store');
            Route::get('show/{id}', 'show')->name('flight.show');
            Route::get('edit/{id}', 'edit')->name('flight.edit');
            Route::put('update/{id}', 'update')->name('flight.update');
            Route::delete('delete/{id}', 'destroy')->name('flight.delete');
            Route::get('trash', 'trash')->name('flight.trash');
            Route::get('restore/{id}', 'restore')->name('flight.restore');
        });

        Route::controller(TrainController::class)->prefix('train')->group(function () {
            Route::get('/', 'index')->name('train.index');
            Route::post('store', 'store')->name('train.store');
            Route::put('update/{id}', 'update')->name('train.update');
            Route::delete('delete/{id}', 'destroy')->name('train.delete');
            Route::get('trash', 'trash')->name('train.trash');
            Route::get('restore/{id}', 'restore')->name('train.restore');
        });

        Route::controller(VehicleController::class)->prefix('vehicle')->group(function () {
            Route::get('/', 'index')->name('vehicle.index');
            Route::get('create', 'create')->name('vehicle.create');
            Route::post('store', 'store')->name('vehicle.store');
            Route::get('show/{id}', 'show')->name('vehicle.show');
            Route::get('edit/{id}', 'edit')->name('vehicle.edit');
            Route::put('update/{id}', 'update')->name('vehicle.update');
            Route::delete('delete/{id}', 'destroy')->name('vehicle.delete');
            Route::get('trash', 'trash')->name('vehicle.trash');
            Route::get('restore/{id}', 'restore')->name('vehicle.restore');
        });

        Route::controller(RouteController::class)->prefix('route')->group(function () {
            Route::get('/', 'index')->name('route.index');
            Route::get('create', 'create')->name('route.create');
            Route::post('store', 'store')->name('route.store');
            Route::get('edit/{id}', 'edit')->name('route.edit');
            Route::put('update/{id}', 'update')->name('route.update');
            Route::delete('delete/{id}', 'destroy')->name('route.delete');
            Route::get('trash', 'trash')->name('route.trash');
            Route::get('restore/{id}', 'restore')->name('route.restore');
        });

        Route::controller(TravelRouteController::class)->prefix('travel-route')->group(function () {
            Route::get('/', 'index')->name('travel-route.index');
            Route::get('create', 'create')->name('travel-route.create');
            Route::post('store', 'store')->name('travel-route.store');
            Route::get('show/{id}', 'show')->name('travel-route.show');
            Route::get('edit/{id}', 'edit')->name('travel-route.edit');
            Route::put('update/{id}', 'update')->name('travel-route.update');
            Route::delete('delete/{id}', 'destroy')->name('travel-route.delete');
            Route::get('trash', 'trash')->name('travel-route.trash');
            Route::get('restore/{id}', 'restore')->name('travel-route.restore');
        });





        Route::controller(AppNotificationController::class)->prefix('notifications')->group(function () {
            Route::get('/', 'index')->name('notifications.index');
            Route::get('read/{id}', 'markAsRead')->name('notifications.read');
            Route::post('mark-all-read', 'markAllAsRead')->name('notifications.markAllRead');
        });

        Route::post('/leads/{lead}/follow-ups', [FollowUpController::class, 'store'])->name('followUp.store');
        Route::post('/follow-ups/{followUp}/take', [FollowUpController::class, 'take'])->name('followUp.take');
    });
});

require __DIR__ . '/account.php';
require __DIR__ . '/app_panel.php';

// =========================================================================
// Public Mobile App REST API Aliases (Direct Root & App-Panel Prefix Access)
// =========================================================================
Route::prefix('app-panel/api')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->group(base_path('routes/api.php'));

Route::prefix('api')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->group(base_path('routes/api.php'));

Route::get('/hajj-packages', [\App\Http\Controllers\Api\HajjPackageController::class, 'index']);
Route::get('/hajj-packages/{id}', [\App\Http\Controllers\Api\HajjPackageController::class, 'show']);
Route::get('/hajj-package-api', [\App\Http\Controllers\Api\HajjPackageController::class, 'index']);

Route::get('/umrah-packages', [\App\Http\Controllers\Api\UmrahPackageController::class, 'index']);
Route::get('/umrah-packages/{id}', [\App\Http\Controllers\Api\UmrahPackageController::class, 'show']);

Route::get('/domestic-packages', [\App\Http\Controllers\Api\DomesticPackageController::class, 'index']);
Route::get('/domestic-packages/{id}', [\App\Http\Controllers\Api\DomesticPackageController::class, 'show']);

Route::get('/international-packages', [\App\Http\Controllers\Api\InternationalPackageController::class, 'index']);
Route::get('/international-packages/{id}', [\App\Http\Controllers\Api\InternationalPackageController::class, 'show']);

Route::get('/hotels', [\App\Http\Controllers\Api\HotelController::class, 'index']);
Route::get('/hotels/cities', [\App\Http\Controllers\Api\HotelController::class, 'cities']);
Route::get('/hotels/{id}', [\App\Http\Controllers\Api\HotelController::class, 'show']);

Route::get('/visa-countries', [\App\Http\Controllers\Api\VisaCountryController::class, 'index']);
Route::get('/visa-countries/{id}', [\App\Http\Controllers\Api\VisaCountryController::class, 'show']);
Route::get('/visa-countries/{id}/visas', [\App\Http\Controllers\Api\VisaCountryController::class, 'visas']);

Route::get('/visa-types', [\App\Http\Controllers\Api\VisaTypeController::class, 'index']);
Route::get('/visa-types/{id}', [\App\Http\Controllers\Api\VisaTypeController::class, 'show']);

Route::get('/tutorials', [\App\Http\Controllers\Api\TutorialController::class, 'index']);
Route::get('/tutorials/featured', [\App\Http\Controllers\Api\TutorialController::class, 'featured']);
Route::get('/tutorials/{id}', [\App\Http\Controllers\Api\TutorialController::class, 'show']);

Route::get('/terms-and-conditions-api', [\App\Http\Controllers\Api\PageController::class, 'termsAndConditions']);
Route::get('/privacy-policy-api', [\App\Http\Controllers\Api\PageController::class, 'privacyPolicy']);

// Auth & Password Reset Endpoint Aliases
Route::post('/forgot-password', [\App\Http\Controllers\Api\AuthController::class, 'forgotPassword'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/forgotPassword', [\App\Http\Controllers\Api\AuthController::class, 'forgotPassword'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/reset-password', [\App\Http\Controllers\Api\AuthController::class, 'resetPassword'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/resetPassword', [\App\Http\Controllers\Api\AuthController::class, 'resetPassword'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/verify-otp', [\App\Http\Controllers\Api\AuthController::class, 'verifyOtp'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/verifyOtp', [\App\Http\Controllers\Api\AuthController::class, 'verifyOtp'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/resend-otp', [\App\Http\Controllers\Api\AuthController::class, 'resendOtp'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/resendOtp', [\App\Http\Controllers\Api\AuthController::class, 'resendOtp'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/register-api', [\App\Http\Controllers\Api\AuthController::class, 'register'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/google-login', [\App\Http\Controllers\Api\AuthController::class, 'googleLogin'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/googleLogin', [\App\Http\Controllers\Api\AuthController::class, 'googleLogin'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// =========================================================================
// Support /public/ prefix in URLs (For cPanel / Shared Hosting Environments)
// =========================================================================
Route::prefix('public')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->group(function () {
        Route::prefix('api')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->group(base_path('routes/api.php'));
        Route::prefix('app-panel/api')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->group(base_path('routes/api.php'));
        Route::prefix('app-panel')->group(function () {
            Route::get('/hajj-packages', [\App\Http\Controllers\Api\HajjPackageController::class, 'index']);
            Route::get('/hajj-packages/{id}', [\App\Http\Controllers\Api\HajjPackageController::class, 'show']);
            Route::get('/umrah-packages', [\App\Http\Controllers\Api\UmrahPackageController::class, 'index']);
            Route::get('/domestic-packages', [\App\Http\Controllers\Api\DomesticPackageController::class, 'index']);
            Route::get('/international-packages', [\App\Http\Controllers\Api\InternationalPackageController::class, 'index']);
            Route::get('/hotels', [\App\Http\Controllers\Api\HotelController::class, 'index']);
            Route::get('/hotels/cities', [\App\Http\Controllers\Api\HotelController::class, 'cities']);
            Route::get('/hotels/{id}', [\App\Http\Controllers\Api\HotelController::class, 'show']);
            Route::get('/visa-countries', [\App\Http\Controllers\Api\VisaCountryController::class, 'index']);
            Route::get('/visa-types', [\App\Http\Controllers\Api\VisaTypeController::class, 'index']);
            Route::get('/tutorials', [\App\Http\Controllers\Api\TutorialController::class, 'index']);
            Route::get('/terms-and-conditions-api', [\App\Http\Controllers\Api\PageController::class, 'termsAndConditions']);
            Route::get('/privacy-policy-api', [\App\Http\Controllers\Api\PageController::class, 'privacyPolicy']);
        });

        Route::get('/hajj-packages', [\App\Http\Controllers\Api\HajjPackageController::class, 'index']);
        Route::get('/hajj-packages/{id}', [\App\Http\Controllers\Api\HajjPackageController::class, 'show']);
        Route::get('/hajj-package-api', [\App\Http\Controllers\Api\HajjPackageController::class, 'index']);

        Route::get('/umrah-packages', [\App\Http\Controllers\Api\UmrahPackageController::class, 'index']);
        Route::get('/umrah-packages/{id}', [\App\Http\Controllers\Api\UmrahPackageController::class, 'show']);

        Route::get('/domestic-packages', [\App\Http\Controllers\Api\DomesticPackageController::class, 'index']);
        Route::get('/domestic-packages/{id}', [\App\Http\Controllers\Api\DomesticPackageController::class, 'show']);

        Route::get('/international-packages', [\App\Http\Controllers\Api\InternationalPackageController::class, 'index']);
        Route::get('/international-packages/{id}', [\App\Http\Controllers\Api\InternationalPackageController::class, 'show']);

        Route::get('/hotels', [\App\Http\Controllers\Api\HotelController::class, 'index']);
        Route::get('/hotels/cities', [\App\Http\Controllers\Api\HotelController::class, 'cities']);
        Route::get('/hotels/{id}', [\App\Http\Controllers\Api\HotelController::class, 'show']);

        Route::get('/visa-countries', [\App\Http\Controllers\Api\VisaCountryController::class, 'index']);
        Route::get('/visa-countries/{id}', [\App\Http\Controllers\Api\VisaCountryController::class, 'show']);
        Route::get('/visa-countries/{id}/visas', [\App\Http\Controllers\Api\VisaCountryController::class, 'visas']);

        Route::get('/visa-types', [\App\Http\Controllers\Api\VisaTypeController::class, 'index']);
        Route::get('/visa-types/{id}', [\App\Http\Controllers\Api\VisaTypeController::class, 'show']);

        Route::get('/tutorials', [\App\Http\Controllers\Api\TutorialController::class, 'index']);
        Route::get('/tutorials/featured', [\App\Http\Controllers\Api\TutorialController::class, 'featured']);
        Route::get('/tutorials/{id}', [\App\Http\Controllers\Api\TutorialController::class, 'show']);

        Route::get('/terms-and-conditions-api', [\App\Http\Controllers\Api\PageController::class, 'termsAndConditions']);
        Route::get('/privacy-policy-api', [\App\Http\Controllers\Api\PageController::class, 'privacyPolicy']);

        Route::post('/forgot-password', [\App\Http\Controllers\Api\AuthController::class, 'forgotPassword']);
        Route::post('/forgotPassword', [\App\Http\Controllers\Api\AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [\App\Http\Controllers\Api\AuthController::class, 'resetPassword']);
        Route::post('/resetPassword', [\App\Http\Controllers\Api\AuthController::class, 'resetPassword']);
        Route::post('/verify-otp', [\App\Http\Controllers\Api\AuthController::class, 'verifyOtp']);
        Route::post('/verifyOtp', [\App\Http\Controllers\Api\AuthController::class, 'verifyOtp']);
        Route::post('/resend-otp', [\App\Http\Controllers\Api\AuthController::class, 'resendOtp']);
        Route::post('/resendOtp', [\App\Http\Controllers\Api\AuthController::class, 'resendOtp']);
        Route::post('/login', [\App\Http\Controllers\Api\AuthController::class, 'login']);
        Route::post('/register', [\App\Http\Controllers\Api\AuthController::class, 'register']);
        Route::post('/google-login', [\App\Http\Controllers\Api\AuthController::class, 'googleLogin']);
        Route::post('/googleLogin', [\App\Http\Controllers\Api\AuthController::class, 'googleLogin']);
    });

// Root aliases for AJAX helpers
Route::get('/get-clients-by-agent/{agentId?}', [\App\Http\Controllers\Account\ClientReportController::class, 'getClientsByAgent']);
Route::get('/get-client-details/{clientId}', [\App\Http\Controllers\Account\AgentTransactionController::class, 'getClientDetails']);
Route::get('/get-packages-by-agent/{agentId?}', [\App\Http\Controllers\Account\ClientReportController::class, 'getPackagesByAgent']);

// One-click Storage Direct Migration & Diagnostic for Live Server / cPanel
Route::get('/fix-storage', function () {
    $publicStorage = public_path('storage');
    $appPublicStorage = storage_path('app/public');
    
    $messages = [];
    
    // If public/storage is a symlink, remove it and convert to a real directory
    if (is_link($publicStorage)) {
        @unlink($publicStorage);
        $messages[] = ['type' => 'info', 'text' => 'Removed symbolic link for public/storage.'];
    }

    // Ensure public/storage is a real physical directory
    if (!file_exists($publicStorage)) {
        @mkdir($publicStorage, 0777, true);
        $messages[] = ['type' => 'success', 'text' => 'Created physical directory: public/storage'];
    }
    
    // Ensure storage subfolders exist in public/storage
    $standardFolders = [
        'bookings/flight_attachment',
        'bookings/payment_proofs',
        'bookings/persons/photo',
        'bookings/persons/passport_photo',
        'bookings/persons/cnic_front',
        'bookings/persons/cnic_back',
        'bookings/persons/medical_certificate',
        'bookings/hotels',
        'bookings/transports',
        'bookings/visas',
        'signatures',
        'hotels/logo',
        'airlines/logo',
        'companies/licenses',
        'companies/directors/photo',
        'companies/directors/cnic_front',
        'companies/directors/cnic_back',
        'companies/ceo',
        'companies/letter_head/header',
        'companies/letter_head/footer',
        'companies/signature',
    ];

    foreach ($standardFolders as $sub) {
        $p = public_path('storage/' . $sub);
        if (!file_exists($p)) {
            @mkdir($p, 0777, true);
        }
    }

    // Recursively copy existing files from storage/app/public to public/storage
    $copiedCount = 0;
    $syncFiles = function ($src, $dst) use (&$syncFiles, &$copiedCount) {
        if (!file_exists($src) || !is_dir($src)) return;
        @mkdir($dst, 0777, true);
        $dir = @opendir($src);
        if (!$dir) return;
        while (false !== ($item = readdir($dir))) {
            if ($item === '.' || $item === '..') continue;
            $srcPath = $src . '/' . $item;
            $dstPath = $dst . '/' . $item;
            if (is_dir($srcPath)) {
                $syncFiles($srcPath, $dstPath);
            } else {
                if (!file_exists($dstPath) || (filesize($srcPath) !== filesize($dstPath))) {
                    if (@copy($srcPath, $dstPath)) {
                        $copiedCount++;
                    }
                }
            }
        }
        closedir($dir);
    };

    if (file_exists($appPublicStorage)) {
        $syncFiles($appPublicStorage, $publicStorage);
        if ($copiedCount > 0) {
            $messages[] = ['type' => 'success', 'text' => "Synced {$copiedCount} existing files from storage/app/public to public/storage!"];
        } else {
            $messages[] = ['type' => 'info', 'text' => 'All files in storage/app/public are already present in public/storage.'];
        }
    }

    // Scan for sample files in public/storage to show preview links
    $testFiles = [];
    $searchDir = public_path('storage/bookings/persons/photo');
    if (file_exists($searchDir)) {
        $scanned = @scandir($searchDir);
        if ($scanned) {
            foreach ($scanned as $f) {
                if ($f !== '.' && $f !== '..' && !is_dir($searchDir . '/' . $f)) {
                    $testFiles[] = 'bookings/persons/photo/' . $f;
                    if (count($testFiles) >= 5) break;
                }
            }
        }
    }

    $appUrl = config('app.url');
    $isPublicWritable = is_writable(public_path('storage')) ? 'YES' : 'NO';

    $html = '<div style="font-family:Segoe UI, sans-serif; max-width:700px; margin:40px auto; padding:32px; border:1px solid #e2e8f0; border-radius:12px; background:#ffffff; box-shadow:0 10px 25px rgba(0,0,0,0.06); color:#1e293b;">
        <h2 style="color:#0f2544; margin-top:0; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">Direct Public Storage Migration & Status</h2>
        
        <table style="width:100%; border-collapse:collapse; font-size:13.5px; margin:18px 0;">
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">APP_URL</td><td style="padding:8px 0; font-family:monospace; font-weight:700;">' . htmlspecialchars($appUrl) . '</td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">Storage Mode</td><td style="padding:8px 0; font-weight:700; color:#16a34a;">Direct Public Folder (No Symlink Needed!)</td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:8px 0; color:#64748b; font-weight:600;">public/storage Writable</td><td style="padding:8px 0; font-weight:700; color:' . ($isPublicWritable === 'YES' ? '#16a34a' : '#dc2626') . ';">' . $isPublicWritable . '</td></tr>
        </table>';

    if (!empty($messages)) {
        $html .= '<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; margin-bottom:20px;">';
        foreach ($messages as $m) {
            $color = $m['type'] === 'success' ? '#16a34a' : ($m['type'] === 'error' ? '#dc2626' : '#0284c7');
            $html .= '<p style="margin:4px 0; color:' . $color . '; font-weight:600; font-size:13.5px;">✓ ' . htmlspecialchars($m['text']) . '</p>';
        }
        $html .= '</div>';
    }

    if (!empty($testFiles)) {
        $html .= '<h4 style="margin:20px 0 10px 0; color:#0f2544;">Uploaded Files Test (Click to preview):</h4><ul style="font-size:13px; padding-left:20px;">';
        foreach ($testFiles as $tf) {
            $testUrl = asset('storage/' . $tf);
            $html .= '<li style="margin-bottom:6px;"><a href="' . $testUrl . '" target="_blank" style="color:#0284c7; text-decoration:none; font-weight:600; word-break:break-all;">' . htmlspecialchars($testUrl) . '</a></li>';
        }
        $html .= '</ul>';
    } else {
        $html .= '<p style="color:#64748b; font-size:13.5px;">Folder <code>public/storage/bookings/persons/photo</code> is ready for new uploads.</p>';
    }

    $html .= '<div style="margin-top:30px; text-align:center;">
        <a href="' . url('/fix-storage') . '" style="display:inline-block; padding:11px 22px; background:#0284c7; color:#fff; text-decoration:none; border-radius:8px; font-weight:700; font-size:13.5px;">Re-run Direct Migration</a>
        <a href="' . url('/clear-cache') . '" style="display:inline-block; margin-left:10px; padding:11px 22px; background:#64748b; color:#fff; text-decoration:none; border-radius:8px; font-weight:700; font-size:13.5px;">Clear All Cache</a>
        <a href="' . url('/login') . '" style="display:inline-block; margin-left:10px; padding:11px 22px; background:#001030; color:#fff; text-decoration:none; border-radius:8px; font-weight:700; font-size:13.5px;">Go to Login</a>
    </div></div>';

    return $html;
});

// Direct route for transaction proof images/PDFs (serves from local or auto-fetches from live server)
Route::get('/assets/images/transaction_proofs/{filename}', function ($filename) {
    $filename = basename($filename);
    $paths = [
        public_path('assets/images/transaction_proofs/' . $filename),
        public_path('assets/agent_transactions/' . $filename),
        public_path('assets/uploads/bookings/payment_proofs/' . $filename),
        public_path('storage/bookings/payment_proofs/' . $filename),
        storage_path('app/public/bookings/payment_proofs/' . $filename),
        public_path('storage/' . $filename),
        storage_path('app/public/' . $filename),
        base_path('assets/images/transaction_proofs/' . $filename),
    ];

    foreach ($paths as $p) {
        if (file_exists($p) && !is_dir($p)) {
            $mime = @mime_content_type($p) ?: 'application/octet-stream';
            return response()->file($p, [
                'Content-Type'  => $mime,
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }
    }

    // Auto-fetch from live server if not found locally
    $liveSources = [
        "https://system.alafuwdhc.com/public/assets/images/transaction_proofs/$filename",
        "https://system.alafuwdhc.com/public/assets/agent_transactions/$filename",
        "https://system.alafuwdhc.com/assets/images/transaction_proofs/$filename",
        "https://system.alafuwdhc.com/assets/agent_transactions/$filename",
        "https://system.alafuwdhc.com/public/storage/$filename",
    ];

    foreach ($liveSources as $src) {
        try {
            $ch = curl_init($src);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            $content = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200 && !empty($content) && !str_contains($content, '<html')) {
                $saveDir = public_path('assets/images/transaction_proofs');
                if (!file_exists($saveDir)) @mkdir($saveDir, 0777, true);
                file_put_contents($saveDir . '/' . $filename, $content);
                $saveDir2 = public_path('assets/agent_transactions');
                if (!file_exists($saveDir2)) @mkdir($saveDir2, 0777, true);
                file_put_contents($saveDir2 . '/' . $filename, $content);

                $mime = str_ends_with(strtolower($filename), '.pdf') ? 'application/pdf' : (@mime_content_type($saveDir . '/' . $filename) ?: 'image/jpeg');
                return response($content, 200, [
                    'Content-Type'  => $mime,
                    'Cache-Control' => 'public, max-age=31536000',
                ]);
            }
        } catch (\Throwable $e) {}
    }

    abort(404, 'File not found');
})->where('filename', '.*');

// Direct route for agent transaction images (serves from public, base_path, or live server)
Route::get('/assets/agent_transactions/{filename}', function ($filename) {
    $filename = basename($filename);
    $paths = [
        public_path('assets/agent_transactions/' . $filename),
        public_path('assets/images/transaction_proofs/' . $filename),
        base_path('assets/agent_transactions/' . $filename),
        public_path('assets/uploads/bookings/payment_proofs/' . $filename),
        public_path('storage/bookings/payment_proofs/' . $filename),
        storage_path('app/public/bookings/payment_proofs/' . $filename),
        public_path('storage/' . $filename),
        storage_path('app/public/' . $filename),
    ];

    foreach ($paths as $p) {
        if (file_exists($p) && !is_dir($p)) {
            $mime = @mime_content_type($p) ?: 'application/octet-stream';
            return response()->file($p, [
                'Content-Type'  => $mime,
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }
    }

    // Auto-fetch from live server if not found locally
    $liveSources = [
        "https://system.alafuwdhc.com/public/assets/agent_transactions/$filename",
        "https://system.alafuwdhc.com/public/assets/images/transaction_proofs/$filename",
        "https://system.alafuwdhc.com/assets/agent_transactions/$filename",
        "https://system.alafuwdhc.com/assets/images/transaction_proofs/$filename",
        "https://system.alafuwdhc.com/public/storage/$filename",
    ];

    foreach ($liveSources as $src) {
        try {
            $ch = curl_init($src);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            $content = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200 && !empty($content) && !str_contains($content, '<html')) {
                $saveDir = public_path('assets/agent_transactions');
                if (!file_exists($saveDir)) @mkdir($saveDir, 0777, true);
                file_put_contents($saveDir . '/' . $filename, $content);
                $saveDir2 = public_path('assets/images/transaction_proofs');
                if (!file_exists($saveDir2)) @mkdir($saveDir2, 0777, true);
                file_put_contents($saveDir2 . '/' . $filename, $content);

                $mime = str_ends_with(strtolower($filename), '.pdf') ? 'application/pdf' : (@mime_content_type($saveDir . '/' . $filename) ?: 'image/jpeg');
                return response($content, 200, [
                    'Content-Type'  => $mime,
                    'Cache-Control' => 'public, max-age=31536000',
                ]);
            }
        } catch (\Throwable $e) {}
    }

    abort(404, 'File not found');
})->where('filename', '.*');

// Safe asset & storage streaming fallback routes (Direct support for live/cPanel hosting)
Route::get('/storage/{any}', function ($any) {
    $filePath = storage_path('app/public/' . $any);
    if (!file_exists($filePath) || is_dir($filePath)) {
        $filePath = public_path('storage/' . $any);
    }
    if (file_exists($filePath) && !is_dir($filePath)) {
        $mime = @mime_content_type($filePath) ?: 'application/octet-stream';
        return response()->file($filePath, [
            'Content-Type'  => $mime,
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }
    abort(404, 'File not found');
})->where('any', '.*');

// Fallback for public asset URLs containing '/public/'
Route::get('/public/{any}', function ($any) {
    if (str_starts_with($any, 'assets/images/transaction_proofs/')) {
        $fileName = basename($any);
        $publicPath = public_path('assets/images/transaction_proofs/' . $fileName);
        if (file_exists($publicPath) && !is_dir($publicPath)) {
            $mime = @mime_content_type($publicPath) ?: 'application/octet-stream';
            return response()->file($publicPath, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=31536000']);
        }
    }

    if (str_starts_with($any, 'assets/agent_transactions/')) {
        $fileName = basename($any);
        $publicPath = public_path('assets/agent_transactions/' . $fileName);
        $basePath   = base_path('assets/agent_transactions/' . $fileName);

        if (file_exists($publicPath) && !is_dir($publicPath)) {
            $mime = @mime_content_type($publicPath) ?: 'application/octet-stream';
            return response()->file($publicPath, [
                'Content-Type'  => $mime,
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }

        if (file_exists($basePath) && !is_dir($basePath)) {
            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            @copy($basePath, $publicPath);
            $mime = @mime_content_type($basePath) ?: 'application/octet-stream';
            return response()->file($basePath, [
                'Content-Type'  => $mime,
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }
    }

    // If request has storage/ prefix, check storage/app/public first
    if (str_starts_with($any, 'storage/')) {
        $storageSub = substr($any, 8); // remove 'storage/'
        $storagePath = storage_path('app/public/' . $storageSub);
        if (file_exists($storagePath) && !is_dir($storagePath)) {
            $mime = @mime_content_type($storagePath) ?: 'application/octet-stream';
            return response()->file($storagePath, [
                'Content-Type'  => $mime,
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }
    }

    $filePath = public_path($any);
    if (file_exists($filePath) && !is_dir($filePath)) {
        $mime = @mime_content_type($filePath) ?: 'application/octet-stream';
        return response()->file($filePath, [
            'Content-Type'  => $mime,
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    // Fallback check in base_path($any)
    $basePath = base_path($any);
    if (file_exists($basePath) && !is_dir($basePath)) {
        $mime = @mime_content_type($basePath) ?: 'application/octet-stream';
        return response()->file($basePath, [
            'Content-Type'  => $mime,
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    abort(404, 'File not found');
})->where('any', '.*');

// Fix Storage & Auto-Sync Route
Route::get('/fix-storage', function () {
    $results = [];

    // 1. Ensure required public directories exist
    $directories = [
        public_path('assets/agent_transactions'),
        public_path('assets/images/transaction_proofs'),
        public_path('assets/uploads'),
        public_path('assets/uploads/documents'),
        public_path('assets/uploads/photos'),
        public_path('assets/uploads/signatures'),
        public_path('assets/uploads/transaction_proofs'),
        public_path('storage'),
        storage_path('app/public'),
        storage_path('framework/sessions'),
        storage_path('framework/views'),
        storage_path('framework/cache'),
    ];

    foreach ($directories as $dir) {
        if (!file_exists($dir)) {
            @mkdir($dir, 0777, true);
            $results[] = "Created directory: " . htmlspecialchars($dir);
        }
    }

    // 2. Auto-migrate existing files from base_path('assets/agent_transactions') to public_path('assets/agent_transactions')
    $baseAgentDir = base_path('assets/agent_transactions');
    $publicAgentDir = public_path('assets/agent_transactions');
    $copiedCount = 0;

    if (file_exists($baseAgentDir) && is_dir($baseAgentDir)) {
        $files = scandir($baseAgentDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $src = $baseAgentDir . '/' . $file;
            $dst = $publicAgentDir . '/' . $file;
            if (is_file($src) && !file_exists($dst)) {
                if (@copy($src, $dst)) {
                    $copiedCount++;
                }
            }
        }
        $results[] = "Migrated $copiedCount agent transaction files from base_path to public_path.";
    }

    // 3. Storage link attempt
    try {
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        $results[] = "Artisan storage:link executed successfully.";
    } catch (\Throwable $e) {
        $results[] = "Storage link info: " . $e->getMessage();
    }

    $html = '<div style="font-family:sans-serif; max-width:650px; margin:40px auto; padding:30px; border:1px solid #e2e8f0; border-radius:12px; background:#ffffff; box-shadow:0 10px 25px rgba(0,0,0,0.05);">';
    $html .= '<h2 style="color:#0f2544; margin-top:0;">Storage & Asset Fix Utility</h2>';
    $html .= '<p style="color:#16a34a; font-weight:bold;">✓ Operations completed successfully!</p>';
    $html .= '<ul style="background:#f8fafc; padding:20px 30px; border-radius:8px; border:1px solid #e2e8f0; font-size:14px; line-height:1.8;">';
    foreach ($results as $res) {
        $html .= '<li>' . htmlspecialchars($res) . '</li>';
    }
    $html .= '</ul>';
    $html .= '<div style="margin-top:25px; text-align:center;">';
    $html .= '<a href="' . url('/clear-cache') . '" style="display:inline-block; padding:12px 24px; background:#0284c7; color:#fff; text-decoration:none; border-radius:8px; font-weight:bold;">Clear Cache</a>';
    $html .= '<a href="' . url('/login') . '" style="display:inline-block; margin-left:10px; padding:12px 24px; background:#001030; color:#fff; text-decoration:none; border-radius:8px; font-weight:bold;">Go to Login</a>';
    $html .= '</div></div>';

    return $html;
});

/*
|--------------------------------------------------------------------------
| Dedicated Chat & Chatbot System Routes
|--------------------------------------------------------------------------
*/
Route::prefix('chat')->name('chat.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Chat\ChatController::class, 'index'])->name('index');
    Route::get('/contacts', [\App\Http\Controllers\Chat\ChatController::class, 'contacts'])->name('contacts');
    Route::get('/group-members', [\App\Http\Controllers\Chat\ChatController::class, 'groupMembers'])->name('group_members');
    Route::get('/conversations', [\App\Http\Controllers\Chat\ChatController::class, 'conversations'])->name('conversations');
    Route::get('/messages/{id}', [\App\Http\Controllers\Chat\ChatController::class, 'messages'])->name('messages');
    Route::post('/start', [\App\Http\Controllers\Chat\ChatController::class, 'start'])->name('start');
    Route::post('/send', [\App\Http\Controllers\Chat\ChatController::class, 'send'])->name('send');
    Route::post('/typing', [\App\Http\Controllers\Chat\ChatController::class, 'typing'])->name('typing');
    Route::post('/read/{id}', [\App\Http\Controllers\Chat\ChatController::class, 'read'])->name('read');
    Route::post('/messages/{id}/delete', [\App\Http\Controllers\Chat\ChatController::class, 'deleteMessage'])->name('delete_message');
    Route::post('/conversations/{id}/delete', [\App\Http\Controllers\Chat\ChatController::class, 'deleteConversation'])->name('delete_conversation');
    Route::post('/groups/create', [\App\Http\Controllers\Chat\ChatController::class, 'createGroup'])->name('create_group');
    Route::post('/broadcast/create', [\App\Http\Controllers\Chat\ChatController::class, 'createBroadcast'])->name('create_broadcast');
    Route::get('/unread-count', [\App\Http\Controllers\Chat\ChatController::class, 'unreadCount'])->name('unread_count');
});






