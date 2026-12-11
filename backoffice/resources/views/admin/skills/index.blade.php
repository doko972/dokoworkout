<x-app-layout>
    <x-slot name="header">
        <h1>Skills</h1>
        <a class="btn btn--primary" href="{{ route('admin.skills.create') }}">Nouveau skill</a>
    </x-slot>

    <section class="card">
        @if ($skills->isEmpty())
            <p class="text-muted">Aucun skill.</p>
        @else
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Mesure</th>
                            <th>Niveaux</th>
                            <th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($skills as $skill)
                            <tr>
                                <td><x-thumb :path="$skill->image_path" />{{ $skill->name }}</td>
                                <td>{{ \App\Models\Skill::MEASURES[$skill->measure] }}</td>
                                <td>{{ $skill->levels_count }}</td>
                                <td class="table__actions">
                                    <a class="link" href="{{ route('admin.skills.edit', $skill) }}">Modifier</a>
                                    <form method="POST" action="{{ route('admin.skills.destroy', $skill) }}"
                                          onsubmit="return confirm('Supprimer « {{ $skill->name }} », ses niveaux et la progression des comptes sur ce skill ?')">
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
</x-app-layout>
