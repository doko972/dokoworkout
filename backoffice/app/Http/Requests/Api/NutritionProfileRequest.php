<?php

namespace App\Http\Requests\Api;

use App\Models\NutritionProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Profil nutrition envoyé par l'app ou le formulaire du Profil (tous les champs, à la création comme à la modification)
class NutritionProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Calculs prévus pour un adulte
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:-18 years', 'after:1900-01-01'],
            'sex' => ['required', Rule::in(array_keys(NutritionProfile::SEXES))],
            'height_cm' => ['required', 'integer', 'between:120,230'],
            'activity_level' => ['required', Rule::in(array_keys(NutritionProfile::ACTIVITY_LEVELS))],
            'goal' => ['required', Rule::in(array_keys(NutritionProfile::GOALS))],
        ];
    }

    public function attributes(): array
    {
        return [
            'birth_date' => 'date de naissance',
            'sex' => 'sexe',
            'height_cm' => 'taille',
            'activity_level' => 'activité',
            'goal' => 'objectif',
        ];
    }

    public function messages(): array
    {
        return ['birth_date.before_or_equal' => 'Les calculs sont prévus pour un adulte (18 ans ou plus).'];
    }
}
