<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <!-- Icônes de l'onglet et de l'écran d'accueil (logo Doko Saiyan) -->
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <!-- Police Inter, comme la maquette -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,700,800,800i&display=swap" rel="stylesheet" />

        @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    </head>
    <body class="admin">
        @include('layouts.navigation')

        <main class="admin-content">
            @isset($header)
                <header class="page-header">
                    {{ $header }}
                </header>
            @endisset

            {{-- Message après une action (création, modification, suppression) --}}
            @if (session('success'))
                <div class="alert alert--success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert--error" role="alert">{{ session('error') }}</div>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
