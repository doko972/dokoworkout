<x-app-layout>
    <x-slot name="header">
        <h1>Exercices</h1>
        <a class="btn btn--primary" href="{{ route('admin.exercises.create') }}">Nouvel exercice</a>
    </x-slot>

    <div class="stack">
        @foreach (\App\Models\Exercise::MUSCLE_GROUPS as $group => $label)
            <section class="card">
                <h2 class="card__title">{{ $label }}</h2>

                @if (empty($exercisesByGroup[$group]))
                    <p class="text-muted">Aucun exercice.</p>
                @else
                    <div class="table-wrapper">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Type</th>
                                    <th>Skill</th>
                                    <th><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($exercisesByGroup[$group] as $exercise)
                                    <tr>
                                        <td><x-thumb :path="$exercise->image_path" />{{ $exercise->name }}</td>
                                        <td>{{ \App\Models\Exercise::TYPES[$exercise->type] }}</td>
                                        <td>{{ $exercise->skill?->name ?? '—' }}</td>
                                        <td class="table__actions">
                                            <a class="link" href="{{ route('admin.exercises.edit', $exercise) }}">Modifier</a>
                                            <form method="POST" action="{{ route('admin.exercises.destroy', $exercise) }}"
                                                  onsubmit="return confirm('Supprimer « {{ $exercise->name }} » ?')">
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
        @endforeach
    </div>
</x-app-layout>
