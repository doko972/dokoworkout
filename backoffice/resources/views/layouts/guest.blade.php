<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'DokoWorkout') }}</title>

        <!-- Police Inter, comme la maquette -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,700,800,800i&display=swap" rel="stylesheet" />

        @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    </head>
    <body class="guest">
        <main class="guest__wrapper">
            <p class="guest__logo">DokoWorkout</p>

            <div class="card guest__card">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
