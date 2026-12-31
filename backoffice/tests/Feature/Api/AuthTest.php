<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_token(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Pixel 8',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Pixel 8']);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'mauvais',
            'device_name' => 'Pixel 8',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_the_token_gives_access_to_the_account(): void
    {
        $user = User::factory()->create(['name' => 'David']);
        $token = $user->createToken('Pixel 8')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.name', 'David')
            ->assertJsonPath('data.theme', 'saiyan');
    }

    public function test_without_token_access_is_refused(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_logout_deletes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Pixel 8')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_register_creates_a_user_account_and_returns_a_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Marie',
            'email' => 'marie@example.com',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'device_name' => 'Honor 200 Pro',
        ])
            ->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'role' => 'user']);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Honor 200 Pro']);
    }

    public function test_register_cannot_choose_the_admin_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Pirate',
            'email' => 'pirate@example.com',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'device_name' => 'Pixel 8',
            'role' => 'admin',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'pirate@example.com', 'role' => 'user']);
    }

    public function test_register_refuses_an_email_already_used(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/register', [
            'name' => 'Doublon',
            'email' => $user->email,
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'device_name' => 'Pixel 8',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }
}
