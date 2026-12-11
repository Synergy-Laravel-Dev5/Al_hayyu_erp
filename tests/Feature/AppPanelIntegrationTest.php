<?php

namespace Tests\Feature;

use App\Models\AppPanel\User as AppUser;
use App\Models\AppPanel\City;
use App\Models\AppPanel\Hotel;
use App\Models\AppPanel\HajjPackage;
use App\Models\AppPanel\UmrahPackage;
use App\Models\AppPanel\VisaCountry;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppPanelIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        AppUser::updateOrCreate(
            ['email' => 'testadmin@alafuw.com'],
            [
                'name'      => 'Test Admin',
                'password'  => Hash::make('Admin@111'),
                'status'    => 'active',
                'role'      => 'admin',
                'user_type' => 'client',
            ]
        );

        AppUser::updateOrCreate(
            ['email' => 'testregular@alafuw.com'],
            [
                'name'      => 'Test Regular User',
                'password'  => Hash::make('Secret@123'),
                'status'    => 'active',
                'role'      => 'user',
                'user_type' => 'client',
            ]
        );
    }

    public function test_login_page_renders(): void
    {
        $response = $this->get(route('app.login'));
        $response->assertStatus(200);
        $response->assertSee('App Admin Panel');
        $response->assertSee('Al-Afuw Munazzam');
    }

    public function test_admin_can_login_successfully(): void
    {
        $response = $this->post(route('app.login.post'), [
            'email'    => 'testadmin@alafuw.com',
            'password' => 'Admin@111',
        ]);

        $response->assertRedirect(route('app.dashboard'));
        $this->assertAuthenticatedAs(AppUser::where('email', 'testadmin@alafuw.com')->first(), 'app_user');
    }

    public function test_regular_user_cannot_login_to_admin_panel(): void
    {
        $response = $this->post(route('app.login.post'), [
            'email'    => 'testregular@alafuw.com',
            'password' => 'Secret@123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('app_user');
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get(route('app.dashboard'));
        $response->assertRedirect(route('app.login'));
    }

    public function test_authenticated_admin_can_view_dashboard(): void
    {
        $admin = AppUser::where('email', 'testadmin@alafuw.com')->first();
        $response = $this->actingAs($admin, 'app_user')->get(route('app.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Al-Afuw Munazzam');
    }

    public function test_hajj_packages_index_and_create(): void
    {
        $admin = AppUser::where('email', 'testadmin@alafuw.com')->first();
        
        $response = $this->actingAs($admin, 'app_user')->get(route('app.hajj-package.index'));
        $response->assertStatus(200);

        $createResponse = $this->actingAs($admin, 'app_user')->post(route('app.hajj-package.store'), [
            'title'         => 'Test VIP Hajj Package 2026',
            'subtitle'      => 'Executive Package',
            'price_sharing' => 1500000,
            'price_triple'  => 1700000,
            'price_double'  => 2000000,
            'status'        => 'active',
        ]);

        $createResponse->assertRedirect(route('app.hajj-package.index'));
        $this->assertDatabaseHas('al_afuw_hajj_packages', [
            'title' => 'Test VIP Hajj Package 2026',
        ]);
    }

    public function test_hotel_management_flow(): void
    {
        $admin = AppUser::where('email', 'testadmin@alafuw.com')->first();

        $storeResponse = $this->actingAs($admin, 'app_user')->post(route('app.hotel.store'), [
            'name'        => 'Al-Afuw Grand Palace Hotel',
            'city'        => 'Makkah',
            'distance'    => '200m',
            'star_rating' => '5 Star',
            'status'      => 'active',
        ]);

        $storeResponse->assertRedirect(route('app.hotel.index'));
        $this->assertDatabaseHas('al_afuw_hotels', [
            'name' => 'Al-Afuw Grand Palace Hotel',
        ]);
    }

    public function test_visa_country_flow(): void
    {
        $admin = AppUser::where('email', 'testadmin@alafuw.com')->first();

        $storeResponse = $this->actingAs($admin, 'app_user')->post(route('app.visa-country.store'), [
            'country_name' => 'Qatar',
            'country_code' => 'QA',
            'b2b_rate'     => 'PKR 10,000',
            'visa_fee'     => 'QAR 200',
            'is_active'    => 1,
        ]);

        $storeResponse->assertRedirect(route('app.visa-country.index'));
        $this->assertDatabaseHas('al_afuw_visa_countries', [
            'country_name' => 'Qatar',
        ]);
    }

    public function test_logout(): void
    {
        $admin = AppUser::where('email', 'testadmin@alafuw.com')->first();
        $response = $this->actingAs($admin, 'app_user')->post(route('app.logout'));

        $response->assertRedirect(route('app.login'));
        $this->assertGuest('app_user');
    }

    public function test_account_panel_and_main_erp_unaffected(): void
    {
        $mainResponse = $this->get(route('login'));
        $mainResponse->assertStatus(200);

        $accountResponse = $this->get(route('account.login'));
        $accountResponse->assertStatus(200);
    }
}
