<?php

namespace App\Http\Requests\Admin;

use App\Models\Skill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation du formulaire skill (création et modification)
class SkillRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'measure' => ['required', Rule::in(array_keys(Skill::MEASURES))],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'measure' => 'mesure',
        ];
    }
}
