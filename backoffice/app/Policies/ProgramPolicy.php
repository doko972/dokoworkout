<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;

// Règle d'accès : un programme (et ses séances) n'est géré que par son propriétaire.
// Laravel associe cette policy au modèle Program grâce à son nom (ProgramPolicy).
class ProgramPolicy
{
    public function manage(User $user, Program $program): bool
    {
        return $program->user_id === $user->id;
    }
}
