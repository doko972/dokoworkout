<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Tableau de bord : prochaine séance, dernières séances, niveaux des skills
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'nextWorkout' => $this->nextWorkout($user),
            'lastLogs' => $user->workoutLogs()->with('workout')->latest('performed_on')->latest('id')->take(3)->get(),
            'skills' => Skill::with('levels')->orderBy('name')->get(),
            'currentLevels' => $user->skillLevels()->pluck('current_level', 'skill_id'),
        ]);
    }

    // Comme dans la maquette : la séance qui suit, dans l'ordre du programme,
    // la dernière séance réalisée (Tirage -> Poussée -> Jambes -> Tirage...)
    private function nextWorkout(User $user): ?Workout
    {
        $lastLog = $user->workoutLogs()->with('workout.program')->latest('performed_on')->latest('id')->first();
        $program = $lastLog?->workout->program ?? $user->programs()->first();

        if (! $program) {
            return null;
        }

        $workouts = $program->workouts()->withCount('lines')->get();
        if (! $lastLog) {
            return $workouts->first();
        }

        $index = $workouts->search(fn ($workout) => $workout->id === $lastLog->workout_id);

        return $workouts->get(($index + 1) % $workouts->count());
    }
}
