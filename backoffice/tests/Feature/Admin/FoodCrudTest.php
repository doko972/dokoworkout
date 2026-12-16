<?php

namespace Tests\Feature\Admin;

use App\Models\Food;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Catalogue commun des aliments dans le back-office (admin seulement)
class FoodCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function values(): array
    {
        return ['name' => 'Galette de sarrasin', 'food_group' => 'pains', 'kcal' => 160, 'protein_g' => 5.5, 'carbs_g' => 30, 'fat_g' => 1.5];
    }

    public function test_a_user_cannot_see_the_foods(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/foods')->assertForbidden();
    }

    public function test_the_admin_searches_with_every_word_and_does_not_see_personal_foods(): void
    {
        Food::create(['ciqual_code' => '9104', 'name' => 'Riz blanc, cuit', 'kcal' => 130, 'protein_g' => 2.5, 'carbs_g' => 28, 'fat_g' => 0.3]);
        Food::create(['ciqual_code' => '9100', 'name' => 'Riz blanc, cru', 'kcal' => 350, 'protein_g' => 7, 'carbs_g' => 78, 'fat_g' => 0.6]);
        User::factory()->create()->foods()->create(['name' => 'Riz perso', 'kcal' => 1, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0]);

        $this->actingAs($this->admin())
            ->get('/admin/foods?q=riz cuit')
            ->assertOk()
            ->assertSee('Riz blanc, cuit')
            ->assertDontSee('Riz blanc, cru')
            ->assertDontSee('Riz perso');
    }

    public function test_the_admin_creates_and_updates_a_food(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/foods', $this->values())->assertRedirect('/admin/foods');
        $food = Food::where('name', 'Galette de sarrasin')->first();
        $this->assertNull($food->user_id);
        $this->assertSame(160.0, $food->kcal);

        $this->actingAs($admin)->put("/admin/foods/{$food->id}", ['kcal' => 170] + $this->values())->assertRedirect('/admin/foods');
        $this->assertSame(170.0, $food->fresh()->kcal);

        $this->actingAs($admin)->post('/admin/foods', ['name' => 'Sans calories'])->assertSessionHasErrors(['kcal', 'protein_g']);
    }

    public function test_a_food_used_in_a_meal_log_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $food = Food::create($this->values());
        $admin->mealEntries()->create(['eaten_on' => '2026-12-16', 'meal' => 'diner', 'food_id' => $food->id, 'quantity_g' => 100]);

        $this->actingAs($admin)->delete("/admin/foods/{$food->id}")->assertSessionHas('error');
        $this->assertModelExists($food);

        $unused = Food::create(['name' => 'Inutile'] + $this->values());
        $this->actingAs($admin)->delete("/admin/foods/{$unused->id}")->assertRedirect('/admin/foods');
        $this->assertModelMissing($unused);
    }
}
