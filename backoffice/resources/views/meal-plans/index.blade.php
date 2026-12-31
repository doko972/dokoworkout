<x-app-layout>
    <x-slot name="header">
        <h1>Semaine type</h1>
        <div class="form__actions">
            <a class="link" href="{{ route('shopping-list') }}">Liste de courses</a>
            <a class="btn btn--primary" href="{{ route('meal-plans.create') }}">Nouvelle semaine type</a>
        </div>
    </x-slot>

    <div class="stack">
        <section class="card">
            @if ($plans->isEmpty())
                <p class="text-muted">Aucune semaine type pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Lignes</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($plans as $plan)
                                <tr>
                                    <td>{{ $plan->name }}</td>
                                    <td>{{ $plan->items_count }}</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('meal-plans.edit', $plan) }}">Ouvrir</a>
                                        <form method="POST" action="{{ route('meal-plans.destroy', $plan) }}"
                                              onsubmit="return confirm('Supprimer cette semaine type et tous ses menus ?')">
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
        </section>
    </div>
</x-app-layout>
