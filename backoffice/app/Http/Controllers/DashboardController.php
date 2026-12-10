<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Tableau de bord : prochaine séance, dernières séances, niveaux des skills
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'nextWorkout' => $user->nextWorkout()?->loadCount('lines'),
            'lastLogs' => $user->workoutLogs()->with('workout')->latest('performed_on')->latest('id')->take(3)->get(),
            'skills' => Skill::with('levels')->orderBy('name')->get(),
            'currentLevels' => $user->skillLevels()->pluck('current_level', 'skill_id'),
        ]);
    }
}
