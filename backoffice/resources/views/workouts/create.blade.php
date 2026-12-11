<x-app-layout>
    <x-slot name="header">
        <h1>{{ $program->name }} : nouvelle séance</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('programs.workouts.store', $program) }}" enctype="multipart/form-data">
            @csrf
            @include('workouts._form')

            <div class="form__actions">
                <x-primary-button>Ajouter</x-primary-button>
                <a class="link" href="{{ route('programs.edit', $program) }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
