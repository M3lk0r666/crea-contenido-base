{{--
    Traer páginas de otro documento a una sección.
    Editorial Sand (fase 6.5.4): x-studio.modal en lugar de x-wire-modal-card.
    Mismos enlaces con Livewire (proyectoOrigen, buscar, elegidas) y el mismo
    método traer; la copia la sigue haciendo el Duplicador.
--}}
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl" titulo="Traer páginas de otro documento">
        <div class="space-y-5">
            <p class="text-ui-body-md text-ui-on-surface-muted">
                Se copiarán a la sección <strong class="font-semibold text-ui-on-surface">{{ $nombreSeccion }}</strong> con sus imágenes y archivos.
                El documento de origen no se toca.
            </p>

            <x-studio.campo etiqueta="Documento de origen" modelo="proyectoOrigen" id="origen">
                <select id="origen" wire:model.live="proyectoOrigen" class="ui-control">
                    <option value="">Elige un documento…</option>
                    @foreach ($proyectos as $proyecto)
                        <option value="{{ $proyecto->id }}">
                            {{ $proyecto->name }} · {{ $proyecto->client?->name }}
                        </option>
                    @endforeach
                </select>
            </x-studio.campo>

            @if ($proyectoOrigen)
                <div class="space-y-3">
                    <div class="relative">
                        <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                        <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por título…" aria-label="Buscar páginas por título"
                            class="ui-control ui-control-buscador ui-control-con-icono">
                    </div>

                    <div class="barra-discreta max-h-80 divide-y divide-ui-border overflow-y-auto rounded-ui border border-ui-border">
                        @forelse ($paginas as $pagina)
                            <label class="flex cursor-pointer items-start gap-3 px-3.5 py-3 transition-colors duration-ui-state hover:bg-ui-surface-secondary">
                                <input type="checkbox" value="{{ $pagina->id }}" wire:model="elegidas" class="ui-check mt-0.5">
                                <span class="min-w-0">
                                    <span class="block text-ui-label-lg text-ui-on-surface">{{ $pagina->title }}</span>
                                    <span class="block text-ui-body-sm text-ui-on-surface-muted">
                                        {{ $pagina->section?->name }}
                                        @if ($pagina->summary) · {{ Str::limit($pagina->summary, 70) }} @endif
                                    </span>
                                </span>
                            </label>
                        @empty
                            <p class="ui-vacio py-6">
                                {{ $buscar !== '' ? 'Ninguna página coincide con la búsqueda.' : 'Ese documento no tiene páginas.' }}
                            </p>
                        @endforelse
                    </div>

                    @if ($elegidas)
                        <p class="text-ui-body-sm text-ui-on-surface-muted"><span class="font-medium tabular-nums text-ui-on-surface">{{ count($elegidas) }}</span> página(s) elegida(s).</p>
                    @endif
                </div>
            @endif
        </div>

        <x-slot name="pie">
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-file-copy-line" etiqueta="Traer a esta sección" cargando="traer"
                wire:click="traer" wire:loading.attr="disabled" wire:target="traer" />
        </x-slot>
    </x-studio.modal>
</div>
