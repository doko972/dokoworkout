{{-- Profil nutrition : sert à calculer l'objectif de calories et de macros du jour (le poids vient de « Mon corps » dans l'app) --}}
@php($profile = $nutritionProfile ?? new \App\Models\NutritionProfile())

<section class="stack">
    <header>
        <h2>Profil nutrition</h2>
        @if ($nutritionToday)
            <p class="text-muted">
                Objectif aujourd'hui : {{ number_format($nutritionToday['target']['calories'], 0, ',', ' ') }} kcal ·
                protéines {{ $nutritionToday['target']['protein_g'] }} g · glucides {{ $nutritionToday['target']['carbs_g'] }} g ·
                lipides {{ $nutritionToday['target']['fat_g'] }} g (poids {{ number_format($nutritionToday['weight_kg'], 1, ',', ' ') }} kg).
            </p>
        @else
            <p class="text-muted">Remplis ce profil et note ton poids dans l'app (Mon corps) pour obtenir ton objectif du jour.</p>
        @endif
    </header>

    <form class="form" method="post" action="{{ route('profile.nutrition.update') }}">
        @csrf
        @method('put')

        <div class="form__row">
            <div class="form__field">
                <x-input-label for="birth_date" value="Date de naissance" />
                <x-text-input id="birth_date" name="birth_date" type="date" :value="old('birth_date', $profile->birth_date?->toDateString())" required />
                <x-input-error :messages="$errors->get('birth_date')" />
            </div>

            <div class="form__field">
                <x-input-label for="height_cm" value="Taille (cm)" />
                <x-text-input id="height_cm" name="height_cm" type="number" min="120" max="230" :value="old('height_cm', $profile->height_cm)" required />
                <x-input-error :messages="$errors->get('height_cm')" />
            </div>
        </div>

        @foreach (['sex' => ['Sexe', \App\Models\NutritionProfile::SEXES], 'activity_level' => ['Activité hors sport', \App\Models\NutritionProfile::ACTIVITY_LEVELS], 'goal' => ['Objectif', \App\Models\NutritionProfile::GOALS]] as $field => [$label, $options])
            <div class="form__field">
                <x-input-label :for="$field" :value="$label" />
                <select class="form__input" id="{{ $field }}" name="{{ $field }}" required>
                    @foreach ($options as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(old($field, $profile->{$field}) === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get($field)" />
            </div>
        @endforeach

        <div class="form__actions">
            <x-primary-button>Enregistrer</x-primary-button>

            @if (session('status') === 'nutrition-profile-updated')
                <p class="form__saved" x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)">Enregistré.</p>
            @endif
        </div>
    </form>
</section>
