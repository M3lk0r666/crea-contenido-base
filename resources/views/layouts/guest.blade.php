{{--
    Documento de las pantallas de acceso (fase 6.7.5): login, recuperar y
    restablecer la contraseña, dos pasos, confirmar la contraseña y
    «Establece tu contraseña». La composición está en
    components/authentication-card.blade.php.

    Atributos que acepta <x-guest-layout>:
        titulo     parte del <title> («Iniciar sesión | Doc’s Studio», convención de la 6.7.7)
        livewire   false para no cargar Livewire (la contraseña provisional
                   rechaza sus peticiones; ver CambioDeContrasenaObligatorio)

    El tema se aplica antes de pintar con la preferencia «portal-tema», la
    misma de Welcome y el App Shell.
--}}
@php
    $titulo = $attributes->get('titulo');
    $conLivewire = $attributes->get('livewire', true) !== false;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <title>{{ \App\Support\Identidad::titulo($titulo) }}</title>

        @include('partials.favicon')

        @include('partials.tema-inicial')

        {{-- Todo local: CSS y JS de Vite, fuentes de @fontsource, Remix Icon --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">

        @if ($conLivewire)
            @livewireStyles
        @endif
    </head>
    <body class="min-h-screen bg-ui-background font-sans text-ui-body-md text-ui-on-background antialiased">
        {{ $slot }}

        @if ($conLivewire)
            @livewireScripts
        @endif

        <script>
            // El resumen de errores recibe el foco para que se lea al volver del servidor.
            document.querySelector('[data-aviso-error]')?.focus();
        </script>
    </body>
</html>
