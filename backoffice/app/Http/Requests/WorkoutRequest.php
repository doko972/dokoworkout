<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesImage;
use App\Services\CardioCoach;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation d'une séance d'un programme (création et modification)
class WorkoutRequest extends FormRequest
{
    use ValidatesImage;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'integer', 'min:1', 'max:255'],
            // Absent : la séance garde sa valeur (5.0 par défaut)
            'met' => ['sometimes', 'numeric', 'between:1,20'],
            'cardio' => ['nullable', Rule::in(array_keys(CardioCoach::PROTOCOLS))],   // vide = aucun
        ] + $this->imageRules();
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'position' => 'ordre',
            'met' => 'MET',
            'cardio' => 'cardio de fin',
        ];
    }
}
