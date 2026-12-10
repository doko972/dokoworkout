<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutExerciseRequest;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Exercices d'une séance (URL /programs/{program}/workouts/{workout}/lines/...).
// Accès contrôlé sur le programme ; ->scoped() vérifie la chaîne programme > séance > ligne.
class WorkoutExerciseController extends Controller
{
    public function create(Program $program, Workout $workout): View
    {
        Gate::authorize('manage', $program);
        // Ordre proposé : après le dernier exercice
        $line = new WorkoutExercise(['position' => $workout->lines()->max('position') + 1]);

        return view('lines.create', $this->formData($program, $workout, $line));
    }

    public function store(WorkoutExerciseRequest $request, Program $program, Workout $workout): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $workout->lines()->create($request->lineData());

        return redirect()->route('programs.workouts.edit', [$program, $workout])->with('success', 'Exercice ajouté à la séance.');
    }

    public function edit(Program $program, Workout $workout, WorkoutExercise $line): View
    {
        Gate::authorize('manage', $program);

        return view('lines.edit', $this->formData($program, $workout, $line));
    }

    public function update(WorkoutExerciseRequest $request, Program $program, Workout $workout, WorkoutExercise $line): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $line->update($request->lineData());

        return redirect()->route('programs.workouts.edit', [$program, $workout])->with('success', 'Exercice modifié.');
    }

    public function destroy(Program $program, Workout $workout, WorkoutExercise $line): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $line->delete();

        return redirect()->route('programs.workouts.edit', [$program, $workout])->with('success', 'Exercice retiré de la séance.');
    }

    // Variables communes aux formulaires : la liste d'exercices, regroupée par groupe musculaire
    private function formData(Program $program, Workout $workout, WorkoutExercise $line): array
    {
        $exercises = Exercise::orderBy('name')->get();

        return [
            'program' => $program,
            'workout' => $workout,
            'line' => $line,
            'exercisesByGroup' => $exercises->groupBy('muscle_group'),
            'exerciseTypes' => $exercises->pluck('type', 'id'),   // pour Alpine.js : id => type
        ];
    }
}
