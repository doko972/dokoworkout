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

    public function test_the_admin_chooses_the_theme_of_an_account(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $user = User::factory()->create();

        $this->actingAs($admin)->put("/admin/users/{$user->id}/theme", ['theme' => 'elenath'])
            ->assertSessionHasNoErrors();
        $this->assertSame('elenath', $user->fresh()->theme);
        $this->assertSame('saiyan', $admin->fresh()->theme);   // les autres comptes ne changent pas

        $this->put("/admin/users/{$user->id}/theme", ['theme' => 'inconnu'])->assertSessionHasErrors('theme');
        $this->assertSame('elenath', $user->fresh()->theme);
    }

    public function test_a_user_cannot_change_a_theme(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put("/admin/users/{$user->id}/theme", ['theme' => 'elenath'])->assertForbidden();
    }
}
