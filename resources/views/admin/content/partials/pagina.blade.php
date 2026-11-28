{{-- Una página dentro de la estructura. data-* alimenta el buscador y los filtros de la barra. --}}
@php
    $capturas = substr_count((string) $pagina->body_md, '![');
    $btnFila = 'inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $btnFilaIcono = 'inline-flex h-7 w-7 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100';
@endphp
<li data-id="{{ $pagina->id }}" wire:key="p-{{ $pagina->id }}"
    data-buscar="{{ Str::lower(Str::ascii($pagina->title.' '.$pagina->summary.' '.$numero.' '.($contexto ?? ''))) }}"
    data-estado="{{ $pagina->status->value }}" data-capturas="{{ $capturas }}"
    x-show="ver($el)"
    class="group/pag flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-2 transition-shadow hover:shadow-[0_4px_6px_-1px_rgba(15,23,42,0.07),0_2px_4px_-2px_rgba(15,23,42,0.05)] dark:border-slate-700/70 dark:bg-slate-900">
    @can('editContent', $project)
        <span data-asa class="flex-none cursor-grab text-slate-300 transition-colors hover:text-slate-500 active:cursor-grabbing dark:text-slate-600 dark:hover:text-slate-400"
            title="Arrastrar para reordenar"><i class="ri-draggable text-base"></i></span>
    @endcan

    <i @class([
        'ri-article-line flex-none text-base',
        'text-amber-500' => $pagina->esBorrador(),
        'text-indigo-600 dark:text-indigo-400' => ! $pagina->esBorrador(),
    ])></i>

    <span class="hidden w-12 flex-none text-xs tabular-nums text-slate-400 sm:inline">{{ $numero }}</span>

    <div class="flex min-w-0 flex-1 items-baseline gap-2">
        @can('update', $pagina)
            <a href="{{ route('admin.pages.edit', $pagina->id) }}"
                class="truncate text-sm text-slate-900 hover:text-indigo-700 hover:underline dark:text-slate-100 dark:hover:text-indigo-300">{{ $pagina->tituloDeMenu() }}</a>
        @else
            <span class="truncate text-sm text-slate-900 dark:text-slate-100">{{ $pagina->tituloDeMenu() }}</span>
        @endcan

        @if ($pagina->summary)
            <span class="hidden truncate text-xs text-slate-400 xl:inline">{{ $pagina->summary }}</span>
        @endif
    </div>

    {{-- Píldoras: estado y capturas (DESIGN.md §4) --}}
    <div class="flex flex-none items-center gap-1.5">
        @if ($pagina->esBorrador())
            <span class="hidden h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-amber-50 sm:inline-flex px-2.5 text-xs font-semibold text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Borrador
            </span>
        @else
            <span class="hidden h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 text-xs font-semibold text-green-600 sm:inline-flex dark:bg-green-500/10 dark:text-green-300">
                <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>Publicada
            </span>
        @endif

        @if ($capturas > 0)
            <span class="hidden h-6 items-center gap-1 whitespace-nowrap rounded-md bg-slate-100 px-2 text-xs text-slate-600 md:inline-flex dark:bg-slate-800 dark:text-slate-400"
                title="Imágenes dentro del texto de la página">
                <i class="ri-camera-line text-sm text-slate-400"></i>{{ $capturas }} {{ $capturas === 1 ? 'captura' : 'capturas' }}
            </span>
        @else
            <span class="hidden h-6 items-center gap-1 whitespace-nowrap rounded-full bg-red-50 px-2.5 text-xs font-semibold text-red-600 md:inline-flex dark:bg-red-500/10 dark:text-red-300"
                title="Un procedimiento sin imagen es más difícil de seguir">
                <i class="ri-alert-line text-sm"></i>Sin captura
            </span>
        @endif
    </div>

    @can('editContent', $project)
        <span class="flex flex-none items-center gap-0.5 transition-opacity lg:opacity-60 lg:group-hover/pag:opacity-100 lg:focus-within:opacity-100">
            <a href="{{ route('admin.pages.edit', $pagina->id) }}"
                class="{{ $btnFila }} bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500 dark:hover:text-white">
                <i class="ri-quill-pen-line text-sm"></i> <span class="hidden sm:inline">Escribir</span>
            </a>
            <button type="button" class="{{ $btnFila }} text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                x-on:click="$dispatch('pagina-editar', { id: {{ $pagina->id }} })" title="Datos de la página">
                <i class="ri-information-line text-sm"></i> <span class="hidden sm:inline">Datos</span>
            </button>
            <button type="button" class="{{ $btnFilaIcono }} hidden sm:inline-flex"
                wire:click="duplicarPagina({{ $pagina->id }})" title="Duplicar página">
                <i class="ri-file-copy-line"></i>
            </button>
            <button type="button" class="{{ $btnFilaIcono }} hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10 dark:hover:!text-red-400"
                wire:click="confirmarEliminarPagina({{ $pagina->id }})" title="Eliminar página">
                <i class="ri-delete-bin-line"></i>
            </button>
        </span>
    @endcan
</li>
