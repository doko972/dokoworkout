<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

// Aliment perso recopié d'une étiquette : valeurs pour 100 g
class FoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'kcal' => ['required', 'numeric', 'between:0,900'],
            'protein_g' => ['required', 'numeric', 'between:0,100'],
            'carbs_g' => ['required', 'numeric', 'between:0,100'],
            'fat_g' => ['required', 'numeric', 'between:0,100'],
            'sugars_g' => ['nullable', 'numeric', 'between:0,100'],
            'fiber_g' => ['nullable', 'numeric', 'between:0,100'],
            'salt_g' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'kcal' => 'calories',
            'protein_g' => 'protéines',
            'carbs_g' => 'glucides',
            'fat_g' => 'lipides',
            'sugars_g' => 'sucres',
            'fiber_g' => 'fibres',
            'salt_g' => 'sel',
        ];
    }
}
