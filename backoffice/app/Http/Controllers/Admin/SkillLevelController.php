<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillLevelRequest;
use App\Models\Skill;
use App\Models\SkillLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Niveaux d'un skill (URL /admin/skills/{skill}/levels/...).
// Grâce à ->scoped() dans les routes, un niveau d'un autre skill renvoie une 404.
class SkillLevelController extends Controller
{
    public function create(Skill $skill): View
    {
        // Numéro proposé : le niveau suivant le plus haut existant
        $level = new SkillLevel(['level' => $skill->levels()->max('level') + 1]);

        return view('admin.levels.create', compact('skill', 'level'));
    }

    public function store(SkillLevelRequest $request, Skill $skill): RedirectResponse
    {
        $skill->levels()->create($request->validated());

        return redirect()->route('admin.skills.edit', $skill)->with('success', 'Niveau ajouté.');
    }

    public function edit(Skill $skill, SkillLevel $level): View
    {
        return view('admin.levels.edit', compact('skill', 'level'));
    }

    public function update(SkillLevelRequest $request, Skill $skill, SkillLevel $level): RedirectResponse
    {
        $level->update($request->validated());

        return redirect()->route('admin.skills.edit', $skill)->with('success', 'Niveau modifié.');
    }

    public function destroy(Skill $skill, SkillLevel $level): RedirectResponse
    {
        $level->delete();

        return redirect()->route('admin.skills.edit', $skill)->with('success', 'Niveau supprimé.');
    }
}
