<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

// Programmes personnels du compte connecté (les modèles sont dans ProgramTemplateController)
class ProgramController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProgramResource::collection($request->user()->programs()->where('is_template', false)->inUse()->with('workouts')->orderBy('name')->get());
    }

    // Change la semaine en cours du cycle (semaine manquée, cycle à recommencer...)
    public function updateCycle(Request $request, Program $program): ProgramResource
    {
        Gate::authorize('manage', $program);
        $program->update($request->validate(
            ['cycle_week' => ['required', 'integer', Rule::in(array_keys(Program::CYCLE))]], [], ['cycle_week' => 'semaine du cycle'],
        ));

        return new ProgramResource($program->load('workouts'));
    }
}
