<?php

namespace App\Http\Requests\Concerns;

// Règles du champ « Image » partagées par les formulaires exercice, skill, programme et séance
trait ValidatesImage
{
    protected function imageRules(): array
    {
        return [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],   // 2 Mo
            'remove_image' => ['boolean'],
        ];
    }

    // Les données à enregistrer, sans le fichier ni la case « Supprimer l'image »
    // (le chemin image_path est calculé par ImageStorage)
    public function fields(): array
    {
        return $this->safe()->except(['image', 'remove_image']);
    }
}
