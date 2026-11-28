{{-- Etiquetas del documento, todas juntas (diseño «Creador Studio»). La lógica no cambia. --}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $btnIcono = 'inline-flex h-8 w-8 flex-none items-center justify-center rounded-lg text-slate-500 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400';
    $totalPaginas = collect($etiquetas)->sum('paginas');
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl"
        titulo="Etiquetas del documento"
        subtitulo="Con estas palabras encuentra la gente las páginas en el buscador del documento.">

        <div x-data="{ filtro: '' }" class="space-y-4">
            <div class="flex items-start gap-3 rounded-lg border border-indigo-100 bg-indigo-50/60 px-4 py-3 text-[13px] text-slate-600 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-slate-300">
                <i class="ri-information-line mt-0.5 text-base text-indigo-600 dark:text-indigo-300"></i>
                <p>
                    Si una etiqueta está escrita de varias formas, conviene unificarla: al renombrarla
                    cambia en todas las páginas. Las etiquetas nuevas se capturan en los datos de cada página.
                </p>
            </div>

            @if (count($etiquetas))
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[13px] text-slate-500 dark:text-slate-400">
                        <span class="font-medium text-slate-900 tabular-nums dark:text-slate-100">{{ count($etiquetas) }}</span>
                        {{ count($etiquetas) === 1 ? 'etiqueta' : 'etiquetas' }}
                        · usadas {{ $totalPaginas }} {{ $totalPaginas === 1 ? 'vez' : 'veces' }}
                    </p>
                    @if (count($etiquetas) > 8)
                        <div class="relative w-full sm:w-60">
                            <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="search" x-model="filtro" placeholder="Filtrar etiquetas…" aria-label="Filtrar etiquetas"
                                class="{{ $control }} h-9 pl-9 pr-3">
                        </div>
                    @endif
                </div>
            @endif

            <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                @forelse ($etiquetas as $fila)
                    <div class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50" wire:key="etq-{{ $loop->index }}"
                        x-show="filtro.trim() === '' || @js(Str::lower($fila['etiqueta'])).includes(filtro.trim().toLowerCase())">
                        @if ($editando === $fila['etiqueta'])
                            <i class="ri-price-tag-3-line text-base text-indigo-600 dark:text-indigo-300"></i>
                            <input type="text" wire:model="nuevoNombre" wire:keydown.enter="renombrar" wire:keydown.escape.stop="cancelar"
                                x-init="$nextTick(() => $el.focus())" aria-label="Nuevo nombre de la etiqueta"
                                class="{{ $control }} h-9 flex-1 px-3 @error('nuevoNombre') !border-red-500 @enderror">
                            <button type="button" wire:click="renombrar" wire:loading.attr="disabled" wire:target="renombrar"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-indigo-600 px-3 text-[13px] font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60">
                                <i class="ri-check-line"></i> Guardar
                            </button>
                            <button type="button" wire:click="cancelar"
                                class="inline-flex h-9 items-center rounded-lg px-3 text-[13px] font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                                Cancelar
                            </button>
                        @else
                            <div class="min-w-0 flex-1">
                                <span class="inline-flex max-w-full items-center gap-1.5 rounded-md bg-indigo-50 px-2 py-0.5 text-[13px] font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    <i class="ri-price-tag-3-line text-sm"></i>
                                    <span class="truncate">{{ $fila['etiqueta'] }}</span>
                                </span>
                            </div>

                            <span class="inline-flex h-6 flex-none items-center rounded-full bg-slate-100 px-2.5 text-xs font-medium tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                {{ $fila['paginas'] }} {{ $fila['paginas'] === 1 ? 'página' : 'páginas' }}
                            </span>

                            <button type="button" wire:click="editar(@js($fila['etiqueta']))"
                                class="{{ $btnIcono }} hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-slate-100" title="Renombrar en todas las páginas">
                                <span class="sr-only">Renombrar</span><i class="ri-pencil-line"></i>
                            </button>

                            <button type="button" wire:click="quitar(@js($fila['etiqueta']))"
                                class="{{ $btnIcono }} hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400" title="Quitar de todas las páginas">
                                <span class="sr-only">Quitar</span><i class="ri-delete-bin-line"></i>
                            </button>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-10 text-center">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="ri-price-tag-3-line text-xl"></i>
                        </span>
                        <p class="mt-3 text-sm font-medium text-slate-900 dark:text-slate-100">Ninguna página tiene etiquetas todavía.</p>
                        <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400">Se capturan en los datos de cada página.</p>
                    </div>
                @endforelse
            </div>

            @error('nuevoNombre')
                <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <x-slot name="pie">
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cerrar
            </button>
        </x-slot>
    </x-studio.modal>
</div>
