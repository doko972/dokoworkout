<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Séance complète, prête à être faite : ses exercices avec l'objectif du jour
class WorkoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'program_id' => $this->program_id,
            'name' => $this->name,
            'position' => $this->position,
            'lines' => WorkoutLineResource::collection($this->lines),
        ];
    }
}
