<x-app-layout>
    <x-slot name="header">
        <h1>{{ $plan->name }}</h1>
        <div class="form__actions">
            <a class="link" href="{{ route('meal-plans.index') }}">Retour aux semaines types</a>
            <a class="btn btn--primary" href="{{ route('meal-plans.week.show', $plan) }}">Créer la semaine</a>
        </div>
    </x-slot>

    <div class="stack narrow">
        {{-- Une carte par jour : total du jour, puis les aliments de chaque repas --}}
        @foreach ($days as $weekday => $day)
            <section class="card">
                <div class="card__header">
                    <h2>{{ $day['label'] }}</h2>
                    <a class="link" href="{{ route('meal-plans.days.edit', [$plan, $weekday]) }}">Modifier {{ Str::lower($day['label']) }}</a>
                </div>

                @if ($day['meals']->isEmpty())
                    <p class="text-muted">Rien de prévu.</p>
                @else
                    <p>
                        <strong>{{ $day['totals']['kcal'] }} kcal</strong>
                        <span class="text-muted">· protéines {{ $day['totals']['protein_g'] }} g · glucides {{ $day['totals']['carbs_g'] }} g · lipides {{ $day['totals']['fat_g'] }} g</span>
                    </p>
                    @foreach (App\Models\MealEntry::MEAL_LABELS as $meal => $label)
                        @if ($day['meals']->has($meal))
                            <p>
                                <strong>{{ $label }}</strong><br>
                                {{ $day['meals'][$meal]->map(fn ($item) => $item->food->name.' '.$item->quantity_g.' g')->join(' · ') }}
                            </p>
                        @endif
                    @endforeach
                @endif
            </section>
        @endforeach

        <section class="card">
            <h2 class="card__title">Nom de la semaine</h2>
            <form class="form" method="POST" action="{{ route('meal-plans.update', $plan) }}">
                @csrf
                @method('PUT')
                @include('meal-plans._form')

                <div class="form__actions">
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
