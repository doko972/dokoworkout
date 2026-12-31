<?php

namespace App\Http\Requests;

use App\Models\Exercise;
use App\Models\WorkoutExercise;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation d'une ligne de séance. Les champs de charge ne sont demandés que
// pour un exercice à charge ; sans charge, séries et répétitions suffisent ;
// au poids du corps, l'objectif vient du skill.
class WorkoutExerciseRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'exercise_id' => ['required', 'exists:exercises,id'],
            'position' => ['required', 'integer', 'min:1', 'max:255'],
            'rest_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
            'paused' => ['boolean'],
            'superset_with_next' => ['boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ];

        $type = Exercise::whereKey($this->input('exercise_id'))->value('type');

        if ($type === 'charge' || $type === 'libre') {
            $rules += [
                'sets' => ['required', 'integer', 'min:1', 'max:255'],
                'reps' => ['required', 'integer', 'min:1', 'max:1000'],   // ou secondes, selon l'exercice
                'per_side' => ['boolean'],
            ];
        }

        if ($type === 'charge') {
            $rules += [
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
            'note' => 'consigne',
            'percent_of_max' => '% du max',
            'increment_type' => "type d'incrément",
            'increment_value' => 'incrément',
        ];
    }

    // Données prêtes à enregistrer : les champs que le type d'exercice n'utilise pas sont vidés,
    // et une case non cochée (absente du formulaire) vaut false
    public function lineData(): array
    {
        return $this->validated() + [
            'sets' => null,
            'reps' => null,
            'per_side' => false,
            'load_kg' => null,
            'percent_of_max' => null,
            'increment_type' => null,
            'increment_value' => null,
            'superset_with_next' => false,
            'paused' => false,
        ];
    }
}
