<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NutritionSummary;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Bilan nutrition : une ligne par jour et les constats, jusqu'à aujourd'hui (ou ?to=)
class NutritionSummaryController extends Controller
{
    public function __invoke(Request $request, NutritionSummary $summary): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'between:7,60'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return response()->json(['data' => $summary->build(
            $request->user(),
            Carbon::parse($validated['to'] ?? today()),
            (int) ($validated['days'] ?? 14),
        )]);
    }
}
