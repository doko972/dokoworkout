<x-app-layout>
    <x-slot name="header">
        <h1>Mes recettes</h1>
        <a class="btn btn--primary" href="{{ route('recipes.create') }}">Nouvelle recette</a>
    </x-slot>

    <div class="stack">
        <section class="card">
            @if ($recipes->isEmpty())
                <p class="text-muted">Aucune recette pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Recette</th>
                                <th>kcal</th>
                                <th>Prot. / Gluc. / Lip.</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recipes as $recipe)
                                <tr>
                                    <td>
                                        {{ $recipe->name }} ({{ $recipe->portion_label }} = {{ $recipe->portion_g }} g)<br>
                                        <span class="text-muted">{{ $recipe->ingredients->map(fn ($food) => $food->name.' '.(float) $food->pivot->quantity_g.' g')->join(' · ') }}</span>
                                    </td>
                                    {{-- Valeurs enregistrées pour 100 g, affichées ici pour la portion entière --}}
                                    <td>{{ round($recipe->kcal * $recipe->portion_g / 100) }}</td>
                                    <td>{{ collect(['protein_g', 'carbs_g', 'fat_g'])->map(fn ($key) => round($recipe->{$key} * $recipe->portion_g / 100))->join(' / ') }} g</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('recipes.edit', $recipe) }}">Modifier</a>
                                        <form method="POST" action="{{ route('recipes.destroy', $recipe) }}"
                                              onsubmit="return confirm('Supprimer cette recette ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="link link--danger" type="submit">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <p class="text-muted">Valeurs pour une portion entière. Dans l'app, cherche la recette par son nom, comme un aliment.</p>
        </section>
    </div>
</x-app-layout>
