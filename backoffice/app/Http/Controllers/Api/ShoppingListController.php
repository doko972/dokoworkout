<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShoppingList;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Liste de courses de la semaine qui contient la date demandée (aujourd'hui par défaut)
class ShoppingListController extends Controller
{
    public function __invoke(Request $request, ShoppingList $shoppingList): JsonResponse
    {
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $monday = CarbonImmutable::parse($validated['date'] ?? today())->startOfWeek(CarbonImmutable::MONDAY);

        return response()->json(['data' => $shoppingList->forWeek($request->user(), $monday)]);
    }
}
