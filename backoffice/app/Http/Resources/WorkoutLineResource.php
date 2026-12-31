<?php

namespace App\Http\Resources;

use App\Services\ImageStorage;
use App\Services\PerformanceService;
use App\Services\ProgressionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Ligne de séance. L'objectif ("target") est calculé pour le compte connecté :
// charge et sans charge -> valeurs du programme ; poids du corps -> son niveau actuel sur le skill.
// record et last viennent de son historique (null si l'exercice n'a jamais été fait).
class WorkoutLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $target = app(ProgressionService::class)->target($request->user(), $this->resource, $this->workout->program->cycle_week);
        $level = $target['level'];
        $performance = app(PerformanceService::class);

        return [
            'id' => $this->id,
            'position' => $this->position,
            'exercise' => [
                'id' => $this->exercise->id,
                'name' => $this->exercise->name,
                'type' => $this->exercise->type,
                'muscle_group' => $this->exercise->muscle_group,
                'image_url' => ImageStorage::url($this->exercise->image_path),
            ],
            'target' => [
                'sets' => $target['sets'],
                'value' => $target['value'],
                'measure' => $this->exercise->measuredIn(),   // reps ou seconds
                'per_side' => $this->per_side,
                'load_kg' => $target['load_kg'],
                'level' => $level ? ['level' => $level->level, 'name' => $level->name] : null,
            ],
            'rest_seconds' => $this->rest_seconds,
            'superset_with_next' => $this->workout->chainsAfter($this->resource),   // enchaîné avec la ligne suivante, sans repos
            'note' => $this->note,
            'increment_type' => $this->increment_type,
            'increment_value' => $this->increment_value === null ? null : (float) $this->increment_value,
            'record' => $performance->record($request->user(), $this->exercise_id),
            'last' => $performance->last($request->user(), $this->exercise_id),
        ];
    }
}
