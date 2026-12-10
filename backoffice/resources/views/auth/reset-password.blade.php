<x-guest-layout>
    <h1 class="guest__title">{{ __('Reset Password') }}</h1>

    <form class="form" method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Jeton reçu dans le lien de l'email -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="form__field">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form__field">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form__field">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button>{{ __('Reset Password') }}</x-primary-button>
    </form>
</x-guest-layout>
