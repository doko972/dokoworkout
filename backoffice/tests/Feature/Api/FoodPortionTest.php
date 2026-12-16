<?php

namespace Tests\Feature\Api;

use App\Models\Food;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Portions (« galette » = 240 g) : création, modification de son aliment perso, règles
class FoodPortionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private array $galette = ['name' => 'Galette œufs banane avoine', 'kcal' => 155, 'protein_g' => 9.6, 'carbs_g' => 12.2, 'fat_g' => 7.1];

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_a_custom_food_gets_a_portion_and_can_be_updated(): void
    {
        $id = $this->postJson('/api/foods', $this->galette)
            ->assertCreated()
            ->assertJsonPath('data.portion_label', null)
            ->json('data.id');

        $this->putJson("/api/foods/{$id}", $this->galette + ['portion_label' => 'galette', 'portion_g' => 240])
            ->assertOk()
            ->assertJsonPath('data.portion_label', 'galette')
            ->assertJsonPath('data.portion_g', 240);

        // La portion va par deux : nom et poids
        $this->putJson("/api/foods/{$id}", $this->galette + ['portion_label' => 'galette'])
            ->assertUnprocessable()->assertJsonValidationErrors('portion_g');
    }

    public function test_only_your_own_custom_food_can_be_updated(): void
    {
        $ciqual = Food::create(['ciqual_code' => '22000', 'name' => 'Oeuf cru', 'kcal' => 140, 'protein_g' => 12.8, 'carbs_g' => 0.06, 'fat_g' => 9.83]);
        $other = User::factory()->create()->foods()->create($this->galette);

        $this->putJson("/api/foods/{$ciqual->id}", $this->galette)->assertNotFound();
        $this->putJson("/api/foods/{$other->id}", $this->galette)->assertNotFound();
        $this->assertSame('Oeuf cru', $ciqual->fresh()->name);
    }
}
