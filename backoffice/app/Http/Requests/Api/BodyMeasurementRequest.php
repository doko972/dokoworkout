<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

// Mesure du corps envoyée par l'app : une date et au moins une valeur
class BodyMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $atLeastOne = 'required_without_all:weight_kg,waist_cm,chest_cm,arm_cm,thigh_cm';

        return [
            'measured_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
            'weight_kg' => ['nullable', $atLeastOne, 'numeric', 'between:20,300'],
            'waist_cm' => ['nullable', 'numeric', 'between:20,250'],
            'chest_cm' => ['nullable', 'numeric', 'between:20,250'],
            'arm_cm' => ['nullable', 'numeric', 'between:10,100'],
            'thigh_cm' => ['nullable', 'numeric', 'between:10,150'],
        ];
    }

    public function attributes(): array
    {
        return [
            'measured_on' => 'date',
            'weight_kg' => 'poids',
            'waist_cm' => 'tour de taille',
            'chest_cm' => 'poitrine',
            'arm_cm' => 'bras',
            'thigh_cm' => 'cuisse',
        ];
    }

    public function messages(): array
    {
        return ['weight_kg.required_without_all' => 'Indique au moins une valeur (poids ou mensuration).'];
    }
}
