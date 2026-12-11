<x-app-layout>
    <x-slot name="header">
        <h1>{{ $skill->name }}</h1>
        <a class="link" href="{{ route('admin.skills.index') }}">Retour aux skills</a>
    </x-slot>

    <div class="stack narrow">
        <section class="card">
            <h2 class="card__title">Informations</h2>
            <form class="form" method="POST" action="{{ route('admin.skills.update', $skill) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.skills._form')

                <div class="form__actions">
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card__header">
                <h2>Niveaux</h2>
                <a class="btn btn--primary" href="{{ route('admin.skills.levels.create', $skill) }}">Ajouter un niveau</a>
            </div>

            @if ($skill->levels->isEmpty())
                <p class="text-muted">Aucun niveau pour l'instant.</p>
            @else
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Niveau et nom</th>
                                <th>Objectif</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($skill->levels as $level)
                                <tr>
                                    <td>{{ $level->level }}. {{ $level->name }}</td>
                                    <td>{{ $level->target_sets }} × {{ $level->target_value }} {{ $skill->measure === 'seconds' ? 's' : 'reps' }}</td>
                                    <td class="table__actions">
                                        <a class="link" href="{{ route('admin.skills.levels.edit', [$skill, $level]) }}">Modifier</a>
                                        <form method="POST" action="{{ route('admin.skills.levels.destroy', [$skill, $level]) }}"
                                              onsubmit="return confirm('Supprimer le niveau « {{ $level->name }} » ?')">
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
