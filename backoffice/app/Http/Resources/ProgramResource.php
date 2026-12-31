<?php

namespace App\Http\Resources;

use App\Models\Program;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Programme et liste de ses séances (sans le détail des exercices)
class ProgramResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'image_url' => ImageStorage::url($this->image_path),
            // Semaine en cours et description des 6 semaines ; null sans cycle
            'cycle' => $this->cycle_week === null ? null : [
                'week' => $this->cycle_week,
                'weeks' => array_values(Program::CYCLE),
            ],
            'workouts' => $this->workouts->map(fn ($workout) => [
                'id' => $workout->id,
                'name' => $workout->name,
                'position' => $workout->position,
                'image_url' => ImageStorage::url($workout->image_path),
            ]),
        ];
    }
}
