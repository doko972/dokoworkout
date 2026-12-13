<?php

namespace App\Http\Requests\Concerns;

// Règles du champ « Image » partagées par les formulaires exercice, skill, programme et séance
trait ValidatesImage
{
    // $maxMb : taille max du fichier en Mo (2 par défaut, 5 pour les exercices)
    // $animated : accepte aussi le gif (images animées des exercices)
    protected function imageRules(int $maxMb = 2, bool $animated = false): array
    {
        $types = $animated ? 'jpg,jpeg,png,webp,gif' : 'jpg,jpeg,png,webp';

        return [
            'image' => ['nullable', 'image', 'mimes:'.$types, 'max:'.($maxMb * 1024)],   // en Ko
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
