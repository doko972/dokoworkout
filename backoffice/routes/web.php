<?php

use App\Http\Controllers\Admin\ExerciseController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Pas de site public : la racine mène au tableau de bord
// (un visiteur non connecté est renvoyé vers la connexion)
Route::redirect('/', '/dashboard');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Back-office réservé à l'admin : URL /admin/..., noms de routes admin.*
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('exercises', ExerciseController::class)->except('show');
});

require __DIR__.'/auth.php';
