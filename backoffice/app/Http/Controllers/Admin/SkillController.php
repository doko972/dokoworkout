<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillRequest;
use App\Models\Skill;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// CRUD des skills (réservé à l'admin). Les niveaux sont gérés par SkillLevelController.
class SkillController extends Controller
{
    public function index(): View
    {
        $skills = Skill::withCount('levels')->orderBy('name')->get();

        return view('admin.skills.index', compact('skills'));
    }

    public function create(): View
    {
        return view('admin.skills.create', ['skill' => new Skill()]);
    }

    // Après création, on arrive sur la page du skill pour ajouter ses niveaux
    public function store(SkillRequest $request, ImageStorage $images): RedirectResponse
    {
        $skill = Skill::create($request->fields() + [
            'image_path' => $images->pathFrom($request, null, 'skills'),
        ]);

        return redirect()->route('admin.skills.edit', $skill)->with('success', 'Skill créé. Ajoute maintenant ses niveaux.');
    }

    // Page du skill : son formulaire + la liste de ses niveaux
    public function edit(Skill $skill): View
    {
        $skill->load('levels');

        return view('admin.skills.edit', compact('skill'));
    }

    public function update(SkillRequest $request, Skill $skill, ImageStorage $images): RedirectResponse
    {
        $oldPath = $skill->image_path;
        $skill->update($request->fields() + [
            'image_path' => $images->pathFrom($request, $oldPath, 'skills'),
        ]);
        $images->deleteIfUnused($oldPath);

        return redirect()->route('admin.skills.edit', $skill)->with('success', 'Skill modifié.');
    }

    // Supprime aussi ses niveaux et les niveaux atteints par les comptes ;
    // les exercices liés restent, sans skill (voir les migrations).
    public function destroy(Skill $skill, ImageStorage $images): RedirectResponse
    {
        $skill->delete();
        $images->deleteIfUnused($skill->image_path);

        return redirect()->route('admin.skills.index')->with('success', 'Skill supprimé.');
    }
}
