<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Perfs saisies dans l'écran « Mes max » : une charge et un nombre de répétitions par exercice
class SaveMaxesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'maxes' => ['required', 'array', 'min:1'],
            'maxes.*.exercise_id' => ['required', 'integer', 'distinct', Rule::exists('exercises', 'id')->where('type', 'charge')],
            'maxes.*.load_kg' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'maxes.*.reps' => ['required', 'integer', 'between:1,10'],   // 1 = max réel ; 6 à 10 = perf pour l'estimation
        ];
    }

    public function attributes(): array
    {
        return [
            'maxes.*.exercise_id' => 'exercice',
            'maxes.*.load_kg' => 'charge',
            'maxes.*.reps' => 'répétitions',
        ];
    }
}
