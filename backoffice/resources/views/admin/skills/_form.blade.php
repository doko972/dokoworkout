{{-- Champs communs aux formulaires de création et de modification --}}
<div class="form__field">
    <x-input-label for="name" value="Nom" />
    <x-text-input id="name" type="text" name="name" :value="old('name', $skill->name)" required autofocus />
    <x-input-error :messages="$errors->get('name')" />
</div>

<div class="form__field">
    <x-input-label for="measure" value="Objectif mesuré en" />
    <select class="form__input" id="measure" name="measure" required>
        @foreach (\App\Models\Skill::MEASURES as $value => $label)
            <option value="{{ $value }}" @selected(old('measure', $skill->measure) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('measure')" />
</div>

<x-image-field :path="$skill->image_path" />
