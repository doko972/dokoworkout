<?php

namespace App\Http\Resources;

use App\Services\CardioCoach;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Séance complète, prête à être faite : ses exercices avec l'objectif du jour
class WorkoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Cardio de fin de séance, adapté à la semaine du cycle
        $cardio = $this->cardio ? app(CardioCoach::class)->adapt($this->cardio, $this->program->cycle_week) : null;

        return [
            'id' => $this->id,
            'program_id' => $this->program_id,
            'name' => $this->name,
            'position' => $this->position,
            'image_url' => ImageStorage::url($this->image_path),
            'cardio' => $cardio ? ['key' => $cardio, 'name' => CardioCoach::PROTOCOLS[$cardio]['name']] : null,
            // En pause : seulement le nom, l'app ne doit pas les faire faire
            'lines' => WorkoutLineResource::collection($this->lines->where('paused', false)->values()),
            'paused' => $this->lines->where('paused', true)->map(fn ($line) => $line->exercise->name)->values(),
        ];
    }
}
