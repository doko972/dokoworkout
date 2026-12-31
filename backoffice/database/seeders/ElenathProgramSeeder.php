<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/*
 * Programme de l'app Elenath (4 séances), enregistré sur le compte choisi : la commande demande son e-mail.
 * Crée aussi au catalogue les exercices qui n'y sont pas encore.
 *
 * - Charges, répétitions et consignes : celles de sa semaine 4. « 5–5,5 kg » = 5 kg.
 * - Repos : règle de son app, 2 min (premiers exercices), 90 s (isolation, supersets), 45 s (gainage).
 * - Incréments : absents de son app, choisis ici d'après ses hausses passées. À corriger dans la séance si besoin.
 * - « Abduction poulie » est en pause dans son app : créée en pause ici aussi.
 * - Cycle : sa semaine 1 a commencé le lundi 7 décembre 2026.
 *
 * Peut être relancé : si le programme existe déjà sur ce compte (non archivé), rien n'est modifié.
 * php artisan db:seed --class=ElenathProgramSeeder
 */
class ElenathProgramSeeder extends Seeder
{
    public const NAME = 'Body Lift & Sculpt';

    // Exercice => [groupe, type, mesure]
    private const EXERCISES = [
        'Goblet squat' => ['jambes', 'charge', 'reps'],
        'Fentes arrière haltères' => ['jambes', 'charge', 'reps'],
        'Leg extension' => ['jambes', 'charge', 'reps'],
        'Leg extension unilatéral' => ['jambes', 'charge', 'reps'],
        'Leg curl' => ['jambes', 'charge', 'reps'],
        'Kickback poulie' => ['jambes', 'charge', 'reps'],
        'Step-up sur box' => ['jambes', 'libre', 'reps'],
        'Abduction poulie' => ['jambes', 'charge', 'reps'],
        'Tirage vertical poulie' => ['tirage', 'charge', 'reps'],
        'Rowing haltères poitrine' => ['tirage', 'charge', 'reps'],
        'Rowing poulie basse' => ['tirage', 'charge', 'reps'],
        'Pullover bras tendus' => ['tirage', 'charge', 'reps'],
        'Oiseau reverse fly' => ['tirage', 'charge', 'reps'],
        'Curl incliné haltères' => ['tirage', 'charge', 'reps'],
        'Curl marteau' => ['tirage', 'charge', 'reps'],
        'Spider curl' => ['tirage', 'charge', 'reps'],
        'Rotation externe L-Fly' => ['tirage', 'charge', 'reps'],
        'Développé militaire assis' => ['poussee', 'charge', 'reps'],
        'Développé incliné haltères' => ['poussee', 'charge', 'reps'],
        'Élévations latérales' => ['poussee', 'charge', 'reps'],
        'Écarté poulie haute' => ['poussee', 'charge', 'reps'],
        'Extension triceps corde' => ['poussee', 'charge', 'reps'],
        'Extensions triceps poulie' => ['poussee', 'charge', 'reps'],
        'Magic triceps haltères' => ['poussee', 'charge', 'reps'],
        'Pallof Press' => ['abdos', 'libre', 'reps'],
        'Dead bug opposé' => ['abdos', 'libre', 'reps'],
        'Bird Dog' => ['abdos', 'libre', 'reps'],
        'Gainage latéral sur genoux' => ['abdos', 'libre', 'seconds'],
        'Gainage face adapté' => ['abdos', 'libre', 'seconds'],
    ];

    // Séance => lignes [exercice, séries, reps (ou secondes), charge, incrément en kg, repos en s, options]
    // Options : 'paused' = en pause, 'side' = par côté, 'superset' = enchaîner avec la ligne suivante, 'note' = consigne
    private const WORKOUTS = [
        'Lower Body Sculpt' => [
            ['Goblet squat', 4, 8, 11, 1, 120],
            ['Fentes arrière haltères', 3, 10, 5, 0.5, 120, 'side' => true, 'note' => 'Réduire la charge ou les répétitions pour garder 2–3 RIR.'],
            ['Leg extension', 3, 12, 22.5, 2, 90, 'superset' => true, 'note' => 'Alléger si la dernière série laisse moins de 2 RIR.'],
            ['Leg curl', 3, 12, 22.5, 2, 90, 'note' => 'Alléger si nécessaire pour garder 2–3 RIR.'],
            ['Step-up sur box', 2, 12, null, null, 90, 'side' => true, 'superset' => true, 'note' => 'Box basse ; diminuer les répétitions si nécessaire.'],
            ['Abduction poulie', 2, 15, 6, 1, 90, 'side' => true, 'paused' => true],
            ['Pallof Press', 2, 12, null, null, 45, 'side' => true, 'note' => 'Élastique. 15 reps / côté si confortable, maintien 2 s.'],
            ['Dead bug opposé', 2, 10, null, null, 45, 'note' => 'Descente 3 s, contrôle lombaire.'],
            ['Gainage latéral sur genoux', 2, 20, null, null, 45, 'side' => true],
        ],
        'Upper Body Shape' => [
            ['Tirage vertical poulie', 4, 8, 36, 2, 120],
            ['Rowing haltères poitrine', 3, 10, 11, 0.5, 120],
            ['Développé militaire assis', 3, 10, 8, 0.5, 90, 'note' => 'Maintenir ou alléger pour garder 2–3 RIR.'],
            ['Élévations latérales', 3, 15, 5, 0.5, 90, 'superset' => true, 'note' => 'Tempo 2–1–3 ; alléger si nécessaire.'],
            ['Oiseau reverse fly', 3, 15, 2, 0.5, 90, 'note' => 'Choisir une charge qui permet 2–3 RIR.'],
            ['Curl incliné haltères', 3, 12, 5, 0.5, 90, 'superset' => true, 'note' => 'Garder 2–3 RIR. Dernière série seule.'],
            ['Curl marteau', 2, 12, 6, 0.5, 90, 'note' => 'Alléger si nécessaire.'],
        ],
        'Lower Body Dynamic' => [
            ['Fentes arrière haltères', 3, 10, 5, 0.5, 120, 'side' => true, 'note' => 'Réduire la charge ou les répétitions si nécessaire.'],
            ['Leg curl', 3, 12, 22.5, 2, 120],
            ['Leg extension unilatéral', 3, 10, 13.5, 1, 90, 'side' => true, 'superset' => true],
            ['Kickback poulie', 3, 15, 6, 1, 90, 'side' => true, 'note' => 'Maintien 1 s, sans cambrure ; uniquement si indolore.'],
            ['Extension triceps corde', 3, 12, 15, 1, 90, 'superset' => true],
            ['Magic triceps haltères', 3, 10, 5, 0.5, 90, 'note' => 'Sans aller à l’échec.'],
        ],
        'Upper Body Sculpt' => [
            ['Rowing poulie basse', 4, 8, 26, 2, 120],
            ['Développé incliné haltères', 3, 10, 9, 0.5, 120],
            ['Pullover bras tendus', 3, 12, 16, 1, 90],
            ['Écarté poulie haute', 2, 15, 5, 1, 90, 'superset' => true, 'note' => 'Uniquement si indolore.'],
            ['Élévations latérales', 3, 15, 6, 0.5, 90, 'note' => 'Tempo 2–1–3 ; alléger si nécessaire pour garder 2–3 RIR. Dernière série seule.'],
            ['Spider curl', 3, 12, 5, 0.5, 90, 'superset' => true, 'note' => 'Tempo 2–1–3 sur une série si maîtrisé.'],
            ['Extensions triceps poulie', 3, 12, 14, 1, 90],
            ['Rotation externe L-Fly', 2, 15, 2, 0.5, 90, 'note' => 'Maintenir ou alléger.'],
            ['Bird Dog', 2, 10, null, null, 45, 'side' => true, 'note' => 'Maintien 3 s en extension.'],
            ['Pallof Press', 2, 12, null, null, 45, 'side' => true, 'note' => 'Élastique. Maintien 2 s.'],
            ['Gainage face adapté', 2, 20, null, null, 45, 'note' => '20 à 30 s ; arrêter si la posture se perd.'],
        ],
    ];

    // Séance => cardio de fin (coach tapis)
    private const CARDIO = ['Upper Body Shape' => 'interval', 'Lower Body Dynamic' => 'circuit', 'Upper Body Sculpt' => 'sculpt'];

    public function run(): void
    {
        $email = $this->command->ask('E-mail du compte qui suivra ce programme');
        $user = User::where('email', $email)->first()
            ?? throw new \RuntimeException("Aucun compte avec l'e-mail « {$email} ».");

        if ($user->programs()->where('name', self::NAME)->inUse()->exists()) {
            $this->command->warn('« '.self::NAME." » existe déjà pour {$user->name} : rien n'est modifié.");

            return;
        }

        DB::transaction(function () use ($user) {
            $exerciseIds = collect(self::EXERCISES)->map(fn ($data, $name) => $this->exerciseId($name, ...$data));
            $program = $user->programs()->create(['name' => self::NAME]);
            $program->forceFill(['cycle_started_on' => '2026-12-07'])->save();

            foreach (array_keys(self::WORKOUTS) as $i => $name) {
                $workout = $program->workouts()->create(['name' => $name, 'position' => $i + 1, 'cardio' => self::CARDIO[$name] ?? null]);

                foreach (self::WORKOUTS[$name] as $j => $line) {
                    [$exercise, $sets, $reps, $load, $increment, $rest] = $line;

                    $workout->lines()->create([
                        'exercise_id' => $exerciseIds[$exercise],
                        'position' => $j + 1,
                        'paused' => $line['paused'] ?? false,
                        'sets' => $sets,
                        'reps' => $reps,
                        'per_side' => $line['side'] ?? false,
                        'load_kg' => $load,
                        'increment_type' => $increment === null ? null : 'kg',
                        'increment_value' => $increment,
                        'rest_seconds' => $rest,
                        'superset_with_next' => $line['superset'] ?? false,
                        'note' => $line['note'] ?? null,
                    ]);
                }
            }

            // Programme suivi dans l'app, sauf si le compte en suit déjà un (bouton « Suivre » dans ce cas)
            if ($user->current_program_id === null) {
                $user->forceFill(['current_program_id' => $program->id])->save();
            }
        });

        $this->command->info('« '.self::NAME." » enregistré pour {$user->name}.");
    }

    // L'exercice du catalogue portant ce nom, créé s'il manque.
    // S'il existe avec un autre type, on s'arrête : la ligne de séance ne lui correspondrait pas.
    private function exerciseId(string $name, string $group, string $type, string $measure): int
    {
        $exercise = Exercise::firstOrCreate(['name' => $name], ['muscle_group' => $group, 'type' => $type, 'measure' => $measure]);

        if ($exercise->type !== $type || $exercise->measuredIn() !== $measure) {
            throw new \RuntimeException("L'exercice « {$name} » existe déjà avec un autre type ou une autre mesure : corrige-le ou renomme-le dans Exercices.");
        }

        return $exercise->id;
    }
}
