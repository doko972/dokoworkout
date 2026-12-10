<?php

namespace App\Http\Resources;

use App\Services\ProgressionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Ligne de séance. L'objectif ("target") est calculé pour le compte connecté :
// charge -> valeurs du programme ; poids du corps -> son niveau actuel sur le skill
class WorkoutLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $target = app(ProgressionService::class)->target($request->user(), $this->resource);
        $level = $target['level'];

        return [
            'id' => $this->id,
            'position' => $this->position,
            'exercise' => [
                'id' => $this->exercise->id,
                'name' => $this->exercise->name,
                'type' => $this->exercise->type,
                'muscle_group' => $this->exercise->muscle_group,
            ],
            'target' => [
                'sets' => $target['sets'],
                'value' => $target['value'],
                'measure' => $level ? $level->skill->measure : 'reps',   // reps ou seconds
                'load_kg' => $target['load_kg'],
                'level' => $level ? ['level' => $level->level, 'name' => $level->name] : null,
            ],
            'rest_seconds' => $this->rest_seconds,
            'increment_type' => $this->increment_type,
            'increment_value' => $this->increment_value === null ? null : (float) $this->increment_value,
        ];
    }
}
