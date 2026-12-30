<x-app-layout>
    <x-slot name="header">
        <h1>Nouvelle recette</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('recipes.store') }}">
            @csrf
            @include('recipes._form')

            <div class="form__actions">
                <x-primary-button>Créer</x-primary-button>
                <a class="link" href="{{ route('recipes.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
