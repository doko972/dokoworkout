<x-app-layout>
    <x-slot name="header">
        <h1>Créer la semaine</h1>
        <a class="link" href="{{ route('meal-plans.edit', $plan) }}">Retour à {{ $plan->name }}</a>
    </x-slot>

    <div class="stack narrow">
        {{-- 1. Choix : recharge la page avec l'aperçu, n'enregistre rien --}}
        <section class="card">
            <form class="form" method="GET" action="{{ route('meal-plans.week.show', $plan) }}">
                <div class="form__row">
                    <div class="form__field form__field--grow">
                        <x-input-label for="week" value="Semaine" />
                        <select class="form__input" id="week" name="week">
                            @foreach ($weeks as $monday => $label)
                                <option value="{{ $monday }}" @selected($monday === $week)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('week')" />
                    </div>
                    <div class="form__field">
                        <x-input-label for="kcal" value="Calories par jour" />
                        <x-text-input id="kcal" type="number" name="kcal" min="1500" max="5000" step="10" :value="old('kcal', $kcal)" placeholder="celles du plan" />
                        <x-input-error :messages="$errors->get('kcal')" />
                    </div>
                </div>
                <p class="text-muted">Avec un nombre de calories, seuls les féculents changent (riz, pâtes, pommes de terre, pain). La semaine type reste intacte.</p>
                <div class="form__actions">
                    <x-secondary-button type="submit">Voir l'aperçu</x-secondary-button>
                </div>
            </form>
        </section>

        {{-- 2. Aperçu --}}
        <section class="card">
            <h2 class="card__title">Aperçu</h2>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Jour</th>
                            <th>kcal</th>
                            <th>Quantités changées</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($days as $day)
                            <tr>
                                <td>{{ $day['label'] }} {{ $day['date']->format('d/m') }}</td>
                                @if ($day['is_past'])
                                    <td class="text-muted" colspan="2">Jour passé, ignoré</td>
                                @else
                                    <td>
                                        {{ $day['kcal_after'] }}
                                        @if ($day['kcal_after'] !== $day['kcal_before'])
                                            <span class="text-muted">(plan : {{ $day['kcal_before'] }})</span>
                                        @endif
                                    </td>
                                    <td>
                                        @forelse ($day['changed'] as $line)
                                            {{ $line['item']->food->name }} : {{ $line['item']->quantity_g }} → <strong>{{ $line['grams'] }} g</strong><br>
                                        @empty
                                            <span class="text-muted">Aucune</span><br>
                                        @endforelse
                                        @unless ($day['is_reached'])
                                            <span class="form__error">Les féculents ne suffisent pas pour atteindre {{ $kcal }} kcal.</span>
                                        @endunless
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Enregistrement --}}
        <section class="card">
            <form class="form" method="POST" action="{{ route('meal-plans.week.store', $plan) }}">
                @csrf
                <input type="hidden" name="week" value="{{ $week }}">
                <input type="hidden" name="kcal" value="{{ $kcal }}">

                <label class="form__check" for="replace">
                    <input id="replace" type="checkbox" name="replace" value="1">
                    <span>Remplacer les repas prévus pas encore confirmés de ces jours (utile pour changer les calories)</span>
                </label>
                <p class="text-muted">Sans cette case, les aliments déjà prévus ou mangés ne sont ni modifiés ni doublés.</p>

                <div class="form__actions">
                    <x-primary-button>Créer la semaine</x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
