<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FoodRequest;
use App\Models\Food;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Catalogue commun des aliments (CIQUAL + ajouts de l'admin). Les aliments perso des comptes n'y sont pas.
class FoodController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $foods = Food::whereNull('user_id')
            ->when($search !== '', function ($query) use ($search) {
                foreach (preg_split('/\s+/', $search) as $word) {
                    $query->where('name', 'like', '%'.$word.'%');
                }
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();   // garde ?q= dans les liens de pagination

        return view('admin.foods.index', compact('foods', 'search'));
    }

    public function create(): View
    {
        return view('admin.foods.create', ['food' => new Food()]);
    }

    public function store(FoodRequest $request): RedirectResponse
    {
        Food::create($request->validated());

        return redirect()->route('admin.foods.index')->with('success', 'Aliment créé.');
    }

    public function edit(Food $food): View
    {
        abort_if($food->user_id !== null, 404);   // aliment perso d'un compte : pas dans le catalogue

        return view('admin.foods.edit', compact('food'));
    }

    public function update(FoodRequest $request, Food $food): RedirectResponse
    {
        abort_if($food->user_id !== null, 404);
        $food->update($request->validated());

        return redirect()->route('admin.foods.index')->with('success', 'Aliment modifié.');
    }

    public function destroy(Food $food): RedirectResponse
    {
        abort_if($food->user_id !== null, 404);

        try {
            $food->delete();
        } catch (QueryException) {
            // Clé étrangère restrictive : l'aliment est dans le journal, une recette ou une semaine type d'un compte
            return back()->with('error', "« {$food->name} » est utilisé dans un journal des repas, une recette ou une semaine type : suppression impossible.");
        }

        return redirect()->route('admin.foods.index')->with('success', 'Aliment supprimé.');
    }
}
