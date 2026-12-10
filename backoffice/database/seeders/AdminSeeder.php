<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Crée le compte administrateur à partir du fichier .env,
// pour que le mot de passe ne soit jamais enregistré dans Git.
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => env('ADMIN_NAME', 'Admin'),
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),   // haché automatiquement (cast 'hashed' du modèle)
        ]);

        // role n'est pas dans Fillable : on le force ici, volontairement
        $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
    }
}
