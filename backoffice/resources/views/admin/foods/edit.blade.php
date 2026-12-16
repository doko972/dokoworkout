<x-app-layout>
    <x-slot name="header">
        <h1>Modifier l'aliment</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('admin.foods.update', $food) }}">
            @csrf
            @method('PUT')
            @include('admin.foods._form')

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
                <a class="link" href="{{ route('admin.foods.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
