<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Forme JSON d'un compte : seuls ces champs sortent de l'API
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'theme' => $this->theme,   // saiyan ou elenath
            'current_program_id' => $this->current_program_id,   // null tant qu'aucun modèle n'est choisi
        ];
    }
}
