@props([
    // Solo la sección («Usuarios», el nombre de un proyecto…). La pestaña
    // muestra «Sección | Doc’s Studio» (App\Support\Identidad, fase 6.7.7).
    'title' => null,
    'breadcrumbs' => [],
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ \App\Support\Identidad::titulo($title) }}</title>

    @include('partials.favicon')

    {{-- Antes de pintar: menú plegado y tema, para que no parpadeen al cargar --}}
    <script>
        try {
            if (localStorage.getItem('portal-menu') === 'plegado') {
                document.documentElement.classList.add('menu-plegado');
            }
            // Modo oscuro en todo el portal (tokens ui-* de app.css; preferencia «portal-tema»).
            if (localStorage.getItem('portal-tema') === 'oscuro') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>

    <!-- Wire UI -->
    <wireui:scripts />

    <!-- Scripts y estilos (todo local, empaquetado con Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Iconos (Remix, local). Line Awesome se dejó de cargar en la fase 6.2: ninguna vista lo usaba. --}}
    <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">

    @livewireStyles
    @stack('styles')
</head>

{{--
    Shell de Editorial Sand (fase 6.4). Medidas en tailwind.config.js:
    menú lateral ui-sidebar (260) / ui-sidebar-plegado (68), barra superior
    ui-topbar (52). Los colores salen de los tokens ui-*, que cambian solos
    con .dark.
--}}
<body class="bg-ui-background font-sans text-ui-on-background antialiased">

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

        <!-- Velo al abrir el menú en pantallas chicas (sin desenfoque, DESIGN_SYSTEM §6) -->
        <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-ui-overlay/40 lg:hidden"></div>

        <main class="min-h-screen pt-ui-topbar transition-[padding] duration-200 lg:pl-ui-sidebar lg:[.menu-plegado_&]:pl-ui-sidebar-plegado">
            <div class="p-4 sm:p-6 xl:p-8">
                {{-- Aviso de Jetstream (flash.banner), con Editorial Sand desde la 7.0 --}}
                <x-banner />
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
