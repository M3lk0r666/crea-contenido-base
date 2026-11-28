<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">

        <!-- Styles -->
        @livewireStyles
    </head>
    <body>
        <div class="font-sans text-slate-900 antialiased">
            {{ $slot }}
        </div>

        @livewireScripts
    </body>
</html>
