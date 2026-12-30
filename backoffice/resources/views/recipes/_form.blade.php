{{-- Champs communs aux formulaires de création et de modification d'une recette --}}
<div class="form__row">
    <div class="form__field form__field--grow">
        <x-input-label for="name" value="Nom" />
        <x-text-input id="name" type="text" name="name" maxlength="100" :value="old('name', $recipe->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" />
    </div>
    <div class="form__field">
        <x-input-label for="portion_label" value="Nom de la portion" />
        <x-text-input id="portion_label" type="text" name="portion_label" maxlength="40" :value="old('portion_label', $recipe->portion_label)" required />
        <x-input-error :messages="$errors->get('portion_label')" />
    </div>
</div>

{{-- Une ligne par ingrédient. Alpine.js ajoute et retire des lignes ; le nom se choisit dans la liste (datalist). --}}
<div class="form" x-data="{ lines: @js($lines) }">
    <template x-for="(line, index) in lines" :key="index">
        <div class="form__row">
            <div class="form__field form__field--grow">
                <label class="form__label" :for="'food-' + index" x-text="'Ingrédient ' + (index + 1)"></label>
                <input class="form__input" type="text" list="foods" autocomplete="off"
                       :id="'food-' + index" :name="'ingredients[' + index + '][food]'" x-model="line.food">
            </div>
            <div class="form__field">
                <label class="form__label" :for="'grams-' + index">Grammes</label>
                <input class="form__input" type="number" step="0.1" min="0.1"
                       :id="'grams-' + index" :name="'ingredients[' + index + '][quantity_g]'" x-model="line.quantity_g">
            </div>
            <div class="form__actions">
                <button class="link link--danger" type="button" @click="lines.splice(index, 1)">Retirer</button>
            </div>
        </div>
    </template>

    <div class="form__actions">
        <button class="link" type="button" @click="lines.push({ food: '', quantity_g: '' })">+ Ajouter un ingrédient</button>
    </div>
</div>

<datalist id="foods">
    @foreach ($foodLabels as $label)
        <option value="{{ $label }}"></option>
    @endforeach
</datalist>

{{-- Erreurs des ingrédients, regroupées sous la liste --}}
<x-input-error :messages="collect($errors->get('ingredients'))->merge(collect($errors->get('ingredients.*'))->flatten())->unique()->all()" />

<p class="text-muted">Tape quelques lettres pour trouver un aliment. Le poids total devient la portion, et les valeurs sont calculées à l'enregistrement.</p>
