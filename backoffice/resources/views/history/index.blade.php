<x-app-layout>
    <x-slot name="header">
        <h1>Historique</h1>
    </x-slot>

    <section class="card">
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

            {{-- Pages suivantes / précédentes (vue de pagination sans Tailwind fournie par Laravel) --}}
            {{ $logs->links('pagination::simple-default') }}
        @endif
    </section>
</x-app-layout>
