<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ImageStorage;
use App\Services\PerformanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Records du compte connecté, un par exercice déjà fait (écran Profil de l'app)
class RecordController extends Controller
{
    public function index(Request $request, PerformanceService $performance): JsonResponse
    {
        $records = $performance->records($request->user())->map(fn ($record) => [
            'exercise' => [
                'id' => $record['exercise']->id,
                'name' => $record['exercise']->name,
                'type' => $record['exercise']->type,
                'image_url' => ImageStorage::url($record['exercise']->image_path),
            ],
            'load_kg' => $record['load_kg'],
            'reps' => $record['reps'],
            'measure' => $record['exercise']->skill?->measure ?? 'reps',   // reps ou seconds (gainage...)
            'performed_on' => $record['performed_on'],
        ]);

        return response()->json(['data' => $records]);
    }
}
