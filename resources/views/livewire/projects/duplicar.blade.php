{{--
    Duplicar un documento para otra sede o cliente.
    Editorial Sand (fase 6.5.3): x-studio.modal en lugar de x-wire-modal-card;
    mismos campos, mismos enlaces con Livewire y el mismo método duplicar.
--}}
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl" titulo="Duplicar documento">
        <div class="space-y-5">
            <p class="text-ui-body-md text-ui-on-surface-muted">
                Se copia todo el contenido de <strong class="font-semibold text-ui-on-surface">{{ $nombreOrigen }}</strong>: secciones, páginas,
                imágenes y archivos adjuntos. La copia es independiente: cambiarla no afecta al original.
            </p>

            <x-studio.campo etiqueta="Nombre del documento nuevo" modelo="name" requerido required />

            <x-studio.campo etiqueta="Cliente" modelo="client_id" id="cliente-destino">
                <select id="cliente-destino" wire:model="client_id" @error('client_id') aria-invalid="true" @enderror class="ui-control">
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                    @endforeach
                </select>
            </x-studio.campo>

            @if ($variables)
                <div class="space-y-3 rounded-ui border border-ui-border bg-ui-surface-secondary p-4">
                    <div class="space-y-1">
                        <p class="text-ui-title-sm text-ui-on-surface">Qué cambia en esta copia</p>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">
                            El contenido usa estas variables. Escribe aquí los valores de la sede nueva
                            y el documento quedará listo sin tocar ninguna página.
                        </p>
                    </div>

                    <div class="space-y-2">
                        @foreach ($variables as $i => $variable)
                            <div class="flex items-center gap-2" wire:key="dup-var-{{ $i }}">
                                <code class="flex h-ui-control w-2/5 shrink-0 items-center truncate rounded-ui-sm border border-ui-border bg-ui-surface px-3 font-ui-mono text-ui-mono-sm text-ui-on-surface">
                                    &#123;&#123;{{ $variable['nombre'] }}&#125;&#125;
                                </code>
                                <input type="text" wire:model="variables.{{ $i }}.valor"
                                    placeholder="Valor para la copia" aria-label="Valor de {{ $variable['nombre'] }} en la copia"
                                    class="ui-control">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <x-slot name="pie">
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-file-copy-line" etiqueta="Duplicar" cargando="duplicar"
                wire:click="duplicar" wire:loading.attr="disabled" wire:target="duplicar" />
        </x-slot>
    </x-studio.modal>
</div>
