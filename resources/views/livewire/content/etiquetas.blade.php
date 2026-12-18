{{--
    Etiquetas del documento, todas juntas. Editorial Sand (fase 6.5.4):
    aviso ui-aviso-info, lista con filetes, insignias y ui-accion.
    La lógica no cambia (renombrar en todas las páginas, quitar sin confirmación, como antes).
--}}
@php
    $totalPaginas = collect($etiquetas)->sum('paginas');
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl"
        titulo="Etiquetas del documento"
        subtitulo="Con estas palabras encuentra la gente las páginas en el buscador del documento.">

        <div x-data="{ filtro: '' }" class="space-y-4">
            <div class="ui-aviso ui-aviso-info">
                <i class="ri-information-line" aria-hidden="true"></i>
                <p>
                    Si una etiqueta está escrita de varias formas, conviene unificarla: al renombrarla
                    cambia en todas las páginas. Las etiquetas nuevas se capturan en los datos de cada página.
                </p>
            </div>

            @if (count($etiquetas))
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-ui-body-sm text-ui-on-surface-muted">
                        <span class="font-medium tabular-nums text-ui-on-surface">{{ count($etiquetas) }}</span>
                        {{ count($etiquetas) === 1 ? 'etiqueta' : 'etiquetas' }}
                        · usadas {{ $totalPaginas }} {{ $totalPaginas === 1 ? 'vez' : 'veces' }}
                    </p>
                    @if (count($etiquetas) > 8)
                        <div class="relative w-full sm:w-60">
                            <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                            <input type="search" x-model="filtro" placeholder="Filtrar etiquetas…" aria-label="Filtrar etiquetas"
                                class="ui-control ui-control-buscador ui-control-con-icono">
                        </div>
                    @endif
                </div>
            @endif

            <div class="barra-discreta max-h-96 divide-y divide-ui-border overflow-y-auto rounded-ui border border-ui-border">
                @forelse ($etiquetas as $fila)
                    <div class="flex items-center gap-3 px-4 py-2.5 transition-colors duration-ui-state hover:bg-ui-surface-secondary" wire:key="etq-{{ $loop->index }}"
                        x-show="filtro.trim() === '' || @js(Str::lower($fila['etiqueta'])).includes(filtro.trim().toLowerCase())">
                        @if ($editando === $fila['etiqueta'])
                            <i class="ri-price-tag-3-line text-base text-ui-primary-text" aria-hidden="true"></i>
                            <input type="text" wire:model="nuevoNombre" wire:keydown.enter="renombrar" wire:keydown.escape.stop="cancelar"
                                x-init="$nextTick(() => $el.focus())" aria-label="Nuevo nombre de la etiqueta"
                                @error('nuevoNombre') aria-invalid="true" @enderror
                                class="ui-control flex-1">
                            <x-button type="button" variante="primario" compacto icono="ri-check-line" etiqueta="Guardar" cargando="renombrar"
                                wire:click="renombrar" wire:loading.attr="disabled" wire:target="renombrar" />
                            <x-button type="button" variante="terciario" compacto etiqueta="Cancelar" wire:click="cancelar" />
                        @else
                            <div class="min-w-0 flex-1">
                                <span class="ui-insignia ui-insignia-marca max-w-full">
                                    <i class="ri-price-tag-3-line" aria-hidden="true"></i>
                                    <span class="truncate">{{ $fila['etiqueta'] }}</span>
                                </span>
                            </div>

                            <span class="ui-insignia flex-none tabular-nums">
                                {{ $fila['paginas'] }} {{ $fila['paginas'] === 1 ? 'página' : 'páginas' }}
                            </span>

                            <button type="button" wire:click="editar(@js($fila['etiqueta']))"
                                class="ui-accion" data-tip="Renombrar en todas las páginas">
                                <span class="sr-only">Renombrar</span><i class="ri-pencil-line" aria-hidden="true"></i>
                            </button>

                            <button type="button" wire:click="quitar(@js($fila['etiqueta']))"
                                class="ui-accion ui-accion-peligro" data-tip="Quitar de todas las páginas">
                                <span class="sr-only">Quitar</span><i class="ri-delete-bin-line" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-10 text-center">
                        <span class="ui-icono-caja ui-icono-caja-md mx-auto" aria-hidden="true"><i class="ri-price-tag-3-line"></i></span>
                        <p class="mt-3 text-ui-title-sm text-ui-on-surface">Ninguna página tiene etiquetas todavía.</p>
                        <p class="mt-1 text-ui-body-sm text-ui-on-surface-muted">Se capturan en los datos de cada página.</p>
                    </div>
                @endforelse
            </div>

            @error('nuevoNombre')
                <p class="ui-error">{{ $message }}</p>
            @enderror
        </div>

        <x-slot name="pie">
            <x-button type="button" variante="secundario" etiqueta="Cerrar" x-on:click="close" />
        </x-slot>
    </x-studio.modal>
</div>
