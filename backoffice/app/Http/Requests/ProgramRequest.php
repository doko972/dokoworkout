<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesImage;
use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validation du formulaire programme (création et modification)
class ProgramRequest extends FormRequest
{
    use ValidatesImage;

    public function rules(): array
    {
        $rules = ['name' => ['required', 'string', 'max:255']] + $this->imageRules();

        // Seul un admin peut faire d'un programme un modèle proposé dans l'app
        if ($this->user()->isAdmin()) {
            $rules['is_template'] = ['boolean'];
        }

        $rules['cycle_week'] = ['nullable', 'integer', Rule::in(array_keys(Program::CYCLE))];   // vide = pas de cycle

        return $rules;
    }

    // Case non cochée = champ absent du formulaire : on le transforme en false
    protected function prepareForValidation(): void
    {
        if ($this->user()->isAdmin()) {
            $this->merge(['is_template' => $this->boolean('is_template')]);
        }
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'is_template' => 'programme modèle', 'cycle_week' => 'semaine du cycle'];
    }
}
