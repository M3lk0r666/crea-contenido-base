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
        // El rótulo sigue la misma regla que sus opciones: sin ellas no se muestra.
        ['header' => 'Administración', 'solo_admin' => true],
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

    // Plegado: en escritorio el menú puede quedarse en 68 px, solo iconos.
    // Todo se resuelve con la clase «menu-plegado» en <html>, que se pone
    // antes de pintar; por eso aquí son variantes y no estado de Alpine.
    $soloAbierto = 'lg:[.menu-plegado_&]:hidden';
    // Los nombres no se borran al plegar: quedan para el lector de pantalla.
    $nombrePlegado = 'lg:[.menu-plegado_&]:sr-only';
@endphp

{{-- Menú lateral de Editorial Sand (fase 6.4, DESIGN_SYSTEM §8.8) --}}
<aside id="top-bar-sidebar"
    class="fixed left-0 top-0 z-50 flex h-full w-ui-sidebar flex-col border-r border-ui-border bg-ui-surface transition-[transform,width] duration-200 lg:translate-x-0 lg:[.menu-plegado_&]:w-ui-sidebar-plegado"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Menú lateral">

    {{-- Marca y botón para plegar: misma altura que la barra superior --}}
    <div class="flex h-ui-topbar flex-none items-center justify-between gap-2 border-b border-ui-border px-4 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3 rounded-ui-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary {{ $soloAbierto }}">
            @if ($logoEmpresa)
                <img src="{{ $logoEmpresa }}" alt="" class="h-7 w-7 flex-none rounded-ui-sm object-contain">
            @else
                <span class="flex h-7 w-7 flex-none items-center justify-center rounded-ui-sm bg-ui-primary text-ui-on-primary" aria-hidden="true">
                    <i class="ri-book-open-line text-sm"></i>
                </span>
            @endif
            <span class="line-clamp-2 min-w-0 font-ui-display text-ui-title-md text-ui-on-surface">{{ config('app.name') }}</span>
        </a>

        <button type="button" @click="plegar()"
            class="ui-btn ui-btn-terciario ui-btn-icono ui-btn-compacto hidden lg:inline-flex"
            :title="plegado ? 'Desplegar menú' : 'Plegar menú'"
            :aria-expanded="plegado ? 'false' : 'true'" aria-controls="top-bar-sidebar">
            <span class="sr-only">Plegar o desplegar el menú</span>
            <i class="ri-sidebar-fold-line lg:[.menu-plegado_&]:hidden" aria-hidden="true"></i>
            <i class="ri-sidebar-unfold-line hidden lg:[.menu-plegado_&]:inline" aria-hidden="true"></i>
        </button>
    </div>

    {{-- Navegación --}}
    <nav class="barra-discreta flex-1 overflow-y-auto overflow-x-hidden px-3 py-3 lg:[.menu-plegado_&]:px-0" aria-label="Navegación principal">
        <ul class="flex flex-col gap-0.5">
            @foreach ($links as $link)
                @continue(($link['solo_admin'] ?? false) && !auth()->user()?->hasRole('admin'))
                <li>
                    @isset($link['header'])
                        <div class="px-3 pb-1 pt-4 text-ui-label-sm uppercase text-ui-on-surface-muted {{ $soloAbierto }}">
                            {{ $link['header'] }}
                        </div>
                        <div class="mx-auto my-2 hidden h-px w-8 bg-ui-border lg:[.menu-plegado_&]:block" aria-hidden="true"></div>
                    @else
                        @php
                            $clases = 'flex h-9 w-full items-center gap-3 rounded-ui-sm px-3 text-ui-label-lg transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary lg:[.menu-plegado_&]:mx-auto lg:[.menu-plegado_&]:h-10 lg:[.menu-plegado_&]:w-10 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0 '
                                .($link['active']
                                    ? 'bg-ui-primary-soft text-ui-on-primary-soft'
                                    : 'text-ui-on-surface-muted hover:bg-ui-surface-secondary hover:text-ui-on-surface');
                        @endphp
                        @if (! empty($link['evento']))
                            {{-- Abre algo en la misma pantalla en vez de navegar --}}
                            <button type="button" title="{{ $link['name'] }}"
                                x-on:click="sidebarOpen = false; $dispatch('{{ $link['evento'] }}')"
                                class="{{ $clases }}">
                                <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                                <span class="truncate {{ $nombrePlegado }}">{{ $link['name'] }}</span>
                            </button>
                        @else
                            <a href="{{ $link['href'] }}" @click="sidebarOpen = false" title="{{ $link['name'] }}"
                                @if ($link['active']) aria-current="page" @endif
                                class="{{ $clases }}">
                                <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                                <span class="truncate {{ $nombrePlegado }}">{{ $link['name'] }}</span>
                            </a>
                        @endif
                    @endisset
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Quién está dentro --}}
    @if ($usuario)
        <div class="flex-none border-t border-ui-border p-3 lg:[.menu-plegado_&]:px-0">
            <a href="{{ route('profile.show') }}" title="{{ $usuario->name }}"
                class="flex items-center gap-3 rounded-ui-sm p-1.5 transition-colors duration-ui-state hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary lg:[.menu-plegado_&]:mx-auto lg:[.menu-plegado_&]:w-10 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:p-1">
                <img src="{{ $usuario->profile_photo_url }}" alt="" class="h-8 w-8 flex-none rounded-full border border-ui-border object-cover">
                <span class="flex min-w-0 flex-col {{ $nombrePlegado }}">
                    <span class="flex items-center gap-1.5">
                        <span class="truncate text-ui-title-sm text-ui-on-surface">{{ $usuario->name }}</span>
                        @if ($rol)
                            <span class="flex-none rounded-ui-xs bg-ui-primary-soft px-1.5 py-0.5 text-ui-label-sm uppercase text-ui-on-primary-soft">{{ $rol }}</span>
                        @endif
                    </span>
                    <span class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $usuario->email }}</span>
                </span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" title="Cerrar sesión"
                    class="flex h-9 w-full items-center gap-3 rounded-ui-sm px-3 text-ui-label-lg text-ui-error transition-colors duration-ui-state hover:bg-ui-error-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary lg:[.menu-plegado_&]:mx-auto lg:[.menu-plegado_&]:h-10 lg:[.menu-plegado_&]:w-10 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0">
                    <i class="ri-logout-box-r-line flex-none text-lg" aria-hidden="true"></i>
                    <span class="{{ $nombrePlegado }}">Cerrar sesión</span>
                </button>
            </form>
        </div>
    @endif
</aside>
