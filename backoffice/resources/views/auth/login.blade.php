<x-guest-layout>
    <h1 class="guest__title">{{ __('Log in') }}</h1>

    <!-- Message de confirmation (ex. après réinitialisation du mot de passe) -->
    <x-auth-session-status :status="session('status')" />

    <form class="form" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form__field">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form__field">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label class="form__check" for="remember_me">
            <input id="remember_me" type="checkbox" name="remember">
            <span>{{ __('Remember me') }}</span>
        </label>

        <x-primary-button>{{ __('Log in') }}</x-primary-button>

        <div class="form__links">
            @if (Route::has('password.request'))
                <a class="link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            @endif
            <a class="link" href="{{ route('register') }}">{{ __('Register') }}</a>
        </div>
    </form>
</x-guest-layout>
