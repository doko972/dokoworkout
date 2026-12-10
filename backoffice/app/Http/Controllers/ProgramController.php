<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProgramRequest;
use App\Models\Program;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Programmes du compte connecté. Les séances sont gérées par WorkoutController.
class ProgramController extends Controller
{
    // Uniquement les programmes du compte connecté
    public function index(Request $request): View
    {
        $programs = $request->user()->programs()->withCount('workouts')->orderBy('name')->get();

        return view('programs.index', compact('programs'));
    }

    public function create(): View
    {
        return view('programs.create', ['program' => new Program()]);
    }

    // Après création, on arrive sur la page du programme pour ajouter ses séances
    public function store(ProgramRequest $request): RedirectResponse
    {
        $program = $request->user()->programs()->create($request->validated());

        return redirect()->route('programs.edit', $program)->with('success', 'Programme créé. Ajoute maintenant ses séances.');
    }

    // Page du programme : son formulaire + la liste de ses séances
    public function edit(Program $program): View
    {
        Gate::authorize('manage', $program);   // 403 si ce n'est pas le sien
        $program->load(['workouts' => fn ($query) => $query->withCount('lines')]);

        return view('programs.edit', compact('program'));
    }

    public function update(ProgramRequest $request, Program $program): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $program->update($request->validated());

        return redirect()->route('programs.edit', $program)->with('success', 'Programme modifié.');
    }

    // Supprime aussi ses séances et leurs lignes, sauf si une séance a déjà un historique
    public function destroy(Program $program): RedirectResponse
    {
        Gate::authorize('manage', $program);

        try {
            $program->delete();
        } catch (QueryException) {
            return back()->with('error', "« {$program->name} » a des séances dans l'historique : suppression impossible.");
        }

        return redirect()->route('programs.index')->with('success', 'Programme supprimé.');
    }
}
