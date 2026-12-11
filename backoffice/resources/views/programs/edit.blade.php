<x-app-layout>
    <x-slot name="header">
        <h1>{{ $program->name }}</h1>
        <a class="link" href="{{ route('programs.index') }}">Retour aux programmes</a>
    </x-slot>

    <div class="stack narrow">
        <section class="card">
            <h2 class="card__title">Informations</h2>
            <form class="form" method="POST" action="{{ route('programs.update', $program) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('programs._form')

                <div class="form__actions">
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card__header">
                <h2>Séances</h2>
                <a class="btn btn--primary" href="{{ route('programs.workouts.create', $program) }}">Ajouter une séance</a>
            </div>

            @if ($program->workouts->isEmpty())
                <p class="text-muted">Aucune séance pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Ordre et nom</th>
                                <th>Exercices</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($program->workouts as $workout)
                                <tr>
                                    <td><x-thumb :path="$workout->image_path" />{{ $workout->position }}. {{ $workout->name }}</td>
                                    <td>{{ $workout->lines_count }}</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('programs.workouts.edit', [$program, $workout]) }}">Modifier</a>
                                        <form method="POST" action="{{ route('programs.workouts.destroy', [$program, $workout]) }}"
                                              onsubmit="return confirm('Supprimer la séance « {{ $workout->name }} » et ses exercices ?')">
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
    </div>
</x-app-layout>
