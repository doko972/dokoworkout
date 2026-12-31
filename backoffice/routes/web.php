<?php

use App\Http\Controllers\Admin\ExerciseController;
use App\Http\Controllers\Admin\FoodController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\SkillLevelController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\MealPlanDayController;
use App\Http\Controllers\MealPlanWeekController;
use App\Http\Controllers\NutritionProfileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\WorkoutController;
use App\Http\Controllers\WorkoutExerciseController;
use App\Http\Controllers\WorkoutLogController;
use Illuminate\Support\Facades\Route;

// Pas de site public : la racine mène au tableau de bord
// (un visiteur non connecté est renvoyé vers la connexion)
Route::redirect('/', '/dashboard');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/profile/nutrition', [NutritionProfileController::class, 'update'])->name('profile.nutrition.update');

    // Programmes du compte connecté et leurs séances (accès contrôlé par ProgramPolicy)
    Route::resource('programs', ProgramController::class)->except('show');
    // « Suivre ce programme » : il devient le programme actif utilisé par l'app
    Route::post('programs/{program}/follow', [ProgramController::class, 'follow'])->name('programs.follow');
    // Archiver / restaurer : le programme sort de la liste et de l'app, son historique reste
    Route::post('programs/{program}/archive', [ProgramController::class, 'archive'])->name('programs.archive');
    Route::resource('programs.workouts', WorkoutController::class)->except(['index', 'show'])->scoped();
    Route::resource('programs.workouts.lines', WorkoutExerciseController::class)->except(['index', 'show'])->scoped();

    // Recettes du compte connecté : aliments perso composés d'autres aliments
    Route::resource('recipes', RecipeController::class)->except('show');

    // Semaines types du compte connecté, et les menus d'un jour (1 = lundi ... 7 = dimanche)
    Route::resource('meal-plans', MealPlanController::class)->except('show');
    Route::get('meal-plans/{meal_plan}/days/{weekday}', [MealPlanDayController::class, 'edit'])->name('meal-plans.days.edit')->whereIn('weekday', range(1, 7));
    Route::put('meal-plans/{meal_plan}/days/{weekday}', [MealPlanDayController::class, 'update'])->name('meal-plans.days.update')->whereIn('weekday', range(1, 7));
    // Créer une semaine réelle : aperçu, puis enregistrement des repas prévus
    Route::get('meal-plans/{meal_plan}/week', [MealPlanWeekController::class, 'show'])->name('meal-plans.week.show');
    Route::post('meal-plans/{meal_plan}/week', [MealPlanWeekController::class, 'store'])->name('meal-plans.week.store');

    // Liste de courses : les repas prévus d'une semaine, additionnés par aliment
    Route::get('shopping-list', [ShoppingListController::class, 'show'])->name('shopping-list');

    // Historique des séances réalisées : /history et /history/{workoutLog}
    Route::resource('history', WorkoutLogController::class)->only(['index', 'show'])->parameters(['history' => 'workoutLog']);
});

// Back-office réservé à l'admin : URL /admin/..., noms de routes admin.*
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('exercises', ExerciseController::class)->except('show');
    Route::resource('foods', FoodController::class)->except('show');
    Route::resource('skills', SkillController::class)->except('show');
    // Niveaux imbriqués dans leur skill : /admin/skills/{skill}/levels/{level}/edit
    Route::resource('skills.levels', SkillLevelController::class)->except(['index', 'show'])->scoped();
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    // Thème de l'app Android pour un compte
    Route::put('users/{user}/theme', [UserController::class, 'updateTheme'])->name('users.theme');
    // Désactiver / réactiver un compte (bascule)
    Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
});

require __DIR__.'/auth.php';
