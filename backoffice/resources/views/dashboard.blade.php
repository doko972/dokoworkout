<x-app-layout>
    <x-slot name="header">
        <h1>Bonjour {{ Auth::user()->name }}</h1>
    </x-slot>

    <div class="grid">
        <section class="card">
            <h2 class="card__title">Prochaine séance</h2>
            @if ($nextWorkout)
                <p class="text-big">{{ $nextWorkout->name }}</p>
                <p class="text-muted">{{ $nextWorkout->lines_count }} exercices</p>
                <p><a class="link" href="{{ route('programs.workouts.edit', [$nextWorkout->program_id, $nextWorkout]) }}">Voir la séance</a></p>
            @else
                <p class="text-muted">Aucun programme. <a class="link" href="{{ route('programs.create') }}">Créer un programme</a></p>
            @endif
        </section>

        <section class="card">
            <h2 class="card__title">Dernières séances</h2>
            @forelse ($lastLogs as $log)
                <p>
                    <a class="link" href="{{ route('history.show', $log) }}">{{ $log->workout->name }}</a>
                    <span class="text-muted">· {{ $log->performed_on->translatedFormat('j F') }} · {{ $log->completion }} %</span>
                </p>
            @empty
                <p class="text-muted">Aucune séance réalisée.</p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="card__title">Mes skills</h2>
            @forelse ($skills as $skill)
                @php($current = $skill->levels->firstWhere('level', $currentLevels[$skill->id] ?? 1))
                <p>
                    <strong>{{ $skill->name }}</strong>
                    <span class="text-muted">· niveau {{ $current?->level ?? 1 }}/{{ $skill->levels->count() }}{{ $current ? ' · '.$current->name : '' }}</span>
                </p>
            @empty
                <p class="text-muted">Aucun skill.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
