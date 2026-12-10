<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;

// Données personnelles du compte admin, lues dans data/db.json :
// programme (séances + lignes), niveaux de skills et historique.
class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        $db = json_decode(file_get_contents(base_path('../data/db.json')), true);
        $admin = User::where('role', 'admin')->firstOrFail();

        // Correspondance par nom, le catalogue venant d'être créé par CatalogSeeder
        $exerciseIds = $this->idsByName(Exercise::class, $db['exercises']);
        $skillIds = $this->idsByName(Skill::class, $db['skills']);

        // Programme -> séances -> lignes
        $program = $admin->programs()->create(['name' => $db['program']['name']]);
        $workoutIds = [];

        foreach ($db['program']['workouts'] as $position => $data) {
            $workout = $program->workouts()->create([
                'name' => $data['name'],
                'position' => $position + 1,
            ]);
            $workoutIds[$data['id']] = $workout->id;

            foreach ($data['exercises'] as $line) {
                $workout->lines()->create([
                    'exercise_id' => $exerciseIds[$line['exercise_id']],
                    'position' => $line['order'],
                    'sets' => $line['sets'],
                    'reps' => $line['reps'],
                    'load_kg' => $line['load_kg'],
                    'rest_seconds' => $line['rest_seconds'],
                    'increment_type' => $line['increment_type'],
                    'increment_value' => $line['increment_value'],
                ]);
            }
        }

        // Niveaux actuels sur chaque skill
        foreach ($db['user_skill_levels'] as $data) {
            $admin->skillLevels()->create([
                'skill_id' => $skillIds[$data['skill_id']],
                'current_level' => $data['current_level'],
            ]);
        }

        // Historique : séances réalisées et leurs séries
        foreach ($db['workout_logs'] as $data) {
            $log = $admin->workoutLogs()->create([
                'workout_id' => $workoutIds[$data['workout_id']],
                'performed_on' => $data['date'],
                'duration_seconds' => $data['duration_seconds'],
                'completion' => $data['completion'],
            ]);

            foreach ($data['sets'] as $set) {
                $log->sets()->create([
                    'exercise_id' => $exerciseIds[$set['exercise_id']],
                    'set_number' => $set['set_number'],
                    'reps_done' => $set['reps_done'],
                    'load_kg' => $set['load_kg'],
                ]);
            }
        }
    }

    // Renvoie [id du JSON => id en base], en retrouvant chaque ligne par son nom
    private function idsByName(string $model, array $items): array
    {
        $idsInDb = $model::pluck('id', 'name');

        $ids = [];
        foreach ($items as $item) {
            $ids[$item['id']] = $idsInDb[$item['name']];
        }

        return $ids;
    }
}
