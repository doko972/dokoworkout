<x-app-layout>
    <x-slot name="header">
        <h1>{{ $skill->name }} : modifier le niveau</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('admin.skills.levels.update', [$skill, $level]) }}">
            @csrf
            @method('PUT')
            @include('admin.levels._form')

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
                <a class="link" href="{{ route('admin.skills.edit', $skill) }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
