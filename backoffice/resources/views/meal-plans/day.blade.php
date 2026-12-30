<x-app-layout>
    <x-slot name="header">
        <h1>{{ $plan->name }} : {{ Str::lower(App\Models\MealPlan::WEEKDAYS[$weekday]) }}</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('meal-plans.days.update', [$plan, $weekday]) }}">
            @csrf
            @method('PUT')

            {{-- Même principe que les recettes : Alpine.js ajoute et retire des lignes, le nom se choisit dans la liste --}}
            <div class="form" x-data="{ lines: @js($lines) }">
                <template x-for="(line, index) in lines" :key="index">
                    <div class="form__row">
                        <div class="form__field">
                            <label class="form__label" :for="'meal-' + index">Repas</label>
                            <select class="form__input" :id="'meal-' + index" :name="'lines[' + index + '][meal]'" x-model="line.meal">
                                @foreach (App\Models\MealEntry::MEAL_LABELS as $meal => $label)
                                    <option value="{{ $meal }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form__field form__field--grow">
                            <label class="form__label" :for="'food-' + index">Aliment ou recette</label>
                            <input class="form__input" type="text" list="foods" autocomplete="off"
                                   :id="'food-' + index" :name="'lines[' + index + '][food]'" x-model="line.food">
                        </div>
                        <div class="form__field">
                            <label class="form__label" :for="'grams-' + index">Grammes</label>
                            <input class="form__input" type="number" step="0.1" min="1"
                                   :id="'grams-' + index" :name="'lines[' + index + '][quantity_g]'" x-model="line.quantity_g">
                        </div>
                        <div class="form__actions">
                            <button class="link link--danger" type="button" @click="lines.splice(index, 1)">Retirer</button>
                        </div>
                    </div>
                </template>

                {{-- La nouvelle ligne reprend le repas de la précédente --}}
                <div class="form__actions">
                    <button class="link" type="button"
                            @click="lines.push({ meal: lines.at(-1)?.meal ?? 'petit_dej', food: '', quantity_g: '' })">+ Ajouter un aliment</button>
                </div>
            </div>

            <datalist id="foods">
                @foreach ($foodLabels as $label)
                    <option value="{{ $label }}"></option>
                @endforeach
            </datalist>

            <x-input-error :messages="collect($errors->get('lines'))->merge(collect($errors->get('lines.*'))->flatten())->unique()->all()" />

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
                <a class="link" href="{{ route('meal-plans.edit', $plan) }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
