<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HgoApiController;

/*
|--------------------------------------------------------------------------
| HGO (Agent) REST API Routes
|--------------------------------------------------------------------------
| Base URL: /api/hgo/
*/

Route::prefix('hgo')->group(function () {

    // Public / Guest Auth Routes
    Route::post('/login', [HgoApiController::class, 'login'])->name('api.hgo.login');
    Route::get('/seasons', [HgoApiController::class, 'seasons'])->name('api.hgo.seasons');

    // Authenticated HGO Routes
    Route::middleware(\App\Http\Middleware\HgoApiAuthMiddleware::class)->group(function () {

        // Profile & Auth
        Route::get('/profile', [HgoApiController::class, 'profile'])->name('api.hgo.profile');
        Route::post('/change-password', [HgoApiController::class, 'changePassword'])->name('api.hgo.change-password');
        Route::match(['get', 'post'], '/logout', [HgoApiController::class, 'logout'])->name('api.hgo.logout');

        // Dashboard & Balances
        Route::get('/dashboard', [HgoApiController::class, 'dashboard'])->name('api.hgo.dashboard');

        // Transactions & Ledger
        Route::get('/transactions', [HgoApiController::class, 'transactions'])->name('api.hgo.transactions');
        Route::get('/transactions/{id}', [HgoApiController::class, 'transactionDetail'])->name('api.hgo.transactions.detail');
        Route::get('/ledger', [HgoApiController::class, 'ledger'])->name('api.hgo.ledger');

        // Pilgrims / Clients
        Route::get('/clients', [HgoApiController::class, 'clients'])->name('api.hgo.clients');
        Route::get('/clients/{id}', [HgoApiController::class, 'clientDetail'])->name('api.hgo.clients.detail');

        // Service Requests (Hotel, Transport, Food)
        Route::get('/requests', [HgoApiController::class, 'requestsIndex'])->name('api.hgo.requests.index');
        Route::post('/requests/hotel', [HgoApiController::class, 'storeHotelRequest'])->name('api.hgo.requests.hotel.store');
        Route::post('/requests/transport', [HgoApiController::class, 'storeTransportRequest'])->name('api.hgo.requests.transport.store');
        Route::post('/requests/food', [HgoApiController::class, 'storeFoodRequest'])->name('api.hgo.requests.food.store');
        Route::get('/requests/{type}/{id}', [HgoApiController::class, 'requestDetail'])->name('api.hgo.requests.detail');

    });
});
