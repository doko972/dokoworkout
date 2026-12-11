<?php

namespace App\Http\Requests;

use App\Models\Exercise;
use App\Models\WorkoutExercise;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation d'une ligne de séance. Les champs de charge ne sont demandés que
// pour un exercice à charge ; au poids du corps, l'objectif vient du skill.
class WorkoutExerciseRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'exercise_id' => ['required', 'exists:exercises,id'],
            'position' => ['required', 'integer', 'min:1', 'max:255'],
            'rest_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
        ];

        if ($this->isLoadExercise()) {
            $rules += [
                'sets' => ['required', 'integer', 'min:1', 'max:255'],
                'reps' => ['required', 'integer', 'min:1', 'max:1000'],
                'load_kg' => ['required', 'numeric', 'min:0', 'max:9999.99'],
                'percent_of_max' => ['nullable', 'numeric', 'min:1', 'max:100'],   // utile dans un programme modèle
                'increment_type' => ['required', Rule::in(array_keys(WorkoutExercise::INCREMENT_TYPES))],
                'increment_value' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'exercise_id' => 'exercice',
            'position' => 'ordre',
            'rest_seconds' => 'repos',
            'sets' => 'séries',
            'reps' => 'répétitions',
            'load_kg' => 'charge',
            'percent_of_max' => '% du max',
            'increment_type' => "type d'incrément",
            'increment_value' => 'incrément',
        ];
    }

    // Données prêtes à enregistrer : champs de charge vidés au poids du corps
    public function lineData(): array
    {
        return $this->validated() + [
            'sets' => null,
            'reps' => null,
            'load_kg' => null,
            'percent_of_max' => null,
            'increment_type' => null,
            'increment_value' => null,
        ];
    }

    private function isLoadExercise(): bool
    {
        return Exercise::whereKey($this->input('exercise_id'))->value('type') === 'charge';
    }
}
