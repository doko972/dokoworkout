<x-app-layout>
    <x-slot name="header">
        <h1>Modifier l'exercice</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('admin.exercises.update', $exercise) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.exercises._form')

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
                <a class="link" href="{{ route('admin.exercises.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
