<x-app-layout>
    <x-slot name="header">
        <h1>{{ $program->name }} : {{ $workout->name }}</h1>
        <a class="link" href="{{ route('programs.edit', $program) }}">Retour au programme</a>
    </x-slot>

    <div class="stack">
        <section class="card narrow">
            <h2 class="card__title">Informations</h2>
            <form class="form" method="POST" action="{{ route('programs.workouts.update', [$program, $workout]) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('workouts._form')

                <div class="form__actions">
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card__header">
                <h2>Exercices</h2>
                <a class="btn btn--primary" href="{{ route('programs.workouts.lines.create', [$program, $workout]) }}">Ajouter un exercice</a>
            </div>

            @if ($workout->lines->isEmpty())
                <p class="text-muted">Aucun exercice dans cette séance.</p>
            @else
                <div class="table-wrapper">
                    <table class="table table--auto">
                        <thead>
                            <tr>
                                <th>Ordre et exercice</th>
                                <th>Objectif</th>
                                <th>Repos</th>
                                <th>Incrément</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($workout->lines as $line)
                                <tr>
                                    <td>
                                        {{ $line->position }}. {{ $line->exercise->name }}
                                        @if ($line->paused)
                                            <strong>(en pause)</strong>
                                        @endif
                                        @if ($line->note)
                                            <br><span class="text-muted">{{ $line->note }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $line->targetLabel() }}</td>
                                    <td>{{ $line->superset_with_next ? 'Superset ↓' : $line->restLabel() }}</td>
                                    <td>{{ $line->incrementLabel() }}</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('programs.workouts.lines.edit', [$program, $workout, $line]) }}">Modifier</a>
                                        <form method="POST" action="{{ route('programs.workouts.lines.destroy', [$program, $workout, $line]) }}"
                                              onsubmit="return confirm('Retirer « {{ $line->exercise->name }} » de la séance ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="link link--danger" type="submit">Retirer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
