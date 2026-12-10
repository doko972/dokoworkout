{{-- Champs communs aux formulaires de création et de modification d'un niveau --}}
<div class="form__row">
    <div class="form__field">
        <x-input-label for="level" value="Niveau" />
        <x-text-input id="level" type="number" name="level" min="1" :value="old('level', $level->level)" required />
        <x-input-error :messages="$errors->get('level')" />
    </div>

    <div class="form__field form__field--grow">
        <x-input-label for="name" value="Nom" />
        <x-text-input id="name" type="text" name="name" :value="old('name', $level->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" />
    </div>
</div>

<div class="form__row">
    <div class="form__field">
        <x-input-label for="target_sets" value="Séries" />
        <x-text-input id="target_sets" type="number" name="target_sets" min="1" :value="old('target_sets', $level->target_sets)" required />
        <x-input-error :messages="$errors->get('target_sets')" />
    </div>

    <div class="form__field">
        <x-input-label for="target_value" :value="$skill->measure === 'seconds' ? 'Secondes par série' : 'Répétitions par série'" />
        <x-text-input id="target_value" type="number" name="target_value" min="1" :value="old('target_value', $level->target_value)" required />
        <x-input-error :messages="$errors->get('target_value')" />
    </div>
</div>
