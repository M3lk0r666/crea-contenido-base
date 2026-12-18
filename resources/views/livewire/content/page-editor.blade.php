{{--
    Editor de una página: índice del documento, texto en Markdown y «así lo
    verá el cliente», lado a lado.

    Editorial Sand, fase 6.6.1: la barra superior, las superficies de los tres
    paneles y el velo del cajón ya usan tokens. El interior del índice, la
    barra de herramientas, el área de escritura y la vista previa siguen con
    el diseño anterior hasta sus entregas (6.6.2 a 6.6.4).

    Lo que no cambia: guardar (botón o Ctrl+S), la vista previa en vivo, los
    avisos, las plantillas y los eventos que abren Capturas, Datos de la
    página, Notas de revisión, Historial y Cómo escribir.
--}}
@php
    $proyecto = $page->section->project;
    // Barra de herramientas (6.6.3): botón terciario compacto con las medidas de
    // siempre (32 px de alto, 28 px de ancho mínimo, 4 px de relleno) para que la
    // barra quepa en una fila igual que antes; icono a 16 px (R-40).
    $btnHerramienta = 'ui-btn ui-btn-terciario ui-btn-compacto h-8 min-w-7 flex-none px-1 [&>i]:text-base';
    $separador = 'mx-0.5 h-5 w-px flex-none bg-ui-border';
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
    x-on:keydown.ctrl.s.prevent.window="guardar()" x-on:keydown.meta.s.prevent.window="guardar()"
    class="-m-4 flex flex-col sm:-m-6 lg:h-[calc(100vh-theme(spacing.ui-topbar))] xl:-m-8">

    {{-- Barra de trabajo: qué página es, cómo va y las acciones principales (6.6.1) --}}
    <div class="z-20 flex flex-none flex-wrap items-center gap-x-4 gap-y-3 border-b border-ui-border bg-ui-surface px-4 py-3 sm:px-6">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <button type="button" x-on:click="indice = true" class="ui-btn ui-btn-secundario ui-btn-icono xl:hidden" data-tip="Índice del documento">
                <span class="sr-only">Índice del documento</span><i class="ri-menu-2-line" aria-hidden="true"></i>
            </button>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="truncate text-ui-headline-md text-ui-on-surface">
                        @if ($numeroActual)<span class="font-ui-mono text-ui-title-sm font-normal tabular-nums text-ui-on-surface-muted">{{ $numeroActual }}</span> @endif{{ $page->title }}
                    </h1>
                    <span class="ui-etiqueta hidden whitespace-nowrap xl:inline-flex">
                        {{ $page->section->name }}@if ($page->category) · {{ $page->category->name }}@endif
                    </span>
                </div>
                <p class="mt-0.5 truncate font-ui-mono text-ui-mono-sm text-ui-on-surface-muted">#{{ $page->referencia() }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Estado del guardado: texto e icono, no solo color --}}
            <span x-show="! hayCambios()" class="ui-insignia">
                <i class="ri-checkbox-circle-line text-ui-success" aria-hidden="true"></i> Guardado
            </span>
            <span x-show="hayCambios()" x-cloak class="ui-insignia ui-insignia-aviso">
                <span class="ui-insignia-punto" aria-hidden="true"></span> Sin guardar
            </span>

            {{-- Estado de publicación: las mismas insignias que en la estructura --}}
            @if ($page->esBorrador())
                <span class="ui-insignia ui-insignia-aviso">
                    <span class="ui-insignia-punto" aria-hidden="true"></span> Borrador
                </span>
            @else
                <span class="ui-insignia ui-insignia-exito">
                    <span class="ui-insignia-punto" aria-hidden="true"></span> Publicada
                </span>
            @endif

            <span class="mx-0.5 hidden h-5 w-px flex-none bg-ui-border sm:block" aria-hidden="true"></span>

            <x-button variante="secundario" icono="ri-eye-line" :href="route('admin.projects.preview', $page->section->project_id).'#/'.$page->referencia()"
                target="_blank" rel="noopener" data-tip="Abre el documento en esta página">
                <span class="hidden md:inline">Ver en el documento</span>
            </x-button>
            <x-button variante="secundario" icono="ri-settings-3-line" type="button" x-on:click="$dispatch('pagina-editar', { id: {{ $page->id }} })"
                data-tip="Título, resumen, etiquetas, estado…">
                <span class="hidden md:inline">Datos de la página</span>
            </x-button>
            <x-button variante="primario" icono="ri-save-3-line" cargando="guardar" type="button"
                x-on:click="guardar()" wire:loading.attr="disabled" wire:target="guardar">
                Guardar
            </x-button>
        </div>
    </div>

    {{-- Espacio de trabajo --}}
    <div class="flex min-h-0 flex-1 flex-col lg:flex-row">

        {{-- Fondo del índice cuando se abre como cajón (pantallas medianas).
             Velo del sistema, sin desenfoque (6.6.1). --}}
        <div x-show="indice" x-cloak x-on:click="indice = false" x-transition.opacity
            class="fixed inset-0 z-40 bg-ui-overlay/40 xl:hidden"></div>

        {{-- 1 · Índice del documento (Editorial Sand, 6.6.2). Mismo filtro, mismos
             x-data; el aviso de salida es el guardián de la pantalla (T-29). --}}
        <nav x-data="{ filtro: '' }" aria-label="Índice del documento"
            x-bind:class="indice ? 'fixed inset-y-0 left-0 z-50 flex w-80 shadow-ui-overlay' : 'hidden'"
            x-on:keydown.escape.window="indice = false"
            class="flex-none flex-col border-r border-ui-border bg-ui-surface xl:static xl:z-auto xl:flex xl:w-64 xl:shadow-none 2xl:w-72">
            <div class="flex-none space-y-3 p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-ui-label-sm uppercase text-ui-on-surface-muted">Estructura</span>
                    <span class="flex items-center gap-1">
                        @if ($proyecto->version)
                            <span class="ui-etiqueta font-ui-mono">v{{ $proyecto->version }}</span>
                        @endif
                        <button type="button" x-on:click="indice = false" class="ui-btn ui-btn-terciario ui-btn-icono ui-btn-compacto xl:hidden" data-tip="Cerrar">
                            <span class="sr-only">Cerrar</span><i class="ri-close-line" aria-hidden="true"></i>
                        </button>
                    </span>
                </div>
                <div class="relative">
                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                    <input type="search" x-model="filtro" placeholder="Buscar página…" aria-label="Buscar página"
                        class="ui-control ui-control-buscador ui-control-con-icono">
                </div>
            </div>

            <div class="barra-discreta min-h-0 flex-1 space-y-0.5 overflow-y-auto px-2 pb-2">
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
                            class="flex w-full items-center justify-between gap-2 rounded-ui-sm px-2 py-1.5 text-left transition-colors duration-ui-state hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary">
                            <span class="flex min-w-0 items-center gap-1.5">
                                <i class="ri-arrow-down-s-line text-base text-ui-on-surface-muted transition-transform" aria-hidden="true" x-bind:class="abierta || filtro !== '' ? '' : '-rotate-90'"></i>
                                <span @class(['truncate text-ui-title-sm', 'text-ui-on-surface' => $esActual, 'font-medium text-ui-on-surface-secondary' => ! $esActual])>
                                    {{ $iSeccion + 1 }}. {{ $seccion->name }}
                                </span>
                            </span>
                            <span class="flex-none font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted">{{ $seccion->pages_count }}</span>
                        </button>

                        <div x-show="abierta || filtro !== ''" class="ms-3 mt-0.5 space-y-0.5 border-s border-ui-border ps-2">
                            @foreach ($grupos as $grupo)
                                <div x-data="{ abierto: @js($grupo['abierta'] || $grupos->count() === 1) }">
                                    <button type="button" x-on:click="abierto = ! abierto"
                                        class="flex w-full items-center justify-between gap-2 rounded-ui-sm px-2 py-1 text-left text-ui-label-lg text-ui-on-surface-secondary transition-colors duration-ui-state hover:bg-ui-surface-secondary hover:text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary">
                                        <span class="flex min-w-0 items-center gap-1.5">
                                            <i class="text-sm text-ui-on-surface-muted" aria-hidden="true" x-bind:class="abierto || filtro !== '' ? 'ri-folder-open-line' : 'ri-folder-2-line'"></i>
                                            <span class="truncate">{{ $grupo['nombre'] }}</span>
                                        </span>
                                        <span class="flex-none text-ui-label-md font-normal text-ui-on-surface-muted">{{ $grupo['paginas']->count() }} pág</span>
                                    </button>

                                    <div x-show="abierto || filtro !== ''" class="ms-3 space-y-0.5 py-0.5">
                                        @foreach ($grupo['paginas'] as [$p, $numero])
                                            @php($titulo = $p->tituloDeMenu())
                                            <a href="{{ route('admin.pages.edit', $p->id) }}"
                                                x-show="filtro === '' || @js(Str::lower(Str::ascii($titulo.' '.$numero))).includes(filtro.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))"
                                                @if ($p->id === $page->id) aria-current="page" @endif
                                                @class([
                                                    'relative flex items-center gap-2 rounded-ui-sm py-1.5 pl-3 pr-2 text-ui-body-sm transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary',
                                                    'bg-ui-primary-soft font-medium text-ui-on-primary-soft' => $p->id === $page->id,
                                                    'text-ui-on-surface-secondary hover:bg-ui-surface-secondary hover:text-ui-on-surface' => $p->id !== $page->id,
                                                ])>
                                                @if ($p->id === $page->id)
                                                    <span class="absolute inset-y-1 left-0 w-1 rounded-full bg-ui-primary" aria-hidden="true"></span>
                                                @endif
                                                @if ($numero)<span @class(['flex-none font-ui-mono text-ui-mono-sm font-normal tabular-nums', 'text-ui-on-primary-soft' => $p->id === $page->id, 'text-ui-on-surface-muted' => $p->id !== $page->id])>{{ $numero }}</span>@endif
                                                <span class="min-w-0 flex-1 truncate">{{ $titulo }}</span>
                                                @if ($p->id === $page->id)
                                                    <i class="ri-edit-2-line flex-none text-sm" aria-hidden="true"></i>
                                                @elseif ($p->esBorrador())
                                                    {{-- El punto lleva su texto para lectores de pantalla (6.6.2) --}}
                                                    <span class="h-1.5 w-1.5 flex-none rounded-full bg-ui-warning" data-tip="Borrador" aria-hidden="true"></span><span class="sr-only">Borrador</span>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex-none space-y-1 border-t border-ui-border p-2">
                {{-- Variables del proyecto: se insertan con un clic --}}
                <div x-data="{ abiertas: false }" class="relative">
                    <button type="button" x-on:click="abiertas = ! abiertas" x-on:click.outside="abiertas = false" @disabled(! $variables)
                        class="flex w-full items-center justify-between gap-2 rounded-ui border border-transparent bg-ui-surface-secondary px-3 py-2 text-left transition-colors duration-ui-state hover:border-ui-border disabled:cursor-default disabled:hover:border-transparent focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                        <span class="flex min-w-0 items-center gap-2">
                            <i class="ri-brackets-line text-base text-ui-primary-text" aria-hidden="true"></i>
                            <span class="min-w-0">
                                <span class="block truncate text-ui-label-md text-ui-on-surface">Variables del proyecto</span>
                                <span class="block truncate text-ui-label-md font-normal text-ui-on-surface-muted">
                                    {{ count($variables) ? count($variables).' '.(count($variables) === 1 ? 'variable' : 'variables').' · clic para insertar' : 'Sin variables' }}
                                </span>
                            </span>
                        </span>
                        @if ($variables)<i class="ri-arrow-up-s-line text-ui-on-surface-muted" aria-hidden="true" x-bind:class="abiertas ? '' : 'rotate-180'"></i>@endif
                    </button>
                    @if ($variables)
                        <div x-show="abiertas" x-cloak x-transition.opacity.duration.100ms
                            class="ui-menu barra-discreta absolute bottom-full left-0 right-0 z-10 mb-1 max-h-64 overflow-y-auto">
                            @foreach ($variables as $nombre => $valor)
                                <button type="button"
                                    x-on:click="abiertas = false; $dispatch('insertar-en-editor', { texto: '&#123;&#123;{{ $nombre }}&#125;&#125;' })"
                                    class="ui-menu-item justify-between gap-3" data-tip="&#123;&#123;{{ $nombre }}&#125;&#125;">
                                    <span class="min-w-0 truncate font-ui-mono text-ui-mono-sm text-ui-primary-text">&#123;&#123;{{ $nombre }}&#125;&#125;</span>
                                    <span class="min-w-0 truncate text-ui-label-md font-normal {{ $valor !== '' ? 'text-ui-on-surface-muted' : 'italic text-ui-on-warning-soft' }}">{{ $valor !== '' ? $valor : 'sin valor' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <a href="{{ route('admin.projects.content', $proyecto->id) }}"
                    class="flex items-center gap-2 rounded-ui-sm px-3 py-1.5 text-ui-label-md text-ui-on-surface-muted transition-colors duration-ui-state hover:bg-ui-surface-secondary hover:text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                    <i class="ri-node-tree text-sm" aria-hidden="true"></i> Ir a la estructura completa
                </a>
            </div>
        </nav>

        {{-- 2 · Escritura (Editorial Sand, 6.6.3). Mismas acciones, mismas funciones
             de inserción, mismo textarea; solo cambian las clases. «Insertar una
             nota» vive aquí desde la 6.6.3 (T-28): una sola instancia. --}}
        <section class="flex min-h-0 min-w-0 flex-1 flex-col border-b border-ui-border bg-ui-surface lg:flex-[1.2] lg:border-b-0 lg:border-r"
            aria-label="Texto de la página">
            <div class="relative flex flex-none flex-wrap items-center gap-0.5 border-b border-ui-border bg-ui-surface px-2 py-1.5">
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
                        <span class="{{ $separador }}" aria-hidden="true"></span>
                    @else
                        @php([$titulo, $accion, $icono] = $boton)
                        <button type="button" data-tip="{{ $titulo }}" x-on:click="{{ $accion }}" class="{{ $btnHerramienta }}">
                            <span class="sr-only">{{ $titulo }}</span><i class="{{ $icono }}" aria-hidden="true"></i>
                        </button>
                    @endif
                @endforeach

                {{-- Notas del documento: ocho tipos (TiposDeNota::paraElEditor), uno
                     por significado. El tipo viaja con el contenido, así que cada
                     estilo lo dibuja a su manera. Usa la misma función insertar()
                     del editor. En celular el menú se alinea con la barra (sm:relative)
                     para no salirse de la pantalla. --}}
                <div class="sm:relative" x-data="{ abierto: false }" x-on:keydown.escape="abierto = false">
                    <button type="button" x-on:click="abierto = !abierto"
                        :class="abierto && 'bg-ui-surface-secondary text-ui-on-surface'"
                        class="{{ $btnHerramienta }}" data-tip="Insertar una nota" x-bind:aria-expanded="abierto" aria-haspopup="true">
                        <span class="sr-only">Insertar una nota</span>
                        <i class="ri-chat-quote-line" aria-hidden="true"></i>
                    </button>

                    <div x-show="abierto" x-cloak x-on:click.outside="abierto = false"
                        x-transition.opacity.duration.100ms
                        class="ui-menu absolute left-2 top-full z-20 mt-1 w-72 max-w-[calc(100vw-1rem)] sm:left-0">
                        <p class="-mx-1 -mt-1 mb-1 border-b border-ui-border px-3 py-2 text-ui-label-sm uppercase text-ui-on-surface-muted">
                            Insertar una nota
                        </p>

                        @foreach ($tiposDeNota as $tipo)
                            <button type="button"
                                x-on:click="insertar(@js($tipo['markdown'])); abierto = false"
                                class="ui-menu-item items-start gap-2.5 py-2">
                                <i class="{{ $tipo['icono'] }} mt-0.5 flex-none" aria-hidden="true"></i>
                                <span class="min-w-0">
                                    <span class="block text-ui-label-lg text-ui-on-surface">
                                        {{ $tipo['etiqueta'] }}
                                    </span>
                                    <span class="block text-ui-label-md font-normal text-ui-on-surface-muted">
                                        {{ $tipo['ayuda'] }}
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <span class="ms-auto"></span>

                <button type="button" x-on:click="$dispatch('capturas-abrir')" class="{{ $btnHerramienta }}"
                    data-tip="Capturas del proyecto (se abren al lado)">
                    <span class="sr-only">Capturas</span><i class="ri-image-line" aria-hidden="true"></i>
                </button>
                <button type="button" x-on:click="$dispatch('comentarios-abrir')" class="{{ $btnHerramienta }}"
                    data-tip="Notas de revisión (no salen en el documento)">
                    <span class="sr-only">Notas de revisión</span><i class="ri-chat-3-line" aria-hidden="true"></i>
                    @if ($notasPendientes)
                        <span class="ui-insignia ui-insignia-aviso h-5 px-1.5 tabular-nums">{{ $notasPendientes }}</span>
                    @endif
                </button>
                <button type="button" x-on:click="$dispatch('historial-abrir')" class="{{ $btnHerramienta }}" data-tip="Historial de cambios">
                    <span class="sr-only">Historial</span><i class="ri-history-line" aria-hidden="true"></i>
                </button>
                <button type="button" x-on:click="$dispatch('ayuda-abrir')" class="{{ $btnHerramienta }}"
                    data-tip="Cómo escribir contenido (se abre al lado)">
                    <span class="sr-only">Cómo escribir</span><i class="ri-question-line" aria-hidden="true"></i>
                </button>
                <span class="{{ $separador }} hidden lg:block" aria-hidden="true"></span>
                <button type="button" x-on:click="conVista = ! conVista" class="{{ $btnHerramienta }} hidden lg:inline-flex"
                    x-bind:data-tip="conVista ? 'Ocultar la vista previa (más espacio para escribir)' : 'Mostrar la vista previa'"
                    x-bind:aria-pressed="conVista">
                    <span class="sr-only">Mostrar u ocultar la vista previa</span>
                    <i aria-hidden="true" x-bind:class="conVista ? 'ri-layout-right-2-line' : 'ri-layout-right-line'"></i>
                </button>
            </div>

            @if ($plantillas->isNotEmpty())
                <div class="flex-none border-b border-ui-border bg-ui-surface-secondary px-4 py-3">
                    <p class="mb-2 text-ui-label-md text-ui-on-surface-secondary">
                        La página está vacía. Puedes empezar con una plantilla:
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($plantillas as $plantilla)
                            <button type="button" wire:click="usarPlantilla({{ $plantilla->id }})" data-tip="{{ $plantilla->description }}"
                                class="ui-btn ui-btn-secundario ui-btn-compacto">
                                <i class="ri-file-list-2-line" aria-hidden="true"></i> {{ $plantilla->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- bg-transparent: deja ver la superficie de la sección y deja fuera la
                 regla de campos del antiguo puente oscuro, retirado en la 7.0 --}}
            <textarea x-ref="texto" autocomplete="off" x-on:input="local = $event.target.value" wire:model.live.debounce.400ms="body_md" spellcheck="true" aria-label="Contenido de la página en Markdown"
                class="barra-discreta block min-h-[28rem] w-full flex-1 resize-y border-0 bg-transparent p-5 font-ui-mono text-[13px] leading-[22px] text-ui-on-surface placeholder:text-ui-on-surface-muted selection:bg-ui-primary-soft selection:text-ui-on-primary-soft focus:ring-0 lg:min-h-0 lg:resize-none"
                placeholder="## Antes de empezar&#10;- Lo que se necesita&#10;&#10;## Pasos&#10;![Descripción de la captura](imagenes/ejemplo.png)&#10;1. Primer paso&#10;2. Segundo paso"></textarea>

            @if ($totalAvisos)
                {{-- ui-aviso como franja del panel: sin esquinas ni bordes laterales --}}
                <div class="ui-aviso ui-aviso-aviso barra-discreta block max-h-40 flex-none overflow-y-auto rounded-none border-x-0 border-b-0 px-4 py-3">
                    <p class="flex items-center gap-1.5 font-medium">
                        <i class="ri-alert-line text-base text-ui-warning" aria-hidden="true"></i> Hay que revisar:
                    </p>
                    <ul class="mt-1 space-y-0.5">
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
            <div class="flex flex-none flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-ui-border bg-ui-surface-secondary px-4 py-1.5 text-ui-label-md font-normal text-ui-on-surface-muted">
                <div class="flex items-center gap-4 tabular-nums">
                    <span>Líneas: <span x-text="lineas()"></span></span>
                    <span>Palabras: <span x-text="palabras().toLocaleString('es-MX')"></span></span>
                    <span class="hidden sm:inline">Caracteres: <span x-text="caracteres().toLocaleString('es-MX')"></span></span>
                </div>
                <div class="flex items-center gap-3">
                    @if ($totalAvisos)
                        <span class="flex items-center gap-1.5 text-ui-on-warning-soft"><span class="h-1.5 w-1.5 rounded-full bg-ui-warning" aria-hidden="true"></span>{{ $totalAvisos }} por revisar</span>
                    @else
                        <span class="flex items-center gap-1.5 text-ui-on-surface-secondary"><span class="h-1.5 w-1.5 rounded-full bg-ui-success" aria-hidden="true"></span>Sin avisos</span>
                    @endif
                    <span class="hidden sm:inline">Ctrl + S para guardar</span>
                </div>
            </div>
        </section>

        {{-- 3 · Vista previa del contenido (Editorial Sand, 6.6.4; título 6.6.4.1). Mismos controles y
             mismo estado de Alpine (conVista, ancho); el contenido sigue siendo el
             del renderizador dentro de article.documento. --}}
        <section x-show="conVista" class="flex min-h-0 min-w-0 flex-1 flex-col bg-ui-surface-secondary" aria-label="Vista previa">
            {{-- Barra con información del estilo (6.6.6). Lo que se ve depende del ancho
                 de la propia barra (container queries), no del de la ventana:
                 amplia → «Maquetación orientativa», estilo e información; media →
                 estilo e información; estrecha → solo el botón de información, que
                 incluye el nombre del estilo. Nunca crea una segunda fila. --}}
            <div x-data="{ info: false }" x-on:keydown.escape="if (info) { info = false; $refs.botonInfo.focus() }"
                class="relative flex flex-none items-center justify-between gap-2 border-b border-ui-border bg-ui-surface px-4 py-2 [container-type:inline-size]">
                <div class="flex min-w-0 items-center gap-2">
                    <i class="ri-eye-line hidden text-lg text-ui-primary-text [@container(min-width:520px)]:inline" aria-hidden="true"></i>
                    <span class="truncate text-ui-title-sm text-ui-on-surface">Vista previa del contenido</span>
                    <span data-orientativa class="hidden flex-none items-center gap-2 text-ui-body-sm text-ui-on-surface-muted [@container(min-width:830px)]:inline-flex">
                        <span class="h-4 w-px bg-ui-border" aria-hidden="true"></span>Maquetación orientativa
                    </span>
                    <span data-estilo="{{ $nombreDelEstilo }}" class="ui-insignia hidden [@container(min-width:660px)]:inline-flex">
                        <i class="ri-palette-line" aria-hidden="true"></i>Estilo: {{ $nombreDelEstilo }}
                    </span>
                    <div class="contents" x-on:click.outside="info = false">
                        <button type="button" x-ref="botonInfo" x-on:click="info = ! info" x-bind:aria-expanded="info" aria-controls="info-vista-previa"
                            data-tip="Sobre esta vista previa" class="ui-accion h-7 w-7">
                            <span class="sr-only">Sobre esta vista previa</span><i class="ri-information-line" aria-hidden="true"></i>
                        </button>
                        <div id="info-vista-previa" x-show="info" x-cloak x-transition.opacity.duration.100ms
                            class="ui-menu absolute left-4 top-full z-30 mt-1 w-80 max-w-[calc(100%-2rem)] p-3 text-ui-body-sm text-ui-on-surface">
                            <p>Esta vista permite comprobar la estructura y maquetación del contenido mientras editas. La apariencia definitiva del documento HTML utilizará el estilo seleccionado en el proyecto (<strong class="font-semibold">{{ $nombreDelEstilo }}</strong>). Utiliza «Ver documento» para consultar el diseño completo.</p>
                        </div>
                    </div>
                    @if ($variables)
                        <span data-variables class="ui-insignia ui-insignia-marca hidden [@container(min-width:990px)]:inline-flex"
                            data-tip="La vista previa ya muestra el valor de cada variable">Con variables aplicadas</span>
                    @endif
                </div>
                <div class="flex flex-none items-center gap-1">
                    {{-- En una barra estrecha (< 470 px) «Capturas» queda solo con su icono
                         (el nombre sigue para lectores de pantalla y en el title) para que
                         el título no se corte más al sumar el botón de información (6.6.6) --}}
                    <button type="button" x-on:click="$dispatch('capturas-abrir')" data-tip="Capturas del proyecto"
                        class="ui-btn ui-btn-terciario ui-btn-compacto h-8 gap-1.5 px-2 [&>i]:text-base">
                        <i class="ri-image-line" aria-hidden="true"></i><span class="sr-only [@container(min-width:470px)]:not-sr-only">Capturas</span>
                    </button>
                    {{-- Selector de ancho: ui-segmentado con aria-checked; p-0.5 conserva el
                         alto de siempre (34 px) para no crecer la cabecera --}}
                    <div class="ui-segmentado gap-0.5 p-0.5" role="radiogroup" aria-label="Ancho de la vista previa">
                        @foreach (['escritorio' => ['ri-computer-line', 'Ver en computadora'], 'movil' => ['ri-smartphone-line', 'Ver en celular']] as $clave => [$icono, $titulo])
                            <button type="button" role="radio" x-on:click="ancho = '{{ $clave }}'" x-bind:aria-checked="ancho === '{{ $clave }}'" data-tip="{{ $titulo }}"
                                class="flex h-7 w-7 items-center justify-center p-0">
                                <span class="sr-only">{{ $titulo }}</span><i class="{{ $icono }} text-sm" aria-hidden="true"></i>
                            </button>
                        @endforeach
                    </div>
                    <a href="{{ route('admin.projects.preview', $page->section->project_id) }}#/{{ $page->referencia() }}" target="_blank" rel="noopener"
                        class="{{ $btnHerramienta }}" data-tip="Abrir el documento en otra pestaña">
                        <span class="sr-only">Abrir en otra pestaña</span><i class="ri-external-link-line" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            {{-- Contenedor desplazable (sin cambios) --}}
            <div class="min-h-[24rem] flex-1 overflow-y-auto p-4 sm:p-6 lg:min-h-0">
                {{-- Marco del portal (6.6.4): ancho de presentación (computadora o
                     celular), borde, radio y sombra. Sin overflow-hidden: lo que hoy se
                     sale de la hoja se sigue viendo igual. Ninguna regla alcanza a
                     .documento: solo clases en este contenedor. --}}
                <div x-bind:class="ancho === 'movil' ? 'max-w-[390px]' : 'max-w-3xl'"
                    class="mx-auto rounded-ui-lg border border-ui-border shadow-ui-card transition-[max-width] duration-200">
                    {{-- La hoja: colores del estilo del proyecto, papel blanco y el relleno
                         de siempre (!p-6 / sm:!p-8; además deja inactiva la regla de relleno
                         de .documento de app.css). El radio interior (12 − 1 px de borde) evita
                         que el papel asome por las esquinas del marco. --}}
                    <article style="{{ $coloresDelTema }}"
                        class="documento rounded-[11px] bg-white !p-6 sm:!p-8">
                        @if (trim($vistaPrevia) === '')
                            {{-- Sobre el papel: el color tenue del propio documento --}}
                            <p class="text-sm text-[color:var(--doc-tenue)]">
                                Escribe a la izquierda y aquí verás el resultado.
                            </p>
                        @else
                            {!! $vistaPrevia !!}
                        @endif
                    </article>
                </div>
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
        // Lo último que se escribió en el área y Livewire aún no recibe: el textarea
        // usa wire:model.live.debounce.400ms, así que $wire.body_md llega con
        // retraso. Con esto, «Sin guardar» y el aviso de salida reaccionan al
        // instante (T-29, 6.6.8.2). Se vacía en cuanto Livewire se pone al día
        // o cuando el servidor cambia el texto (guardar, restaurar).
        local: null,

        hayCambios() {
            const wire = this.$wire.body_md;
            const actual = this.local !== null && this.local !== wire ? this.local : wire;
            return actual !== this.$wire.guardado;
        },

        // ── Protección de los cambios sin guardar (T-29, fase 6.6.8.2, R-57) ──
        //
        // Un solo guardián para toda la pantalla. La fuente de verdad es
        // hayCambios(): la misma que pinta «Guardado» / «Sin guardar». Livewire
        // actualiza $wire.body_md en cuanto se escribe o se inserta (la petición
        // al servidor es la que espera), así que la detección es inmediata.
        //
        // · Navegación interna (cualquier enlace o formulario que saca de la
        //   página, y lo marcado con data-salida): diálogo propio «Cambios sin
        //   guardar». Confirmar repite una sola vez la acción original.
        // · Acciones del navegador (recarga, cierre, Atrás/Adelante, otra
        //   dirección): beforeunload con la advertencia nativa, registrado solo
        //   mientras haya cambios y retirado al guardar o restaurar.
        // · Lo que no saca de la página (botones, cajones, modales, anclas #,
        //   otra pestaña) no pregunta.
        saliendo: false,

        // ── Guardar lo que hay en el área de escritura (T-46, fase 6.6.8.3) ──
        //
        // El botón y Ctrl+S toman el texto del textarea en el momento de pulsar
        // y lo ponen en body_md junto con la llamada a guardar (una sola petición):
        // no dependen de la espera de 400 ms de la vista previa. Como el servidor
        // devuelve el mismo texto que recibió, Livewire no reescribe el textarea
        // y lo que se teclee mientras viaja la petición se conserva y queda
        // pendiente («Sin guardar»). «Guardado» sale de $wire.guardado, que solo
        // cambia cuando el servidor guardó. Livewire envía las peticiones del
        // componente en fila, así que una respuesta tardía no pisa un texto más
        // nuevo. Un segundo clic con el mismo texto mientras el primero viaja no
        // repite la petición.
        enCurso: null,

        guardar() {
            const area = this.$refs.texto;
            const texto = area ? area.value : this.$wire.body_md;
            if (this.enCurso === texto) return;
            this.enCurso = texto;
            this.$wire.$set('body_md', texto, false);
            this.$wire.guardar();
        },

        init() {
            // Al terminar (bien o mal) la petición que guardaba, se admite otro guardado.
            Livewire.hook('commit', ({ component, commit, succeed, fail }) => {
                if (component.id !== this.$wire.$id || ! (commit.calls || []).some((c) => c.method === 'guardar')) return;
                const listo = () => { this.enCurso = null; };
                succeed(listo);
                fail(listo);
            });

            this.$watch('$wire.body_md', () => {
                this.$nextTick(() => { if (this.$refs.texto && this.$refs.texto.value === this.$wire.body_md) this.local = null; });
            });

            this.alCerrar = (e) => {
                if (this.saliendo || ! this.hayCambios()) return;
                e.preventDefault();
                e.returnValue = '';
            };
            this.alPulsar = (e) => this.vigilar(e, e.target);
            this.alEnviar = (e) => this.vigilar(e, e.target);
            document.addEventListener('click', this.alPulsar, true);
            document.addEventListener('submit', this.alEnviar, true);

            // beforeunload solo mientras hay cambios: así no se registra de forma
            // permanente (y la página sigue pudiendo usar la caché de Atrás/Adelante).
            let registrado = false;
            Alpine.effect(() => {
                const sucio = this.hayCambios();
                if (sucio && ! registrado) { window.addEventListener('beforeunload', this.alCerrar); registrado = true; }
                if (! sucio && registrado) { window.removeEventListener('beforeunload', this.alCerrar); registrado = false; }
            });

            // Si se vuelve a esta página desde la caché del navegador, la protección sigue activa.
            window.addEventListener('pageshow', () => { this.saliendo = false; });
        },

        destroy() {
            document.removeEventListener('click', this.alPulsar, true);
            document.removeEventListener('submit', this.alEnviar, true);
            window.removeEventListener('beforeunload', this.alCerrar);
        },

        // ¿Esta acción saca de la página actual?
        esSalida(e, objetivo) {
            if (e.type === 'submit') {
                const form = objetivo;
                // Los formularios de Livewire no navegan; los nativos con action sí (cerrar sesión).
                if (! form.getAttribute('action') || [...form.attributes].some((a) => a.name.startsWith('wire:submit'))) return null;
                if ((form.getAttribute('target') || '_self') !== '_self') return null;
                return form;
            }

            if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return null;

            const marcado = objetivo.closest('[data-salida]');
            if (marcado) return marcado;

            const enlace = objetivo.closest('a[href]');
            if (! enlace || enlace.hasAttribute('download')) return null;
            if ((enlace.getAttribute('target') || '_self') !== '_self') return null;

            const destino = new URL(enlace.href, window.location.href);
            if (! /^https?:$/.test(destino.protocol)) return null;
            // Un ancla dentro de la misma página no sale.
            if (destino.origin === window.location.origin && destino.pathname === window.location.pathname
                && destino.search === window.location.search && enlace.getAttribute('href').includes('#')) return null;

            return enlace;
        },

        vigilar(e, objetivo) {
            if (this.saliendo || ! this.hayCambios() || ! (objetivo instanceof Element)) return;
            const salida = this.esSalida(e, objetivo);
            if (! salida) return;

            e.preventDefault();
            e.stopImmediatePropagation();

            this.confirmarSalida(salida, () => {
                // La acción original, una sola vez: el guardián ya no la detiene
                // y beforeunload no vuelve a preguntar.
                this.saliendo = true;
                if (salida.tagName === 'FORM') salida.submit();
                else if (salida.isConnected) salida.click();
                else if (salida.href) window.location.assign(salida.href);

                // Si la acción no llega a salir de la página (un error, una
                // redirección que no ocurre), la protección vuelve a estar activa.
                setTimeout(() => { this.saliendo = false; }, 4000);
            });
        },

        confirmarSalida(origen, continuar) {
            if (! window.$wireui?.confirmDialog) {
                // Sin WireUI (no debería pasar) queda el aviso del navegador.
                if (confirm('Si sales de esta página, perderás los cambios que todavía no has guardado.')) continuar();
                return;
            }

            let hecho = false;
            // Mientras el diálogo está abierto, Esc solo lo cierra a él: no llega a
            // los cajones ni al índice, que también escuchan Esc en la ventana.
            const soloDialogo = (e) => {
                if (e.key !== 'Escape') return;
                const raiz = document.querySelector('[x-data^="wireui_dialog"]');
                if (! raiz) return;
                e.stopImmediatePropagation();
                e.preventDefault();
                window.Alpine.$data(raiz).dismiss();
            };
            window.addEventListener('keydown', soloDialogo, true);

            window.$wireui.confirmDialog({
                title: 'Cambios sin guardar',
                description: 'Si sales de esta página, perderás los cambios que todavía no has guardado.',
                icon: 'warning',
                accept: {
                    label: 'Descartar y salir',
                    color: 'negative',
                    execute: () => {
                        if (hecho) return;
                        hecho = true;
                        continuar();
                    },
                },
                reject: { label: 'Seguir editando' },
                // Al cerrar sin salir, el foco vuelve a donde se pidió la salida.
                onClose: () => {
                    window.removeEventListener('keydown', soloDialogo, true);
                    if (hecho) return;
                    const foco = origen.tagName === 'FORM' ? origen.querySelector('button, [type=submit]') : origen;
                    this.$nextTick(() => foco?.isConnected && foco.focus({ preventScroll: true }));
                },
            });

            // Con teclado, el foco pasa a «Seguir editando» (la opción segura): WireUI
            // pinta los botones un instante después de abrir el diálogo.
            let intentos = 0;
            const enfocar = () => {
                const boton = [...document.querySelectorAll('[x-data^="wireui_dialog"] button')]
                    .find((b) => b.textContent.trim() === 'Seguir editando' && b.getClientRects().length);
                if (boton) boton.focus({ preventScroll: true });
                else if (++intentos < 20) setTimeout(enfocar, 50);
            };
            setTimeout(enfocar, 0);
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
