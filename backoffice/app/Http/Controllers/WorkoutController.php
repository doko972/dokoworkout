<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutRequest;
use App\Models\Program;
use App\Models\Workout;
use App\Services\ImageStorage;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Séances d'un programme (URL /programs/{program}/workouts/...).
// L'accès est contrôlé sur le programme parent ; ->scoped() dans les routes
// garantit que la séance appartient bien à ce programme (sinon 404).
class WorkoutController extends Controller
{
    public function create(Program $program): View
    {
        Gate::authorize('manage', $program);
        // Ordre proposé : après la dernière séance
        $workout = new Workout(['position' => $program->workouts()->max('position') + 1]);

        return view('workouts.create', compact('program', 'workout'));
    }

    public function store(WorkoutRequest $request, Program $program, ImageStorage $images): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $program->workouts()->create($request->fields() + [
            'image_path' => $images->pathFrom($request, null, 'workouts'),
        ]);

        return redirect()->route('programs.edit', $program)->with('success', 'Séance ajoutée.');
    }

    public function edit(Program $program, Workout $workout): View
    {
        Gate::authorize('manage', $program);
        $workout->load('lines.exercise');

        return view('workouts.edit', compact('program', 'workout'));
    }

    public function update(WorkoutRequest $request, Program $program, Workout $workout, ImageStorage $images): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $oldPath = $workout->image_path;
        $workout->update($request->fields() + [
            'image_path' => $images->pathFrom($request, $oldPath, 'workouts'),
        ]);
        $images->deleteIfUnused($oldPath);

        return redirect()->route('programs.edit', $program)->with('success', 'Séance modifiée.');
    }

    public function destroy(Program $program, Workout $workout, ImageStorage $images): RedirectResponse
    {
        Gate::authorize('manage', $program);

        try {
            $workout->delete();
            $images->deleteIfUnused($workout->image_path);
        } catch (QueryException) {
            return back()->with('error', "« {$workout->name} » est dans l'historique : suppression impossible.");
        }

        return redirect()->route('programs.edit', $program)->with('success', 'Séance supprimée.');
    }
}
