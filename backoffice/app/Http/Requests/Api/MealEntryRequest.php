<?php

namespace App\Http\Requests\Api;

use App\Models\MealEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Ligne du journal. Ajout : un aliment mangé (quantity_g) et/ou prévu (planned_g), jusqu'à 7 jours à l'avance.
// Modification (PUT) : le repas, la quantité mangée (null = pas encore, 0 = pas mangé) et la quantité prévue.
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
            'planned_g' => ['nullable', 'numeric', 'between:1,5000'],
        ];

        if ($this->isMethod('put')) {
            return $rules + ['quantity_g' => ['present', 'nullable', 'numeric', 'between:0,5000']];
        }

        return $rules + [
            'quantity_g' => ['required_without:planned_g', 'nullable', 'numeric', 'between:1,5000'],
            'eaten_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today +8 days'],   // 7 jours d'avance, +1 pour le décalage horaire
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
            'planned_g' => 'quantité prévue',
            'eaten_on' => 'date',
            'food_id' => 'aliment',
        ];
    }
}
