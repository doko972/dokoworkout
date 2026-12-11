{{-- Alpine.js : les champs de charge ne s'affichent que pour un exercice à charge.
     exerciseTypes = { id de l'exercice: 'charge' ou 'poids_du_corps' } --}}
<div class="form" x-data="{
        types: @js($exerciseTypes),
        exerciseId: @js((string) old('exercise_id', $line->exercise_id)),
        get isLoad() { return this.types[this.exerciseId] === 'charge' },
    }">
    <div class="form__row">
        <div class="form__field">
            <x-input-label for="position" value="Ordre" />
            <x-text-input id="position" type="number" name="position" min="1" :value="old('position', $line->position)" required />
            <x-input-error :messages="$errors->get('position')" />
        </div>

        <div class="form__field form__field--grow">
            <x-input-label for="exercise_id" value="Exercice" />
            <select class="form__input" id="exercise_id" name="exercise_id" x-model="exerciseId" required>
                <option value="">Choisir un exercice</option>
                @foreach (\App\Models\Exercise::MUSCLE_GROUPS as $group => $label)
                    <optgroup label="{{ $label }}">
                        @foreach ($exercisesByGroup[$group] ?? [] as $exercise)
                            <option value="{{ $exercise->id }}">{{ $exercise->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('exercise_id')" />
        </div>
    </div>

    <div class="form__field">
        <x-input-label for="rest_seconds" value="Repos entre les séries (secondes)" />
        <x-text-input id="rest_seconds" type="number" name="rest_seconds" min="0" step="5" :value="old('rest_seconds', $line->rest_seconds)" required />
        <x-input-error :messages="$errors->get('rest_seconds')" />
    </div>

    <template x-if="isLoad">
        <div class="form">
            <div class="form__row">
                <div class="form__field">
                    <x-input-label for="sets" value="Séries" />
                    <x-text-input id="sets" type="number" name="sets" min="1" :value="old('sets', $line->sets)" required />
                    <x-input-error :messages="$errors->get('sets')" />
                </div>

                <div class="form__field">
                    <x-input-label for="reps" value="Répétitions" />
                    <x-text-input id="reps" type="number" name="reps" min="1" :value="old('reps', $line->reps)" required />
                    <x-input-error :messages="$errors->get('reps')" />
                </div>

                <div class="form__field">
                    <x-input-label for="load_kg" value="Charge (kg)" />
                    <x-text-input id="load_kg" type="number" name="load_kg" min="0" step="0.5" :value="old('load_kg', $line->load_kg)" required />
                    <x-input-error :messages="$errors->get('load_kg')" />
                </div>

                <div class="form__field">
                    <x-input-label for="percent_of_max" value="% du max (facultatif)" />
                    <x-text-input id="percent_of_max" type="number" name="percent_of_max" min="1" max="100" step="0.5" :value="old('percent_of_max', $line->percent_of_max)" />
                    <x-input-error :messages="$errors->get('percent_of_max')" />
                </div>
            </div>

            <p class="text-muted">
                Avec un % du max, la charge devient max × % (arrondi à 0,5 kg) dès que l'utilisateur a saisi son max ;
                sinon la charge ci-dessus sert de départ.
            </p>

            <div class="form__row">
                <div class="form__field">
                    <x-input-label for="increment_value" value="Incrément si objectif atteint" />
                    <x-text-input id="increment_value" type="number" name="increment_value" min="0.01" step="0.01" :value="old('increment_value', $line->increment_value)" required />
                    <x-input-error :messages="$errors->get('increment_value')" />
                </div>

                <div class="form__field">
                    <x-input-label for="increment_type" value="En" />
                    <select class="form__input" id="increment_type" name="increment_type" required>
                        @foreach (\App\Models\WorkoutExercise::INCREMENT_TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('increment_type', $line->increment_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('increment_type')" />
                </div>
            </div>
        </div>
    </template>

    <p class="text-muted" x-show="exerciseId && ! isLoad">
        Exercice au poids du corps : l'objectif (séries × répétitions) vient du niveau atteint sur son skill.
    </p>
</div>
