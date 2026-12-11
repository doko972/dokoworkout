{{-- Champ « Image » des formulaires : aperçu de l'image actuelle, choix d'un fichier,
     case pour retirer l'image. Le formulaire doit avoir enctype="multipart/form-data". --}}
@props(['path' => null])

<div class="form__field">
    <x-input-label for="image" value="Image (jpg, png ou webp, 2 Mo max, format 16:9 conseillé)" />

    @if ($path)
        <img class="image-field__preview" src="{{ asset('storage/'.$path) }}" alt="Image actuelle">
        <label class="form__check" for="remove_image">
            <input id="remove_image" type="checkbox" name="remove_image" value="1">
            <span>Supprimer l'image</span>
        </label>
    @endif

    <input class="form__input" id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
    <x-input-error :messages="$errors->get('image')" />
</div>
