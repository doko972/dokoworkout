<div class="form__field">
    <x-input-label for="name" value="Nom" />
    <x-text-input id="name" type="text" name="name" :value="old('name', $program->name)" required autofocus />
    <x-input-error :messages="$errors->get('name')" />
</div>

@if (auth()->user()->isAdmin())
    <label class="form__check" for="is_template">
        <input id="is_template" type="checkbox" name="is_template" value="1" @checked(old('is_template', $program->is_template))>
        <span>Programme modèle : proposé au choix dans l'app (chaque utilisateur en reçoit une copie)</span>
    </label>
@endif

<x-image-field :path="$program->image_path" />
