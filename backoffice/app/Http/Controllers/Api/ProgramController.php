<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Programmes personnels du compte connecté (les modèles sont dans ProgramTemplateController)
class ProgramController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProgramResource::collection($request->user()->programs()->where('is_template', false)->inUse()->with('workouts')->orderBy('name')->get());
    }
}
