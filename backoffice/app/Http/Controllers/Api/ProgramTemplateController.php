<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use App\Models\Program;
use App\Services\ProgramTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Programmes modèles proposés dans l'app (Reprise, Sèche, Volume)
class ProgramTemplateController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProgramResource::collection(Program::templates()->with('workouts')->orderBy('name')->get());
    }

    // Choisir un modèle : l'utilisateur en reçoit une copie, qui devient son programme actif
    public function choose(Request $request, Program $program, ProgramTemplateService $service): JsonResponse
    {
        abort_unless($program->is_template, 404);

        $copy = $service->choose($request->user(), $program);

        return (new ProgramResource($copy->load('workouts')))->response()->setStatusCode(201);
    }
}
