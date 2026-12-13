<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

// Comptes (réservé à l'admin) : liste, désactivation
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::withCount(['programs', 'workoutLogs'])
            ->withMax('workoutLogs', 'performed_on')   // date de la dernière séance
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users'));
    }

    // Désactive un compte actif, réactive un compte désactivé. Ses données ne bougent pas.
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Tu ne peux pas désactiver ton propre compte.');
        }

        if ($user->isDisabled()) {
            $user->disabled_at = null;   // pas fillable : affectation directe
            $user->save();

            return back()->with('success', "Le compte de {$user->name} est réactivé.");
        }

        DB::transaction(function () use ($user) {
            $user->disabled_at = now();
            $user->setRememberToken(Str::random(60));   // invalide « Se souvenir de moi »
            $user->save();
            $user->tokens()->delete();                                   // déconnecte l'app Android
            DB::table('sessions')->where('user_id', $user->id)->delete(); // déconnecte le navigateur
        });

        return back()->with('success', "Le compte de {$user->name} est désactivé.");
    }
}
