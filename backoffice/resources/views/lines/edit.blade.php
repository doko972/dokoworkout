<x-app-layout>
    <x-slot name="header">
        <h1>{{ $workout->name }} : modifier l'exercice</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('programs.workouts.lines.update', [$program, $workout, $line]) }}">
            @csrf
            @method('PUT')
            @include('lines._form')

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
                <a class="link" href="{{ route('programs.workouts.edit', [$program, $workout]) }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
