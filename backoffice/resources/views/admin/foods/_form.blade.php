{{-- Champs communs aux formulaires de création et de modification (valeurs pour 100 g) --}}
<div class="form__field">
    <x-input-label for="name" value="Nom" />
    <x-text-input id="name" type="text" name="name" :value="old('name', $food->name)" required autofocus />
    <x-input-error :messages="$errors->get('name')" />
</div>

<div class="form__field">
    <x-input-label for="food_group" value="Groupe (facultatif)" />
    <x-text-input id="food_group" type="text" name="food_group" :value="old('food_group', $food->food_group)" />
    <x-input-error :messages="$errors->get('food_group')" />
</div>

@if ($food->ciqual_code)
    <p class="text-muted">Aliment CIQUAL {{ $food->ciqual_code }} : relancer le FoodSeeder remettra les valeurs d'origine.</p>
@endif

@php
    $values = [
        'kcal' => ['Calories (kcal)', true],
        'protein_g' => ['Protéines (g)', true],
        'carbs_g' => ['Glucides (g)', true],
        'sugars_g' => ['dont sucres (g)', false],
        'fat_g' => ['Lipides (g)', true],
        'fiber_g' => ['Fibres (g)', false],
        'salt_g' => ['Sel (g)', false],
    ];
@endphp

<div class="form__row">
    @foreach ($values as $key => [$label, $required])
        <div class="form__field">
            <x-input-label :for="$key" :value="$label" />
            <x-text-input :id="$key" type="number" :name="$key" step="0.01" min="0" :value="old($key, $food->{$key})" :required="$required" />
            <x-input-error :messages="$errors->get($key)" />
        </div>
    @endforeach
</div>
