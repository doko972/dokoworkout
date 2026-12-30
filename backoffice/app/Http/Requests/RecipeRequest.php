<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PicksFoods;
use App\Models\Food;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Recette : un nom, le nom de sa portion et ses ingrédients (aliment choisi par son nom + grammes)
class RecipeRequest extends FormRequest
{
    use PicksFoods;

    public function authorize(): bool
    {
        return true;
    }

    // Les lignes laissées vides sont ignorées
    protected function prepareForValidation(): void
    {
        $this->dropEmptyLines('ingredients');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'portion_label' => ['required', 'string', 'max:40'],
            'ingredients' => ['required', 'array', 'max:30'],
            'ingredients.*.food' => ['required', 'string', 'distinct'],
            'ingredients.*.quantity_g' => ['required', 'numeric', 'between:0.1,5000'],
        ];
    }

    // Chaque nom doit être un aliment du catalogue ou un aliment perso de ce compte, mais pas une recette
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkFoods($validator, 'ingredients', Food::pickableBy($this->user()))];
    }

    // Format attendu par sync() : [id de l'aliment => ['quantity_g' => grammes]]
    public function ingredientsToSync(): array
    {
        return collect($this->validated('ingredients'))
            ->mapWithKeys(fn ($line) => [$this->foods[$line['food']]->id => ['quantity_g' => $line['quantity_g']]])
            ->all();
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'portion_label' => 'nom de la portion',
            'ingredients' => 'ingrédients',
            'ingredients.*.food' => 'aliment',
            'ingredients.*.quantity_g' => 'quantité',
        ];
    }
}
