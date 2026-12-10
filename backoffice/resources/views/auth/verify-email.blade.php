<x-guest-layout>
    <h1 class="guest__title">{{ __('Verify Email Address') }}</h1>

    <p class="text-muted">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert--success">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="form">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>{{ __('Resend Verification Email') }}</x-primary-button>
        </form>

        <form class="form__links" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="link" type="submit">{{ __('Log Out') }}</button>
        </form>
    </div>
</x-guest-layout>
