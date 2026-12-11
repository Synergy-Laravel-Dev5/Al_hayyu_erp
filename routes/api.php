<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\VisaCountryController;
use App\Http\Controllers\Api\VisaApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VisaTypeController;
use App\Http\Controllers\Api\HajjPackageController;
use App\Http\Controllers\Api\UmrahPackageController;
use App\Http\Controllers\Api\DomesticPackageController;
use App\Http\Controllers\Api\InternationalPackageController;
use App\Http\Controllers\Api\PackageBookingController;
use App\Http\Controllers\Api\HotelController;
use App\Http\Controllers\Api\HotelBookingController as ApiHotelBookingController;
use App\Http\Controllers\Api\FlightBookingController as ApiFlightBookingController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TutorialController;
use App\Http\Controllers\Api\PageController;
use App\Models\Chat\ChatConversation;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Mobile App (Client / Pilgrim) REST API Routes
|--------------------------------------------------------------------------
*/

// Public Authentication & OTP Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/verifyOtp', [AuthController::class, 'verifyOtp']);
Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
Route::post('/resendOtp', [AuthController::class, 'resendOtp']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/google-login', [AuthController::class, 'googleLogin']);
Route::post('/googleLogin', [AuthController::class, 'googleLogin']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/forgotPassword', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/resetPassword', [AuthController::class, 'resetPassword']);

// Public HGOs (Munazzam / Agencies) Endpoints
Route::get('hgos', [App\Http\Controllers\Api\HgoController::class, 'index']);
Route::get('hgos/{id}', [App\Http\Controllers\Api\HgoController::class, 'show']);
Route::get('public/hgos', [App\Http\Controllers\Api\HgoController::class, 'index']);
Route::get('public/hgos/{id}', [App\Http\Controllers\Api\HgoController::class, 'show']);

Route::get('visa-countries', [VisaCountryController::class, 'index']);
Route::get('visa-country', [VisaCountryController::class, 'index']);
Route::get('visa-countries/{id}', [VisaCountryController::class, 'show']);
Route::get('visa-country/{id}', [VisaCountryController::class, 'show']);
Route::get('visa-countries/{id}/visas', [VisaCountryController::class, 'visas']);
Route::get('visa-country/{id}/visas', [VisaCountryController::class, 'visas']);

Route::get('visa-types', [VisaTypeController::class, 'index']);
Route::get('visa-type', [VisaTypeController::class, 'index']);
Route::get('visa-types/{id}', [VisaTypeController::class, 'show']);
Route::get('visa-type/{id}', [VisaTypeController::class, 'show']);

// Public Packages Endpoints
Route::get('hajj-packages', [HajjPackageController::class, 'index']);
Route::get('hajj-package', [HajjPackageController::class, 'index']);
Route::get('hajj-packages/{id}', [HajjPackageController::class, 'show']);
Route::get('hajj-package/{id}', [HajjPackageController::class, 'show']);

Route::get('umrah-packages', [UmrahPackageController::class, 'index']);
Route::get('umrah-package', [UmrahPackageController::class, 'index']);
Route::get('umrah-packages/{id}', [UmrahPackageController::class, 'show']);
Route::get('umrah-package/{id}', [UmrahPackageController::class, 'show']);

Route::get('domestic-packages', [DomesticPackageController::class, 'index']);
Route::get('domestic-package', [DomesticPackageController::class, 'index']);
Route::get('domestic-packages/{id}', [DomesticPackageController::class, 'show']);
Route::get('domestic-package/{id}', [DomesticPackageController::class, 'show']);

Route::get('international-packages', [InternationalPackageController::class, 'index']);
Route::get('international-package', [InternationalPackageController::class, 'index']);
Route::get('international-packages/{id}', [InternationalPackageController::class, 'show']);
Route::get('international-package/{id}', [InternationalPackageController::class, 'show']);

// Public Hotels Endpoints
Route::get('hotels', [HotelController::class, 'index']);
Route::get('hotel', [HotelController::class, 'index']);
Route::get('hotels/cities', [HotelController::class, 'cities']);
Route::get('hotels/{id}', [HotelController::class, 'show']);
Route::get('hotel/{id}', [HotelController::class, 'show']);

// Public Bookings Submission Endpoints
Route::post('package-bookings', [PackageBookingController::class, 'store']);
Route::post('package-booking', [PackageBookingController::class, 'store']);
Route::post('hotel-bookings', [ApiHotelBookingController::class, 'store']);
Route::post('hotel-booking', [ApiHotelBookingController::class, 'store']);
Route::post('flight-bookings', [ApiFlightBookingController::class, 'store']);
Route::post('flight-booking', [ApiFlightBookingController::class, 'store']);
Route::post('flight-requests', [ApiFlightBookingController::class, 'store']);
Route::post('flight-request', [ApiFlightBookingController::class, 'store']);

// Public Tutorials
Route::get('tutorials', [TutorialController::class, 'index']);
Route::get('tutorial', [TutorialController::class, 'index']);
Route::get('tutorials/featured', [TutorialController::class, 'featured']);
Route::get('tutorials/{id}', [TutorialController::class, 'show']);
Route::get('tutorial/{id}', [TutorialController::class, 'show']);

// Terms & Conditions and Privacy Policy
Route::get('terms-and-conditions', [PageController::class, 'termsAndConditions']);
Route::get('privacy-policy', [PageController::class, 'privacyPolicy']);

// Authenticated Mobile App User Routes
Route::middleware(\App\Http\Middleware\AppUserApiAuthMiddleware::class)->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/deactivate-account', [AuthController::class, 'deactivateAccount']);

    // User Profile & Document Upload
    Route::get('profile', [ProfileController::class, 'getProfile']);
    Route::post('profile', [ProfileController::class, 'updateProfile']);
    Route::put('profile', [ProfileController::class, 'updateProfile']);
    Route::post('profile/upload-documents', [ProfileController::class, 'uploadDocuments']);

    // Visa Country Management
    Route::post('visa-countries', [VisaCountryController::class, 'store']);
    Route::put('visa-countries/{id}', [VisaCountryController::class, 'update']);
    Route::delete('visa-countries/{id}', [VisaCountryController::class, 'destroy']);

    // Visa Type Management
    Route::post('visa-types', [VisaTypeController::class, 'store']);
    Route::put('visa-types/{id}', [VisaTypeController::class, 'update']);
    Route::delete('visa-types/{id}', [VisaTypeController::class, 'destroy']);

    // Visa Applications
    Route::get('visa-applications', [VisaApplicationController::class, 'index']);
    Route::post('visa-applications', [VisaApplicationController::class, 'store']);
    Route::get('visa-applications/{id}', [VisaApplicationController::class, 'show']);
    Route::put('visa-applications/{id}/status', [VisaApplicationController::class, 'updateStatus']);
    Route::delete('visa-applications/{id}', [VisaApplicationController::class, 'destroy']);

    // Pilgrim ERP Booking Details (Flights, Hotels, Visas, Transports, Financials)
    Route::get('my-bookings', [\App\Http\Controllers\Api\ClientBookingController::class, 'index']);
    Route::get('my-booking', [\App\Http\Controllers\Api\ClientBookingController::class, 'activeBooking']);
    Route::get('my-booking-details', [\App\Http\Controllers\Api\ClientBookingController::class, 'activeBooking']);
    Route::get('my-bookings/{id}', [\App\Http\Controllers\Api\ClientBookingController::class, 'show']);
    Route::get('client/bookings', [\App\Http\Controllers\Api\ClientBookingController::class, 'index']);
    Route::get('client/bookings/{id}', [\App\Http\Controllers\Api\ClientBookingController::class, 'show']);

    // Package Bookings
    Route::get('package-bookings', [PackageBookingController::class, 'index']);
    Route::get('package-bookings/{id}', [PackageBookingController::class, 'show']);
    Route::put('package-bookings/{id}/cancel', [PackageBookingController::class, 'cancel']);
    Route::post('package-bookings/{id}/cancel', [PackageBookingController::class, 'cancel']);

    // Hotel Bookings
    Route::get('hotel-bookings', [ApiHotelBookingController::class, 'index']);
    Route::get('hotel-bookings/{id}', [ApiHotelBookingController::class, 'show']);
    Route::put('hotel-bookings/{id}/cancel', [ApiHotelBookingController::class, 'cancel']);
    Route::post('hotel-bookings/{id}/cancel', [ApiHotelBookingController::class, 'cancel']);

    // Flight Bookings
    Route::get('flight-bookings', [ApiFlightBookingController::class, 'index']);
    Route::get('flight-bookings/{id}', [ApiFlightBookingController::class, 'show']);
    Route::put('flight-bookings/{id}/cancel', [ApiFlightBookingController::class, 'cancel']);
    Route::post('flight-bookings/{id}/cancel', [ApiFlightBookingController::class, 'cancel']);

    // Admin Tutorial Routes
    Route::post('tutorials', [TutorialController::class, 'store']);
    Route::post('tutorials/{id}', [TutorialController::class, 'update']);
    Route::put('tutorials/{id}', [TutorialController::class, 'update']);
    Route::delete('tutorials/{id}', [TutorialController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| HGO Partner Portal & API Routes
|--------------------------------------------------------------------------
*/
require __DIR__ . '/hgo_api.php';

/*
|--------------------------------------------------------------------------
| Mobile App Chat & Messaging REST API
|--------------------------------------------------------------------------
*/
Route::prefix('chat')->middleware(\App\Http\Middleware\AppUserApiAuthMiddleware::class)->group(function () {
    Route::get('/me', [\App\Http\Controllers\Api\ChatApiController::class, 'me']);
    Route::get('/contacts', [\App\Http\Controllers\Api\ChatApiController::class, 'contacts']);
    Route::get('/group-members', [\App\Http\Controllers\Api\ChatApiController::class, 'groupMembers']);
    Route::get('/conversations', [\App\Http\Controllers\Api\ChatApiController::class, 'conversations']);
    Route::get('/messages/{id}', [\App\Http\Controllers\Api\ChatApiController::class, 'messages']);
    Route::post('/start', [\App\Http\Controllers\Api\ChatApiController::class, 'start']);
    Route::post('/send', [\App\Http\Controllers\Api\ChatApiController::class, 'send']);
    Route::post('/typing', [\App\Http\Controllers\Api\ChatApiController::class, 'typing']);
    Route::post('/messages/delete', [\App\Http\Controllers\Api\ChatApiController::class, 'deleteMessage']);
    Route::post('/conversations/delete', [\App\Http\Controllers\Api\ChatApiController::class, 'deleteConversation']);
    Route::post('/groups/create', [\App\Http\Controllers\Api\ChatApiController::class, 'createGroup']);
    Route::post('/broadcast/create', [\App\Http\Controllers\Api\ChatApiController::class, 'createBroadcast']);
    Route::post('/read', [\App\Http\Controllers\Api\ChatApiController::class, 'read']);
    Route::get('/unread-count', [\App\Http\Controllers\Api\ChatApiController::class, 'unreadCount']);
});

// Broadcast::routes(['middleware' => [\App\Http\Middleware\AppUserApiAuthMiddleware::class]]);

// In routes/api.php:
Route::post('/chat/entry', [\Illuminate\Broadcasting\BroadcastController::class, 'authenticate'])
    ->middleware([\App\Http\Middleware\AppUserApiAuthMiddleware::class]);
