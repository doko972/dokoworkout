<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_cannot_see_the_accounts(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_the_admin_sees_every_account(): void
    {
        $admin = User::factory()->create(['name' => 'David']);
        $admin->forceFill(['role' => 'admin'])->save();
        User::factory()->create(['name' => 'Camille']);

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('Camille')
            ->assertSee('Utilisateur');
    }
}
