{{-- Barra superior de Editorial Sand (fase 6.4): ruta, buscador, avisos, tema y cuenta --}}
<header class="fixed left-0 right-0 top-0 z-30 flex h-ui-topbar items-center justify-between gap-4 border-b border-ui-border bg-ui-surface px-4 transition-[left] duration-200 sm:px-6 lg:left-ui-sidebar lg:[.menu-plegado_&]:left-ui-sidebar-plegado">
    <div class="flex min-w-0 items-center gap-2">
        <button type="button" @click="sidebarOpen = ! sidebarOpen"
            class="ui-btn ui-btn-terciario ui-btn-icono -ml-2 flex-none lg:hidden"
            :aria-expanded="sidebarOpen ? 'true' : 'false'" aria-controls="top-bar-sidebar">
            <span class="sr-only">Abrir menú</span>
            <i class="ri-menu-line" aria-hidden="true"></i>
        </button>

        @include('layouts.includes.admin.breadcrumbs')
    </div>

    <div class="flex flex-none items-center gap-1 sm:gap-2">
        <livewire:buscador />

        <livewire:notificaciones />

        <button type="button"
                x-data="{ oscuro: document.documentElement.classList.contains('dark') }"
                x-on:click="
                    oscuro = ! oscuro;
                    document.documentElement.classList.toggle('dark', oscuro);
                    try { localStorage.setItem('portal-tema', oscuro ? 'oscuro' : 'claro'); } catch (e) {}
                "
                x-bind:title="oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
                class="ui-btn ui-btn-terciario ui-btn-icono">
                <span class="sr-only">Cambiar tema</span>
                <i class="ri-moon-line" x-show="! oscuro" aria-hidden="true"></i>
                <i class="ri-sun-line" x-show="oscuro" x-cloak aria-hidden="true"></i>
            </button>

        <span class="mx-1 hidden h-5 w-px bg-ui-border sm:block" aria-hidden="true"></span>

        {{-- Cuenta --}}
        <div class="relative" x-data="{ abierto: false }" @click.outside="abierto = false" @keydown.escape="abierto = false">
            <button type="button" @click="abierto = ! abierto"
                :aria-expanded="abierto ? 'true' : 'false'" aria-haspopup="menu"
                class="flex h-ui-control items-center gap-1 rounded-ui-sm px-1 transition-colors duration-ui-state hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                <img class="h-7 w-7 rounded-full border border-ui-border object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}">
                <i class="ri-arrow-down-s-line hidden text-ui-on-surface-muted sm:block" aria-hidden="true"></i>
            </button>

            <div x-show="abierto" x-cloak x-transition.origin.top.right
                class="ui-menu absolute right-0 z-50 mt-2 w-60">
                <div class="px-2.5 py-2">
                    <p class="truncate text-ui-title-sm text-ui-on-surface">{{ Auth::user()->name }}</p>
                    <p class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ Auth::user()->email }}</p>
                </div>
                <div class="ui-menu-separador" aria-hidden="true"></div>
                <a href="{{ route('profile.show') }}" class="ui-menu-item">
                    <i class="ri-user-settings-line" aria-hidden="true"></i> {{ __('Profile') }}
                </a>
                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <a href="{{ route('api-tokens.index') }}" class="ui-menu-item">
                        <i class="ri-key-2-line" aria-hidden="true"></i> {{ __('API Tokens') }}
                    </a>
                @endif
                <div class="ui-menu-separador" aria-hidden="true"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ui-menu-item ui-menu-item-peligro">
                        <i class="ri-logout-box-r-line" aria-hidden="true"></i> {{ __('Log Out') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
