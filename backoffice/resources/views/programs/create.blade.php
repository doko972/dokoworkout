<x-app-layout>
    <x-slot name="header">
        <h1>Nouveau programme</h1>
    </x-slot>

    <div class="card narrow">
        <form class="form" method="POST" action="{{ route('programs.store') }}" enctype="multipart/form-data">
            @csrf
            @include('programs._form')

            <div class="form__actions">
                <x-primary-button>Créer</x-primary-button>
                <a class="link" href="{{ route('programs.index') }}">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>
