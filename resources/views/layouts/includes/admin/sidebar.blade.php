@php
    $links = [
        [
            'name' => 'Panel',
            'icon' => 'ri-dashboard-line',
            'href' => route('admin.dashboard'),
            'active' => request()->routeIs('admin.dashboard'),
        ],
        ['header' => 'Contenido'],
        [
            'name' => 'Clientes',
            'icon' => 'ri-building-2-line',
            'href' => route('admin.clients.index'),
            'active' => request()->routeIs('admin.clients.*'),
        ],
        [
            'name' => 'Proyectos',
            'icon' => 'ri-book-2-line',
            'href' => route('admin.projects.index'),
            'active' => request()->routeIs('admin.projects.*'),
        ],
        ['header' => 'Entrega'],
        [
            'name' => 'Construcciones',
            'icon' => 'ri-archive-2-line',
            'href' => route('admin.builds.index'),
            'active' => request()->routeIs('admin.builds.*'),
        ],
        ['header' => 'Ayuda'],
        [
            'name' => 'Cómo escribir',
            'icon' => 'ri-book-open-line',
            // Se abre en un panel lateral para no perder lo que se está escribiendo.
            'evento' => 'ayuda-abrir',
            'href' => route('admin.ayuda.escribir'),
            'active' => request()->routeIs('admin.ayuda.*'),
        ],
        ['header' => 'Administración'],
        [
            'name' => 'Usuarios',
            'icon' => 'ri-team-line',
            'href' => route('admin.users.index'),
            'active' => request()->routeIs('admin.users.*'),
            'solo_admin' => true,
        ],
        [
            'name' => 'Roles y permisos',
            'icon' => 'ri-shield-keyhole-line',
            'href' => route('admin.roles.index'),
            'active' => request()->routeIs('admin.roles.*'),
            'solo_admin' => true,
        ],
        [
            'name' => 'Configuración',
            'icon' => 'ri-settings-3-line',
            'href' => route('admin.settings.index'),
            'active' => request()->routeIs('admin.settings.*'),
            'solo_admin' => true,
        ],
    ];
@endphp
@inject('ajustesSistema', 'App\Services\Ajustes\AjustesDelSistema')
@inject('almacenLogos', 'App\Services\Media\AlmacenDeLogos')
@php
    $logoEmpresa = $almacenLogos->url($ajustesSistema->obtener('empresa_logo'));
    $usuario = auth()->user();
    $rol = $usuario?->getRoleNames()->first();

    // Plegado: en escritorio el menú puede quedarse en 64px, solo iconos.
    // Todo se resuelve con la clase «menu-plegado» en <html>, que se pone
    // antes de pintar; por eso aquí son variantes y no estado de Alpine.
    $soloAbierto = 'lg:[.menu-plegado_&]:hidden';
@endphp

<aside id="top-bar-sidebar"
    class="fixed left-0 top-0 z-50 flex h-full w-60 flex-col border-r border-slate-200 bg-white transition-[transform,width] duration-200 lg:translate-x-0 lg:[.menu-plegado_&]:w-16 dark:border-slate-800 dark:bg-slate-900"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Menú lateral">

    {{-- Marca y botón para plegar --}}
    <div class="flex h-16 flex-none items-center justify-between gap-2 border-b border-slate-200 px-4 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0 dark:border-slate-800">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5 {{ $soloAbierto }}">
            @if ($logoEmpresa)
                <img src="{{ $logoEmpresa }}" alt="" class="h-8 w-8 flex-none rounded-lg object-contain">
            @else
                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-indigo-600 text-white">
                    <i class="ri-book-2-line"></i>
                </span>
            @endif
            <span class="line-clamp-2 min-w-0 text-sm font-semibold leading-tight tracking-tight text-slate-900 dark:text-slate-100">{{ config('app.name') }}</span>
        </a>

        <button type="button" @click="plegar()"
            class="hidden h-8 w-8 flex-none items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-900 lg:flex dark:hover:bg-slate-800 dark:hover:text-slate-100"
            :title="plegado ? 'Desplegar menú' : 'Plegar menú'">
            <span class="sr-only">Plegar o desplegar el menú</span>
            <i class="ri-arrow-left-double-line text-lg lg:[.menu-plegado_&]:hidden"></i>
            <i class="ri-arrow-right-double-line hidden text-lg lg:[.menu-plegado_&]:block"></i>
        </button>
    </div>

    {{-- Navegación --}}
    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-4 lg:[.menu-plegado_&]:px-2">
        <ul class="space-y-1">
            @foreach ($links as $link)
                @continue(($link['solo_admin'] ?? false) && !auth()->user()?->hasRole('admin'))
                <li>
                    @isset($link['header'])
                        <div class="px-2 pb-1 pt-4 text-xs font-medium uppercase tracking-wider text-slate-500 {{ $soloAbierto }} dark:text-slate-400">
                            {{ $link['header'] }}
                        </div>
                        <div class="mx-2 my-3 hidden border-t border-slate-200 lg:[.menu-plegado_&]:block dark:border-slate-800"></div>
                    @else
                        @php
                            $clases = 'flex h-9 w-full items-center gap-3 rounded-lg px-2 text-sm font-medium transition-colors lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0 '
                                .($link['active']
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100');
                        @endphp
                        @if (! empty($link['evento']))
                            {{-- Abre algo en la misma pantalla en vez de navegar --}}
                            <button type="button" title="{{ $link['name'] }}"
                                x-on:click="sidebarOpen = false; $dispatch('{{ $link['evento'] }}')"
                                class="{{ $clases }}">
                                <i class="{{ $link['icon'] }} flex-none text-lg"></i>
                                <span class="truncate {{ $soloAbierto }}">{{ $link['name'] }}</span>
                            </button>
                        @else
                            <a href="{{ $link['href'] }}" @click="sidebarOpen = false" title="{{ $link['name'] }}"
                                @if ($link['active']) aria-current="page" @endif
                                class="{{ $clases }}">
                                <i class="{{ $link['icon'] }} flex-none text-lg"></i>
                                <span class="truncate {{ $soloAbierto }}">{{ $link['name'] }}</span>
                            </a>
                        @endif
                    @endisset
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Quién está dentro --}}
    @if ($usuario)
        <div class="flex-none border-t border-slate-200 p-2 dark:border-slate-800">
            <a href="{{ route('profile.show') }}" title="{{ $usuario->name }}"
                class="flex items-center gap-2.5 rounded-lg p-1.5 transition-colors hover:bg-slate-100 lg:[.menu-plegado_&]:justify-center dark:hover:bg-slate-800">
                <img src="{{ $usuario->profile_photo_url }}" alt="" class="h-8 w-8 flex-none rounded-full object-cover">
                <span class="flex min-w-0 flex-col {{ $soloAbierto }}">
                    <span class="flex items-center gap-1.5">
                        <span class="truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $usuario->name }}</span>
                        @if ($rol)
                            <span class="flex-none rounded-full bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase leading-none text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $rol }}</span>
                        @endif
                    </span>
                    <span class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $usuario->email }}</span>
                </span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" title="Cerrar sesión"
                    class="flex h-8 w-full items-center gap-3 rounded-lg px-2 text-[13px] font-medium text-red-600 transition-colors hover:bg-red-50 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0 dark:text-red-400 dark:hover:bg-red-500/10">
                    <i class="ri-logout-box-r-line flex-none text-lg"></i>
                    <span class="{{ $soloAbierto }}">Cerrar sesión</span>
                </button>
            </form>
        </div>
    @endif
</aside>
