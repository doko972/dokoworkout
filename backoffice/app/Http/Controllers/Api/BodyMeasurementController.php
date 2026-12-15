<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BodyMeasurementRequest;
use App\Models\BodyMeasurement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Suivi du corps dans l'app : poids et mensurations, de la plus ancienne mesure à la plus récente
class BodyMeasurementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $measurements = $request->user()->bodyMeasurements()->orderBy('measured_on')->get();

        return response()->json(['data' => $measurements->map(fn ($measurement) => $this->format($measurement))]);
    }

    // Une mesure par jour : renvoyer la même date remplace la mesure de ce jour-là
    public function store(BodyMeasurementRequest $request): JsonResponse
    {
        $date = $request->validated('measured_on');
        $measurement = $request->user()->bodyMeasurements()->whereDate('measured_on', $date)->first()
            ?? $request->user()->bodyMeasurements()->make(['measured_on' => $date]);

        // Valeur absente = non mesurée ce jour-là (null)
        foreach (BodyMeasurement::VALUES as $key) {
            $measurement->{$key} = $request->validated($key);
        }
        $measurement->save();

        return response()->json(['data' => $this->format($measurement)], $measurement->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, BodyMeasurement $bodyMeasurement): Response
    {
        abort_unless($bodyMeasurement->user_id === $request->user()->id, 403);
        $bodyMeasurement->delete();

        return response()->noContent();
    }

    private function format(BodyMeasurement $measurement): array
    {
        return ['id' => $measurement->id, 'measured_on' => $measurement->measured_on->toDateString()]
            + $measurement->only(BodyMeasurement::VALUES);
    }
}
