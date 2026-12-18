{{--
    Notas de revisión de la página (Editorial Sand, 6.6.6). No salen en el documento.

    Son registros aparte (page_comments), no las notas «> [!…]» que se
    escriben en el Markdown: esas sí forman parte del contenido.

    Las acciones de cada nota se ven siempre (R-50) y borrar pide
    confirmación en rojo (R-39, autorizado en la 6.6.6).
--}}
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl"
        titulo="Notas de revisión"
        subtitulo="Para acordar cambios entre quien escribe y quien revisa. No aparecen en el documento del cliente.">

        <div class="space-y-5">
            {{-- Nueva nota --}}
            <div class="ui-tarjeta-interior space-y-3 p-4">
                <label for="nota-nueva" class="sr-only">Nueva nota</label>
                <textarea id="nota-nueva" wire:model="nuevo" rows="3"
                    placeholder="Ej. Falta la captura del paso 3, y confirmar el rango de extensiones."
                    @error('nuevo') aria-invalid="true" aria-describedby="nota-nueva-error" @enderror
                    class="ui-control"></textarea>

                @error('nuevo')
                    <p id="nota-nueva-error" class="ui-error">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-ui-body-sm text-ui-on-surface">
                        <input type="checkbox" wire:model.live="verResueltos" class="ui-check">
                        Ver también las resueltas
                    </label>

                    <button type="button" wire:click="comentar" wire:loading.attr="disabled" wire:target="comentar"
                        class="ui-btn ui-btn-primario">
                        <i class="ri-chat-new-line" aria-hidden="true"></i> Agregar nota
                    </button>
                </div>
            </div>

            {{-- Lista --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-ui-label-md text-ui-on-surface">
                        {{ $verResueltos ? 'Todas las notas' : 'Pendientes' }}
                    </p>
                    @if ($pendientes)
                        <span class="ui-insignia ui-insignia-aviso tabular-nums">
                            <span class="ui-insignia-punto" aria-hidden="true"></span>{{ $pendientes }} {{ $pendientes === 1 ? 'pendiente' : 'pendientes' }}
                        </span>
                    @endif
                </div>

                <div class="barra-discreta max-h-96 space-y-2 overflow-y-auto">
                    @forelse ($comentarios as $comentario)
                        @php($resuelto = $comentario->estaResuelto())
                        <article wire:key="nota-{{ $comentario->id }}" aria-label="Nota de {{ $comentario->autor() }}" @class([
                            'ui-tarjeta flex items-start gap-3 p-3',
                            '!bg-ui-background' => $resuelto,
                        ])>
                            <span class="ui-identidad ui-identidad-sm" aria-hidden="true">{{ Str::upper(Str::substr($comentario->autor(), 0, 1)) }}</span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="text-ui-label-md text-ui-on-surface">{{ $comentario->autor() }}</span>
                                    <time datetime="{{ $comentario->created_at->toIso8601String() }}" class="text-ui-body-sm text-ui-on-surface-muted">{{ $comentario->created_at->diffForHumans() }}</time>
                                    @if ($resuelto)
                                        <span class="ui-insignia ui-insignia-exito">
                                            <i class="ri-check-line" aria-hidden="true"></i> Resuelta por {{ $comentario->resolvedBy?->name ?? 'alguien' }}
                                        </span>
                                    @else
                                        <span class="ui-insignia ui-insignia-aviso">
                                            <span class="ui-insignia-punto" aria-hidden="true"></span> Pendiente
                                        </span>
                                    @endif
                                </div>
                                <p @class([
                                    'mt-1.5 whitespace-pre-line break-words text-ui-body-md',
                                    'text-ui-on-surface-muted line-through' => $resuelto,
                                    'text-ui-on-surface' => ! $resuelto,
                                ])>{{ $comentario->body }}</p>
                            </div>

                            <div class="flex flex-none items-center gap-0.5">
                                @can('update', $page)
                                    @if ($resuelto)
                                        <button type="button" wire:click="reabrir({{ $comentario->id }})" data-tip="Volver a abrir"
                                            aria-label="Volver a abrir la nota de {{ $comentario->autor() }}" class="ui-accion">
                                            <i class="ri-arrow-go-back-line" aria-hidden="true"></i>
                                        </button>
                                    @else
                                        <button type="button" wire:click="resolver({{ $comentario->id }})" data-tip="Marcar como resuelta"
                                            aria-label="Marcar como resuelta la nota de {{ $comentario->autor() }}" class="ui-accion">
                                            <i class="ri-check-line" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                @endcan

                                @if ($comentario->user_id === auth()->id() || auth()->user()?->hasRole('admin'))
                                    <button type="button" wire:click="confirmarEliminar({{ $comentario->id }})" data-tip="Eliminar"
                                        aria-label="Eliminar la nota de {{ $comentario->autor() }}" class="ui-accion ui-accion-peligro">
                                        <i class="ri-delete-bin-line" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="rounded-ui-lg border border-dashed border-ui-border-strong bg-ui-background px-6 py-10 text-center">
                            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-ui bg-ui-surface-secondary text-ui-on-surface-muted">
                                <i class="ri-chat-check-line text-xl" aria-hidden="true"></i>
                            </span>
                            <p class="mt-3 text-ui-body-md text-ui-on-surface">
                                {{ $verResueltos ? 'No hay notas en esta página.' : 'No hay notas pendientes.' }}
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <x-slot name="pie">
            <button type="button" x-on:click="close" class="ui-btn ui-btn-secundario">Cerrar</button>
        </x-slot>
    </x-studio.modal>
</div>
