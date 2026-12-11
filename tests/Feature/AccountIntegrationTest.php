<?php

namespace Tests\Feature;

use App\Models\AccountUser;
use App\Models\HajjSeason;
use App\Models\User;
use Tests\TestCase;

class AccountIntegrationTest extends TestCase
{
    public function test_account_login_page_renders(): void
    {
        $response = $this->get('/account/login');
        $response->assertStatus(200);
        $response->assertSee('Account Panel');
    }

    public function test_account_login_with_multiple_admin_emails(): void
    {
        foreach (['admin@gmail.com', 'admin@alafuw.com'] as $email) {
            $response = $this->post('/account/login', [
                'email' => $email,
                'password' => 'Admin@12345',
            ]);

            $response->assertRedirect('/account/select-season');
            $this->assertAuthenticated('account');

            $this->post('/account/logout');
            $this->assertGuest('account');
        }
    }

    public function test_account_dashboard_with_season(): void
    {
        $admin = AccountUser::where('email', 'admin@alafuw.com')->first();
        $season = HajjSeason::first() ?? HajjSeason::firstOrCreate(['name' => 'Hajj 2026', 'year' => 2026, 'is_active' => true]);

        $response = $this->actingAs($admin, 'account')
            ->withSession([
                'selected_hajj_season_id' => $season->id,
                'selected_hajj_season_name' => $season->name,
                'selected_hajj_season_year' => $season->year,
            ])
            ->get('/account/dashboard');

        $response->assertStatus(200);
        $response->assertSee('HGO Wise Summary');
    }

    public function test_account_home_page(): void
    {
        $admin = AccountUser::where('email', 'admin@alafuw.com')->first();
        $season = HajjSeason::first() ?? HajjSeason::firstOrCreate(['name' => 'Hajj 2026', 'year' => 2026, 'is_active' => true]);

        $response = $this->actingAs($admin, 'account')
            ->withSession([
                'selected_hajj_season_id' => $season->id,
                'selected_hajj_season_name' => $season->name,
                'selected_hajj_season_year' => $season->year,
            ])
            ->get('/account/home');

        $response->assertStatus(200);
    }

    public function test_account_hgo_agents_page(): void
    {
        $admin = AccountUser::where('email', 'admin@alafuw.com')->first();

        $response = $this->actingAs($admin, 'account')
            ->get(route('account.agents.index'));

        $response->assertStatus(200);
    }

    public function test_account_vendors_page(): void
    {
        $admin = AccountUser::where('email', 'admin@alafuw.com')->first();

        $response = $this->actingAs($admin, 'account')
            ->get(route('account.vendor.index'));

        $response->assertStatus(200);
    }

    public function test_account_banks_page(): void
    {
        $admin = AccountUser::where('email', 'admin@alafuw.com')->first();

        $response = $this->actingAs($admin, 'account')
            ->get(route('account.banks.index'));

        $response->assertStatus(200);
    }

    public function test_add_agent_and_agent_login(): void
    {
        $admin = AccountUser::where('email', 'admin@alafuw.com')->first();

        // 1. Admin adds new HGO Agent
        $agentEmail = 'test_agent_' . time() . '@alafuw.com';
        $agentPassword = 'password123';

        $response = $this->actingAs($admin, 'account')->post(route('account.agents.store'), [
            'name' => 'Test HGO Agent',
            'email' => $agentEmail,
            'password' => $agentPassword,
            'account_no' => 'HGO-9999',
            'quota' => 150,
            'mora_percentage' => 5,
            'role_id' => 2,
            'status' => 1,
        ]);

        $response->assertSessionHas('success', 'Agent Added Successfully!');

        // Check agent exists in account_users table
        $newAgent = AccountUser::where('email', $agentEmail)->first();
        $this->assertNotNull($newAgent);
        $this->assertEquals(2, $newAgent->role_id);
        $this->assertEquals('HGO-9999', $newAgent->account_no);

        // 2. Admin logs out
        $this->post('/account/logout');
        $this->assertGuest('account');

        // 3. Newly created HGO Agent logs in
        $loginResponse = $this->post('/account/login', [
            'email' => $agentEmail,
            'password' => $agentPassword,
        ]);

        $loginResponse->assertRedirect('/account/select-season');
        $this->assertAuthenticated('account');
        $this->assertEquals($newAgent->id, auth('account')->id());

        // 4. Agent accesses dashboard
        $season = HajjSeason::first() ?? HajjSeason::firstOrCreate(['name' => 'Hajj 2026', 'year' => 2026, 'is_active' => true]);
        $dashResponse = $this->withSession([
            'selected_hajj_season_id' => $season->id,
            'selected_hajj_season_name' => $season->name,
            'selected_hajj_season_year' => $season->year,
        ])->get('/account/dashboard');

        $dashResponse->assertStatus(200);

        // Clean up test agent
        $newAgent->forceDelete();
    }

    public function test_main_al_aluw_dashboard_contains_account_panel_button(): void
    {
        $mainUser = User::first();
        if ($mainUser) {
            $response = $this->actingAs($mainUser)->get(route('dashboard'));
            $response->assertStatus(200);
            $response->assertSee('Accounts Panel');
        }
    }
}

