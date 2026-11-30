{{--
    Editor de una página (diseño «Creador Studio»): índice del documento,
    texto en Markdown y «así lo verá el cliente», lado a lado.

    Lo que no cambia: guardar (botón o Ctrl+S), la vista previa en vivo, los
    avisos, las plantillas y los eventos que abren Capturas, Datos de la
    página, Notas de revisión, Historial y Cómo escribir.
--}}
@php
    $proyecto = $page->section->project;
    $btnSecundario = 'inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[13px] font-medium text-slate-700 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800';
    $btnHerramienta = 'inline-flex h-8 min-w-7 flex-none items-center justify-center gap-1 rounded-md px-1 text-slate-500 transition-colors hover:bg-slate-200/70 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-100';
    $separador = 'mx-0.5 h-5 w-px flex-none bg-slate-200 dark:bg-slate-700';
    $totalAvisos = count($avisos) + count($enlacesRotos) + count($variablesSinValor);

    // Número de la página actual en el orden de lectura (1.2.3).
    $numeroActual = null;
    foreach ($arbol as $iS => $s) {
        foreach ($s->categories as $iC => $c) {
            foreach ($c->pages as $iP => $p) {
                if ($p->id === $page->id) {
                    $numeroActual = ($iS + 1).'.'.($iC + 1).'.'.($iP + 1);
                }
            }
        }
    }
@endphp

<div x-data="editorMarkdown()" x-on:insertar-en-editor.window="insertar($event.detail.texto)"
    x-on:keydown.ctrl.s.prevent.window="$wire.guardar()" x-on:keydown.meta.s.prevent.window="$wire.guardar()"
    class="-m-4 flex flex-col sm:-m-6 lg:h-[calc(100vh-theme(spacing.ui-topbar))] xl:-m-8">

    {{-- Barra de trabajo: qué página es, cómo va y las acciones principales --}}
    <div class="z-20 flex flex-none flex-wrap items-center gap-x-4 gap-y-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <button type="button" x-on:click="indice = true" class="{{ $btnHerramienta }} h-9 w-9 border border-slate-200 xl:hidden dark:border-slate-700" title="Índice del documento">
                <span class="sr-only">Índice del documento</span><i class="ri-menu-2-line text-lg"></i>
            </button>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="truncate text-base font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                        @if ($numeroActual)<span class="tabular-nums text-slate-400">{{ $numeroActual }}</span> @endif{{ $page->title }}
                    </h1>
                    <span class="hidden whitespace-nowrap rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 xl:inline dark:bg-slate-800 dark:text-slate-400">
                        {{ $page->section->name }}@if ($page->category) · {{ $page->category->name }}@endif
                    </span>
                </div>
                <p class="mt-0.5 truncate font-mono text-xs text-slate-400">#{{ $page->referencia() }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Guardado / sin guardar --}}
            <span x-show="! hayCambios()" class="inline-flex h-7 items-center gap-1.5 rounded-full bg-slate-100 px-2.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <i class="ri-checkbox-circle-line text-sm text-green-600 dark:text-green-400"></i> Guardado
            </span>
            <span x-show="hayCambios()" x-cloak class="inline-flex h-7 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Sin guardar
            </span>

            {{-- Publicada / borrador --}}
            @if ($page->esBorrador())
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 text-xs font-semibold text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Borrador
                </span>
            @else
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-green-50 px-2.5 text-xs font-semibold text-green-600 dark:bg-green-500/10 dark:text-green-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span> Publicada
                </span>
            @endif

            <span class="{{ $separador }} hidden sm:block"></span>

            <a href="{{ route('admin.projects.preview', $page->section->project_id) }}#/{{ $page->referencia() }}"
                target="_blank" rel="noopener" class="{{ $btnSecundario }}" title="Abre el documento en esta página">
                <i class="ri-eye-line text-base"></i> <span class="hidden md:inline">Ver en el documento</span>
            </a>
            <button type="button" class="{{ $btnSecundario }}" x-on:click="$dispatch('pagina-editar', { id: {{ $page->id }} })"
                title="Título, resumen, etiquetas, estado…">
                <i class="ri-settings-3-line text-base"></i> <span class="hidden md:inline">Datos de la página</span>
            </button>
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-indigo-600 px-4 text-[13px] font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                <i class="ri-save-3-line text-base" wire:loading.remove wire:target="guardar"></i>
                Guardar
            </button>
        </div>
    </div>

    {{-- Espacio de trabajo --}}
    <div class="flex min-h-0 flex-1 flex-col lg:flex-row">

        {{-- Fondo del índice cuando se abre como cajón (pantallas medianas) --}}
        <div x-show="indice" x-cloak x-on:click="indice = false" x-transition.opacity
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[2px] xl:hidden"></div>

        {{-- 1 · Índice del documento --}}
        <nav x-data="{ filtro: '' }" aria-label="Índice del documento"
            x-bind:class="indice ? 'fixed inset-y-0 left-0 z-50 flex w-80 shadow-2xl' : 'hidden'"
            x-on:keydown.escape.window="indice = false"
            class="flex-none flex-col border-r border-slate-200 bg-white xl:static xl:z-auto xl:flex xl:w-64 xl:shadow-none 2xl:w-72 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex-none space-y-3 p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Estructura</span>
                    <span class="flex items-center gap-1">
                        @if ($proyecto->version)
                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-400">v{{ $proyecto->version }}</span>
                        @endif
                        <button type="button" x-on:click="indice = false" class="{{ $btnHerramienta }} xl:hidden" title="Cerrar">
                            <span class="sr-only">Cerrar</span><i class="ri-close-line text-lg"></i>
                        </button>
                    </span>
                </div>
                <div class="relative">
                    <i class="ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" x-model="filtro" placeholder="Buscar página…" aria-label="Buscar página"
                        class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pl-8 pr-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900">
                </div>
            </div>

            <div class="min-h-0 flex-1 space-y-1 overflow-y-auto px-2 pb-2">
                @foreach ($arbol as $iSeccion => $seccion)
                    @php
                        $esActual = $seccion->id === $page->section_id;
                        $grupos = $seccion->categories->map(fn ($c, $iC) => [
                            'nombre' => ($iSeccion + 1).'.'.($iC + 1).' '.$c->name,
                            'clave' => 'c'.$c->id,
                            'abierta' => $c->id === $page->category_id,
                            'paginas' => $c->pages->map(fn ($p, $iP) => [$p, ($iSeccion + 1).'.'.($iC + 1).'.'.($iP + 1)]),
                        ]);
                        if ($seccion->pages->isNotEmpty()) {
                            $grupos->push([
                                'nombre' => 'Sin categoría',
                                'clave' => 's'.$seccion->id,
                                'abierta' => $esActual && ! $page->category_id,
                                'paginas' => $seccion->pages->map(fn ($p) => [$p, null]),
                            ]);
                        }
                    @endphp
                    <div x-data="{ abierta: @js($esActual) }" wire:key="arbol-s-{{ $seccion->id }}">
                        <button type="button" x-on:click="abierta = ! abierta" x-bind:aria-expanded="abierta || filtro !== ''"
                            class="flex w-full items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-left transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/60">
                            <span class="flex min-w-0 items-center gap-1.5">
                                <i class="ri-arrow-down-s-line text-base text-slate-400 transition-transform" x-bind:class="abierta || filtro !== '' ? '' : '-rotate-90'"></i>
                                <span @class(['truncate text-sm', 'font-semibold text-slate-900 dark:text-slate-100' => $esActual, 'font-medium text-slate-700 dark:text-slate-300' => ! $esActual])>
                                    {{ $iSeccion + 1 }}. {{ $seccion->name }}
                                </span>
                            </span>
                            <span class="flex-none text-xs tabular-nums text-slate-400">{{ $seccion->pages_count }}</span>
                        </button>

                        <div x-show="abierta || filtro !== ''" class="ms-3 mt-0.5 space-y-0.5 border-s border-slate-100 ps-2 dark:border-slate-800">
                            @foreach ($grupos as $grupo)
                                <div x-data="{ abierto: @js($grupo['abierta'] || $grupos->count() === 1) }">
                                    <button type="button" x-on:click="abierto = ! abierto"
                                        class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1 text-left text-[13px] text-slate-600 transition-colors hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/60">
                                        <span class="flex min-w-0 items-center gap-1.5">
                                            <i class="text-sm text-slate-400" x-bind:class="abierto || filtro !== '' ? 'ri-folder-open-line' : 'ri-folder-2-line'"></i>
                                            <span class="truncate">{{ $grupo['nombre'] }}</span>
                                        </span>
                                        <span class="flex-none text-xs text-slate-400">{{ $grupo['paginas']->count() }} pág</span>
                                    </button>

                                    <div x-show="abierto || filtro !== ''" class="ms-3 space-y-0.5 py-0.5">
                                        @foreach ($grupo['paginas'] as [$p, $numero])
                                            @php($titulo = $p->tituloDeMenu())
                                            <a href="{{ route('admin.pages.edit', $p->id) }}" x-on:click="salir($event)"
                                                x-show="filtro === '' || @js(Str::lower(Str::ascii($titulo.' '.$numero))).includes(filtro.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))"
                                                @if ($p->id === $page->id) aria-current="page" @endif
                                                @class([
                                                    'relative flex items-center gap-2 rounded-md py-1.5 pl-3 pr-2 text-[13px] transition-colors',
                                                    'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $p->id === $page->id,
                                                    'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-slate-100' => $p->id !== $page->id,
                                                ])>
                                                @if ($p->id === $page->id)
                                                    <span class="absolute inset-y-1 left-0 w-1 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                                @endif
                                                @if ($numero)<span class="flex-none tabular-nums text-xs text-slate-400">{{ $numero }}</span>@endif
                                                <span class="min-w-0 flex-1 truncate">{{ $titulo }}</span>
                                                @if ($p->id === $page->id)
                                                    <i class="ri-edit-2-line flex-none text-sm"></i>
                                                @elseif ($p->esBorrador())
                                                    <span class="h-1.5 w-1.5 flex-none rounded-full bg-amber-500" title="Borrador"></span>
                                                @endif
                                            </a>
                                        @endforeach

                {{-- Notas: cinco tipos, uno por significado. El tipo viaja con
                     el contenido, así que cada estilo lo dibuja a su manera. --}}
                <div class="relative" x-data="{ abierto: false }" x-on:keydown.escape="abierto = false">
                    <button type="button" x-on:click="abierto = !abierto"
                        :class="abierto && 'bg-slate-200 dark:bg-slate-700'"
                        class="{{ $btnHerramienta }}" title="Insertar una nota">
                        <span class="sr-only">Insertar una nota</span>
                        <i class="ri-chat-quote-line text-base"></i>
                    </button>

                    <div x-show="abierto" x-cloak x-on:click.outside="abierto = false"
                        x-transition.opacity.duration.100ms
                        class="absolute left-0 top-full z-20 mt-1 w-72 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900">
                        <p class="border-b border-slate-100 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:border-slate-800">
                            Insertar una nota
                        </p>

                        @foreach ($tiposDeNota as $tipo)
                            <button type="button"
                                x-on:click="insertar(@js($tipo['markdown'])); abierto = false"
                                class="flex w-full items-start gap-2.5 px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-800">
                                <i class="{{ $tipo['icono'] }} mt-0.5 flex-none text-base text-slate-500 dark:text-slate-400"></i>
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">
                                        {{ $tipo['etiqueta'] }}
                                    </span>
                                    <span class="block text-[11px] leading-snug text-slate-500 dark:text-slate-400">
                                        {{ $tipo['ayuda'] }}
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex-none space-y-2 border-t border-slate-100 p-2 dark:border-slate-800">
                {{-- Variables del proyecto: se insertan con un clic --}}
                <div x-data="{ abiertas: false }" class="relative">
                    <button type="button" x-on:click="abiertas = ! abiertas" x-on:click.outside="abiertas = false" @disabled(! $variables)
                        class="flex w-full items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-left transition-colors hover:bg-slate-100 disabled:cursor-default disabled:hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800">
                        <span class="flex min-w-0 items-center gap-2">
                            <i class="ri-brackets-line text-base text-indigo-600 dark:text-indigo-400"></i>
                            <span class="min-w-0">
                                <span class="block truncate text-xs font-medium text-slate-900 dark:text-slate-100">Variables del proyecto</span>
                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ count($variables) ? count($variables).' '.(count($variables) === 1 ? 'variable' : 'variables').' · clic para insertar' : 'Sin variables' }}
                                </span>
                            </span>
                        </span>
                        @if ($variables)<i class="ri-arrow-up-s-line text-slate-400" x-bind:class="abiertas ? '' : 'rotate-180'"></i>@endif
                    </button>
                    @if ($variables)
                        <div x-show="abiertas" x-cloak x-transition.opacity.duration.100ms
                            class="absolute bottom-full left-0 right-0 z-10 mb-1 max-h-64 overflow-y-auto rounded-lg border border-slate-200 bg-white p-1 shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900">
                            @foreach ($variables as $nombre => $valor)
                                <button type="button"
                                    x-on:click="abiertas = false; $dispatch('insertar-en-editor', { texto: '&#123;&#123;{{ $nombre }}&#125;&#125;' })"
                                    class="flex w-full items-center justify-between gap-3 rounded-md px-2.5 py-1.5 text-left hover:bg-slate-50 dark:hover:bg-slate-800">
                                    <span class="font-mono text-xs text-indigo-700 dark:text-indigo-300">&#123;&#123;{{ $nombre }}&#125;&#125;</span>
                                    <span class="truncate text-xs {{ $valor !== '' ? 'text-slate-500 dark:text-slate-400' : 'italic text-amber-600' }}">{{ $valor !== '' ? $valor : 'sin valor' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <a href="{{ route('admin.projects.content', $proyecto->id) }}" x-on:click="salir($event)"
                    class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-500 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                    <i class="ri-node-tree text-sm"></i> Ir a la estructura completa
                </a>
            </div>
        </nav>

        {{-- 2 · Escritura --}}
        <section class="flex min-h-0 min-w-0 flex-1 flex-col border-b border-slate-200 bg-white lg:flex-[1.2] lg:border-b-0 lg:border-r dark:border-slate-800 dark:bg-slate-900"
            aria-label="Texto de la página">
            <div class="flex flex-none flex-wrap items-center gap-0.5 border-b border-slate-200 bg-slate-50 px-2 py-1.5 dark:border-slate-800 dark:bg-slate-800/40">
                @foreach ([
                    ['Título', 'envolverLinea(\'## \')', 'ri-heading'],
                    ['Negritas', 'envolver(\'**\', \'**\')', 'ri-bold'],
                    ['Cursiva', 'envolver(\'*\', \'*\')', 'ri-italic'],
                    '|',
                    ['Pasos numerados', 'listaNumerada()', 'ri-list-ordered'],
                    ['Viñetas', 'envolverLinea(\'- \')', 'ri-list-unordered'],
                    ['Tabla', 'insertar(tabla)', 'ri-table-line'],
                    '|',
                    ['Enlace a otra página', 'insertar(\'[texto](#seccion/pagina)\')', 'ri-links-line'],
                ] as $boton)
                    @if ($boton === '|')
                        <span class="{{ $separador }}"></span>
                    @else
                        @php([$titulo, $accion, $icono] = $boton)
                        <button type="button" title="{{ $titulo }}" x-on:click="{{ $accion }}" class="{{ $btnHerramienta }}">
                            <span class="sr-only">{{ $titulo }}</span><i class="{{ $icono }} text-base"></i>
                        </button>
                    @endif
                @endforeach

                <span class="ms-auto"></span>

                <button type="button" x-on:click="$dispatch('capturas-abrir')" class="{{ $btnHerramienta }}"
                    title="Capturas del proyecto (se abren al lado)">
                    <span class="sr-only">Capturas</span><i class="ri-image-line text-base"></i>
                </button>
                <button type="button" x-on:click="$dispatch('comentarios-abrir')" class="{{ $btnHerramienta }}"
                    title="Notas de revisión (no salen en el documento)">
                    <span class="sr-only">Notas de revisión</span><i class="ri-chat-3-line text-base"></i>
                    @if ($notasPendientes)
                        <span class="rounded-full bg-amber-100 px-1.5 text-xs font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">{{ $notasPendientes }}</span>
                    @endif
                </button>
                <button type="button" x-on:click="$dispatch('historial-abrir')" class="{{ $btnHerramienta }}" title="Historial de cambios">
                    <span class="sr-only">Historial</span><i class="ri-history-line text-base"></i>
                </button>
                <button type="button" x-on:click="$dispatch('ayuda-abrir')" class="{{ $btnHerramienta }}"
                    title="Cómo escribir contenido (se abre al lado)">
                    <span class="sr-only">Cómo escribir</span><i class="ri-question-line text-base"></i>
                </button>
                <span class="{{ $separador }} hidden lg:block"></span>
                <button type="button" x-on:click="conVista = ! conVista" class="{{ $btnHerramienta }} hidden lg:inline-flex"
                    x-bind:title="conVista ? 'Ocultar la vista previa (más espacio para escribir)' : 'Mostrar la vista previa'">
                    <span class="sr-only">Mostrar u ocultar la vista previa</span>
                    <i class="text-base" x-bind:class="conVista ? 'ri-layout-right-2-line' : 'ri-layout-right-line'"></i>
                </button>
            </div>

            @if ($plantillas->isNotEmpty())
                <div class="flex-none border-b border-indigo-100 bg-indigo-50/60 px-4 py-3 dark:border-indigo-500/20 dark:bg-indigo-500/10">
                    <p class="mb-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                        La página está vacía. Puedes empezar con una plantilla:
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($plantillas as $plantilla)
                            <button type="button" wire:click="usarPlantilla({{ $plantilla->id }})" title="{{ $plantilla->description }}"
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-[13px] font-medium text-slate-700 transition-colors hover:border-indigo-300 hover:text-indigo-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-indigo-300">
                                <i class="ri-file-list-2-line text-base"></i> {{ $plantilla->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <textarea x-ref="texto" wire:model.live.debounce.400ms="body_md" spellcheck="true" aria-label="Contenido de la página en Markdown"
                class="block min-h-[28rem] w-full flex-1 resize-y border-0 bg-white p-5 font-mono text-[13px] leading-[22px] text-slate-900 placeholder:text-slate-400 focus:ring-0 lg:min-h-0 lg:resize-none dark:bg-slate-900 dark:text-slate-100"
                placeholder="## Antes de empezar&#10;- Lo que se necesita&#10;&#10;## Pasos&#10;![Descripción de la captura](imagenes/ejemplo.png)&#10;1. Primer paso&#10;2. Segundo paso"></textarea>

            @if ($totalAvisos)
                <div class="max-h-40 flex-none overflow-y-auto border-t border-amber-200 bg-amber-50 px-4 py-3 text-[13px] dark:border-amber-500/30 dark:bg-amber-500/10">
                    <p class="flex items-center gap-1.5 font-medium text-amber-900 dark:text-amber-200">
                        <i class="ri-alert-line text-base text-amber-600"></i> Hay que revisar:
                    </p>
                    <ul class="mt-1 space-y-0.5 text-amber-900 dark:text-amber-200">
                        @foreach ($avisos as $aviso)
                            <li>· {{ $aviso }}</li>
                        @endforeach
                        @foreach ($enlacesRotos as $roto)
                            <li>· El enlace <code>#{{ $roto }}</code> no apunta a ninguna página.</li>
                        @endforeach
                        @foreach ($variablesSinValor as $variable)
                            <li>· La variable <code>&#123;&#123;{{ $variable }}&#125;&#125;</code> no tiene valor en este proyecto.</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Barra de estado --}}
            <div class="flex flex-none flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-slate-200 bg-slate-50 px-4 py-1.5 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                <div class="flex items-center gap-4 tabular-nums">
                    <span>Líneas: <span x-text="lineas()"></span></span>
                    <span>Palabras: <span x-text="palabras().toLocaleString('es-MX')"></span></span>
                    <span class="hidden sm:inline">Caracteres: <span x-text="caracteres().toLocaleString('es-MX')"></span></span>
                </div>
                <div class="flex items-center gap-3">
                    @if ($totalAvisos)
                        <span class="flex items-center gap-1.5 text-amber-700 dark:text-amber-300"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>{{ $totalAvisos }} por revisar</span>
                    @else
                        <span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>Sin avisos</span>
                    @endif
                    <span class="hidden sm:inline">Ctrl + S para guardar</span>
                </div>
            </div>
        </section>

        {{-- 3 · Así lo verá el cliente --}}
        <section x-show="conVista" class="flex min-h-0 min-w-0 flex-1 flex-col bg-slate-50 dark:bg-slate-950" aria-label="Vista previa">
            <div class="flex flex-none items-center justify-between gap-2 border-b border-slate-200 bg-white px-4 py-2 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex min-w-0 items-center gap-2">
                    <i class="ri-eye-line text-lg text-indigo-600 dark:text-indigo-400"></i>
                    <span class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">Así lo verá el cliente</span>
                    @if ($variables)
                        <span class="hidden rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 2xl:inline dark:bg-indigo-500/10 dark:text-indigo-300"
                            title="La vista previa ya muestra el valor de cada variable">Con variables aplicadas</span>
                    @endif
                </div>
                <div class="flex flex-none items-center gap-1">
                    <button type="button" x-on:click="$dispatch('capturas-abrir')"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md px-2 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                        <i class="ri-image-line text-base"></i> Capturas
                    </button>
                    <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800" role="radiogroup" aria-label="Ancho de la vista previa">
                        @foreach (['escritorio' => ['ri-computer-line', 'Ver en computadora'], 'movil' => ['ri-smartphone-line', 'Ver en celular']] as $clave => [$icono, $titulo])
                            <button type="button" role="radio" x-on:click="ancho = '{{ $clave }}'" x-bind:aria-checked="ancho === '{{ $clave }}'" title="{{ $titulo }}"
                                x-bind:class="ancho === '{{ $clave }}' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-400' : 'text-slate-400 hover:text-slate-900 dark:hover:text-slate-100'"
                                class="flex h-7 w-7 items-center justify-center rounded-md transition-colors">
                                <span class="sr-only">{{ $titulo }}</span><i class="{{ $icono }} text-sm"></i>
                            </button>
                        @endforeach
                    </div>
                    <a href="{{ route('admin.projects.preview', $page->section->project_id) }}#/{{ $page->referencia() }}" target="_blank" rel="noopener"
                        class="{{ $btnHerramienta }}" title="Abrir el documento en otra pestaña">
                        <span class="sr-only">Abrir en otra pestaña</span><i class="ri-external-link-line text-base"></i>
                    </a>
                </div>
            </div>

            <div class="min-h-[24rem] flex-1 overflow-y-auto p-4 sm:p-6 lg:min-h-0">
                <article x-bind:class="ancho === 'movil' ? 'max-w-[390px]' : 'max-w-3xl'"
                    style="{{ $coloresDelTema }}"
                    class="documento mx-auto rounded-xl border border-slate-200 bg-white !p-6 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] transition-[max-width] duration-200 sm:!p-8 dark:border-slate-700">
                    @if (trim($vistaPrevia) === '')
                        <p class="text-sm text-slate-400">
                            Escribe a la izquierda y aquí verás el resultado.
                        </p>
                    @else
                        {!! $vistaPrevia !!}
                    @endif
                </article>
            </div>
        </section>
    </div>
</div>

@script
<script>
    Alpine.data('editorMarkdown', () => ({
        tabla: '\n| Columna | Columna |\n|---|---|\n| Dato | Dato |\n',

        // Estado de la pantalla (solo en el navegador).
        indice: false,
        conVista: true,
        ancho: 'escritorio',

        lineas() { return (this.$wire.body_md || '').split('\n').length },
        palabras() { const t = (this.$wire.body_md || '').trim(); return t === '' ? 0 : t.split(/\s+/).length },
        caracteres() { return (this.$wire.body_md || '').length },
        hayCambios() { return this.$wire.body_md !== this.$wire.guardado },

        // Al ir a otra página con cambios sin guardar, se pregunta antes.
        salir(evento) {
            if (this.hayCambios() && ! confirm('Hay cambios sin guardar en esta página. ¿Salir de todos modos?')) {
                evento.preventDefault();
            }
        },

        area() {
            return this.$refs.texto;
        },

        // Inserta texto donde está el cursor y avisa a Livewire del cambio.
        insertar(texto) {
            const area = this.area();
            const inicio = area.selectionStart;
            const fin = area.selectionEnd;

            area.setRangeText(texto, inicio, fin, 'end');
            area.focus();
            area.dispatchEvent(new Event('input'));
        },

        envolver(antes, despues) {
            const area = this.area();
            const seleccion = area.value.slice(area.selectionStart, area.selectionEnd) || 'texto';

            this.insertar(antes + seleccion + despues);
        },

        // Antepone un prefijo a cada línea seleccionada (## , - ).
        envolverLinea(prefijo) {
            const area = this.area();
            const inicio = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
            const fin = area.selectionEnd;
            const bloque = area.value.slice(inicio, fin) || 'Texto';
            const nuevo = bloque.split('\n').map((linea) => prefijo + linea).join('\n');

            area.setRangeText(nuevo, inicio, fin, 'end');
            area.focus();
            area.dispatchEvent(new Event('input'));
        },

        listaNumerada() {
            const area = this.area();
            const inicio = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
            const fin = area.selectionEnd;
            const bloque = area.value.slice(inicio, fin) || 'Primer paso';
            const nuevo = bloque.split('\n').map((linea, i) => `${i + 1}. ${linea}`).join('\n');

            area.setRangeText(nuevo, inicio, fin, 'end');
            area.focus();
            area.dispatchEvent(new Event('input'));
        },
    }));
</script>
@endscript
