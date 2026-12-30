<?php

namespace App\Http\Requests\Concerns;

use App\Models\Food;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

// Formulaires avec des lignes « aliment choisi par son nom + grammes » : recettes et semaine type
trait PicksFoods
{
    // Aliments autorisés, rangés par nom affiché (rempli par checkFoods)
    private Collection $foods;

    // Retire les lignes où ni l'aliment ni les grammes ne sont remplis
    private function dropEmptyLines(string $field): void
    {
        $this->merge([
            $field => collect($this->input($field))
                ->filter(fn ($line) => is_array($line) && (filled($line['food'] ?? null) || filled($line['quantity_g'] ?? null)))
                ->values()->all(),
        ]);
    }

    // Ajoute une erreur pour chaque nom absent des aliments autorisés
    private function checkFoods(Validator $validator, string $field, Builder $allowed): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $this->foods = $allowed->get()->keyBy(fn (Food $food) => $food->pickerLabel());

        foreach ($this->input($field) as $index => $line) {
            if (! $this->foods->has($line['food'])) {
                $validator->errors()->add("$field.$index.food", "« {$line['food']} » n'est pas dans la liste des aliments.");
            }
        }
    }
}
