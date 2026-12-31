<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Séance réalisée. Les séries ne sont incluses que si elles ont été chargées (détail).
class WorkoutLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workout' => ['id' => $this->workout->id, 'name' => $this->workout->name],
            'performed_on' => $this->performed_on->toDateString(),
            'duration_seconds' => $this->duration_seconds,
            'completion' => $this->completion,
            'sets' => $this->whenLoaded('sets', fn () => $this->sets->map(fn ($set) => [
                'exercise_id' => $set->exercise_id,
                'exercise' => $set->exercise->name,
                'set_number' => $set->set_number,
                'reps_done' => $set->reps_done,
                'load_kg' => $set->load_kg === null ? null : (float) $set->load_kg,
            ])),
            'feedback' => $this->whenLoaded('feedback', fn () => $this->feedback->map->only('exercise_id', 'feeling', 'rir')),
        ];
    }
}
