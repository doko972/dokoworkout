<?php

namespace App\Http\Resources;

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
            'workouts' => $this->workouts->map(fn ($workout) => [
                'id' => $workout->id,
                'name' => $workout->name,
                'position' => $workout->position,
            ]),
        ];
    }
}
