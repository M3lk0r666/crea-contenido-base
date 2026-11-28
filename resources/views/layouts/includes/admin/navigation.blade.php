{{-- Barra superior: ruta, buscador, avisos, tema y cuenta --}}
<header class="fixed right-0 top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 transition-[left] duration-200 left-0 sm:px-6 lg:left-60 lg:[.menu-plegado_&]:left-16 xl:px-8 dark:border-slate-800 dark:bg-slate-900">
    <div class="flex min-w-0 items-center gap-2">
        <button type="button" @click="sidebarOpen = ! sidebarOpen"
            class="-ml-1 flex h-9 w-9 flex-none items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 lg:hidden dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
            <span class="sr-only">Abrir menú</span>
            <i class="ri-menu-line text-xl"></i>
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
                class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                <span class="sr-only">Cambiar tema</span>
                <i class="ri-moon-line text-lg" x-show="! oscuro"></i>
                <i class="ri-sun-line text-lg" x-show="oscuro" x-cloak></i>
            </button>

        <span class="mx-1 hidden h-5 w-px bg-slate-200 sm:block dark:bg-slate-700" aria-hidden="true"></span>

        {{-- Cuenta --}}
        <div class="relative" x-data="{ abierto: false }" @click.outside="abierto = false" @keydown.escape="abierto = false">
            <button type="button" @click="abierto = ! abierto"
                class="flex items-center gap-1.5 rounded-lg p-1 transition-colors hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-slate-800">
                <img class="h-8 w-8 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}">
                <i class="ri-arrow-down-s-line hidden text-slate-400 sm:block"></i>
            </button>

            <div x-show="abierto" x-cloak x-transition.origin.top.right
                class="absolute right-0 z-50 mt-2 w-56 rounded-lg border border-slate-200 bg-white py-1 shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-800">
                <div class="border-b border-slate-100 px-3 py-2 dark:border-slate-700">
                    <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ Auth::user()->email }}</p>
                </div>
                <a href="{{ route('profile.show') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700">
                    <i class="ri-user-settings-line text-slate-400"></i> {{ __('Profile') }}
                </a>
                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <a href="{{ route('api-tokens.index') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700">
                        <i class="ri-key-2-line text-slate-400"></i> {{ __('API Tokens') }}
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 dark:border-slate-700">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                        <i class="ri-logout-box-r-line"></i> {{ __('Log Out') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
