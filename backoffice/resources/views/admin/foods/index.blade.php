<x-app-layout>
    <x-slot name="header">
        <h1>Aliments</h1>
        <a class="btn btn--primary" href="{{ route('admin.foods.create') }}">Nouvel aliment</a>
    </x-slot>

    <div class="stack">
        <section class="card">
            <form class="form__row" method="GET" action="{{ route('admin.foods.index') }}">
                <div class="form__field form__field--grow">
                    <x-input-label for="q" value="Rechercher (tous les mots)" />
                    <x-text-input id="q" type="search" name="q" :value="$search" placeholder="riz cuit" />
                </div>
                <div class="form__actions">
                    <x-primary-button>Rechercher</x-primary-button>
                </div>
            </form>

            @if ($foods->isEmpty())
                <p class="text-muted">Aucun aliment.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Groupe</th>
                                <th>kcal</th>
                                <th>Prot.</th>
                                <th>Gluc.</th>
                                <th>Lip.</th>
                                <th>Portion</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($foods as $food)
                                <tr>
                                    <td>{{ $food->name }} @if ($food->ciqual_code)<span class="text-muted">· CIQUAL</span>@endif</td>
                                    <td>{{ $food->food_group ?? '—' }}</td>
                                    <td>{{ $food->kcal ?? '—' }}</td>
                                    <td>{{ $food->protein_g ?? '—' }}</td>
                                    <td>{{ $food->carbs_g ?? '—' }}</td>
                                    <td>{{ $food->fat_g ?? '—' }}</td>
                                    <td>{{ $food->portion_label ? $food->portion_label.' = '.$food->portion_g.' g' : '—' }}</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('admin.foods.edit', $food) }}">Modifier</a>
                                        <form method="POST" action="{{ route('admin.foods.destroy', $food) }}"
                                              onsubmit="return confirm('Supprimer « {{ $food->name }} » ?')">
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

                {{ $foods->links('partials.pagination') }}
            @endif

            <p class="text-muted">Valeurs pour 100 g. Source : Anses. 2025. Table de composition nutritionnelle des aliments Ciqual.</p>
        </section>
    </div>
</x-app-layout>
