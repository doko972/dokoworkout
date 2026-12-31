<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\ElenathHistorySeeder;
use Database\Seeders\ElenathProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Import de la sauvegarde de l'app Elenath : séances, ressentis et cardio
class ElenathHistorySeederTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->artisan('db:seed', ['--class' => ElenathProgramSeeder::class])
            ->expectsQuestion('E-mail du compte qui suivra ce programme', $this->user->email)->assertSuccessful()->run();
        $this->file = tempnam(sys_get_temp_dir(), 'elenath');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    private function import(array $store, array $cardio = []): void
    {
        file_put_contents($this->file, json_encode(['app' => 'elenath', 'version' => 3, 'date' => '2026-12-31T11:00:00.000Z', 'store' => $store, 'weekly' => [], 'cardio' => $cardio]));
        $this->artisan('db:seed', ['--class' => ElenathHistorySeeder::class])
            ->expectsQuestion('E-mail du compte', $this->user->email)
            ->expectsQuestion('Fichier exporté', $this->file)
            ->assertSuccessful()->run();
    }

    // [charge de la 1re série, ressenti, RIR] d'un exercice, dans la seule séance importée
    private function read(string $exercise): array
    {
        $log = $this->user->workoutLogs()->sole();
        $id = Exercise::where('name', $exercise)->value('id');
        $feedback = $log->feedback()->where('exercise_id', $id)->first();

        return [$log->sets()->where('exercise_id', $id)->first()?->load_kg, $feedback?->feeling, $feedback?->rir];
    }

    public function test_loads_feelings_and_rir_are_read_from_her_notes(): void
    {
        $this->import([
            '2-3-0' => ['done' => [0, 1, 2, 3], 'weight' => '26 kg confortable '],
            '2-3-1' => ['done' => [0, 1, 2], 'weight' => '9,5kg', 'feeling' => 'Très facile', 'rir' => '5+'],
            '2-3-2' => ['done' => [0, 1, 2], 'weight' => '36 kg + 2 kg', 'feeling' => '', 'rir' => 'Non applicable'],
            '2-3-3' => ['done' => [0, 1], 'weight' => ''],
            '2-3-7' => ['done' => [0, 1], 'weight' => '2 zone de confort '],
            '2-3-8' => ['done' => [0, 1], 'weight' => '2×10 zone de travail ', 'rir' => '0'],
        ]);

        $this->assertSame(['26.00', 'confortable', null], $this->read('Rowing poulie basse'));
        $this->assertSame(['9.50', 'tres_facile', 5], $this->read('Développé incliné haltères'));
        $this->assertSame(['36.00', null, null], $this->read('Pullover bras tendus'));
        $this->assertSame([null, null, null], $this->read('Écarté poulie haute'));
        $this->assertSame(['2.00', 'confortable', null], $this->read('Rotation externe L-Fly'));
        $this->assertSame([null, 'zone_de_travail', 0], $this->read('Bird Dog'));

        $log = $this->user->workoutLogs()->sole();
        $this->assertSame(16, $log->sets()->count());
        $this->assertSame(8, $log->sets()->first()->reps_done);
        $this->assertSame((int) round(16 / 29 * 100), $log->completion);
    }

    public function test_dates_come_from_the_cardio_or_the_usual_day(): void
    {
        $done = ['done' => [0], 'weight' => ''];
        $this->import(
            ['1-0-0' => $done, '3-1-0' => $done, '3-2-0' => $done, '4-3-0' => $done, '5-0-0' => ['done' => [], 'weight' => '']],
            [
                ['id' => 'interval', 'week' => 3, 'date' => '2026-12-24T18:43:27.610Z', 'seconds' => 900, 'manual' => false],
                ['id' => 'warm', 'week' => 3, 'date' => '2026-12-21T23:30:00.000Z', 'seconds' => 420, 'manual' => true],   // 22/12 en France
            ],
        );

        $dates = $this->user->workoutLogs()->orderBy('performed_on')->get()->map(fn ($log) => $log->performed_on->toDateString())->all();
        // Lundi S1, jour du fractionné, samedi S3, et S4 du dimanche ramenée au jour de l'export
        $this->assertSame(['2026-12-07', '2026-12-24', '2026-12-26', '2026-12-31'], $dates);
        $this->assertSame(['2026-12-22', '2026-12-24'], $this->user->cardioLogs()->orderBy('performed_on')->get()->map(fn ($log) => $log->performed_on->toDateString())->all());
    }

    public function test_light_weeks_and_paused_exercise_count_like_in_her_app(): void
    {
        $all = fn (int $week, array $skip = []) => collect(ElenathProgramSeeder::WORKOUTS['Lower Body Sculpt'])->keys()->diff($skip)
            ->mapWithKeys(fn ($i) => ["{$week}-0-{$i}" => ['done' => [0, 1, 2, 3], 'weight' => '']])->all();
        $this->import($all(1) + $all(4, skip: [5]));

        $logs = $this->user->workoutLogs()->orderBy('performed_on')->get();
        $this->assertSame([100, 100], $logs->pluck('completion')->all());
        $this->assertSame(3, $logs[0]->sets()->where('exercise_id', Exercise::where('name', 'Goblet squat')->value('id'))->count());
    }

    public function test_a_ticked_cardio_is_kept_and_importing_again_replaces(): void
    {
        $store = ['2-2-0' => ['done' => [0, 1], 'weight' => '6 kg'], '2-2-cardio' => true];
        $this->import($store);
        $store['2-2-0']['done'] = [0, 1, 2];
        $this->import($store);

        $this->assertSame(3, $this->user->workoutLogs()->sole()->sets()->count());
        $cardio = $this->user->cardioLogs()->sole();
        $this->assertSame(['circuit', 540, '2026-12-19'], [$cardio->protocol, $cardio->duration_seconds, $cardio->performed_on->toDateString()]);
        $this->actingAs($this->user)->get('/history')->assertOk()->assertSee('non notée');
        $this->assertSame('5.00', $this->user->programs()->first()->workouts()->where('name', 'Lower Body Dynamic')->first()->lines()->first()->load_kg);
    }
}
