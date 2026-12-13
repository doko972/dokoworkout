<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Connexion de l'app Android par jeton Sanctum
class AuthController extends Controller
{
    // Vérifie e-mail + mot de passe, puis crée un jeton pour cet appareil
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->isDisabled()) {
            throw ValidationException::withMessages(['email' => 'Ce compte est désactivé.']);
        }

        return response()->json([
            'token' => $user->createToken($request->device_name)->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    // Crée un compte (rôle user par défaut, role n'est pas fillable) et le connecte aussitôt
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->only('name', 'email', 'password'));   // mot de passe haché par le cast 'hashed'
        $user->refresh();   // relit la ligne pour récupérer le rôle 'user' mis par défaut par MySQL

        event(new Registered($user));

        return response()->json([
            'token' => $user->createToken($request->device_name)->plainTextToken,
            'user' => new UserResource($user),
        ], 201);
    }

    // Le compte à qui appartient le jeton envoyé
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    // Supprime uniquement le jeton utilisé (les autres appareils restent connectés)
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
