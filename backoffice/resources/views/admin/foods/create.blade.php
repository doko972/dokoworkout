<x-app-layout>
    <x-slot name="header">
        <h1>Nouvel aliment</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('admin.foods.store') }}">
            @csrf
            @include('admin.foods._form')

            <div class="form__actions">
                <x-primary-button>Créer</x-primary-button>
                <a class="link" href="{{ route('admin.foods.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
