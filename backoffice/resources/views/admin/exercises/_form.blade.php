{{-- Champs communs aux formulaires de création et de modification --}}
<div class="form__field">
    <x-input-label for="name" value="Nom" />
    <x-text-input id="name" type="text" name="name" :value="old('name', $exercise->name)" required autofocus />
    <x-input-error :messages="$errors->get('name')" />
</div>

<div class="form__field">
    <x-input-label for="muscle_group" value="Groupe musculaire" />
    <select class="form__input" id="muscle_group" name="muscle_group" required>
        @foreach (\App\Models\Exercise::MUSCLE_GROUPS as $value => $label)
            <option value="{{ $value }}" @selected(old('muscle_group', $exercise->muscle_group) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('muscle_group')" />
</div>

{{-- Alpine.js : la liste des skills n'apparaît que pour un exercice au poids du corps, la mesure que sans charge --}}
<div class="form" x-data="{ type: @js(old('type', $exercise->type ?? 'charge')) }">
    <div class="form__field">
        <x-input-label for="type" value="Type" />
        <select class="form__input" id="type" name="type" x-model="type" required>
            @foreach (\App\Models\Exercise::TYPES as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" />
    </div>

    <div class="form__field" x-show="type === 'poids_du_corps'">
        <x-input-label for="skill_id" value="Skill (échelle de niveaux)" />
        <select class="form__input" id="skill_id" name="skill_id">
            <option value="">Choisir un skill</option>
            @foreach ($skills as $skill)
                <option value="{{ $skill->id }}" @selected((int) old('skill_id', $exercise->skill_id) === $skill->id)>{{ $skill->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('skill_id')" />
    </div>

    <div class="form__field" x-show="type === 'libre'">
        <x-input-label for="measure" value="Objectif mesuré en" />
        <select class="form__input" id="measure" name="measure">
            @foreach (\App\Models\Skill::MEASURES as $value => $label)
                <option value="{{ $value }}" @selected(old('measure', $exercise->measure) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('measure')" />
    </div>
</div>

<x-image-field :path="$exercise->image_path" :max-mb="App\Models\Exercise::IMAGE_MAX_MB" animated />
