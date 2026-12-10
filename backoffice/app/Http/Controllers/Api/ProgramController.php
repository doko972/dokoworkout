<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Programmes du compte connecté
class ProgramController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProgramResource::collection($request->user()->programs()->with('workouts')->orderBy('name')->get());
    }
}
