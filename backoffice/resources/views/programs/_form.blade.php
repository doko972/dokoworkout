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

<div class="form__field">
    <x-input-label for="cycle_week" value="Cycle de 6 semaines" />
    <select class="form__input" id="cycle_week" name="cycle_week">
        <option value="">Pas de cycle</option>
        @foreach (\App\Models\Program::CYCLE as $week => $data)
            <option value="{{ $week }}" @selected((int) old('cycle_week', $program->cycle_week) === $week)>
                Semaine {{ $week }} : {{ $data['name'] }}{{ $data['light'] ? ' (moins de séries)' : '' }}
            </option>
        @endforeach
    </select>
    <p class="text-muted">Choisis la semaine en cours : elle avance ensuite toute seule chaque lundi, et la semaine 1 suit la semaine 6.</p>
    <x-input-error :messages="$errors->get('cycle_week')" />
</div>

<x-image-field :path="$program->image_path" />
