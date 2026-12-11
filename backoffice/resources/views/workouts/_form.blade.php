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

<x-image-field :path="$workout->image_path" />
