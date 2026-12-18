{{--
    El cajón de capturas, a la derecha del editor (Editorial Sand, 6.6.5).

    Sin velo a propósito: no es un diálogo que haya que atender, es una
    gaveta. Se deja abierta, se insertan varias capturas seguidas y el
    texto de la izquierda sigue a la mano todo el tiempo.

    Las acciones de cada tarjeta se ven siempre (sin depender del ratón):
    «Insertar» como pie de la tarjeta, que es el mismo botón que inserta,
    y la papelera junto a él, fuera de la miniatura.
--}}
<div>
    @if ($abierto)
        <aside class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-ui-border bg-ui-surface text-ui-on-surface shadow-ui-overlay"
            x-data x-on:keydown.escape.window="$wire.cerrar()"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            role="region" aria-label="Capturas del proyecto">

            <header class="flex flex-none items-start justify-between gap-4 border-b border-ui-border px-6 py-5">
                <div class="min-w-0">
                    <h2 class="text-ui-headline-md text-ui-on-surface">Capturas del proyecto</h2>
                    <p class="mt-1 text-ui-body-sm text-ui-on-surface-muted">
                        Da clic en una para insertarla donde está el cursor.
                    </p>
                </div>

                <button type="button" wire:click="cerrar" data-tip="Cerrar (Esc)"
                    class="ui-btn ui-btn-terciario ui-btn-icono -mr-2 flex-none">
                    <span class="sr-only">Cerrar</span>
                    <i class="ri-close-line !text-xl" aria-hidden="true"></i>
                </button>
            </header>

            <div class="flex flex-none items-center gap-2 border-b border-ui-border px-6 py-3">
                <div class="relative min-w-0 flex-1">
                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                    <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por nombre…" aria-label="Buscar captura"
                        class="ui-control ui-control-buscador ui-control-con-icono">
                </div>

                <label class="ui-btn ui-btn-primario flex-none has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-offset-ui-surface">
                    <i class="ri-loader-4-line animate-spin" wire:loading wire:target="archivos" aria-hidden="true"></i>
                    <i class="ri-upload-2-line" wire:loading.remove wire:target="archivos" aria-hidden="true"></i>
                    <span wire:loading.remove wire:target="archivos">Subir</span>
                    <span wire:loading wire:target="archivos">Subiendo…</span>
                    <input type="file" wire:model="archivos" multiple accept="image/*,application/pdf" class="sr-only"
                        x-on:livewire-upload-error="$wire.subidaRechazada()">
                </label>
            </div>

            <div class="barra-discreta min-h-0 flex-1 overflow-y-auto p-4">
                @if ($medios->isEmpty())
                    <div class="rounded-ui-lg border border-dashed border-ui-border-strong bg-ui-background px-6 py-12 text-center">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-ui bg-ui-surface-secondary text-ui-on-surface-muted">
                            <i class="ri-image-line text-xl" aria-hidden="true"></i>
                        </span>
                        <p class="mt-3 text-ui-body-sm text-ui-on-surface-muted">
                            @if ($buscar !== '')
                                Ninguna captura se llama así.
                            @else
                                Todavía no hay capturas. Súbelas con el botón de arriba.
                            @endif
                        </p>
                    </div>
                @else
                    <ul class="grid grid-cols-2 gap-3">
                        @foreach ($medios as $medio)
                            <li wire:key="cap-{{ $medio->id }}"
                                class="group relative overflow-hidden rounded-ui-lg border border-ui-border bg-ui-background transition-colors duration-ui-state hover:border-ui-primary focus-within:border-ui-primary">
                                <button type="button" wire:click="insertar({{ $medio->id }})"
                                    class="block w-full text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary"
                                    data-tip="Insertar en el texto" aria-label="Insertar {{ basename($medio->path) }} en el texto">
                                    @if ($medio->esImagen())
                                        <img src="{{ $medio->urlMiniatura() }}" alt="{{ $medio->path }}" loading="lazy"
                                            class="h-28 w-full border-b border-ui-border bg-ui-surface-secondary object-cover">
                                    @else
                                        <div class="grid h-28 w-full place-items-center border-b border-ui-border bg-ui-surface-secondary">
                                            <span class="flex h-10 w-10 items-center justify-center rounded-ui-sm border border-ui-border bg-ui-surface text-ui-on-surface-muted">
                                                <i class="ri-file-pdf-2-line text-xl" aria-hidden="true"></i>
                                            </span>
                                        </div>
                                    @endif

                                    <div class="px-3 pb-2 pt-2">
                                        <p class="truncate font-ui-mono text-ui-mono-sm text-ui-on-surface">{{ basename($medio->path) }}</p>
                                        <p class="mt-0.5 text-ui-body-sm tabular-nums text-ui-on-surface-muted">
                                            {{ $medio->pesoLegible() }}@if ($medio->width) · {{ $medio->width }}px @endif
                                        </p>
                                        <span class="mt-2 inline-flex h-7 items-center gap-1 rounded-ui-sm border border-ui-border bg-ui-surface px-2 text-ui-label-md text-ui-on-surface-muted transition-colors duration-ui-state group-hover:border-ui-primary group-hover:text-ui-primary-text" aria-hidden="true">
                                            <i class="ri-add-line text-sm"></i> Insertar
                                        </span>
                                    </div>
                                </button>

                                <button type="button" wire:click="confirmarEliminarMedio({{ $medio->id }})"
                                    class="ui-accion ui-accion-peligro absolute bottom-2 right-2 h-7 w-7"
                                    data-tip="Eliminar" aria-label="Eliminar {{ basename($medio->path) }}">
                                    <i class="ri-delete-bin-line !text-sm" aria-hidden="true"></i>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <footer class="flex-none border-t border-ui-border bg-ui-background px-6 py-3 text-ui-body-sm tabular-nums text-ui-on-surface-muted">
                @if ($buscar !== '')
                    {{ $medios->count() }} de {{ $cuantas }} en el proyecto.
                @else
                    {{ $cuantas }} {{ $cuantas === 1 ? 'captura' : 'capturas' }} en el proyecto.
                    @if ($cuantas > $medios->count())
                        Se muestran las {{ $medios->count() }} más recientes; busca por nombre para ver las demás.
                    @endif
                @endif
            </footer>
        </aside>
    @endif
</div>
