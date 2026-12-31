<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CardioRequest;
use App\Models\CardioLog;
use App\Services\CardioCoach;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Coach tapis : protocoles de la semaine et historique cardio du compte connecté
class CardioController extends Controller
{
    public function index(Request $request, CardioCoach $coach): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'protocols' => $coach->protocols($user->activeProgram()?->cycle_week),
            // 20 plus récents
            'logs' => $user->cardioLogs()->latest('performed_on')->latest('id')->take(20)->get()
                ->map(fn (CardioLog $log) => $this->format($log)),
        ]]);
    }

    // Même client_id : déjà reçu, on répond OK sans créer de doublon
    public function store(CardioRequest $request): JsonResponse
    {
        $log = $request->user()->cardioLogs()->firstOrCreate(
            $request->safe()->only('client_id'),
            $request->safe()->except('client_id'),
        );

        return response()->json(['data' => $this->format($log)], $log->wasRecentlyCreated ? 201 : 200);
    }

    private function format(CardioLog $log): array
    {
        return [
            'id' => $log->id,
            'name' => $log->name(),
            'performed_on' => $log->performed_on->toDateString(),
            'duration_seconds' => $log->duration_seconds,
        ];
    }
}
