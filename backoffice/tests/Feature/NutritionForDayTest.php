<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NutritionCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Objectif d'un compte pour une date : profil, dernière pesée et séances du jour lus en base
class NutritionForDayTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function createProfile(): void
    {
        $this->user->nutritionProfile()->create([
            'birth_date' => '1981-06-01', 'sex' => 'homme', 'height_cm' => 175,
            'activity_level' => 'legere', 'goal' => 'recomposition',
        ]);
    }

    public function test_null_without_profile_or_weight(): void
    {
        $calculator = new NutritionCalculator();
        $this->assertNull($calculator->forDay($this->user, Carbon::parse('2026-12-16')));

        $this->createProfile();
        $this->assertNull($calculator->forDay($this->user->fresh(), Carbon::parse('2026-12-16')));
    }

    public function test_uses_last_weight_before_the_date_and_the_sessions_of_the_day(): void
    {
        $this->createProfile();
        $this->user->bodyMeasurements()->createMany([
            ['measured_on' => '2026-12-01', 'weight_kg' => 76],
            ['measured_on' => '2026-12-10', 'weight_kg' => 74],
            ['measured_on' => '2026-12-12', 'waist_cm' => 85],    // pas de poids ce jour-là : ignorée
            ['measured_on' => '2026-12-20', 'weight_kg' => 73],   // après la date : ignorée
        ]);
        $workout = $this->user->programs()->create(['name' => 'PPL'])
            ->workouts()->create(['name' => 'Poussée', 'position' => 1, 'met' => 5.0]);
        $this->user->workoutLogs()->createMany([
            ['workout_id' => $workout->id, 'performed_on' => '2026-12-16', 'duration_seconds' => 4500, 'completion' => 100],
            ['workout_id' => $workout->id, 'performed_on' => '2026-12-15', 'duration_seconds' => 3600, 'completion' => 100],
        ]);

        $day = (new NutritionCalculator())->forDay($this->user, Carbon::parse('2026-12-16'));

        $this->assertSame(74.0, $day['weight_kg']);
        $this->assertSame(45, $day['age']);
        $this->assertSame([['kcal' => 389, 'name' => 'Poussée', 'minutes' => 75, 'met' => 5.0]], $day['sessions']);
        $this->assertSame(2440, $day['target']['calories']);
        $this->assertSame(310, $day['target']['carbs_g']);
    }
}
