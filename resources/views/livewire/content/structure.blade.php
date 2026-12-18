{{--
    Estructura del documento. Editorial Sand (fase 6.5.4).

    Lo que no cambia: el orden se guarda al soltar (SortableJS lee
    data-ordenable / data-padre / data-id / data-asa) y los modales se abren
    con los mismos eventos. Buscar, filtrar y plegar se hacen en el navegador,
    sin ir al servidor: solo esconden filas, no tocan el orden.

    Contrato de SortableJS (regla R-22): ningún elemento nuevo lleva data-id,
    data-ordenable, data-padre ni data-asa; las listas y sus wire:key son los
    mismos. El indicador de arrastre es la clase «arrastrando» (ghostClass),
    pintada con tokens en app.css.
--}}
@php
    $publicadas = $totalPaginas - $borradores;
    // Asa de arrastre: icono atenuado; el cursor dice que se puede mover.
    $asa = 'flex h-7 w-5 flex-none cursor-grab items-center justify-center rounded-ui-xs text-ui-on-surface-muted transition-colors duration-ui-state hover:text-ui-on-surface active:cursor-grabbing';
    // Botón de plegar
    $plegar = 'inline-flex h-7 w-7 flex-none items-center justify-center rounded-ui-sm text-ui-on-surface-muted transition-colors duration-ui-state hover:bg-ui-surface-secondary hover:text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary';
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

    {{-- Encabezado: título headline-lg (R-36), versión, descripción y acciones --}}
    <header class="space-y-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-ui-headline-lg text-ui-on-background">Contenido</h1>
                @if ($project->version)
                    <span class="ui-etiqueta font-ui-mono">v{{ $project->version }}</span>
                @endif
            </div>
            <p class="text-ui-body-md text-ui-on-surface-muted">
                Organiza las secciones, categorías y páginas en el orden en que las leerá el cliente.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- 7.0: a 320 px el resumen se desbordaba 18 px; debajo de sm se acomoda en dos líneas --}}
            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 rounded-ui-sm border border-ui-border bg-ui-surface px-3 py-1.5 text-ui-body-sm text-ui-on-surface-muted sm:h-ui-control sm:flex-nowrap sm:whitespace-nowrap sm:py-0">
                <span class="h-1.5 w-1.5 rounded-full bg-ui-primary" aria-hidden="true"></span>
                <span><span class="font-medium tabular-nums text-ui-on-surface">{{ $secciones->count() }}</span> {{ $secciones->count() === 1 ? 'sección' : 'secciones' }}</span>
                <span aria-hidden="true">·</span>
                <span><span class="font-medium tabular-nums text-ui-on-surface">{{ $totalPaginas }}</span> {{ $totalPaginas === 1 ? 'página' : 'páginas' }}</span>
                @if ($borradores > 0)
                    <span aria-hidden="true">·</span>
                    <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-ui-warning" aria-hidden="true"></span><span class="font-medium tabular-nums text-ui-on-surface">{{ $borradores }}</span> en borrador</span>
                @endif
            </div>

            <x-button variante="secundario" icono="ri-eye-line" etiqueta="Ver el documento"
                href="{{ route('admin.projects.preview', $project->id) }}" target="_blank" rel="noopener" />

            @can('editContent', $project)
                <x-button type="button" variante="secundario" icono="ri-price-tag-3-line" etiqueta="Etiquetas"
                    x-on:click="$dispatch('etiquetas-abrir')" />

                <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nueva sección"
                    x-on:click="$dispatch('seccion-crear', { projectId: {{ $project->id }} })" />
            @endcan
        </div>
    </header>

    @if ($secciones->isEmpty())
        {{-- Pantalla vacía: una invitación a empezar, no un mensaje de error --}}
        <div class="ui-tarjeta mt-6 border-dashed border-ui-border-strong px-6 py-16 text-center">
            <span class="ui-icono-caja ui-icono-caja-md mx-auto" aria-hidden="true"><i class="ri-folder-2-line"></i></span>
            <p class="mt-4 text-ui-title-md text-ui-on-surface">Este documento todavía no tiene contenido.</p>
            <p class="mx-auto mt-1 max-w-md text-ui-body-md text-ui-on-surface-muted">
                Empieza por una sección: es cada uno de los botones que verá el cliente
                en el menú, como «Zoom Phone» o «Uso de teléfonos».
            </p>
            @can('editContent', $project)
                <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Crear la primera sección" class="mt-5"
                    x-on:click="$dispatch('seccion-crear', { projectId: {{ $project->id }} })" />
            @endcan
        </div>
    @else
        {{-- Barra: buscar, filtrar y plegar --}}
        <div class="ui-tarjeta mt-6 flex flex-col gap-2 p-2 md:flex-row md:items-center md:justify-between">
            <div class="relative w-full md:max-w-sm">
                <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                <input type="search" x-model="buscar" placeholder="Buscar en la estructura del documento…" aria-label="Buscar página"
                    class="ui-control ui-control-buscador ui-control-con-icono">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="ui-segmentado" role="radiogroup" aria-label="Estado de la página">
                    @foreach (['todas' => ['Todas', $totalPaginas], 'publicada' => ['Publicadas', $publicadas], 'borrador' => ['Borradores', $borradores]] as $clave => [$nombre, $cuantas])
                        <button type="button" role="radio" x-on:click="estado = '{{ $clave }}'"
                            x-bind:aria-checked="estado === '{{ $clave }}'">
                            {{ $nombre }} <span class="text-ui-on-surface-muted">{{ $cuantas }}</span>
                        </button>
                    @endforeach
                </div>

                @if ($sinCapturas > 0)
                    <button type="button" x-on:click="sinCapturas = ! sinCapturas" x-bind:aria-pressed="sinCapturas"
                        x-bind:class="sinCapturas ? 'border-ui-warning bg-ui-warning-soft text-ui-on-warning-soft' : ''"
                        class="ui-btn ui-btn-secundario ui-btn-compacto"
                        data-tip="Páginas sin ninguna imagen">
                        <i class="ri-alert-line text-ui-warning" aria-hidden="true"></i>
                        Sin capturas <span class="tabular-nums">({{ $sinCapturas }})</span>
                    </button>
                @endif

                <div class="flex items-center gap-1">
                    <button type="button" x-on:click="todas(false)" class="ui-btn ui-btn-secundario ui-btn-compacto" data-tip="Expandir todo">
                        <i class="ri-expand-up-down-line" aria-hidden="true"></i> <span class="hidden xl:inline">Expandir</span><span class="sr-only xl:hidden">Expandir todo</span>
                    </button>
                    <button type="button" x-on:click="todas(true)" class="ui-btn ui-btn-secundario ui-btn-compacto" data-tip="Colapsar todo">
                        <i class="ri-contract-up-down-line" aria-hidden="true"></i> <span class="hidden xl:inline">Colapsar</span><span class="sr-only xl:hidden">Colapsar todo</span>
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
                {{-- Nivel 1 · sección: tarjeta con cabecera en background. Sin overflow-hidden: el menú no se recorta. --}}
                <li x-show="mostrar($el)" class="ui-tarjeta"
                    data-id="{{ $seccion->id }}" data-plegable="s-{{ $seccion->id }}" wire:key="s-{{ $seccion->id }}">

                    {{-- Cabecera de la sección --}}
                    <div class="flex flex-wrap items-center gap-3 rounded-t-ui border-b border-ui-border bg-ui-background px-3 py-3 sm:px-4"
                        x-bind:class="abierta('s-{{ $seccion->id }}') ? '' : 'rounded-b-ui border-b-transparent'">
                        <div class="flex w-full min-w-0 items-center gap-2 sm:w-auto sm:flex-1">
                            @can('editContent', $project)
                                <span data-asa class="{{ $asa }}" data-tip="Arrastrar para reordenar"><i class="ri-draggable text-lg" aria-hidden="true"></i></span>
                            @endcan
                            <button type="button" x-on:click="alternar('s-{{ $seccion->id }}')" class="{{ $plegar }}"
                                x-bind:aria-expanded="abierta('s-{{ $seccion->id }}')" data-tip="Mostrar u ocultar" data-tip-siempre>
                                <span class="sr-only">Mostrar u ocultar la sección</span>
                                <i class="ri-arrow-down-s-line text-xl transition-transform duration-ui-state" aria-hidden="true"
                                    x-bind:class="abierta('s-{{ $seccion->id }}') ? '' : '-rotate-90'"></i>
                            </button>
                            <span class="ui-icono-caja ui-icono-caja-md hidden sm:inline-flex" aria-hidden="true"><i class="ri-folder-2-line"></i></span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate text-ui-title-md text-ui-on-surface">
                                        <span class="tabular-nums text-ui-on-surface-muted">{{ $iSeccion + 1 }}.</span> {{ $seccion->name }}
                                    </h2>
                                    <span @class(['ui-insignia', 'ui-insignia-exito' => $seccion->estaActiva(), 'ui-insignia-aviso' => ! $seccion->estaActiva()])>
                                        <span class="ui-insignia-punto" aria-hidden="true"></span> {{ $seccion->status->label() }}
                                    </span>
                                </div>
                                <p class="mt-0.5 truncate text-ui-body-sm text-ui-on-surface-muted">
                                    {{ $seccion->pages_count }} {{ $seccion->pages_count === 1 ? 'página' : 'páginas' }}
                                    @if ($borradoresSeccion) · {{ $borradoresSeccion }} en borrador @endif
                                    · <span class="font-ui-mono text-ui-mono-sm">/{{ $seccion->slug }}</span>
                                    @if ($ultimoCambio) · Actualizado {{ $ultimoCambio->diffForHumans() }} @endif
                                </p>
                                @if ($seccion->description)
                                    <p class="mt-0.5 truncate text-ui-body-sm text-ui-on-surface-muted">{{ $seccion->description }}</p>
                                @endif
                            </div>
                        </div>

                        @can('editContent', $project)
                            <div class="ms-auto flex flex-none items-center gap-1.5">
                                <x-button type="button" variante="secundario" compacto icono="ri-folder-add-line" etiqueta="Categoría"
                                    x-on:click="$dispatch('categoria-crear', { sectionId: {{ $seccion->id }} })" />
                                <x-button type="button" variante="secundario" compacto icono="ri-file-add-line" etiqueta="Página"
                                    x-on:click="$dispatch('pagina-crear', { sectionId: {{ $seccion->id }} })" />

                                <div class="relative" x-data="{ menu: false }" x-on:click.outside="menu = false" x-on:keydown.escape="menu = false">
                                    <button type="button" class="ui-accion" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-haspopup="true" data-tip="Más acciones de la sección">
                                        <span class="sr-only">Más acciones</span>
                                        <i class="ri-more-2-fill" aria-hidden="true"></i>
                                    </button>
                                    <div x-show="menu" x-cloak x-transition.opacity.duration.100ms class="ui-menu absolute right-0 top-full z-30 mt-1 w-64">
                                        <button type="button" class="ui-menu-item" x-on:click="menu = false; $dispatch('seccion-editar', { id: {{ $seccion->id }} })">
                                            <i class="ri-pencil-line" aria-hidden="true"></i> Editar sección
                                        </button>
                                        <button type="button" class="ui-menu-item" x-on:click="menu = false; $dispatch('paginas-traer', { sectionId: {{ $seccion->id }} })">
                                            <i class="ri-download-2-line" aria-hidden="true"></i> Traer páginas de otro documento
                                        </button>
                                        <button type="button" class="ui-menu-item" x-on:click="menu = false" wire:click="duplicarSeccion({{ $seccion->id }})">
                                            <i class="ri-file-copy-line" aria-hidden="true"></i> Duplicar sección
                                        </button>
                                        <div class="ui-menu-separador" role="separator"></div>
                                        <button type="button" class="ui-menu-item ui-menu-item-peligro" x-on:click="menu = false" wire:click="confirmarEliminarSeccion({{ $seccion->id }})">
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i> Eliminar sección
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endcan
                    </div>

                    {{-- Cuerpo: categorías y páginas --}}
                    <div class="pb-2" x-show="abierta('s-{{ $seccion->id }}')">
                        <ol class="divide-y divide-ui-border" data-ordenable="categoria" data-padre="{{ $seccion->id }}" wire:key="cats-{{ $seccion->id }}">
                            @foreach ($seccion->categories as $iCategoria => $categoria)
                                {{-- Nivel 2 · categoría: fila separada por filete, título title-sm --}}
                                <li data-id="{{ $categoria->id }}" data-plegable="c-{{ $categoria->id }}" wire:key="c-{{ $categoria->id }}"
                                    x-show="mostrar($el)"
                                    class="group/cat px-2 py-2 sm:px-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <div class="flex w-full min-w-0 items-center gap-1.5 sm:w-auto sm:flex-1">
                                            @can('editContent', $project)
                                                <span data-asa class="{{ $asa }}" data-tip="Arrastrar para reordenar"><i class="ri-draggable text-base" aria-hidden="true"></i></span>
                                            @endcan
                                            <button type="button" x-on:click="alternar('c-{{ $categoria->id }}')" class="{{ $plegar }} h-6 w-6"
                                                x-bind:aria-expanded="abierta('c-{{ $categoria->id }}')" data-tip="Mostrar u ocultar" data-tip-siempre>
                                                <span class="sr-only">Mostrar u ocultar la categoría</span>
                                                <i class="ri-arrow-down-s-line text-lg transition-transform duration-ui-state" aria-hidden="true"
                                                    x-bind:class="abierta('c-{{ $categoria->id }}') ? '' : '-rotate-90'"></i>
                                            </button>
                                            <i class="ri-folder-open-line text-base text-ui-on-surface-muted" aria-hidden="true"></i>
                                            <span class="truncate text-ui-title-sm text-ui-on-surface">
                                                <span class="tabular-nums text-ui-on-surface-muted">{{ $iSeccion + 1 }}.{{ $iCategoria + 1 }}</span> {{ $categoria->name }}
                                            </span>
                                            <span class="flex-none text-ui-body-sm text-ui-on-surface-muted">
                                                ({{ $categoria->pages->count() }} {{ $categoria->pages->count() === 1 ? 'página' : 'páginas' }})
                                            </span>
                                        </div>

                                        @can('editContent', $project)
                                            <span class="ms-auto flex flex-none items-center gap-1" data-acciones-fila>{{-- 7.0: sin atenuar (contraste AA) --}}
                                                <x-button type="button" variante="secundario" compacto icono="ri-add-line" etiqueta="Página"
                                                    x-on:click="$dispatch('pagina-crear', { sectionId: {{ $seccion->id }}, categoryId: {{ $categoria->id }} })" />
                                                <button type="button" class="ui-accion" data-tip="Editar categoría"
                                                    x-on:click="$dispatch('categoria-editar', { id: {{ $categoria->id }} })">
                                                    <span class="sr-only">Editar categoría</span><i class="ri-pencil-line" aria-hidden="true"></i>
                                                </button>
                                                <button type="button" class="ui-accion ui-accion-peligro" data-tip="Eliminar categoría"
                                                    wire:click="confirmarEliminarCategoria({{ $categoria->id }})">
                                                    <span class="sr-only">Eliminar categoría</span><i class="ri-delete-bin-line" aria-hidden="true"></i>
                                                </button>
                                            </span>
                                        @endcan
                                    </div>

                                    {{-- Nivel 3 · páginas de la categoría, sangradas bajo la categoría --}}
                                    <ol class="mt-1.5 space-y-1.5 ps-1 sm:ps-7"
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
                                            <li class="px-2 py-1.5 text-ui-body-sm text-ui-on-surface-muted">Sin páginas todavía.</li>
                                        @endforelse
                                    </ol>
                                </li>
                            @endforeach
                        </ol>

                        {{-- Páginas sueltas, sin categoría --}}
                        @if ($seccion->pages->isNotEmpty())
                            <div x-show="mostrar($el)" class="mx-2 mt-2 rounded-ui border border-dashed border-ui-border-strong p-2 sm:mx-3">
                                <p class="flex items-center gap-1.5 px-1 py-0.5 text-ui-label-md text-ui-on-surface-muted">
                                    <i class="ri-file-text-line text-sm" aria-hidden="true"></i> Sin categoría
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
                            <p class="ui-vacio py-6">
                                Sección vacía. Agrega una categoría o una página.
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        <div x-show="filtrando() && ! hayVisibles($root)" x-cloak
            class="ui-tarjeta -mt-12 mb-16 border-dashed border-ui-border-strong px-6 py-10 text-center">
            <i class="ri-search-line text-2xl text-ui-on-surface-muted" aria-hidden="true"></i>
            <p class="mt-2 text-ui-title-sm text-ui-on-surface">Ninguna página coincide con la búsqueda o el filtro.</p>
            <button type="button" x-on:click="buscar = ''; estado = 'todas'; sinCapturas = false"
                class="ui-enlace mt-3">Quitar filtros</button>
        </div>

        {{--
            Ayuda fija abajo: cómo se reordena. Centrada en el área de trabajo
            con las medidas del shell (R-34). El contenedor no recibe el puntero
            (pointer-events-none): no tapa el arrastre ni las acciones.
        --}}
        @can('editContent', $project)
            <div class="pointer-events-none fixed inset-x-0 bottom-4 z-20 hidden justify-center px-4 sm:flex lg:left-ui-sidebar lg:[.menu-plegado_&]:left-ui-sidebar-plegado">
                <div class="pointer-events-auto flex items-center gap-2 rounded-full border border-ui-border bg-ui-surface px-4 py-2 text-ui-body-sm text-ui-on-surface shadow-ui-overlay">
                    <i class="ri-draggable text-sm text-ui-primary-text" aria-hidden="true"></i>
                    <span>Arrastra desde el asa para reordenar secciones, categorías y páginas</span>
                    <span class="text-ui-on-surface-muted" aria-hidden="true">·</span>
                    <span class="flex items-center gap-1 text-ui-on-surface-muted"><i class="ri-check-line text-sm text-ui-success" aria-hidden="true"></i> El orden se guarda al soltar</span>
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
