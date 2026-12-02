{{--
    Una página dentro de la estructura (nivel 3). data-* alimenta el buscador
    y los filtros de la barra, y data-id / data-asa son del arrastre: no se tocan.
    Editorial Sand (fase 6.5.4): fila sobre background con filete; el estado y
    las capturas dicen su significado con texto, el color solo lo refuerza.
--}}
@php
    $capturas = substr_count((string) $pagina->body_md, '![');
@endphp
<li data-id="{{ $pagina->id }}" wire:key="p-{{ $pagina->id }}"
    data-buscar="{{ Str::lower(Str::ascii($pagina->title.' '.$pagina->summary.' '.$numero.' '.($contexto ?? ''))) }}"
    data-estado="{{ $pagina->status->value }}" data-capturas="{{ $capturas }}"
    x-show="ver($el)"
    class="group/pag flex items-center gap-2 rounded-ui border border-ui-border bg-ui-background px-2 py-1.5 transition-colors duration-ui-state hover:border-ui-border-strong">
    @can('editContent', $project)
        <span data-asa class="flex h-7 w-5 flex-none cursor-grab items-center justify-center rounded-ui-xs text-ui-on-surface-muted transition-colors duration-ui-state hover:text-ui-on-surface active:cursor-grabbing"
            title="Arrastrar para reordenar"><i class="ri-draggable text-base" aria-hidden="true"></i></span>
    @endcan

    <i @class([
        'flex-none text-base',
        'ri-draft-line text-ui-warning' => $pagina->esBorrador(),
        'ri-article-line text-ui-primary-text' => ! $pagina->esBorrador(),
    ]) aria-hidden="true"></i>

    <span class="hidden w-12 flex-none font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted sm:inline">{{ $numero }}</span>

    <div class="flex min-w-0 flex-1 items-baseline gap-2">
        @can('update', $pagina)
            <a href="{{ route('admin.pages.edit', $pagina->id) }}"
                class="truncate rounded-ui-xs text-ui-label-lg text-ui-on-surface hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">{{ $pagina->tituloDeMenu() }}</a>
        @else
            <span class="truncate text-ui-label-lg text-ui-on-surface">{{ $pagina->tituloDeMenu() }}</span>
        @endcan

        @if ($pagina->summary)
            <span class="hidden truncate text-ui-body-sm text-ui-on-surface-muted xl:inline">{{ $pagina->summary }}</span>
        @endif
    </div>

    {{-- Estado y capturas --}}
    <div class="flex flex-none items-center gap-1.5">
        @if ($pagina->esBorrador())
            <span class="ui-insignia ui-insignia-aviso hidden sm:inline-flex"><span class="ui-insignia-punto" aria-hidden="true"></span> Borrador</span>
        @else
            <span class="ui-insignia ui-insignia-exito hidden sm:inline-flex"><span class="ui-insignia-punto" aria-hidden="true"></span> Publicada</span>
        @endif

        @if ($capturas > 0)
            <span class="ui-etiqueta hidden gap-1 md:inline-flex" title="Imágenes dentro del texto de la página">
                <i class="ri-camera-line" aria-hidden="true"></i>{{ $capturas }} {{ $capturas === 1 ? 'captura' : 'capturas' }}
            </span>
        @else
            <span class="ui-insignia ui-insignia-aviso hidden md:inline-flex" title="Un procedimiento sin imagen es más difícil de seguir">
                <i class="ri-alert-line" aria-hidden="true"></i>Sin captura
            </span>
        @endif
    </div>

    @can('editContent', $project)
        <span class="flex flex-none items-center gap-0.5 transition-opacity duration-ui-state lg:opacity-60 lg:focus-within:opacity-100 lg:group-hover/pag:opacity-100">
            <a href="{{ route('admin.pages.edit', $pagina->id) }}"
                class="ui-btn ui-btn-compacto border-ui-primary/30 bg-ui-primary-soft px-2 text-ui-on-primary-soft hover:border-ui-primary">
                <i class="ri-quill-pen-line" aria-hidden="true"></i> <span class="hidden sm:inline">Escribir</span><span class="sr-only sm:hidden">Escribir</span>
            </a>
            <button type="button" class="ui-btn ui-btn-terciario ui-btn-compacto px-2"
                x-on:click="$dispatch('pagina-editar', { id: {{ $pagina->id }} })" title="Datos de la página">
                <i class="ri-information-line" aria-hidden="true"></i> <span class="hidden sm:inline">Datos</span><span class="sr-only sm:hidden">Datos</span>
            </button>
            <button type="button" class="ui-accion hidden sm:inline-flex"
                wire:click="duplicarPagina({{ $pagina->id }})" title="Duplicar página">
                <span class="sr-only">Duplicar página</span><i class="ri-file-copy-line" aria-hidden="true"></i>
            </button>
            <button type="button" class="ui-accion ui-accion-peligro"
                wire:click="confirmarEliminarPagina({{ $pagina->id }})" title="Eliminar página">
                <span class="sr-only">Eliminar página</span><i class="ri-delete-bin-line" aria-hidden="true"></i>
            </button>
        </span>
    @endcan
</li>
