<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealPlanWeekRequest;
use App\Services\ShoppingList;
use Illuminate\View\View;

// Liste de courses de cette semaine ou de la suivante, à imprimer (les cases à cocher sont dans l'app)
class ShoppingListController extends Controller
{
    public function show(MealPlanWeekRequest $request, ShoppingList $shoppingList): View
    {
        return view('shopping-list', [
            'weeks' => MealPlanWeekRequest::weeks(),
            'list' => $shoppingList->forWeek($request->user(), $request->monday()),
        ]);
    }
}
