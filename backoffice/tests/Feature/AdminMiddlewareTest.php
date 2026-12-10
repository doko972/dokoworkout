<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Vérifie le middleware 'admin' sur une route créée uniquement pour ce test
class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'admin'])->get('/test-admin', fn () => 'ok');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/test-admin')->assertRedirect('/login');
    }

    public function test_user_is_forbidden(): void
    {
        $user = User::factory()->create();   // rôle 'user' par défaut

        $this->actingAs($user)->get('/test-admin')->assertForbidden();
    }

    public function test_admin_can_access(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get('/test-admin')->assertOk();
    }
}
