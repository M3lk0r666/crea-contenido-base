@php
    /*
     * Navegación del portal: UNA sola definición (fase 6.6.7).
     *
     * De aquí salen las dos formas del menú: la abierta (260 px, rótulos y
     * opciones) y la plegada (68 px, un icono por categoría con su menú
     * flotante). El permiso se decide una vez por opción y una categoría sin
     * opciones visibles no se dibuja en ninguna de las dos.
     *
     * El permiso es el de siempre: «solo_admin» = rol admin.
     */
    $esAdmin = (bool) auth()->user()?->hasRole('admin');

    $grupos = [
        [
            'clave' => 'panel',
            'enlace' => [
                'name' => 'Panel',
                'icon' => 'ri-dashboard-line',
                'href' => route('admin.dashboard'),
                'active' => request()->routeIs('admin.dashboard'),
            ],
        ],
        [
            'clave' => 'contenido',
            'titulo' => 'Contenido',
            'icono' => 'ri-stack-line',
            'opciones' => [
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
                    // Contenido, editor de páginas y estructura cuelgan de un proyecto.
                    'active' => request()->routeIs('admin.projects.*', 'admin.pages.*'),
                ],
            ],
        ],
        [
            'clave' => 'entrega',
            'titulo' => 'Entrega',
            'icono' => 'ri-box-3-line',
            'opciones' => [
                [
                    'name' => 'Construcciones',
                    'icon' => 'ri-archive-2-line',
                    'href' => route('admin.builds.index'),
                    'active' => request()->routeIs('admin.builds.*'),
                ],
            ],
        ],
        [
            'clave' => 'ayuda',
            'titulo' => 'Ayuda',
            'icono' => 'ri-book-read-line',
            'opciones' => [
                [
                    'name' => 'Cómo escribir',
                    'icon' => 'ri-book-open-line',
                    // Se abre en un panel lateral para no perder lo que se está escribiendo.
                    'evento' => 'ayuda-abrir',
                    'href' => route('admin.ayuda.escribir'),
                    'active' => request()->routeIs('admin.ayuda.*'),
                ],
            ],
        ],
        [
            'clave' => 'administracion',
            'titulo' => 'Administración',
            'icono' => 'ri-shield-user-line',
            'opciones' => [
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
            ],
        ],
    ];

    // Permisos una sola vez; las categorías vacías se van.
    $grupos = collect($grupos)
        ->map(function ($grupo) use ($esAdmin) {
            if (isset($grupo['opciones'])) {
                $grupo['opciones'] = array_values(array_filter(
                    $grupo['opciones'],
                    fn ($opcion) => ! ($opcion['solo_admin'] ?? false) || $esAdmin
                ));
                $grupo['activo'] = collect($grupo['opciones'])->contains('active', true);
            }

            return $grupo;
        })
        ->filter(fn ($grupo) => isset($grupo['enlace']) || count($grupo['opciones']) > 0)
        ->values();

    $usuario = auth()->user();
    $rol = $usuario?->getRoleNames()->first();

    // Plegado: en escritorio el menú puede quedarse en 68 px. Todo se resuelve
    // con la clase «menu-plegado» en <html>, que se pone antes de pintar; por
    // eso aquí son variantes y no estado de Alpine.
    $soloAbierto = 'lg:[.menu-plegado_&]:hidden';
    $soloPlegado = 'hidden lg:[.menu-plegado_&]:flex';
    // Los nombres no se borran al plegar: quedan para el lector de pantalla.
    $nombrePlegado = 'lg:[.menu-plegado_&]:sr-only';

    // Opción de la forma abierta. La activa lleva fondo suave y una línea
    // vertical a la izquierda en el color primario (además de aria-current).
    $claseOpcion = fn (bool $activa) => 'relative flex h-9 w-full items-center gap-3 rounded-ui-sm px-3 text-ui-label-lg transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary '
        .($activa
            ? 'bg-ui-primary-soft font-semibold text-ui-on-primary-soft before:absolute before:inset-y-1.5 before:left-0 before:w-[3px] before:rounded-full before:bg-ui-primary'
            : 'text-ui-on-surface-muted hover:bg-ui-surface-secondary hover:text-ui-on-surface');

    // Icono de la forma plegada (categoría o acción directa).
    $claseIcono = fn (bool $activa) => 'relative mx-auto flex h-10 w-10 items-center justify-center rounded-ui-sm transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary '
        .($activa
            ? 'bg-ui-primary-soft text-ui-on-primary-soft before:absolute before:inset-y-2 before:-left-[14px] before:w-[3px] before:rounded-full before:bg-ui-primary'
            : 'text-ui-on-surface-muted hover:bg-ui-surface-secondary hover:text-ui-on-surface');
@endphp

{{--
    Menú flotante del menú plegado (fase 6.6.7). Solo actúa en escritorio con
    el menú plegado; abierto o en el celular no hace nada. Se coloca a la
    derecha del icono y se recorre hacia arriba si no cabe abajo.
--}}
<script>
    window.menuFlotante = (clave = null) => ({
        abierto: false,
        arriba: 0,
        izquierda: 0,
        espera: null,
        // Abierto con clic o teclado: ya no se cierra al salir el ratón.
        fijo: false,
        init() {
            // Solo uno abierto a la vez.
            window.addEventListener('menu-flotante', (e) => { if (e.detail !== this) this.abierto = false; });
            window.addEventListener('resize', () => { this.abierto = false; });
        },
        activo() {
            return document.documentElement.classList.contains('menu-plegado')
                && window.matchMedia('(min-width: 1024px)').matches;
        },
        abrir(enfocar = false) {
            if (! this.activo()) return;
            if (enfocar) this.fijo = true;
            clearTimeout(this.espera);
            window.dispatchEvent(new CustomEvent('menu-flotante', { detail: this }));
            const caja = this.$refs.boton.getBoundingClientRect();
            this.izquierda = Math.round(caja.right + 10);
            this.arriba = Math.round(caja.top);
            this.abierto = true;
            this.$nextTick(() => {
                const alto = this.$refs.menu.offsetHeight;
                this.arriba = Math.round(Math.max(8, Math.min(caja.top, window.innerHeight - alto - 8)));
                if (enfocar) this.$refs.menu.querySelector('a,button')?.focus();
            });
        },
        // Con ratón el menú ya se abrió al pasar por encima: el clic lo deja
        // fijo en vez de cerrarlo. Un segundo clic sí lo cierra.
        alternar() {
            if (this.abierto && this.fijo) return this.cerrar();
            this.abrir();
            this.fijo = this.abierto;
        },
        cerrarLuego() {
            if (this.fijo) return;
            clearTimeout(this.espera);
            this.espera = setTimeout(() => { this.abierto = false; }, 180);
        },
        cerrar(enfocar = false) {
            clearTimeout(this.espera);
            const estaba = this.abierto;
            this.abierto = false;
            this.fijo = false;
            if (enfocar && estaba) this.$refs.boton.focus();
        },
        salir(evento) { if (! this.$root.contains(evento.relatedTarget)) { this.fijo = false; this.cerrarLuego(); } },
        mover(paso) {
            const opciones = [...this.$refs.menu.querySelectorAll('a,button')];
            const i = opciones.indexOf(document.activeElement);
            opciones[(i + paso + opciones.length) % opciones.length]?.focus();
        },
    });
</script>

{{-- Menú lateral de Editorial Sand (fase 6.4; navegación agrupada e identidad, fase 6.6.7) --}}
<aside id="top-bar-sidebar"
    class="fixed left-0 top-0 z-50 flex h-full w-ui-sidebar flex-col border-r border-ui-border bg-ui-surface transition-[transform,width] duration-200 lg:translate-x-0 lg:[.menu-plegado_&]:w-ui-sidebar-plegado"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Menú lateral">

    {{--
        Identidad del producto y botón para plegar (fase 6.7.7, R-79): misma
        altura que la barra superior. Abierto: símbolo y nombre Doc’s Studio
        (<x-marca>, Stitch 00-identidad-visual / 02-app-shell) y el botón para
        plegar. Plegado: solo el símbolo, centrado, como la «marca compacta» de
        Stitch 02-app-shell; el botón para desplegar pasa a la barra superior.
        Es la marca del portal: ni APP_NAME ni la empresa emisora.
    --}}
    <div class="flex h-ui-topbar flex-none items-center justify-between gap-2 border-b border-ui-border px-4 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0">
        <x-marca variante="completa" :href="route('admin.dashboard')" data-identidad class="px-1 py-0.5 {{ $soloAbierto }}" />

        <x-marca variante="simbolo" tamano="md" :href="route('admin.dashboard')" data-identidad-plegada
            aria-label="Doc’s Studio · Panel" data-tip="Doc’s Studio" data-tip-lado="right" data-tip-plegado
            class="hidden lg:[.menu-plegado_&]:inline-flex" />

        <button type="button" @click="plegar()"
            class="ui-btn ui-btn-terciario ui-btn-icono ui-btn-compacto hidden lg:inline-flex lg:[.menu-plegado_&]:hidden"
            data-tip-lado="bottom" data-tip-siempre :data-tip="plegado ? 'Desplegar menú' : 'Plegar menú'"
            :aria-expanded="plegado ? 'false' : 'true'" aria-controls="top-bar-sidebar">
            <span class="sr-only">Plegar o desplegar el menú</span>
            <i class="ri-sidebar-fold-line" aria-hidden="true"></i>
        </button>
    </div>

    {{-- Navegación --}}
    <nav class="barra-discreta flex-1 overflow-y-auto overflow-x-hidden px-3 py-3 lg:[.menu-plegado_&]:px-0" aria-label="Navegación principal">

        {{-- Forma abierta: rótulos y opciones (también es la del menú móvil) --}}
        <ul class="flex flex-col gap-0.5 {{ $soloAbierto }}" data-menu-abierto>
            @foreach ($grupos as $grupo)
                @if (isset($grupo['enlace']))
                    @php $link = $grupo['enlace']; @endphp
                    <li>
                        <a href="{{ $link['href'] }}" @click="sidebarOpen = false"
                            @if ($link['active']) aria-current="page" @endif
                            class="{{ $claseOpcion($link['active']) }}">
                            <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                            <span class="truncate">{{ $link['name'] }}</span>
                        </a>
                    </li>
                @else
                    <li class="px-3 pb-1 pt-4 text-ui-label-sm uppercase text-ui-on-surface-muted" aria-hidden="true">
                        {{ $grupo['titulo'] }}
                    </li>
                    @foreach ($grupo['opciones'] as $link)
                        <li>
                            @if (! empty($link['evento']))
                                {{-- Abre algo en la misma pantalla en vez de navegar --}}
                                <button type="button"
                                    x-on:click="sidebarOpen = false; $dispatch('{{ $link['evento'] }}')"
                                    @if ($link['active']) aria-current="page" @endif
                                    class="{{ $claseOpcion($link['active']) }}">
                                    <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                                    <span class="truncate">{{ $link['name'] }}</span>
                                </button>
                            @else
                                <a href="{{ $link['href'] }}" @click="sidebarOpen = false"
                                    @if ($link['active']) aria-current="page" @endif
                                    class="{{ $claseOpcion($link['active']) }}">
                                    <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                                    <span class="truncate">{{ $link['name'] }}</span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>

        {{--
            Forma plegada (solo escritorio): un icono por categoría. El menú
            flotante se abre al pasar el ratón, al hacer clic o con el teclado
            (Enter, Espacio o flecha abajo/derecha); se cierra con Esc, al
            elegir, al salir del ratón o al llevar el foco a otro lado. Va con
            posición fija para no quedar recortado por el desplazamiento del
            menú ni empujar el área de trabajo.
        --}}
        <ul class="{{ $soloPlegado }} flex-col items-stretch gap-1" data-menu-plegado>
            @foreach ($grupos as $grupo)
                @if (isset($grupo['enlace']))
                    @php $link = $grupo['enlace']; @endphp
                    <li>
                        <a href="{{ $link['href'] }}" data-plegado="{{ $grupo['clave'] }}"
                            data-tip="{{ $link['name'] }}" data-tip-lado="right" data-tip-plegado
                            @if ($link['active']) aria-current="page" @endif
                            class="{{ $claseIcono($link['active']) }}">
                            <i class="{{ $link['icon'] }} text-lg" aria-hidden="true"></i>
                            <span class="sr-only">{{ $link['name'] }}</span>
                        </a>
                    </li>
                @else
                    @php $idMenu = 'menu-categoria-'.$grupo['clave']; @endphp
                    <li x-data="menuFlotante('{{ $grupo['clave'] }}')" @mouseenter="abrir()" @mouseleave="cerrarLuego()"
                        @focusout="salir($event)" @click.outside="cerrar()" @keydown.escape.stop="cerrar(true)">
                        <button type="button" x-ref="boton" data-plegado="{{ $grupo['clave'] }}"
                            @click="alternar()" @keydown.arrow-down.prevent="abrir(true)" @keydown.arrow-right.prevent="abrir(true)"
                            aria-controls="{{ $idMenu }}" :aria-expanded="abierto ? 'true' : 'false'"
                            class="{{ $claseIcono($grupo['activo']) }}">
                            <i class="{{ $grupo['icono'] }} text-lg" aria-hidden="true"></i>
                            <span class="sr-only">{{ $grupo['titulo'] }}@if ($grupo['activo']) (contiene la página actual)@endif</span>
                        </button>

                        <div x-ref="menu" id="{{ $idMenu }}" x-show="abierto" x-cloak
                            x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 -translate-x-1"
                            :style="`top:${arriba}px;left:${izquierda}px`"
                            @keydown.arrow-down.prevent="mover(1)" @keydown.arrow-up.prevent="mover(-1)"
                            @keydown.arrow-left.prevent="cerrar(true)"
                            class="ui-menu fixed z-[60] w-60 p-1.5" data-menu-flotante="{{ $grupo['clave'] }}">
                            <p class="px-2.5 pb-1.5 pt-1 text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $grupo['titulo'] }}</p>
                            <ul class="flex flex-col gap-0.5" aria-label="{{ $grupo['titulo'] }}">
                                @foreach ($grupo['opciones'] as $link)
                                    <li>
                                        @if (! empty($link['evento']))
                                            <button type="button" x-on:click="cerrar(); $dispatch('{{ $link['evento'] }}')"
                                                @if ($link['active']) aria-current="page" @endif
                                                class="{{ $claseOpcion($link['active']) }}">
                                                <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                                                <span class="truncate">{{ $link['name'] }}</span>
                                            </button>
                                        @else
                                            <a href="{{ $link['href'] }}" x-on:click="cerrar()"
                                                @if ($link['active']) aria-current="page" @endif
                                                class="{{ $claseOpcion($link['active']) }}">
                                                <i class="{{ $link['icon'] }} flex-none text-lg" aria-hidden="true"></i>
                                                <span class="truncate">{{ $link['name'] }}</span>
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>

    {{-- Quién está dentro --}}
    @if ($usuario)
        <div class="flex-none border-t border-ui-border p-3 lg:[.menu-plegado_&]:px-0">
            {{-- Se redibuja sola al guardar el nombre o quitar la foto en Perfil (T-63) --}}
            <livewire:identidad-de-cuenta lugar="lateral" />

            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" data-tip="Cerrar sesión" data-tip-lado="right" data-tip-plegado
                    class="flex h-9 w-full items-center gap-3 rounded-ui-sm px-3 text-ui-label-lg text-ui-error transition-colors duration-ui-state hover:bg-ui-error-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary lg:[.menu-plegado_&]:mx-auto lg:[.menu-plegado_&]:h-10 lg:[.menu-plegado_&]:w-10 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:px-0">
                    <i class="ri-logout-box-r-line flex-none text-lg" aria-hidden="true"></i>
                    <span class="{{ $nombrePlegado }}">Cerrar sesión</span>
                </button>
            </form>
        </div>
    @endif
</aside>
