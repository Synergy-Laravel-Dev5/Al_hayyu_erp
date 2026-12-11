<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AppPanel\AuthController;
use App\Http\Controllers\AppPanel\DashboardController;
use App\Http\Controllers\AppPanel\UserController;
use App\Http\Controllers\AppPanel\HgoController;
use App\Http\Controllers\AppPanel\CompanyController;
use App\Http\Controllers\AppPanel\VisaApplicationController;
use App\Http\Controllers\AppPanel\HajjPackageController;
use App\Http\Controllers\AppPanel\UmrahPackageController;
use App\Http\Controllers\AppPanel\DomesticPackageController;
use App\Http\Controllers\AppPanel\InternationalPackageController;
use App\Http\Controllers\AppPanel\PackageController;
use App\Http\Controllers\AppPanel\PackageBookingController;
use App\Http\Controllers\AppPanel\VisaCountryController;
use App\Http\Controllers\AppPanel\HotelController;
use App\Http\Controllers\AppPanel\MealTypeController;
use App\Http\Controllers\AppPanel\CityController;
use App\Http\Controllers\AppPanel\HotelBookingController;
use App\Http\Controllers\AppPanel\TransportationRouteController;
use App\Http\Controllers\AppPanel\TutorialController;
use App\Http\Controllers\AppPanel\PageController;

/*
|--------------------------------------------------------------------------
| App Panel Routes (Al-Afuw Munazzam App Admin Panel)
|--------------------------------------------------------------------------
*/

$registerAppRoutes = function ($prefix, $namePrefix) {
    Route::prefix($prefix)->name($namePrefix)->group(function () {

        // Guest Auth
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
        Route::get('/', function () {
            return redirect()->route('app.login');
        });

        // Authenticated Routes
        Route::middleware('app.auth')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/logout', [AuthController::class, 'logout']);

            // User Management
            Route::controller(UserController::class)->prefix('user')->group(function () {
                Route::get('/', 'index')->name('user.index');
                Route::get('/create', 'create')->name('user.create');
                Route::post('/store', 'store')->name('user.store');
                Route::get('/show/{id}', 'show')->name('user.show');
                Route::get('/edit/{id}', 'edit')->name('user.edit');
                Route::put('/update/{id}', 'update')->name('user.update');
                Route::delete('/delete/{id}', 'destroy')->name('user.delete');
                Route::get('/trash', 'trash')->name('user.trash');
                Route::get('/restore/{id}', 'restore')->name('user.restore');
            });

            // HGO Management
            Route::controller(HgoController::class)->prefix('hgo')->group(function () {
                Route::get('/', 'index')->name('hgo.index');
                Route::get('/create', 'create')->name('hgo.create');
                Route::post('/store', 'store')->name('hgo.store');
                Route::get('/show/{id}', 'show')->name('hgo.show');
                Route::get('/edit/{id}', 'edit')->name('hgo.edit');
                Route::put('/update/{id}', 'update')->name('hgo.update');
                Route::delete('/delete/{id}', 'destroy')->name('hgo.delete');
                Route::get('/trash', 'trash')->name('hgo.trash');
                Route::get('/restore/{id}', 'restore')->name('hgo.restore');
            });

            // Company Management (Backward compatibility)
            Route::controller(CompanyController::class)->prefix('company')->group(function () {
                Route::get('/', 'index')->name('company.index');
                Route::get('/edit/{id}', 'edit')->name('company.edit');
                Route::put('/update/{id}', 'update')->name('company.update');
                Route::delete('/delete/{id}', 'destroy')->name('company.delete');
            });

            // Visa Applications
            Route::controller(VisaApplicationController::class)->prefix('visa-application')->group(function () {
                Route::get('/', 'index')->name('visa-application.index');
                Route::get('/show/{id}', 'show')->name('visa-application.show');
                Route::get('/edit/{id}', 'edit')->name('visa-application.edit');
                Route::put('/update/{id}', 'update')->name('visa-application.update');
                Route::delete('/delete/{id}', 'destroy')->name('visa-application.delete');
            });

            // Hajj Packages
            Route::controller(HajjPackageController::class)->prefix('hajj-package')->group(function () {
                Route::get('/', 'index')->name('hajj-package.index');
                Route::get('/create', 'create')->name('hajj-package.create');
                Route::post('/store', 'store')->name('hajj-package.store');
                Route::get('/edit/{id}', 'edit')->name('hajj-package.edit');
                Route::put('/update/{id}', 'update')->name('hajj-package.update');
                Route::delete('/delete/{id}', 'destroy')->name('hajj-package.delete');
                Route::get('/trash', 'trash')->name('hajj-package.trash');
                Route::get('/restore/{id}', 'restore')->name('hajj-package.restore');
            });

            // Umrah Packages
            Route::controller(UmrahPackageController::class)->prefix('umrah-package')->group(function () {
                Route::get('/', 'index')->name('umrah-package.index');
                Route::get('/create', 'create')->name('umrah-package.create');
                Route::post('/store', 'store')->name('umrah-package.store');
                Route::get('/edit/{id}', 'edit')->name('umrah-package.edit');
                Route::put('/update/{id}', 'update')->name('umrah-package.update');
                Route::delete('/delete/{id}', 'destroy')->name('umrah-package.delete');
                Route::get('/trash', 'trash')->name('umrah-package.trash');
                Route::get('/restore/{id}', 'restore')->name('umrah-package.restore');
            });

            // Domestic Packages
            Route::controller(DomesticPackageController::class)->prefix('domestic-package')->group(function () {
                Route::get('/', 'index')->name('domestic-package.index');
                Route::get('/create', 'create')->name('domestic-package.create');
                Route::post('/store', 'store')->name('domestic-package.store');
                Route::get('/edit/{id}', 'edit')->name('domestic-package.edit');
                Route::put('/update/{id}', 'update')->name('domestic-package.update');
                Route::delete('/delete/{id}', 'destroy')->name('domestic-package.delete');
                Route::get('/trash', 'trash')->name('domestic-package.trash');
                Route::get('/restore/{id}', 'restore')->name('domestic-package.restore');
            });

            // International Packages
            Route::controller(InternationalPackageController::class)->prefix('international-package')->group(function () {
                Route::get('/', 'index')->name('international-package.index');
                Route::get('/create', 'create')->name('international-package.create');
                Route::post('/store', 'store')->name('international-package.store');
                Route::get('/edit/{id}', 'edit')->name('international-package.edit');
                Route::put('/update/{id}', 'update')->name('international-package.update');
                Route::delete('/delete/{id}', 'destroy')->name('international-package.delete');
                Route::get('/trash', 'trash')->name('international-package.trash');
                Route::get('/restore/{id}', 'restore')->name('international-package.restore');
            });

            // Package Booking Management
            Route::controller(PackageBookingController::class)->prefix('package-booking')->group(function () {
                Route::get('/', 'index')->name('package-booking.index');
                Route::get('/show/{id}', 'show')->name('package-booking.show');
                Route::put('/status/{id}', 'updateStatus')->name('package-booking.status');
                Route::put('/cancel/{id}', 'cancel')->name('package-booking.cancel');
                Route::delete('/delete/{id}', 'destroy')->name('package-booking.delete');
            });

            // General Packages
            Route::controller(PackageController::class)->prefix('package')->group(function () {
                Route::get('/', 'index')->name('package.index');
                Route::get('/create', 'create')->name('package.create');
                Route::post('/store', 'store')->name('package.store');
                Route::get('/edit/{id}', 'edit')->name('package.edit');
                Route::put('/update/{id}', 'update')->name('package.update');
                Route::delete('/delete/{id}', 'destroy')->name('package.delete');
                Route::get('/trash', 'trash')->name('package.trash');
                Route::get('/restore/{id}', 'restore')->name('package.restore');
            });

            // Visa Countries
            Route::controller(VisaCountryController::class)->prefix('visa-country')->group(function () {
                Route::get('/', 'index')->name('visa-country.index');
                Route::get('/create', 'create')->name('visa-country.create');
                Route::post('/store', 'store')->name('visa-country.store');
                Route::get('/edit/{id}', 'edit')->name('visa-country.edit');
                Route::put('/update/{id}', 'update')->name('visa-country.update');
                Route::delete('/delete/{id}', 'destroy')->name('visa-country.delete');
                Route::get('/trash', 'trash')->name('visa-country.trash');
                Route::get('/restore/{id}', 'restore')->name('visa-country.restore');
            });

            // Hotels
            Route::controller(HotelController::class)->prefix('hotel')->group(function () {
                Route::get('/', 'index')->name('hotel.index');
                Route::get('/create', 'create')->name('hotel.create');
                Route::post('/store', 'store')->name('hotel.store');
                Route::get('/edit/{id}', 'edit')->name('hotel.edit');
                Route::put('/update/{id}', 'update')->name('hotel.update');
                Route::delete('/delete/{id}', 'destroy')->name('hotel.delete');
            });
            Route::delete('/hotel-image/{id}', [HotelController::class, 'destroyImage'])->name('hotel.image.delete');

            // Meal Types
            Route::controller(MealTypeController::class)->prefix('meal-type')->group(function () {
                Route::get('/', 'index')->name('meal-type.index');
                Route::get('/create', 'create')->name('meal-type.create');
                Route::post('/store', 'store')->name('meal-type.store');
                Route::get('/edit/{id}', 'edit')->name('meal-type.edit');
                Route::put('/update/{id}', 'update')->name('meal-type.update');
                Route::delete('/delete/{id}', 'destroy')->name('meal-type.delete');
                Route::get('/trash', 'trash')->name('meal-type.trash');
                Route::get('/restore/{id}', 'restore')->name('meal-type.restore');
            });

            // Cities
            Route::controller(CityController::class)->prefix('city')->group(function () {
                Route::get('/', 'index')->name('city.index');
                Route::get('/create', 'create')->name('city.create');
                Route::post('/store', 'store')->name('city.store');
                Route::get('/edit/{id}', 'edit')->name('city.edit');
                Route::put('/update/{id}', 'update')->name('city.update');
                Route::delete('/delete/{id}', 'destroy')->name('city.delete');
                Route::get('/trash', 'trash')->name('city.trash');
                Route::get('/restore/{id}', 'restore')->name('city.restore');
            });

            // Hotel Bookings
            Route::controller(HotelBookingController::class)->prefix('hotel-booking')->group(function () {
                Route::get('/', 'index')->name('hotel-booking.index');
                Route::get('/show/{id}', 'show')->name('hotel-booking.show');
                Route::put('/update-status/{id}', 'updateStatus')->name('hotel-booking.update-status');
                Route::put('/cancel/{id}', 'cancel')->name('hotel-booking.cancel');
                Route::delete('/delete/{id}', 'destroy')->name('hotel-booking.delete');
            });

            // Transportation Routes
            Route::controller(TransportationRouteController::class)->prefix('transportation-route')->group(function () {
                Route::get('/', 'index')->name('transportation-route.index');
                Route::get('/create', 'create')->name('transportation-route.create');
                Route::post('/store', 'store')->name('transportation-route.store');
                Route::get('/edit/{id}', 'edit')->name('transportation-route.edit');
                Route::put('/update/{id}', 'update')->name('transportation-route.update');
                Route::delete('/delete/{id}', 'destroy')->name('transportation-route.delete');
                Route::get('/trash', 'trash')->name('transportation-route.trash');
                Route::get('/restore/{id}', 'restore')->name('transportation-route.restore');
            });

            // Tutorials
            Route::controller(TutorialController::class)->prefix('tutorial')->group(function () {
                Route::get('/', 'index')->name('tutorial.index');
                Route::get('/create', 'create')->name('tutorial.create');
                Route::post('/store', 'store')->name('tutorial.store');
                Route::get('/edit/{id}', 'edit')->name('tutorial.edit');
                Route::put('/update/{id}', 'update')->name('tutorial.update');
                Route::delete('/delete/{id}', 'destroy')->name('tutorial.delete');
                Route::get('/trash', 'trash')->name('tutorial.trash');
                Route::get('/restore/{id}', 'restore')->name('tutorial.restore');
            });

            // Static Pages (Terms & Privacy)
            // Static Pages (Terms & Privacy)
            Route::controller(PageController::class)->group(function () {
                Route::get('/terms-and-conditions', 'editTerms')->name('terms.edit');
                Route::put('/terms-and-conditions', 'updateTerms')->name('terms.update');
                Route::get('/privacy-policy', 'editPrivacy')->name('privacy.edit');
                Route::put('/privacy-policy', 'updatePrivacy')->name('privacy.update');
            });
        });

        // =========================================================================
        // Public REST API Endpoints (Available directly under /app-panel/ and /tsl/)
        // =========================================================================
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
    });
};

// Register under app.* and tsl.* prefixes
$registerAppRoutes('app-panel', 'app.');
$registerAppRoutes('tsl', 'tsl.');
