<x-app-layout>
    <x-slot name="header">
        <h1>Tableau de bord</h1>
    </x-slot>

    <div class="card">
        <p>Bienvenue {{ Auth::user()->name }}, tu es connecté au back-office DokoWorkout.</p>
    </div>
</x-app-layout>
