<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation d'un niveau de skill (création et modification)
class SkillLevelRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Numéro unique dans ce skill (en modification, on ignore le niveau lui-même)
            'level' => [
                'required', 'integer', 'min:1', 'max:255',
                Rule::unique('skill_levels')
                    ->where('skill_id', $this->route('skill')->id)
                    ->ignore($this->route('level')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'target_sets' => ['required', 'integer', 'min:1', 'max:255'],
            'target_value' => ['required', 'integer', 'min:1', 'max:65535'],
        ];
    }

    public function attributes(): array
    {
        return [
            'level' => 'niveau',
            'name' => 'nom',
            'target_sets' => 'séries',
            'target_value' => 'objectif par série',
        ];
    }
}
