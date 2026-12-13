<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProgramRequest;
use App\Models\Program;
use App\Services\ImageStorage;
use App\Services\ProgramTemplateService;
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
        $all = $request->user()->programs()->withCount('workouts')->orderBy('name')->get();
        // partition : [programmes en service, programmes archivés]
        [$programs, $archived] = $all->partition(fn (Program $program) => $program->archived_at === null);
        $activeId = $request->user()->activeProgram()?->id;   // programme utilisé par l'app

        return view('programs.index', compact('programs', 'archived', 'activeId'));
    }

    public function create(): View
    {
        return view('programs.create', ['program' => new Program()]);
    }

    // Après création, on arrive sur la page du programme pour ajouter ses séances
    public function store(ProgramRequest $request, ImageStorage $images): RedirectResponse
    {
        $program = $request->user()->programs()->create($request->fields() + [
            'image_path' => $images->pathFrom($request, null, 'programs'),
        ]);

        return redirect()->route('programs.edit', $program)->with('success', 'Programme créé. Ajoute maintenant ses séances.');
    }

    // Page du programme : son formulaire + la liste de ses séances
    public function edit(Program $program): View
    {
        Gate::authorize('manage', $program);   // 403 si ce n'est pas le sien
        $program->load(['workouts' => fn ($query) => $query->withCount('lines')]);

        return view('programs.edit', compact('program'));
    }

    public function update(ProgramRequest $request, Program $program, ImageStorage $images): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $oldPath = $program->image_path;
        $program->update($request->fields() + [
            'image_path' => $images->pathFrom($request, $oldPath, 'programs'),
        ]);
        $images->deleteIfUnused($oldPath);

        return redirect()->route('programs.edit', $program)->with('success', 'Programme modifié.');
    }

    // Fait de ce programme le programme actif (celui de l'app).
    // Un modèle est d'abord copié, comme dans l'app : la progression modifie les charges du programme
    // suivi, et le modèle doit rester intact pour les autres comptes.
    public function follow(Request $request, Program $program, ProgramTemplateService $templates): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $user = $request->user();

        if ($program->is_template) {
            $copy = $templates->choose($user, $program);

            return redirect()->route('programs.index')
                ->with('success', "Copie de « {$copy->name} » créée : c'est ton programme actif. Vérifie tes max dans l'app.");
        }

        $user->current_program_id = $program->id;   // pas fillable : modifié ici volontairement
        $user->save();

        return redirect()->route('programs.index')->with('success', "Tu suis maintenant « {$program->name} ».");
    }

    // Archive le programme, ou le restaure s'il l'était déjà.
    // Archiver le programme actif le retire de l'app : elle prend alors le premier programme perso restant.
    public function archive(Request $request, Program $program): RedirectResponse
    {
        Gate::authorize('manage', $program);

        if ($program->archived_at) {
            $program->forceFill(['archived_at' => null])->save();

            return redirect()->route('programs.index')->with('success', "« {$program->name} » est restauré.");
        }

        $program->forceFill(['archived_at' => now()])->save();
        $user = $request->user();
        if ((int) $user->current_program_id === $program->id) {
            $user->current_program_id = null;
            $user->save();
        }

        return redirect()->route('programs.index')->with('success', "« {$program->name} » est archivé. Son historique est gardé.");
    }

    // Supprime aussi ses séances et leurs lignes, sauf si une séance a déjà un historique
    // Les images de ses séances sont supprimées aussi, si plus rien ne les utilise
    public function destroy(Program $program, ImageStorage $images): RedirectResponse
    {
        Gate::authorize('manage', $program);
        $paths = $program->workouts()->pluck('image_path')->push($program->image_path)->filter()->unique();

        try {
            $program->delete();
            $paths->each(fn ($path) => $images->deleteIfUnused($path));
        } catch (QueryException) {
            return back()->with('error', "« {$program->name} » a des séances dans l'historique : suppression impossible. Archive-le plutôt.");
        }

        return redirect()->route('programs.index')->with('success', 'Programme supprimé.');
    }
}
