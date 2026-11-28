{{--
    Estructura del documento (diseño «Creador Studio»).

    Lo que no cambia: el orden se guarda al soltar (SortableJS lee
    data-ordenable / data-padre / data-id / data-asa) y los modales se abren
    con los mismos eventos. Buscar, filtrar y plegar se hacen en el navegador,
    sin ir al servidor: solo esconden filas, no tocan el orden.
--}}
@php
    $btnSecundario = 'inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950';
    $btnPrimario = 'inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950';
    $btnChico = 'inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-[13px] font-medium text-slate-700 transition-colors hover:border-indigo-300 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-indigo-500/60 dark:hover:text-indigo-300';
    $btnIcono = 'inline-flex h-8 w-8 flex-none items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100';
    $itemMenu = 'flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-[13px] text-slate-700 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100';
    $itemPeligro = 'flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-[13px] text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10';
    $menuCaja = 'absolute right-0 top-full z-30 mt-1 w-64 rounded-lg border border-slate-200 bg-white p-1 shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900';
    $asa = 'flex-none cursor-grab text-slate-300 transition-colors hover:text-slate-500 active:cursor-grabbing dark:text-slate-600 dark:hover:text-slate-400';
    $segmento = 'inline-flex h-8 items-center gap-1.5 whitespace-nowrap rounded-md px-2.5 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $segmentoActivo = 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-slate-100';
    $segmentoLibre = 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100';
    $publicadas = $totalPaginas - $borradores;
@endphp

<div wire:ignore.self x-data="{
        buscar: '',
        estado: 'todas',
        sinCapturas: false,
        plegados: {},
        filtrando() { return this.buscar.trim() !== '' || this.estado !== 'todas' || this.sinCapturas },
        abierta(clave) { return this.filtrando() || ! this.plegados[clave] },
        alternar(clave) { this.plegados[clave] = ! this.plegados[clave] },
        todas(plegar) {
            this.$root.querySelectorAll('[data-plegable]').forEach((el) => this.plegados[el.dataset.plegable] = plegar)
        },
        normalizar(texto) { return texto.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '') },
        ver(fila) {
            const texto = this.normalizar(this.buscar.trim());
            if (texto !== '' && ! fila.dataset.buscar.includes(texto)) return false;
            if (this.estado !== 'todas' && fila.dataset.estado !== this.estado) return false;
            if (this.sinCapturas && fila.dataset.capturas !== '0') return false;
            return true;
        },
        hayVisibles(caja) { return [...caja.querySelectorAll('[data-buscar]')].some((fila) => this.ver(fila)) },
        mostrar(caja) { return ! this.filtrando() || this.hayVisibles(caja) },
    }">

    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">Contenido</h1>
                @if ($project->version)
                    <span class="inline-flex h-6 items-center rounded-full bg-indigo-50 px-2.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">v{{ $project->version }}</span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Organiza las secciones, categorías y páginas en el orden en que las leerá el cliente.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 xl:flex-none xl:flex-nowrap">
            <div class="flex h-10 items-center gap-2 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.5 text-[13px] text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <span class="h-2 w-2 rounded-full bg-indigo-500"></span>
                <span><span class="font-medium text-slate-900 tabular-nums dark:text-slate-100">{{ $secciones->count() }}</span> {{ $secciones->count() === 1 ? 'sección' : 'secciones' }}</span>
                <span class="text-slate-300 dark:text-slate-600">•</span>
                <span><span class="font-medium text-slate-900 tabular-nums dark:text-slate-100">{{ $totalPaginas }}</span> {{ $totalPaginas === 1 ? 'página' : 'páginas' }}</span>
                @if ($borradores > 0)
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <span><span class="font-medium text-amber-600 tabular-nums dark:text-amber-400">{{ $borradores }}</span> en borrador</span>
                @endif
            </div>

            <a href="{{ route('admin.projects.preview', $project->id) }}" target="_blank" rel="noopener" class="{{ $btnSecundario }}">
                <i class="ri-eye-line text-base"></i> Ver el documento
            </a>

            @can('editContent', $project)
                <button type="button" x-on:click="$dispatch('etiquetas-abrir')" class="{{ $btnSecundario }}">
                    <i class="ri-price-tag-3-line text-base"></i> Etiquetas
                </button>

                <button type="button" x-on:click="$dispatch('seccion-crear', { projectId: {{ $project->id }} })" class="{{ $btnPrimario }}">
                    <i class="ri-add-line text-base"></i> Nueva sección
                </button>
            @endcan
        </div>
    </div>

    @if ($secciones->isEmpty())
        {{-- Pantalla vacía: una invitación a empezar, no un mensaje de error --}}
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center dark:border-slate-700 dark:bg-slate-900">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                <i class="ri-folder-2-line text-2xl"></i>
            </span>
            <p class="mt-4 font-medium text-slate-900 dark:text-slate-100">Este documento todavía no tiene contenido.</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">
                Empieza por una sección: es cada uno de los botones que verá el cliente
                en el menú, como «Zoom Phone» o «Uso de teléfonos».
            </p>
            @can('editContent', $project)
                <button type="button" class="{{ $btnPrimario }} mt-5"
                    x-on:click="$dispatch('seccion-crear', { projectId: {{ $project->id }} })">
                    <i class="ri-add-line text-base"></i> Crear la primera sección
                </button>
            @endcan
        </div>
    @else
        {{-- Barra: buscar, filtrar y plegar --}}
        <div class="mt-6 flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-2 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] md:flex-row md:items-center md:justify-between dark:border-slate-800 dark:bg-slate-900">
            <div class="relative w-full md:max-w-sm">
                <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" x-model="buscar" placeholder="Buscar en la estructura del documento…" aria-label="Buscar página"
                    class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-0.5 rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800" role="radiogroup" aria-label="Estado de la página">
                    @foreach (['todas' => ['Todas', $totalPaginas], 'publicada' => ['Publicadas', $publicadas], 'borrador' => ['Borradores', $borradores]] as $clave => [$nombre, $cuantas])
                        <button type="button" role="radio" x-on:click="estado = '{{ $clave }}'"
                            x-bind:aria-checked="estado === '{{ $clave }}'"
                            x-bind:class="estado === '{{ $clave }}' ? '{{ $segmentoActivo }}' : '{{ $segmentoLibre }}'"
                            class="{{ $segmento }}">
                            {{ $nombre }} <span class="text-xs tabular-nums text-slate-400">{{ $cuantas }}</span>
                        </button>
                    @endforeach
                </div>

                @if ($sinCapturas > 0)
                    <button type="button" x-on:click="sinCapturas = ! sinCapturas" x-bind:aria-pressed="sinCapturas"
                        x-bind:class="sinCapturas
                            ? 'border-red-300 bg-red-50 text-red-700 dark:border-red-500/50 dark:bg-red-500/10 dark:text-red-300'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-red-300 hover:text-red-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                        title="Páginas sin ninguna imagen">
                        <i class="ri-alert-line text-base text-red-500"></i>
                        Sin capturas <span class="tabular-nums">({{ $sinCapturas }})</span>
                    </button>
                @endif

                <div class="flex items-center gap-0.5 rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800">
                    <button type="button" x-on:click="todas(false)" class="{{ $segmento }} {{ $segmentoLibre }}" title="Expandir todo">
                        <i class="ri-expand-up-down-line text-base"></i> <span class="hidden xl:inline">Expandir</span>
                    </button>
                    <button type="button" x-on:click="todas(true)" class="{{ $segmento }} {{ $segmentoLibre }}" title="Colapsar todo">
                        <i class="ri-contract-up-down-line text-base"></i> <span class="hidden xl:inline">Colapsar</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Índice del documento. La numeración es el orden real de lectura. --}}
        <ol class="mt-4 space-y-4 pb-16" data-ordenable="seccion" wire:key="secciones">
            @foreach ($secciones as $iSeccion => $seccion)
                @php
                    $paginasSeccion = $seccion->categories->flatMap->pages->concat($seccion->pages);
                    $ultimoCambio = $paginasSeccion->max('updated_at');
                    $borradoresSeccion = $paginasSeccion->filter->esBorrador()->count();
                @endphp
                <li x-show="mostrar($el)" class="rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900"
                    data-id="{{ $seccion->id }}" data-plegable="s-{{ $seccion->id }}" wire:key="s-{{ $seccion->id }}">

                    {{-- Cabecera de la sección --}}
                    <div class="flex flex-wrap items-center gap-3 rounded-t-xl border-b border-slate-100 bg-slate-50/60 px-3 py-3 sm:px-4 dark:border-slate-800 dark:bg-slate-800/30"
                        x-bind:class="abierta('s-{{ $seccion->id }}') ? '' : 'rounded-b-xl border-b-transparent'">
                        <div class="flex w-full min-w-0 items-center gap-2 sm:w-auto sm:flex-1">
                            @can('editContent', $project)
                                <span data-asa class="{{ $asa }}" title="Arrastrar para reordenar"><i class="ri-draggable text-lg"></i></span>
                            @endcan
                            <button type="button" x-on:click="alternar('s-{{ $seccion->id }}')" class="{{ $btnIcono }} h-7 w-7"
                                x-bind:aria-expanded="abierta('s-{{ $seccion->id }}')" title="Mostrar u ocultar">
                                <i class="ri-arrow-down-s-line text-xl transition-transform duration-200"
                                    x-bind:class="abierta('s-{{ $seccion->id }}') ? '' : '-rotate-90'"></i>
                            </button>
                            <span class="hidden h-9 w-9 flex-none items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 sm:flex dark:bg-indigo-500/10 dark:text-indigo-300">
                                <i class="ri-folder-2-line text-lg"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                        <span class="tabular-nums text-slate-400">{{ $iSeccion + 1 }}.</span> {{ $seccion->name }}
                                    </h2>
                                    @if ($seccion->estaActiva())
                                        <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 text-xs font-medium text-green-700 dark:bg-green-500/10 dark:text-green-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>{{ $seccion->status->label() }}
                                        </span>
                                    @else
                                        <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-amber-50 px-2.5 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>{{ $seccion->status->label() }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $seccion->pages_count }} {{ $seccion->pages_count === 1 ? 'página' : 'páginas' }}
                                    @if ($borradoresSeccion) · {{ $borradoresSeccion }} en borrador @endif
                                    · <span class="font-mono">/{{ $seccion->slug }}</span>
                                    @if ($ultimoCambio) · Actualizado {{ $ultimoCambio->diffForHumans() }} @endif
                                </p>
                                @if ($seccion->description)
                                    <p class="mt-0.5 truncate text-[13px] text-slate-500 dark:text-slate-400">{{ $seccion->description }}</p>
                                @endif
                            </div>
                        </div>

                        @can('editContent', $project)
                            <div class="ms-auto flex flex-none items-center gap-1.5">
                                <button type="button" class="{{ $btnChico }}"
                                    x-on:click="$dispatch('categoria-crear', { sectionId: {{ $seccion->id }} })">
                                    <i class="ri-folder-add-line text-base"></i> Categoría
                                </button>
                                <button type="button" class="{{ $btnChico }}"
                                    x-on:click="$dispatch('pagina-crear', { sectionId: {{ $seccion->id }} })">
                                    <i class="ri-file-add-line text-base"></i> Página
                                </button>

                                <div class="relative" x-data="{ menu: false }" x-on:click.outside="menu = false" x-on:keydown.escape="menu = false">
                                    <button type="button" class="{{ $btnIcono }}" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" title="Más acciones de la sección">
                                        <span class="sr-only">Más acciones</span>
                                        <i class="ri-more-2-fill text-lg"></i>
                                    </button>
                                    <div x-show="menu" x-cloak x-transition.opacity.duration.100ms class="{{ $menuCaja }}">
                                        <button type="button" class="{{ $itemMenu }}" x-on:click="menu = false; $dispatch('seccion-editar', { id: {{ $seccion->id }} })">
                                            <i class="ri-pencil-line text-base text-slate-400"></i> Editar sección
                                        </button>
                                        <button type="button" class="{{ $itemMenu }}" x-on:click="menu = false; $dispatch('paginas-traer', { sectionId: {{ $seccion->id }} })">
                                            <i class="ri-download-2-line text-base text-slate-400"></i> Traer páginas de otro documento
                                        </button>
                                        <button type="button" class="{{ $itemMenu }}" x-on:click="menu = false" wire:click="duplicarSeccion({{ $seccion->id }})">
                                            <i class="ri-file-copy-line text-base text-slate-400"></i> Duplicar sección
                                        </button>
                                        <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                        <button type="button" class="{{ $itemPeligro }}" x-on:click="menu = false" wire:click="confirmarEliminarSeccion({{ $seccion->id }})">
                                            <i class="ri-delete-bin-line text-base"></i> Eliminar sección
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endcan
                    </div>

                    {{-- Cuerpo: categorías y páginas --}}
                    <div class="space-y-2 p-2 sm:p-3" x-show="abierta('s-{{ $seccion->id }}')">
                        <ol class="space-y-2" data-ordenable="categoria" data-padre="{{ $seccion->id }}" wire:key="cats-{{ $seccion->id }}">
                            @foreach ($seccion->categories as $iCategoria => $categoria)
                                <li data-id="{{ $categoria->id }}" data-plegable="c-{{ $categoria->id }}" wire:key="c-{{ $categoria->id }}"
                                    x-show="mostrar($el)"
                                    class="group/cat rounded-lg bg-slate-50/70 p-2 dark:bg-slate-800/30">
                                    <div class="flex flex-wrap items-center gap-2 px-1 py-0.5">
                                        <div class="flex w-full min-w-0 items-center gap-1.5 sm:w-auto sm:flex-1">
                                            @can('editContent', $project)
                                                <span data-asa class="{{ $asa }}" title="Arrastrar para reordenar"><i class="ri-draggable text-base"></i></span>
                                            @endcan
                                            <button type="button" x-on:click="alternar('c-{{ $categoria->id }}')" class="{{ $btnIcono }} h-6 w-6"
                                                x-bind:aria-expanded="abierta('c-{{ $categoria->id }}')" title="Mostrar u ocultar">
                                                <i class="ri-arrow-down-s-line text-lg transition-transform duration-200"
                                                    x-bind:class="abierta('c-{{ $categoria->id }}') ? '' : '-rotate-90'"></i>
                                            </button>
                                            <i class="ri-folder-open-line text-base text-slate-400"></i>
                                            <span class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">
                                                <span class="tabular-nums text-slate-400">{{ $iSeccion + 1 }}.{{ $iCategoria + 1 }}</span> {{ $categoria->name }}
                                            </span>
                                            <span class="flex-none text-xs text-slate-400">
                                                ({{ $categoria->pages->count() }} {{ $categoria->pages->count() === 1 ? 'página' : 'páginas' }})
                                            </span>
                                        </div>

                                        @can('editContent', $project)
                                            <span class="ms-auto flex flex-none items-center gap-1 transition-opacity lg:opacity-60 lg:group-hover/cat:opacity-100 lg:focus-within:opacity-100">
                                                <button type="button" class="{{ $btnChico }} h-7 px-2 text-xs"
                                                    x-on:click="$dispatch('pagina-crear', { sectionId: {{ $seccion->id }}, categoryId: {{ $categoria->id }} })">
                                                    <i class="ri-add-line text-sm"></i> Página
                                                </button>
                                                <button type="button" class="{{ $btnIcono }} h-7 w-7" title="Editar categoría"
                                                    x-on:click="$dispatch('categoria-editar', { id: {{ $categoria->id }} })">
                                                    <i class="ri-pencil-line"></i>
                                                </button>
                                                <button type="button" class="{{ $btnIcono }} h-7 w-7 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10 dark:hover:!text-red-400" title="Eliminar categoría"
                                                    wire:click="confirmarEliminarCategoria({{ $categoria->id }})">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </span>
                                        @endcan
                                    </div>

                                    {{-- Páginas de la categoría --}}
                                    <ol class="relative mt-1.5 ms-3 space-y-1.5 border-s-2 border-slate-200 ps-3 sm:ms-5 dark:border-slate-700"
                                        x-show="abierta('c-{{ $categoria->id }}')"
                                        data-ordenable="pagina" data-padre="{{ $categoria->id }}" wire:key="pags-{{ $categoria->id }}">
                                        @forelse ($categoria->pages as $iPagina => $pagina)
                                            @include('admin.content.partials.pagina', [
                                                'pagina' => $pagina,
                                                'numero' => ($iSeccion + 1).'.'.($iCategoria + 1).'.'.($iPagina + 1),
                                                'project' => $project,
                                                'contexto' => $seccion->name.' '.$categoria->name,
                                            ])
                                        @empty
                                            <li class="px-2 py-1.5 text-xs text-slate-400">Sin páginas todavía.</li>
                                        @endforelse
                                    </ol>
                                </li>
                            @endforeach
                        </ol>

                        {{-- Páginas sueltas, sin categoría --}}
                        @if ($seccion->pages->isNotEmpty())
                            <div x-show="mostrar($el)" class="rounded-lg border border-dashed border-slate-200 p-2 dark:border-slate-700">
                                <p class="flex items-center gap-1.5 px-1 py-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <i class="ri-file-text-line text-sm"></i> Sin categoría
                                </p>
                                <ol class="mt-1.5 space-y-1.5" data-ordenable="pagina"
                                    data-padre="" wire:key="sueltas-{{ $seccion->id }}">
                                    @foreach ($seccion->pages as $pagina)
                                        @include('admin.content.partials.pagina', [
                                            'pagina' => $pagina,
                                            'numero' => '—',
                                            'project' => $project,
                                            'contexto' => $seccion->name,
                                        ])
                                    @endforeach
                                </ol>
                            </div>
                        @endif

                        @if ($seccion->categories->isEmpty() && $seccion->pages->isEmpty())
                            <p class="px-2 py-3 text-center text-[13px] text-slate-400">
                                Sección vacía. Agrega una categoría o una página.
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        <div x-show="filtrando() && ! hayVisibles($root)" x-cloak
            class="-mt-12 mb-16 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900">
            <i class="ri-search-line text-2xl text-slate-400"></i>
            <p class="mt-2 text-sm font-medium text-slate-900 dark:text-slate-100">Ninguna página coincide con la búsqueda o el filtro.</p>
            <button type="button" x-on:click="buscar = ''; estado = 'todas'; sinCapturas = false"
                class="mt-3 text-[13px] font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Quitar filtros</button>
        </div>

        {{-- Ayuda fija abajo: cómo se reordena --}}
        @can('editContent', $project)
            <div class="pointer-events-none fixed inset-x-0 bottom-4 z-20 hidden justify-center px-4 sm:flex lg:left-60 lg:[.menu-plegado_&]:left-16">
                <div class="pointer-events-auto flex items-center gap-2 rounded-full bg-slate-900/90 px-4 py-2 text-xs text-slate-100 shadow-xl backdrop-blur-md dark:bg-slate-700/90">
                    <i class="ri-draggable text-sm text-indigo-300"></i>
                    <span>Arrastra desde el asa para reordenar secciones, categorías y páginas</span>
                    <span class="text-slate-500">•</span>
                    <span class="flex items-center gap-1 text-white/80"><i class="ri-check-line text-sm text-indigo-300"></i> El orden se guarda al soltar</span>
                </div>
            </div>
        @endcan
    @endif
</div>

@script
<script>
    window.iniciarOrdenables();
    Livewire.hook('morphed', () => window.iniciarOrdenables());
</script>
@endscript
