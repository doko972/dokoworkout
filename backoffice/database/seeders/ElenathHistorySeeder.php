<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutLogFeedback;
use App\Services\CardioCoach;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/*
 * Historique de l'app Elenath, lu dans son fichier « Exporter mes données » : séances, ressentis, RIR et cardio.
 * La commande demande l'e-mail du compte et le fichier. ElenathProgramSeeder doit être passé avant.
 *
 * Son app ne note pas tout. Ce qui manque est déduit, sans rien inventer sur les charges :
 * - Date d'une séance : jour du cardio fait à la fin de cette séance, sinon jour habituel (lundi, mercredi, samedi, dimanche).
 * - Répétitions : celles prévues, puisqu'elle coche une série quand elle est faite.
 * - Charge illisible ou non notée : laissée vide, et signalée à la fin.
 * - Durée des séances : inconnue (0). Les bilans de semaine en texte libre ne sont pas importés.
 *
 * Les charges du programme ne changent pas. Peut être relancé avec un export plus récent :
 * les séances déjà importées sont remplacées, jamais doublées.
 * php artisan db:seed --class=ElenathHistorySeeder
 */
class ElenathHistorySeeder extends Seeder
{
    // Jour habituel de chaque séance : jours après le lundi
    private const USUAL_DAYS = [0, 2, 5, 6];

    private const TIMEZONE = 'Europe/Paris';

    private User $user;

    private Program $program;

    private CarbonImmutable $exportedOn;

    public function run(CardioCoach $coach): void
    {
        $email = $this->command->ask('E-mail du compte');
        $this->user = User::where('email', $email)->first()
            ?? throw new \RuntimeException("Aucun compte avec l'e-mail « {$email} ».");
        $this->program = $this->user->programs()->where('name', ElenathProgramSeeder::NAME)->inUse()->first()
            ?? throw new \RuntimeException("Programme introuvable sur ce compte : lance d'abord ElenathProgramSeeder.");

        $path = $this->command->ask('Fichier exporté', storage_path('app/private/elenath.json'));
        $data = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        if (($data['app'] ?? null) !== 'elenath' || ! is_array($data['store'] ?? null)) {
            throw new \RuntimeException("« {$path} » n'est pas une sauvegarde Elenath.");
        }

        $this->exportedOn = $this->day($data['date']);
        $cardio = collect($data['cardio'] ?? [])->filter(fn ($entry) => isset(CardioCoach::PROTOCOLS[$entry['id'] ?? '']));

        // Tout ou rien : une erreur au milieu n'enregistre pas la moitié de l'historique
        [$sessions, $unknownLoads] = DB::transaction(function () use ($data, $cardio, $coach) {
            $this->importCardio($cardio);

            return $this->importSessions($data['store'], $cardio, $coach);
        });

        $this->command->info("{$sessions} séances et {$this->user->cardioLogs()->count()} cardios dans l'historique de {$this->user->name}.");
        if ($unknownLoads) {
            $this->command->warn('Charge non notée, laissée vide : '.implode(', ', $unknownLoads).'.');
        }
    }

    private function importCardio(Collection $cardio): void
    {
        foreach ($cardio as $entry) {
            $this->saveCardio("{$entry['id']}|{$entry['date']}", $entry['id'], $this->day($entry['date']), (int) $entry['seconds']);
        }
    }

    /** @return array{int, list<string>} nombre de séances, et « semaine, exercice » dont la charge manque */
    private function importSessions(array $store, Collection $cardio, CardioCoach $coach): array
    {
        $workouts = $this->program->workouts()->get()->keyBy('name');
        $count = 0;
        $unknownLoads = [];

        foreach (range(1, 6) as $week) {
            foreach (array_keys(ElenathProgramSeeder::WORKOUTS) as $j => $name) {
                $protocol = ElenathProgramSeeder::CARDIO[$name] ?? null;
                $guided = $cardio->first(fn ($entry) => (int) $entry['week'] === $week && $entry['id'] === $protocol);
                $date = $guided ? $this->day($guided['date']) : $this->usualDay($week, $j);

                [$sets, $feedback, $completion, $missing] = $this->readSession($store, $week, $j, $name);
                if ($sets) {
                    $clientId = $this->uuid("seance|{$week}|{$j}");
                    $this->user->workoutLogs()->where('client_id', $clientId)->delete();   // import précédent
                    $log = $this->user->workoutLogs()->create([
                        'workout_id' => $workouts[$name]->id,
                        'client_id' => $clientId,
                        'performed_on' => $date,
                        'duration_seconds' => 0,
                        'completion' => $completion,
                    ]);
                    $log->sets()->createMany($sets);
                    $log->feedback()->createMany($feedback);
                    $count++;
                    array_push($unknownLoads, ...array_map(fn ($exercise) => "S{$week} {$exercise}", $missing));
                }

                // Cardio de fin coché sans chrono : durée normale du protocole
                if ($protocol && ! $guided && ($store["{$week}-{$j}-cardio"] ?? false) === true) {
                    $done = $coach->adapt($protocol, $week);
                    $phases = collect($coach->protocols($week))->firstWhere('key', $done)['phases'];
                    $this->saveCardio("coche|{$week}|{$j}", $done, $date, array_sum(array_column($phases, 'seconds')));
                }
            }
        }

        return [$count, $unknownLoads];
    }

    /** @return array{list<array>, list<array>, int, list<string>} séries, ressentis, réussite en %, exercices sans charge notée */
    private function readSession(array $store, int $week, int $j, string $name): array
    {
        $sets = $feedback = $missing = [];
        $planned = 0;

        foreach (ElenathProgramSeeder::WORKOUTS[$name] as $i => $line) {
            [$exerciseName, $lineSets, $reps, $load] = $line;
            $entry = $store["{$week}-{$j}-{$i}"] ?? [];
            // Règle de son app : 3 séries sur 4 en semaines 1 et 6, exercice en pause à partir de la semaine 4
            $target = in_array($week, [1, 6], true) ? max(1, (int) round($lineSets * 0.75)) : $lineSets;
            if ($week >= 4 && ($line['paused'] ?? false)) {
                continue;
            }
            $planned += $target;

            $done = count(array_unique(array_filter($entry['done'] ?? [], fn ($set) => $set < $target)));
            if ($done === 0) {
                continue;
            }

            $exerciseId = Exercise::where('name', $exerciseName)->firstOrFail()->id;
            $text = $entry['weight'] ?? '';
            $kg = $load === null ? null : $this->readLoad($text);
            if ($load !== null && $kg === null) {
                $missing[] = $exerciseName;
            }
            foreach (range(1, $done) as $number) {
                $sets[] = ['exercise_id' => $exerciseId, 'set_number' => $number, 'reps_done' => $reps, 'load_kg' => $kg];
            }

            $feeling = $this->readFeeling(($entry['feeling'] ?? '') ?: $text);
            $rir = is_numeric($first = substr($entry['rir'] ?? '', 0, 1)) ? min((int) $first, WorkoutLogFeedback::MAX_RIR) : null;   // « 5+ » = 5
            if ($feeling !== null || $rir !== null) {
                $feedback[] = ['exercise_id' => $exerciseId, 'feeling' => $feeling, 'rir' => $rir];
            }
        }

        return [$sets, $feedback, $planned ? (int) round(count($sets) / $planned * 100) : 0, $missing];
    }

    // « 22,5 kg confortable » = 22.5 ; « 36 kg + 2 kg » = 36 ; « 2 zone de confort » = 2 ; « 2×10 » = null
    private function readLoad(string $text): ?float
    {
        return preg_match('/(\d+(?:[.,]\d+)?)\s*kg/iu', $text, $match) || preg_match('/^\s*(\d+(?:[.,]\d+)?)(?![\d.,]|\s*[×x])/iu', $text, $match)
            ? (float) str_replace(',', '.', $match[1])
            : null;
    }

    // Cherché dans le texte, car elle notait son ressenti à côté de la charge avant d'avoir une liste.
    // « Très facile » est testé avant « Facile », dans l'ordre de FEELINGS.
    private function readFeeling(string $text): ?string
    {
        foreach (WorkoutLogFeedback::FEELINGS as $key => $label) {
            if (Str::contains($text, $label, ignoreCase: true)) {
                return $key;
            }
        }

        return Str::contains($text, 'zone de confort', ignoreCase: true) ? 'confortable' : null;
    }

    // Jamais après l'export : une séance déjà cochée est déjà faite
    private function usualDay(int $week, int $j): CarbonImmutable
    {
        $date = CarbonImmutable::parse($this->program->cycle_started_on)->startOfWeek(CarbonImmutable::MONDAY)
            ->addDays(($week - 1) * 7 + self::USUAL_DAYS[$j]);

        return $date->min($this->exportedOn);
    }

    private function saveCardio(string $key, string $protocol, CarbonImmutable $date, int $seconds): void
    {
        $this->user->cardioLogs()->updateOrCreate(
            ['client_id' => $this->uuid($key)],
            ['protocol' => $protocol, 'performed_on' => $date, 'duration_seconds' => $seconds],
        );
    }

    // Heure UTC de l'export => jour en France
    private function day(string $iso): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::parse($iso)->setTimezone(self::TIMEZONE)->toDateString());
    }

    // Toujours le même identifiant pour la même donnée : relancer l'import ne crée pas de doublon
    private function uuid(string $key): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, "elenath|{$key}")->toString();
    }
}
