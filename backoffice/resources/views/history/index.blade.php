<x-app-layout>
    <x-slot name="header">
        <h1>Historique</h1>
    </x-slot>

    <div class="stack">
        <section class="card">
            <h2 class="card__title">Séances</h2>
            @if ($logs->isEmpty())
                <p class="text-muted">Aucune séance réalisée pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date et séance</th>
                                <th>Durée</th>
                                <th>Réussite</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td>{{ $log->performed_on->translatedFormat('l j F Y') }} · {{ $log->workout->name }}</td>
                                    <td>{{ $log->durationLabel() }}</td>
                                    <td>{{ $log->completion }} %</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('history.show', $log) }}">Détail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $logs->links('partials.pagination') }}
            @endif
        </section>

        <section class="card">
            <h2 class="card__title">Cardio</h2>
            @if ($cardioLogs->isEmpty())
                <p class="text-muted">Aucun protocole du coach tapis pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date et protocole</th>
                                <th>Durée</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cardioLogs as $log)
                                <tr>
                                    <td>{{ $log->performed_on->translatedFormat('l j F Y') }} · {{ $log->name() }}</td>
                                    <td>{{ max(1, intdiv($log->duration_seconds, 60)) }} min</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
