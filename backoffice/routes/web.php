<?php

use App\Http\Controllers\Admin\ExerciseController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\SkillLevelController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\WorkoutController;
use App\Http\Controllers\WorkoutExerciseController;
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

    // Programmes du compte connecté et leurs séances (accès contrôlé par ProgramPolicy)
    Route::resource('programs', ProgramController::class)->except('show');
    Route::resource('programs.workouts', WorkoutController::class)->except(['index', 'show'])->scoped();
    Route::resource('programs.workouts.lines', WorkoutExerciseController::class)->except(['index', 'show'])->scoped();
});

// Back-office réservé à l'admin : URL /admin/..., noms de routes admin.*
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('exercises', ExerciseController::class)->except('show');
    Route::resource('skills', SkillController::class)->except('show');
    // Niveaux imbriqués dans leur skill : /admin/skills/{skill}/levels/{level}/edit
    Route::resource('skills.levels', SkillLevelController::class)->except(['index', 'show'])->scoped();
});

require __DIR__.'/auth.php';
