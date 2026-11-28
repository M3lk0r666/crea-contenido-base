{{--
    El cajón de capturas, a la derecha del editor (diseño «Creador Studio»).

    Sin velo a propósito: no es un diálogo que haya que atender, es una
    gaveta. Se deja abierta, se insertan varias capturas seguidas y el
    texto de la izquierda sigue a la mano todo el tiempo.
--}}
<div>
    @if ($abierto)
        <aside class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-slate-200 bg-white shadow-[0_20px_25px_-5px_rgba(15,23,42,0.1),0_8px_10px_-6px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900"
            x-data x-on:keydown.escape.window="$wire.cerrar()"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            role="region" aria-label="Capturas del proyecto">

            <header class="flex flex-none items-start justify-between gap-4 border-b border-slate-200 px-6 py-5 dark:border-slate-800">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Capturas del proyecto</h2>
                    <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400">
                        Da clic en una para insertarla donde está el cursor.
                    </p>
                </div>

                <button type="button" wire:click="cerrar" title="Cerrar (Esc)"
                    class="-mr-2 flex h-9 w-9 flex-none items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                    <span class="sr-only">Cerrar</span>
                    <i class="ri-close-line text-xl"></i>
                </button>
            </header>

            <div class="flex flex-none items-center gap-2 border-b border-slate-200 px-6 py-3 dark:border-slate-800">
                <div class="relative min-w-0 flex-1">
                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por nombre…" aria-label="Buscar captura"
                        class="h-10 w-full rounded-lg border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>

                <label class="inline-flex h-10 flex-none cursor-pointer items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 text-[13px] font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500 has-[:focus-visible]:ring-offset-2">
                    <i class="ri-loader-4-line animate-spin" wire:loading wire:target="archivos"></i>
                    <i class="ri-upload-2-line text-base" wire:loading.remove wire:target="archivos"></i>
                    <span wire:loading.remove wire:target="archivos">Subir</span>
                    <span wire:loading wire:target="archivos">Subiendo…</span>
                    <input type="file" wire:model="archivos" multiple accept="image/*,application/pdf" class="sr-only">
                </label>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto bg-slate-50 p-4 dark:bg-slate-950/40">
                @if ($medios->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="ri-image-line text-xl"></i>
                        </span>
                        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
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
                                class="group relative overflow-hidden rounded-xl border border-slate-200 bg-white transition-shadow hover:border-indigo-300 hover:shadow-[0_4px_6px_-1px_rgba(15,23,42,0.07),0_2px_4px_-2px_rgba(15,23,42,0.05)] dark:border-slate-700 dark:bg-slate-900 dark:hover:border-indigo-500/60">
                                <button type="button" wire:click="insertar({{ $medio->id }})"
                                    class="block w-full text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500" title="Insertar en el texto">
                                    @if ($medio->esImagen())
                                        <img src="{{ $medio->urlMiniatura() }}" alt="{{ $medio->path }}" loading="lazy"
                                            class="h-28 w-full bg-slate-100 object-cover dark:bg-slate-800">
                                    @else
                                        <div class="grid h-28 w-full place-items-center bg-slate-100 text-slate-400 dark:bg-slate-800">
                                            <i class="ri-file-pdf-2-line text-3xl"></i>
                                        </div>
                                    @endif

                                    <div class="px-3 py-2">
                                        <p class="truncate text-xs font-medium text-slate-800 dark:text-slate-200">{{ basename($medio->path) }}</p>
                                        <p class="text-[11px] text-slate-400">
                                            {{ $medio->pesoLegible() }}@if ($medio->width) · {{ $medio->width }}px @endif
                                        </p>
                                    </div>

                                    <span class="pointer-events-none absolute left-2 top-2 inline-flex items-center gap-1 rounded-md bg-indigo-600 px-1.5 py-0.5 text-[11px] font-medium text-white opacity-0 shadow-sm transition-opacity group-hover:opacity-100">
                                        <i class="ri-add-line"></i> Insertar
                                    </span>
                                </button>

                                <button type="button" wire:click="confirmarEliminarMedio({{ $medio->id }})"
                                    class="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-md bg-white/95 text-slate-500 opacity-0 shadow-sm transition-opacity hover:text-red-600 focus:opacity-100 group-hover:opacity-100 dark:bg-slate-900/95"
                                    title="Eliminar">
                                    <span class="sr-only">Eliminar</span><i class="ri-delete-bin-line text-sm"></i>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <footer class="flex-none border-t border-slate-200 bg-white px-6 py-3 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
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
