<x-app-layout>
    <x-slot name="header">
        <h1>Nouvelle semaine type</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('meal-plans.store') }}">
            @csrf
            @include('meal-plans._form')

            <div class="form__actions">
                <x-primary-button>Créer</x-primary-button>
                <a class="link" href="{{ route('meal-plans.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
