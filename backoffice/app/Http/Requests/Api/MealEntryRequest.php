<?php

namespace App\Http\Requests\Api;

use App\Models\MealEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Ligne du journal : à l'ajout tous les champs ; à la modification (PUT), seulement le repas et la quantité
class MealEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'meal' => ['required', Rule::in(MealEntry::MEALS)],
            'quantity_g' => ['required', 'numeric', 'between:1,5000'],
        ];

        if ($this->isMethod('put')) {
            return $rules;
        }

        return $rules + [
            'eaten_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
            // Un aliment CIQUAL ou un aliment perso de ce compte
            'food_id' => ['required', 'integer', Rule::exists('foods', 'id')->where(
                fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $this->user()->id)
            )],
            'client_id' => ['nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'meal' => 'repas',
            'quantity_g' => 'quantité',
            'eaten_on' => 'date',
            'food_id' => 'aliment',
        ];
    }
}
