<?php

namespace App\Http\Resources;

use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Skill, son échelle de niveaux et le niveau actuel du compte connecté (1 par défaut)
class SkillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'measure' => $this->measure,
            'image_url' => ImageStorage::url($this->image_path),
            'current_level' => $request->user()->skillLevels->firstWhere('skill_id', $this->id)?->current_level ?? 1,
            'levels' => $this->levels->map(fn ($level) => [
                'level' => $level->level,
                'name' => $level->name,
                'target_sets' => $level->target_sets,
                'target_value' => $level->target_value,
            ]),
        ];
    }
}
