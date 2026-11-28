@props([
    'title' => config('app.name', 'Laravel'),
    'breadcrumbs' => [],
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}">

    {{-- Antes de pintar: menú plegado y tema, para que no parpadeen al cargar --}}
    <script>
        try {
            if (localStorage.getItem('portal-menu') === 'plegado') {
                document.documentElement.classList.add('menu-plegado');
            }
            // Modo oscuro en todo el portal. Las vistas sin rediseño se ven en
            // oscuro gracias a resources/css/oscuro-puente.css.
            if (localStorage.getItem('portal-tema') === 'oscuro') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>

    <!-- Wire UI -->
    <wireui:scripts />

    <!-- Scripts y estilos (todo local, empaquetado con Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Iconos -->
    <link rel="stylesheet" href="{{ asset('assets/lineawesome/css/line-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">

    @livewireStyles
    @stack('styles')
</head>

<body class="bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <x-banner />

    <x-wire-notifications />
    <x-wire-dialog />

    <div x-data="{
            sidebarOpen: false,
            plegado: document.documentElement.classList.contains('menu-plegado'),
            plegar() {
                this.plegado = ! this.plegado;
                document.documentElement.classList.toggle('menu-plegado', this.plegado);
                try { localStorage.setItem('portal-menu', this.plegado ? 'plegado' : 'abierto'); } catch (e) {}
            },
        }" @keydown.escape.window="sidebarOpen = false">
        @include('layouts.includes.admin.sidebar')
        @include('layouts.includes.admin.navigation')

        <!-- Fondo oscuro al abrir el menú en pantallas chicas -->
        <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden"></div>

        <main class="min-h-screen pt-16 transition-[padding] duration-200 lg:pl-60 lg:[.menu-plegado_&]:pl-16">
            <div class="p-4 sm:p-6 xl:p-8">
                {{ $slot }}
            </div>
        </main>
    </div>

    @stack('modals')

    {{-- La guía de escritura, al alcance desde cualquier pantalla --}}
    <livewire:ayuda.panel />

    @livewireScripts
    @stack('scripts')
</body>

</html>
