<?php

namespace Tests\Feature\Api;

use App\Models\Food;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Bilan nutrition : lignes par jour et constats chiffrés
class NutritionSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Food $rice;

    private Workout $workout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rice = Food::create(['ciqual_code' => '9104', 'name' => 'Riz blanc, cuit', 'kcal' => 130, 'protein_g' => 2.5, 'carbs_g' => 28, 'fat_g' => 0.3]);
        $this->user = User::factory()->create();
        $this->user->nutritionProfile()->create([
            'birth_date' => '1981-06-01', 'sex' => 'homme', 'height_cm' => 175, 'activity_level' => 'legere', 'goal' => 'perte',
        ]);
        $this->workout = $this->user->programs()->create(['name' => 'PPL'])->workouts()->create(['name' => 'Tirage', 'position' => 1]);

        Sanctum::actingAs($this->user);
    }

    private function eat(string $date, float $grams): void
    {
        $this->user->mealEntries()->create(['eaten_on' => $date, 'meal' => 'dejeuner', 'food_id' => $this->rice->id, 'quantity_g' => $grams]);
    }

    private function train(string $date, int $completion): void
    {
        $this->user->workoutLogs()->create(['workout_id' => $this->workout->id, 'performed_on' => $date, 'duration_seconds' => 3600, 'completion' => $completion]);
    }

    public function test_two_weeks_give_one_line_per_day_and_the_insights(): void
    {
        foreach (['2026-12-01' => 75.0, '2026-12-04' => 74.8, '2026-12-09' => 74.4, '2026-12-13' => 74.0] as $date => $weight) {
            $this->user->bodyMeasurements()->create(['measured_on' => $date, 'weight_kg' => $weight]);
        }
        foreach (range(1, 10) as $day) {
            $this->eat(sprintf('2026-12-%02d', $day), 500);
        }
        $this->train('2026-12-03', 100);
        $this->train('2026-12-12', 60);

        $response = $this->getJson('/api/nutrition/summary?to=2026-12-14&days=14')
            ->assertOk()
            ->assertJsonPath('data.from', '2026-12-01')
            ->assertJsonCount(14, 'data.days')
            ->assertJsonPath('data.days.0.eaten_kcal', 650)
            ->assertJsonPath('data.days.0.weight_kg', 75)
            ->assertJsonPath('data.days.13.logged', false);

        $insights = collect($response->json('data.insights'))->pluck('text', 'code');
        $this->assertSame(['intake', 'weight', 'protein', 'sessions', 'unlogged'], $insights->keys()->all());
        $this->assertSame('Poids : -0,7 kg (moyenne de la dernière semaine comparée à la précédente). C\'est cohérent avec ton objectif.', $insights['weight']);
        $this->assertStringStartsWith('Objectif de protéines atteint 0 jour sur 10', $insights['protein']);
        $this->assertSame('2 séances, réussite moyenne 80 %.', $insights['sessions']);
        $this->assertSame('4 jours sans repas notés, exclus des moyennes.', $insights['unlogged']);
    }

    public function test_compares_the_eve_of_successful_and_failed_sessions(): void
    {
        // 75 kg, perte, jour de repos : objectif 1 860 kcal
        $this->user->bodyMeasurements()->create(['measured_on' => '2026-12-01', 'weight_kg' => 75]);
        $this->eat('2026-12-02', 1500);   // 1 950 kcal, veille d'une séance réussie
        $this->eat('2026-12-05', 500);    // 650 kcal, veille d'une séance ratée
        $this->train('2026-12-03', 100);
        $this->train('2026-12-06', 50);

        $insights = collect($this->getJson('/api/nutrition/summary?to=2026-12-07&days=7')->assertOk()->json('data.insights'))
            ->pluck('text', 'code');

        $this->assertSame(
            'La veille de tes séances réussies, tu mangeais 105 % de ton objectif, contre 35 % la veille des séances ratées.',
            $insights['eve']
        );
        $this->assertArrayNotHasKey('weight', $insights->all());   // moins de 14 jours : pas de tendance du poids
    }

    public function test_days_must_stay_between_7_and_60(): void
    {
        $this->getJson('/api/nutrition/summary?days=3')->assertUnprocessable();
    }
}
