<div class="form__field">
    <x-input-label for="name" value="Nom" />
    <x-text-input id="name" type="text" name="name" maxlength="100" :value="old('name', $plan->name)" required />
    <x-input-error :messages="$errors->get('name')" />
</div>
