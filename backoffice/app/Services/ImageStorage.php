<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Images du catalogue, rangées sur le disque « public » (storage/app/public/<dossier>).
// Un programme modèle copié partage ses fichiers avec ses copies : on ne supprime
// donc un fichier que lorsque plus aucune ligne ne l'utilise.
class ImageStorage
{
    private const TABLES = ['exercises', 'skills', 'workouts', 'programs'];

    // Adresse complète de l'image pour l'API (null si pas d'image). asset() reprend
    // l'adresse utilisée par l'appelant : l'IP du PC quand c'est le téléphone.
    public static function url(?string $path): ?string
    {
        return $path === null ? null : asset('storage/'.$path);
    }

    // Chemin à enregistrer après le formulaire : nouveau fichier, aucun (case cochée) ou inchangé
    public function pathFrom(Request $request, ?string $currentPath, string $folder): ?string
    {
        if ($request->hasFile('image')) {
            return $request->file('image')->store($folder, 'public');
        }

        if ($request->boolean('remove_image')) {
            return null;
        }

        return $currentPath;
    }

    // À appeler après l'enregistrement ou la suppression de la ligne
    public function deleteIfUnused(?string $path): void
    {
        if ($path === null) {
            return;
        }

        foreach (self::TABLES as $table) {
            if (DB::table($table)->where('image_path', $path)->exists()) {
                return;
            }
        }

        Storage::disk('public')->delete($path);
    }
}
