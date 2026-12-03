<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProvisioningCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_create_command_prompts_for_credentials_and_creates_no_default_password(): void
    {
        $password = 'a-long-unique-password-123';

        $this->artisan('admin:create')
            ->expectsQuestion('Administrator name', 'Centre Admin')
            ->expectsQuestion('Administrator email', 'admin@example.test')
            ->expectsQuestion('Password (minimum 12 characters)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->expectsConfirmation('Create this active administrator account?', 'yes')
            ->expectsOutput('Administrator account created.')
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check($password, $admin->password));
    }
}
