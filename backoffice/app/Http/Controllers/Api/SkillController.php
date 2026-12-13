<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SkillResource;
use App\Models\Skill;
use App\Models\Workout;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

// Skills du compte connecté : niveau actuel, choix du niveau, test du niveau en cours
class SkillController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $skills = Skill::with('levels')->orderBy('name')->get();

        return SkillResource::collection($this->withTrainedIn($request, $skills));
    }

    // « Je suis à ce niveau » : place le compte sur n'importe quelle marche de l'échelle
    public function updateLevel(Request $request, Skill $skill): SkillResource
    {
        $data = $request->validate([
            'level' => ['required', 'integer', Rule::exists('skill_levels', 'level')->where('skill_id', $skill->id)],
        ], [], ['level' => 'niveau']);

        $request->user()->skillLevels()->updateOrCreate(['skill_id' => $skill->id], ['current_level' => $data['level']]);

        return $this->single($request, $skill);
    }

    // Test du niveau en cours : une valeur (répétitions ou secondes) par série
    public function test(Request $request, Skill $skill, ProgressionService $progression): JsonResponse
    {
        $data = $request->validate([
            'sets' => ['required', 'array', 'min:1', 'max:20'],
            'sets.*' => ['required', 'integer', 'between:0,3600'],
        ], [], ['sets' => 'séries', 'sets.*' => 'valeur']);

        $result = $progression->testSkill($request->user(), $skill, $data['sets']);

        return response()->json([
            'reached' => $result['reached'],
            'text' => $result['text'],
            'data' => $this->single($request, $skill),
        ]);
    }

    // Un skill rechargé avec le niveau à jour du compte
    private function single(Request $request, Skill $skill): SkillResource
    {
        $request->user()->load('skillLevels');

        return new SkillResource($this->withTrainedIn($request, collect([$skill->load('levels')]))->first());
    }

    /**
     * Ajoute à chaque skill la relation trainedIn : les séances du programme actif
     * qui contiennent un exercice relié à ce skill (vide si aucun programme).
     */
    private function withTrainedIn(Request $request, Collection $skills): Collection
    {
        $program = $request->user()->activeProgram();
        $workouts = $program
            ? Workout::where('program_id', $program->id)->orderBy('position')->with('lines.exercise')->get()
            : collect();

        return $skills->each(fn (Skill $skill) => $skill->setRelation('trainedIn', $workouts->filter(
            fn (Workout $workout) => $workout->lines->contains(fn ($line) => (int) $line->exercise->skill_id === $skill->id)
        )->values()));
    }
}
