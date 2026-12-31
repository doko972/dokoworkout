<?php

namespace Tests\Feature\Api;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Coach tapis : protocoles de la semaine, cardio de fin de séance et historique
class CardioTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Program $program;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->program = $this->user->programs()->create(['name' => 'Cycle', 'cycle_week' => 4]);
        Sanctum::actingAs($this->user);
    }

    private function protocols(): array
    {
        return collect($this->getJson('/api/cardio')->assertOk()->json('data.protocols'))->keyBy('key')->all();
    }

    public function test_the_durations_are_those_of_the_original_app(): void
    {
        $minutes = collect($this->protocols())->map(fn ($protocol) => array_sum(array_column($protocol['phases'], 'seconds')) / 60);

        $this->assertEquals(['warm' => 7, 'interval' => 15, 'wellness' => 30, 'sculpt' => 15, 'circuit' => 9, 'gentle' => 10], $minutes->all());
    }

    public function test_the_active_speed_goes_up_from_week_three(): void
    {
        foreach ([2 => 4.7, 3 => 5, null => 5] as $week => $speed) {
            $this->program->update(['cycle_week' => $week ?: null]);
            $this->assertEquals(['seconds' => 60, 'label' => null, 'speed' => $speed, 'slope' => 2], $this->protocols()['interval']['phases'][1]);
        }
        $this->assertSame('Step-up box basse', $this->protocols()['circuit']['phases'][0]['label']);
    }

    public function test_week_one_replaces_the_intense_protocols(): void
    {
        $workout = $this->program->workouts()->create(['name' => 'Dos', 'position' => 1, 'cardio' => 'interval']);
        $this->getJson("/api/workouts/{$workout->id}")->assertJsonPath('data.cardio', ['key' => 'interval', 'name' => 'Fractionné']);

        $this->program->update(['cycle_week' => 1]);
        $this->assertFalse($this->protocols()['interval']['available']);
        $this->assertTrue($this->protocols()['warm']['available']);
        $this->getJson("/api/workouts/{$workout->id}")->assertJsonPath('data.cardio.key', 'gentle');
    }

    public function test_a_protocol_is_saved_only_once_and_shown_in_the_history(): void
    {
        $body = ['client_id' => '9b2f6c1e-3a4d-4e8b-9f10-2c3d4e5f6a7b', 'protocol' => 'wellness', 'performed_on' => '2026-12-23', 'duration_seconds' => 1800];

        $this->postJson('/api/cardio', $body)->assertCreated();
        $this->postJson('/api/cardio', $body)->assertOk();

        $this->getJson('/api/cardio')->assertJsonCount(1, 'data.logs')
            ->assertJsonPath('data.logs.0.name', 'Wellness')
            ->assertJsonPath('data.logs.0.performed_on', '2026-12-23');
        $this->actingAs($this->user, 'web')->get('/history')->assertOk()->assertSee('Wellness')->assertSee('30 min');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/cardio')->assertJsonCount(0, 'data.logs');
    }

    public function test_an_unknown_protocol_is_refused(): void
    {
        $this->postJson('/api/cardio', ['client_id' => 'x', 'protocol' => 'marathon', 'performed_on' => '2026-12-23', 'duration_seconds' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['client_id', 'protocol', 'duration_seconds']);
    }

    public function test_the_cardio_of_a_workout_is_chosen_in_the_backoffice(): void
    {
        $workout = $this->program->workouts()->create(['name' => 'Dos', 'position' => 1]);
        $url = "/programs/{$this->program->id}/workouts/{$workout->id}";

        $this->actingAs($this->user, 'web')->get("$url/edit")->assertOk()->assertSee('Circuit 30/30');
        $this->put($url, ['name' => 'Dos', 'position' => 1, 'cardio' => 'circuit'])->assertSessionHasNoErrors();
        $this->assertSame('circuit', $workout->fresh()->cardio);
        $this->put($url, ['name' => 'Dos', 'position' => 1, 'cardio' => '']);
        $this->assertNull($workout->fresh()->cardio);
    }
}
