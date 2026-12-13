<x-app-layout>
    <x-slot name="header">
        <h1>Mes programmes</h1>
        <a class="btn btn--primary" href="{{ route('programs.create') }}">Nouveau programme</a>
    </x-slot>

    <div class="stack">
        <section class="card">
            @if ($programs->isEmpty())
                <p class="text-muted">Aucun programme pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Séances</th>
                                <th>Dans l'app</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($programs as $program)
                                <tr>
                                    <td>
                                        <x-thumb :path="$program->image_path" />{{ $program->name }}
                                        @if ($program->is_template)
                                            <span class="text-muted">(modèle)</span>
                                        @endif
                                    </td>
                                    <td>{{ $program->workouts_count }}</td>
                                    <td>
                                        @if ($program->id === $activeId)
                                            <strong>Programme actif</strong>
                                        @else
                                            {{-- Un modèle est copié avant d'être suivi (voir ProgramController@follow) --}}
                                            <form method="POST" action="{{ route('programs.follow', $program) }}">
                                                @csrf
                                                <button class="link" type="submit">{{ $program->is_template ? 'Suivre (copie)' : 'Suivre ce programme' }}</button>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('programs.edit', $program) }}">Modifier</a>
                                        <form method="POST" action="{{ route('programs.archive', $program) }}">
                                            @csrf
                                            <button class="link" type="submit">Archiver</button>
                                        </form>
                                        <form method="POST" action="{{ route('programs.destroy', $program) }}"
                                              onsubmit="return confirm('Supprimer « {{ $program->name }} » et toutes ses séances ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="link link--danger" type="submit">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Programmes archivés : cachés de l'app, historique gardé --}}
        @if ($archived->isNotEmpty())
            <section class="card">
                <h2 class="card__title">Archivés</h2>
                <div class="table-wrapper">
                    <table class="table">
                        <tbody>
                            @foreach ($archived as $program)
                                <tr>
                                    <td class="text-muted">{{ $program->name }}</td>
                                    <td class="table__actions">
                                        <form method="POST" action="{{ route('programs.archive', $program) }}">
                                            @csrf
                                            <button class="link" type="submit">Restaurer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
