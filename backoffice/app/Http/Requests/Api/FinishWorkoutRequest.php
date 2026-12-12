<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Séance terminée envoyée par l'app Android : durée + séries réalisées
class FinishWorkoutRequest extends FormRequest
{
    // Vérifié AVANT la validation : 403 si la séance n'est pas dans un de mes programmes
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('workout')->program);
    }

    public function rules(): array
    {
        // Seuls les exercices de cette séance sont acceptés
        $exerciseIds = $this->route('workout')->lines()->pluck('exercise_id');

        return [
            'duration_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            // Séance faite hors ligne puis envoyée plus tard : sa vraie date.
            // "tomorrow" car le serveur est en UTC et le téléphone en heure de Paris.
            'performed_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
            'client_id' => ['nullable', 'uuid'],
            'sets' => ['present', 'array'],
            'sets.*.exercise_id' => ['required', 'integer', Rule::in($exerciseIds)],
            'sets.*.set_number' => ['required', 'integer', 'min:1', 'max:255'],
            'sets.*.reps_done' => ['required', 'integer', 'min:0', 'max:1000'],
            'sets.*.load_kg' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'duration_seconds' => 'durée',
            'performed_on' => 'date de la séance',
            'sets' => 'séries',
            'sets.*.exercise_id' => 'exercice',
            'sets.*.set_number' => 'numéro de série',
            'sets.*.reps_done' => 'répétitions',
            'sets.*.load_kg' => 'charge',
        ];
    }

    // Séries prêtes pour le service : load_kg toujours présent (null au poids du corps)
    public function setsData(): array
    {
        return collect($this->validated('sets'))
            ->map(fn ($set) => $set + ['load_kg' => null])
            ->all();
    }
}
