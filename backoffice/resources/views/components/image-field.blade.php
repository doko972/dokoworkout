{{-- Champ « Image » des formulaires : aperçu de l'image actuelle, choix d'un fichier,
     case pour retirer l'image. Le formulaire doit avoir enctype="multipart/form-data".
     maxMb : taille max affichée (doit suivre imageRules) ; animated : accepte aussi le gif (doit suivre imageRules). --}}
@props(['path' => null, 'maxMb' => 2, 'animated' => false])

<div class="form__field">
    <x-input-label for="image" :value="'Image (jpg, png ou webp'.($animated ? ' ; gif ou webp animé accepté' : '').', '.$maxMb.' Mo max, format 16:9 conseillé)'" />

    @if ($path)
        <img class="image-field__preview" src="{{ asset('storage/'.$path) }}" alt="Image actuelle">
        <label class="form__check" for="remove_image">
            <input id="remove_image" type="checkbox" name="remove_image" value="1">
            <span>Supprimer l'image</span>
        </label>
    @endif

    <input class="form__input" id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp{{ $animated ? ',.gif' : '' }}">
    <x-input-error :messages="$errors->get('image')" />
</div>
