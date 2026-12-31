<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BodyMeasurementController;
use App\Http\Controllers\Api\CalendarController;
use App\Http\Controllers\Api\CardioController;
use App\Http\Controllers\Api\ExerciseProgressController;
use App\Http\Controllers\Api\FoodController;
use App\Http\Controllers\Api\MealEntryController;
use App\Http\Controllers\Api\NutritionDayController;
use App\Http\Controllers\Api\NutritionProfileController;
use App\Http\Controllers\Api\NutritionSummaryController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\ProgramTemplateController;
use App\Http\Controllers\Api\RecordController;
use App\Http\Controllers\Api\ShoppingListController;
use App\Http\Controllers\Api\SkillController;
use App\Http\Controllers\Api\UserMaxController;
use App\Http\Controllers\Api\WorkoutController;
use App\Http\Controllers\Api\WorkoutLogController;
use Illuminate\Support\Facades\Route;

// Toutes ces URL commencent par /api

// 6 essais par minute maximum, contre les attaques par force brute
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');

// Routes qui exigent l'en-tête « Authorization: Bearer <jeton> »
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/programs', [ProgramController::class, 'index']);
    Route::put('/programs/{program}/cycle', [ProgramController::class, 'updateCycle']);   // semaine en cours du cycle
    Route::get('/program-templates', [ProgramTemplateController::class, 'index']);
    Route::post('/program-templates/{program}/choose', [ProgramTemplateController::class, 'choose']);
    Route::get('/maxes', [UserMaxController::class, 'index']);
    Route::put('/maxes', [UserMaxController::class, 'update']);
    Route::get('/workouts/next', [WorkoutController::class, 'next']);   // avant {workout}, sinon "next" serait pris pour un id
    Route::get('/workouts/{workout}', [WorkoutController::class, 'show']);
    Route::post('/workouts/{workout}/logs', [WorkoutLogController::class, 'store']);   // séance terminée
    Route::get('/history', [WorkoutLogController::class, 'index']);
    Route::get('/history/{workoutLog}', [WorkoutLogController::class, 'show']);
    Route::get('/skills', [SkillController::class, 'index']);
    Route::put('/skills/{skill}/level', [SkillController::class, 'updateLevel']);   // « Je suis à ce niveau »
    Route::post('/skills/{skill}/test', [SkillController::class, 'test']);           // test du niveau en cours
    Route::get('/records', [RecordController::class, 'index']);
    Route::get('/exercises/{exercise}/progress', ExerciseProgressController::class);   // courbes de progression
    Route::get('/body', [BodyMeasurementController::class, 'index']);                  // suivi du corps
    Route::post('/body', [BodyMeasurementController::class, 'store']);
    Route::delete('/body/{bodyMeasurement}', [BodyMeasurementController::class, 'destroy']);
    Route::get('/calendar', [CalendarController::class, 'index']);                     // jours entraînés
    Route::put('/calendar/goal', [CalendarController::class, 'updateGoal']);           // séances par semaine

    Route::get('/cardio', [CardioController::class, 'index']);                         // coach tapis : protocoles + historique
    Route::post('/cardio', [CardioController::class, 'store']);

    // Nutrition
    Route::get('/nutrition/profile', [NutritionProfileController::class, 'show']);
    Route::put('/nutrition/profile', [NutritionProfileController::class, 'update']);
    Route::get('/nutrition/day', NutritionDayController::class);                        // ?date=2026-12-16 (aujourd'hui par défaut)
    Route::get('/nutrition/summary', NutritionSummaryController::class);                // ?days=14 (7 à 60)
    Route::get('/nutrition/shopping', ShoppingListController::class);                   // ?date=2026-12-28 : liste de courses de cette semaine-là
    Route::get('/foods', [FoodController::class, 'index']);                             // ?q=riz
    Route::get('/foods/favorites', [FoodController::class, 'favorites']);
    Route::get('/foods/recent', [FoodController::class, 'recent']);
    Route::post('/foods', [FoodController::class, 'store']);                            // aliment perso
    Route::put('/foods/{food}', [FoodController::class, 'update']);                     // son aliment perso
    Route::post('/foods/{food}/favorite', [FoodController::class, 'favorite']);
    Route::delete('/foods/{food}/favorite', [FoodController::class, 'unfavorite']);
    Route::post('/meals', [MealEntryController::class, 'store']);
    Route::put('/meals/{mealEntry}', [MealEntryController::class, 'update']);
    Route::delete('/meals/{mealEntry}', [MealEntryController::class, 'destroy']);
});
