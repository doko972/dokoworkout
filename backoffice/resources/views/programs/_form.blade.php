<div class="form__field">
    <x-input-label for="name" value="Nom" />
    <x-text-input id="name" type="text" name="name" :value="old('name', $program->name)" required autofocus />
    <x-input-error :messages="$errors->get('name')" />
</div>
