<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesImage;
use App\Models\Exercise;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation du formulaire exercice (création et modification)
class ExerciseRequest extends FormRequest
{
    use ValidatesImage;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'muscle_group' => ['required', Rule::in(array_keys(Exercise::MUSCLE_GROUPS))],
            'type' => ['required', Rule::in(array_keys(Exercise::TYPES))],
            // Poids du corps : skill obligatoire. Charge : le skill est ignoré.
            'skill_id' => ['exclude_if:type,charge', 'required', 'exists:skills,id'],
        ] + $this->imageRules(Exercise::IMAGE_MAX_MB, animated: true);
    }

    // Noms des champs dans les messages d'erreur ("Le champ groupe musculaire est obligatoire.")
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'muscle_group' => 'groupe musculaire',
            'skill_id' => 'skill',
        ];
    }

    // Données prêtes à enregistrer : skill vidé pour un exercice à charge
    public function exerciseData(): array
    {
        return $this->fields() + ['skill_id' => null];
    }
}
