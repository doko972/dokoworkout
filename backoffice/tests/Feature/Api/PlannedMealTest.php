<?php

namespace Tests\Feature\Api;

use App\Models\Food;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Repas prévus à l'avance : prévoir, confirmer (mangé, autre quantité, pas mangé), totaux et bilan
class PlannedMealTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Food $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rice = Food::create(['ciqual_code' => '9104', 'name' => 'Riz blanc, cuit', 'kcal' => 130, 'protein_g' => 2.5, 'carbs_g' => 28, 'fat_g' => 0.3]);
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    private function plan(string $date, int $grams): int
    {
        return $this->postJson('/api/meals', ['eaten_on' => $date, 'meal' => 'dejeuner', 'food_id' => $this->rice->id, 'planned_g' => $grams])
            ->assertCreated()
            ->assertJsonPath('data.quantity_g', null)
            ->assertJsonPath('data.planned_g', (int) $grams)   // JSON écrit 200.0 en 200
            ->json('data.id');
    }

    public function test_a_planned_line_counts_only_once_confirmed(): void
    {
        $date = today()->addDays(3)->toDateString();
        $id = $this->plan($date, 200);   // 260 kcal prévues

        $this->getJson("/api/nutrition/day?date={$date}")
            ->assertOk()
            ->assertJsonPath('data.eaten.kcal', 0)
            ->assertJsonPath('data.planned.kcal', 260)
            ->assertJsonPath('data.pending', 1)
            ->assertJsonPath('data.meals.dejeuner.0.planned_kcal', 260)
            ->assertJsonPath('data.meals.dejeuner.0.kcal', 0);

        // Le jour J : mangé 150 g au lieu de 200
        $this->putJson("/api/meals/{$id}", ['meal' => 'dejeuner', 'quantity_g' => 150])->assertOk();
        $this->getJson("/api/nutrition/day?date={$date}")
            ->assertJsonPath('data.eaten.kcal', 195)
            ->assertJsonPath('data.planned.kcal', 260)
            ->assertJsonPath('data.pending', 0);

        // Pas mangé : 0 g, la ligne reste pour le bilan
        $this->putJson("/api/meals/{$id}", ['meal' => 'dejeuner', 'quantity_g' => 0])->assertOk()->assertJsonPath('data.quantity_g', 0);
        $this->getJson("/api/nutrition/day?date={$date}")->assertJsonPath('data.eaten.kcal', 0);
    }

    public function test_limits_of_a_plan(): void
    {
        // 7 jours d'avance au plus (+1 de tolérance pour le décalage horaire), et au moins une quantité
        $this->postJson('/api/meals', ['eaten_on' => today()->addDays(9)->toDateString(), 'meal' => 'diner', 'food_id' => $this->rice->id, 'planned_g' => 100])
            ->assertUnprocessable()->assertJsonValidationErrors('eaten_on');
        $this->postJson('/api/meals', ['eaten_on' => today()->toDateString(), 'meal' => 'diner', 'food_id' => $this->rice->id])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity_g');

        // Une ligne ajoutée sans prévision est mangée directement, comme avant
        $this->postJson('/api/meals', ['eaten_on' => today()->toDateString(), 'meal' => 'diner', 'food_id' => $this->rice->id, 'quantity_g' => 100])
            ->assertCreated()->assertJsonPath('data.planned_g', null)->assertJsonPath('data.kcal', 130);
    }

    public function test_the_summary_compares_eaten_and_planned(): void
    {
        // 2 jours prévus : 200 g mangés comme prévu, puis 300 g au lieu de 200 ; un 3e aliment prévu jamais confirmé
        $first = $this->plan('2026-12-10', 200);
        $second = $this->plan('2026-12-11', 200);
        $this->plan('2026-12-12', 100);
        $this->putJson("/api/meals/{$first}", ['meal' => 'dejeuner', 'quantity_g' => 200]);
        $this->putJson("/api/meals/{$second}", ['meal' => 'dejeuner', 'quantity_g' => 300]);

        $response = $this->getJson('/api/nutrition/summary?to=2026-12-14&days=7')->assertOk();
        $days = collect($response->json('data.days'))->keyBy('date');
        $this->assertTrue($days['2026-12-11']['logged']);
        $this->assertFalse($days['2026-12-12']['logged']);   // seulement prévu : pas noté comme mangé
        $this->assertSame(130, $days['2026-12-12']['planned_kcal']);

        $insights = collect($response->json('data.insights'))->pluck('text', 'code');
        // Écart : (0 + 130) / 2 = +65 kcal
        $this->assertSame('Plan : 2 aliments mangés sur 3 prévus. Les jours prévus, tu as mangé en moyenne +65 kcal par rapport au plan. 1 ligne prévue encore à confirmer.', $insights['plan']);
    }
}
