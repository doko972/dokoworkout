<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutExercise;
use Carbon\Carbon;
use Database\Seeders\ElenathProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Programme de l'app Elenath, enregistré sur le compte choisi
class ElenathProgramSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedProgramFor(User $user): void
    {
        $this->artisan('db:seed', ['--class' => ElenathProgramSeeder::class])
            ->expectsQuestion('E-mail du compte qui suivra ce programme', $user->email)
            ->assertSuccessful()
            ->run();
    }

    public function test_the_four_workouts_are_created_and_followed(): void
    {
        $user = User::factory()->create();
        $this->seedProgramFor($user);

        $program = $user->fresh()->activeProgram();
        $this->assertSame(ElenathProgramSeeder::NAME, $program->name);
        $this->assertSame([9, 7, 6, 11], $program->workouts()->orderBy('position')->withCount('lines')->pluck('lines_count')->all());

        $this->assertSame([null, 'interval', 'circuit', 'sculpt'], $program->workouts()->pluck('cardio')->all());

        $lines = $program->workouts()->orderBy('position')->first()->lines()->with('exercise')->get();
        $this->assertSame('3 × 10 / côté à 5 kg', $lines[1]->targetLabel());
        $this->assertTrue($lines[2]->superset_with_next);
        $this->assertTrue($lines[5]->paused);
        $this->assertSame(4, $program->cycleWeekOn(Carbon::parse('2026-12-31')));
        $this->assertSame('2 × 20 s / côté', $lines[8]->targetLabel());
    }

    // Une ligne à charge sans incrément ferait échouer la progression, une ligne sans charge n'en a pas
    public function test_every_line_matches_the_type_of_its_exercise(): void
    {
        $this->seedProgramFor(User::factory()->create());

        foreach (WorkoutExercise::with('exercise')->get() as $line) {
            $isLoad = $line->exercise->type === 'charge';
            $this->assertSame($isLoad, $line->load_kg !== null, $line->exercise->name);
            $this->assertSame($isLoad, $line->increment_value !== null, $line->exercise->name);
        }
    }

    public function test_running_again_creates_no_duplicate(): void
    {
        $user = User::factory()->create();
        $this->seedProgramFor($user);
        $exercises = Exercise::count();
        $this->seedProgramFor($user);

        $this->assertSame(1, Program::count());
        $this->assertSame($exercises, Exercise::count());
    }

    public function test_a_program_already_followed_stays_active(): void
    {
        $user = User::factory()->create();
        $current = $user->programs()->create(['name' => 'PPL']);
        $user->forceFill(['current_program_id' => $current->id])->save();

        $this->seedProgramFor($user);

        $this->assertSame($current->id, $user->fresh()->current_program_id);
        $this->assertSame(2, $user->programs()->count());
    }
}
