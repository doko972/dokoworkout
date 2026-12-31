<x-app-layout>
    <x-slot name="header">
        <h1>{{ $log->workout->name }} du {{ $log->performed_on->translatedFormat('j F Y') }}</h1>
        <a class="link" href="{{ route('history.index') }}">Retour à l'historique</a>
    </x-slot>

    <div class="stack narrow">
        <section class="card">
            <p>Durée : <strong>{{ $log->durationLabel() }}</strong> · Réussite : <strong>{{ $log->completion }} %</strong></p>
        </section>

        <section class="card">
            <h2 class="card__title">Séries réalisées</h2>

            @if ($setsByExercise->isEmpty())
                <p class="text-muted">Aucune série enregistrée.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Exercice</th>
                                <th>Séries (répétitions ou secondes × charge)</th>
                                <th>Ressenti</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($setsByExercise as $exerciseId => $sets)
                                <tr>
                                    <td>{{ $sets->first()->exercise->name }}</td>
                                    <td>{{ $sets->map->label()->join(' · ') }}</td>
                                    <td>{{ $feedback->get($exerciseId)?->label() ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
