<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\MealPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Semaine type -> repas prévus dans le journal, avec ou sans ajustement des calories
class MealPlanWeekTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private MealPlan $plan;

    private Food $rice;

    private Food $tofu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 10:00');   // un mercredi

        $this->rice = Food::create(['name' => 'Riz cru', 'food_group' => 'pâtes, riz et céréales', 'kcal' => 350, 'protein_g' => 7, 'carbs_g' => 78, 'fat_g' => 0.6]);
        $this->tofu = Food::create(['name' => 'Tofu', 'food_group' => 'ingrédients pour végétariens', 'kcal' => 150, 'protein_g' => 14, 'carbs_g' => 1, 'fat_g' => 9]);
        $this->user = User::factory()->create();
        $this->plan = $this->user->mealPlans()->create(['name' => 'Ma semaine']);

        // Chaque jour : 700 kcal de riz + 1 500 kcal de tofu = 2 200 kcal
        foreach (range(1, 7) as $weekday) {
            $this->plan->items()->create(['weekday' => $weekday, 'meal' => 'dejeuner', 'food_id' => $this->rice->id, 'quantity_g' => 200]);
            $this->plan->items()->create(['weekday' => $weekday, 'meal' => 'diner', 'food_id' => $this->tofu->id, 'quantity_g' => 1000]);
        }
        $this->actingAs($this->user);
    }

    private function createWeek(array $data = [])
    {
        return $this->post("/meal-plans/{$this->plan->id}/week", $data + ['week' => '2026-12-28']);
    }

    private function plannedRice(string $date): array
    {
        return $this->user->mealEntries()->where('food_id', $this->rice->id)->whereDate('eaten_on', $date)->pluck('planned_g')->all();
    }

    public function test_the_current_week_starts_today_and_lines_wait_for_confirmation(): void
    {
        $this->createWeek()->assertSessionHasNoErrors()->assertRedirect("/meal-plans/{$this->plan->id}/edit");

        $entries = $this->user->mealEntries()->orderBy('eaten_on')->get();
        $this->assertCount(10, $entries);   // mercredi à dimanche, 2 lignes par jour
        $this->assertSame('2026-12-30', $entries->first()->eaten_on->toDateString());
        $this->assertSame('2027-01-03', $entries->last()->eaten_on->toDateString());
        $this->assertTrue($entries->every->isPending());
    }

    public function test_the_next_week_has_its_seven_days(): void
    {
        $this->createWeek(['week' => '2027-01-04']);

        $this->assertSame(14, $this->user->mealEntries()->count());
    }

    public function test_calories_only_change_the_starches_and_keep_the_plan(): void
    {
        // + 175 kcal = + 50 g de riz
        $this->get("/meal-plans/{$this->plan->id}/week?week=2026-12-28&kcal=2375")->assertOk()->assertSee('2375')->assertSee('250 g');
        $this->assertSame(0, $this->user->mealEntries()->count());   // l'aperçu n'enregistre rien

        $this->createWeek(['kcal' => 2375]);

        $this->assertSame([250.0], $this->plannedRice('2026-12-30'));
        $this->assertSame(5, $this->user->mealEntries()->where('food_id', $this->tofu->id)->where('planned_g', 1000)->count());
        $this->assertSame(200.0, $this->plan->items()->where('food_id', $this->rice->id)->first()->quantity_g);
    }

    public function test_the_adjustment_is_limited_and_the_preview_says_so(): void
    {
        $this->get("/meal-plans/{$this->plan->id}/week?kcal=4000")->assertOk()->assertSee('300 g')->assertSee('ne suffisent pas');
        $this->get("/meal-plans/{$this->plan->id}/week?kcal=1500")->assertOk()->assertSee('100 g')->assertSee('ne suffisent pas');
    }

    public function test_creating_twice_adds_nothing_unless_replace_is_checked(): void
    {
        $this->createWeek();
        $this->user->mealEntries()->where('food_id', $this->rice->id)->whereDate('eaten_on', '2026-12-30')->first()->update(['quantity_g' => 180]);

        $this->createWeek(['kcal' => 2375]);
        $this->assertSame(10, $this->user->mealEntries()->count());
        $this->assertSame([200.0], $this->plannedRice('2026-12-31'));

        $this->createWeek(['kcal' => 2375, 'replace' => 1]);
        $this->assertSame(10, $this->user->mealEntries()->count());
        $this->assertSame([250.0], $this->plannedRice('2026-12-31'));
        $this->assertSame([200.0], $this->plannedRice('2026-12-30'));   // déjà mangé : gardé
    }

    public function test_replace_leaves_other_days_and_other_accounts_alone(): void
    {
        $other = User::factory()->create();
        $line = ['meal' => 'diner', 'food_id' => $this->tofu->id, 'planned_g' => 10];
        $other->mealEntries()->create($line + ['eaten_on' => '2026-12-31']);
        $this->user->mealEntries()->create($line + ['eaten_on' => '2026-12-29']);
        $this->user->mealEntries()->create($line + ['eaten_on' => '2027-01-04']);

        $this->createWeek(['replace' => 1]);

        $this->assertSame(1, $other->mealEntries()->count());
        $this->assertSame(12, $this->user->mealEntries()->count());
    }

    public function test_bad_choices_and_other_accounts_are_refused(): void
    {
        $this->createWeek(['week' => '2026-12-21'])->assertSessionHasErrors('week');
        $this->createWeek(['kcal' => 300])->assertSessionHasErrors('kcal');

        $this->actingAs(User::factory()->create());
        $this->get("/meal-plans/{$this->plan->id}/week")->assertNotFound();
        $this->createWeek()->assertNotFound();
        $this->assertDatabaseCount('meal_entries', 0);
    }
}
