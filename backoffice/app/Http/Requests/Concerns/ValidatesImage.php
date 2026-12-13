<?php

namespace App\Http\Requests\Concerns;

// Règles du champ « Image » partagées par les formulaires exercice, skill, programme et séance
trait ValidatesImage
{
    // $maxMb : taille max du fichier en Mo (2 par défaut, 5 pour les exercices)
    protected function imageRules(int $maxMb = 2): array
    {
        return [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.($maxMb * 1024)],   // en Ko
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
