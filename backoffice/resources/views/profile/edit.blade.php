<x-app-layout>
    <x-slot name="header">
        <h1>{{ __('Profile') }}</h1>
    </x-slot>

    <div class="stack narrow">
        <div class="card">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="card">
            @include('profile.partials.update-nutrition-profile-form')
        </div>

        <div class="card">
            @include('profile.partials.update-password-form')
        </div>

        <div class="card">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
