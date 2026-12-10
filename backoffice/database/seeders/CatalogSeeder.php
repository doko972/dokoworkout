<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\Skill;
use Illuminate\Database\Seeder;

// Catalogue commun : skills, leurs niveaux et les exercices,
// lus dans data/db.json de la maquette (une seule source de données).
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $db = json_decode(file_get_contents(base_path('../data/db.json')), true);

        // Les id de db.json ne sont pas réutilisés : on garde la correspondance
        // "id du JSON => id en base" pour relier les exercices à leur skill.
        $skillIds = [];

        foreach ($db['skills'] as $data) {
            $skill = Skill::create([
                'name' => $data['name'],
                'measure' => $data['measure'],
            ]);
            $skill->levels()->createMany($data['levels']);
            $skillIds[$data['id']] = $skill->id;
        }

        foreach ($db['exercises'] as $data) {
            Exercise::create([
                'name' => $data['name'],
                'muscle_group' => $data['muscle_group'],
                'type' => $data['type'],
                'skill_id' => $data['skill_id'] ? $skillIds[$data['skill_id']] : null,
            ]);
        }
    }
}
