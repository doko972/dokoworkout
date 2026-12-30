<x-app-layout>
    <x-slot name="header">
        <h1>Modifier la recette</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('recipes.update', $recipe) }}">
            @csrf
            @method('PUT')
            @include('recipes._form')

            <div class="form__actions">
                <x-primary-button>Enregistrer</x-primary-button>
                <a class="link" href="{{ route('recipes.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
