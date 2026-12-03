<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_registration_creates_an_employee_account_and_token(): void
    {
        $response = $this->postJson('/api/register', [
            'first_name' => 'Maya',
            'last_name' => 'Thompson',
            'email' => 'maya@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'role' => 'Admin',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Registration successful.')
            ->assertJsonPath('user.first_name', 'Maya')
            ->assertJsonPath('user.last_name', 'Thompson')
            ->assertJsonPath('user.role', 'Employee')
            ->assertJsonStructure(['token', 'user' => ['user_id', 'email', 'role']]);

        $this->assertDatabaseHas('users', [
            'name' => 'Maya Thompson',
            'email' => 'maya@example.com',
            'role' => 'Employee',
        ]);

        $this->assertTrue(Hash::check('password-123', User::where('email', 'maya@example.com')->firstOrFail()->password));

        $this->withToken($response->json('token'))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('role', 'Employee')
            ->assertJsonMissingPath('password');
    }

    public function test_api_login_issues_a_token_for_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'employee@example.com',
            'password' => 'password-123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'employee@example.com',
            'password' => 'password-123',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('user.role', 'Employee')
            ->assertJsonStructure(['token', 'user' => ['user_id', 'email', 'role']]);
    }

    public function test_api_login_rejects_an_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'employee@example.com',
            'password' => 'password-123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'employee@example.com',
            'password' => 'incorrect-password',
        ])->assertUnauthorized();
    }

    public function test_browser_login_redirects_employee_to_their_workspace(): void
    {
        User::factory()->create([
            'email' => 'employee@example.com',
            'password' => 'password-123',
        ]);

        $this->post('/login', [
            'email' => 'employee@example.com',
            'password' => 'password-123',
        ])->assertRedirect('/employee/dashboard');
    }
}
