<x-app-layout>
    <x-slot name="header">
        <h1>Nouvel exercice</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('admin.exercises.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.exercises._form')

            <div class="form__actions">
                <x-primary-button>Créer</x-primary-button>
                <a class="link" href="{{ route('admin.exercises.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
