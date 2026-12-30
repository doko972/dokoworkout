<?php

namespace App\Http\Requests;

use App\Models\Food;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

// Recette : un nom, le nom de sa portion et ses ingrédients (aliment choisi par son nom + grammes)
class RecipeRequest extends FormRequest
{
    // Aliments trouvés, rangés par nom affiché (rempli après la validation des champs)
    private Collection $foods;

    public function authorize(): bool
    {
        return true;
    }

    // Les lignes laissées vides sont ignorées
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ingredients' => collect($this->input('ingredients'))
                ->filter(fn ($line) => is_array($line) && (filled($line['food'] ?? null) || filled($line['quantity_g'] ?? null)))
                ->values()->all(),
        ]);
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
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->foods = Food::pickableBy($this->user())->get()->keyBy(fn (Food $food) => $food->pickerLabel());

            foreach ($this->input('ingredients') as $index => $line) {
                if (! $this->foods->has($line['food'])) {
                    $validator->errors()->add("ingredients.$index.food", "« {$line['food']} » n'est pas dans la liste des aliments.");
                }
            }
        }];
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
