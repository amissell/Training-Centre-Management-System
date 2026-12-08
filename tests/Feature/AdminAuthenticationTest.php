<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_login_page_is_available_without_registration(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('Sign in to your account')->assertSee('Password');
    }

    public function test_dashboard_redirects_guests_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_active_admin_can_sign_in_and_sign_out(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($admin);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_login_regenerates_the_session_identifier(): void
    {
        $admin = User::factory()->admin()->create();
        $this->get(route('admin.login'))->assertOk();
        $oldSessionId = $this->app['session']->driver()->getId();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotSame($oldSessionId, $this->app['session']->driver()->getId());
    }

    public function test_login_throttles_repeated_failed_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), ['email' => 'unknown@example.test', 'password' => 'invalid'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.store'), ['email' => 'unknown@example.test', 'password' => 'invalid'])
            ->assertTooManyRequests();
    }

    public function test_non_admin_and_inactive_accounts_cannot_sign_in(): void
    {
        $ordinaryUser = User::factory()->create();
        $this->post(route('admin.login.store'), ['email' => $ordinaryUser->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactiveAdmin = User::factory()->admin()->create();
        $inactiveAdmin->update(['is_active' => false]);
        $this->post(route('admin.login.store'), ['email' => $inactiveAdmin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_existing_session_is_rejected_after_admin_is_deactivated(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $admin->update(['is_active' => false]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_public_registration_is_not_available_and_non_admins_are_forbidden(): void
    {
        $this->get('/register')->assertNotFound();

        $ordinaryUser = User::factory()->create();
        $this->assertTrue($ordinaryUser->is_active);
        $this->assertFalse($ordinaryUser->is_admin);
        $this->actingAs($ordinaryUser)->assertAuthenticatedAs($ordinaryUser);
        $this->get(route('admin.dashboard'))->assertForbidden();
    }
}
