<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PicksFoods;
use App\Models\Food;
use App\Models\MealEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Menus d'un jour de la semaine type : des lignes repas + aliment ou recette + grammes (aucune = jour vide)
class MealPlanDayRequest extends FormRequest
{
    use PicksFoods;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->dropEmptyLines('lines');
    }

    public function rules(): array
    {
        return [
            'lines' => ['present', 'array', 'max:40'],
            'lines.*.meal' => ['required', Rule::in(MealEntry::MEALS)],
            'lines.*.food' => ['required', 'string'],
            'lines.*.quantity_g' => ['required', 'numeric', 'between:1,5000'],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->checkFoods($validator, 'lines', Food::visibleTo($this->user())),
            // Le même aliment deux fois dans un repas : une seule ligne suffit
            function (Validator $validator) {
                if ($validator->errors()->isEmpty()
                    && collect($this->input('lines'))->duplicates(fn ($line) => $line['meal'].'|'.$line['food'])->isNotEmpty()) {
                    $validator->errors()->add('lines', 'Un aliment est présent deux fois dans le même repas : regroupe-le sur une seule ligne.');
                }
            },
        ];
    }

    // Lignes prêtes à enregistrer pour ce jour
    public function items(int $weekday): array
    {
        return collect($this->validated('lines'))->map(fn ($line) => [
            'weekday' => $weekday,
            'meal' => $line['meal'],
            'food_id' => $this->foods[$line['food']]->id,
            'quantity_g' => $line['quantity_g'],
        ])->all();
    }

    public function attributes(): array
    {
        return [
            'lines.*.meal' => 'repas',
            'lines.*.food' => 'aliment',
            'lines.*.quantity_g' => 'quantité',
        ];
    }
}
