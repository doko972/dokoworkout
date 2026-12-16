<div class="form__row">
    <div class="form__field">
        <x-input-label for="position" value="Ordre dans le cycle" />
        <x-text-input id="position" type="number" name="position" min="1" :value="old('position', $workout->position)" required />
        <x-input-error :messages="$errors->get('position')" />
    </div>

    <div class="form__field form__field--grow">
        <x-input-label for="name" value="Nom" />
        <x-text-input id="name" type="text" name="name" :value="old('name', $workout->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" />
    </div>
</div>

{{-- Sert à estimer les calories de la séance (Nutrition) avec la durée du chrono --}}
<div class="form__field">
    <x-input-label for="met" value="MET (intensité)" />
    <x-text-input id="met" type="number" name="met" step="0.1" min="1" max="20" :value="old('met', $workout->met)" required />
    <p class="text-muted">Repères : musculation modérée 3,5 · musculation / street workout avec repos 5 · musculation intensive 6 · circuit training 8.</p>
    <x-input-error :messages="$errors->get('met')" />
</div>

<x-image-field :path="$workout->image_path" />
