<x-app-layout>
    <x-slot name="header">
        <h1>Liste de courses</h1>
        <a class="link no-print" href="{{ route('meal-plans.index') }}">Retour aux semaines types</a>
    </x-slot>

    <div class="stack narrow">
        <section class="card no-print">
            <form class="form" method="GET" action="{{ route('shopping-list') }}">
                <div class="form__field">
                    <x-input-label for="week" value="Semaine" />
                    <select class="form__input" id="week" name="week" onchange="this.form.submit()">
                        @foreach ($weeks as $monday => $label)
                            <option value="{{ $monday }}" @selected($monday === $list['week'])>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('week')" />
                </div>
                <p class="text-muted">Quantités des repas prévus dans le journal ({{ $list['days'] }} jour(s) sur 7). Les recettes sont détaillées en ingrédients.</p>
                @if ($list['aisles'])
                    <div class="form__actions">
                        <x-secondary-button type="button" onclick="window.print()">Imprimer</x-secondary-button>
                    </div>
                @endif
            </form>
        </section>

        @forelse ($list['aisles'] as $aisle)
            <section class="card">
                <h2 class="card__title">{{ $aisle['name'] }}</h2>
                <table class="table">
                    <tbody>
                        @foreach ($aisle['items'] as $item)
                            <tr>
                                <td>{{ $item['name'] }}</td>
                                <td>{{ $item['quantity'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @empty
            <section class="card">
                <p class="text-muted">Aucun repas prévu cette semaine-là. Ouvre une semaine type, puis « Créer la semaine ».</p>
            </section>
        @endforelse
    </div>
</x-app-layout>
