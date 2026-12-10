<x-app-layout>
    <x-slot name="header">
        <h1>{{ $program->name }} : modifier la séance</h1>
        <a class="link" href="{{ route('programs.edit', $program) }}">Retour au programme</a>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('programs.workouts.update', [$program, $workout]) }}">
            @csrf
            @method('PUT')
            @include('workouts._form')

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
