<x-guest-layout>
    <h1 class="guest__title">{{ __('Forgot your password?') }}</h1>

    <p class="text-muted">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </p>

    <x-auth-session-status :status="session('status')" />

    <form class="form" method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="form__field">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button>{{ __('Email Password Reset Link') }}</x-primary-button>

        <div class="form__links">
            <a class="link" href="{{ route('login') }}">{{ __('Log in') }}</a>
        </div>
    </form>
</x-guest-layout>
