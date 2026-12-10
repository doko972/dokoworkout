<x-guest-layout>
    <h1 class="guest__title">{{ __('Confirm Password') }}</h1>

    <p class="text-muted">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    <form class="form" method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="form__field">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button>{{ __('Confirm') }}</x-primary-button>
    </form>
</x-guest-layout>
