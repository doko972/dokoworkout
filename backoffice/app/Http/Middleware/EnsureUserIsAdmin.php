<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Laisse passer uniquement les comptes admin ; les autres reçoivent une erreur 403.
// À placer après 'auth' : un visiteur non connecté est d'abord renvoyé vers la connexion.
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return $next($request);
    }
}
