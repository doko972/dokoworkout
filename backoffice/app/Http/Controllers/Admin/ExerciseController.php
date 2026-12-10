<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExerciseRequest;
use App\Models\Exercise;
use App\Models\Skill;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// CRUD du catalogue d'exercices (réservé à l'admin, voir routes/web.php)
class ExerciseController extends Controller
{
    public function index(): View
    {
        // Regroupés par groupe musculaire : ['tirage' => [...], 'poussee' => [...], ...]
        $exercisesByGroup = Exercise::with('skill')->orderBy('name')->get()->groupBy('muscle_group');

        return view('admin.exercises.index', compact('exercisesByGroup'));
    }

    public function create(): View
    {
        return view('admin.exercises.create', [
            'exercise' => new Exercise(),
            'skills' => Skill::orderBy('name')->get(),
        ]);
    }

    public function store(ExerciseRequest $request): RedirectResponse
    {
        Exercise::create($request->exerciseData());

        return redirect()->route('admin.exercises.index')->with('success', 'Exercice créé.');
    }

    public function edit(Exercise $exercise): View
    {
        return view('admin.exercises.edit', [
            'exercise' => $exercise,
            'skills' => Skill::orderBy('name')->get(),
        ]);
    }

    public function update(ExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        $exercise->update($request->exerciseData());

        return redirect()->route('admin.exercises.index')->with('success', 'Exercice modifié.');
    }

    public function destroy(Exercise $exercise): RedirectResponse
    {
        try {
            $exercise->delete();
        } catch (QueryException) {
            // Clé étrangère restrictive : l'exercice est utilisé dans un programme ou l'historique
            return back()->with('error', "« {$exercise->name} » est utilisé dans un programme ou l'historique : suppression impossible.");
        }

        return redirect()->route('admin.exercises.index')->with('success', 'Exercice supprimé.');
    }
}
