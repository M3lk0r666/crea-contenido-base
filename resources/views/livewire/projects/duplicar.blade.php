<div>
    <x-wire-modal-card title="Duplicar documento" wire:model="abierto" max-width="2xl">
        <p class="text-sm text-gray-600">
            Se copia todo el contenido de <strong>{{ $nombreOrigen }}</strong>: secciones, páginas,
            imágenes y archivos adjuntos. La copia es independiente: cambiarla no afecta al original.
        </p>

        <div class="mt-4 space-y-4">
            <x-wire-input label="Nombre del documento nuevo" wire:model="name" required />

            <div>
                <label for="cliente-destino" class="mb-1 block text-sm font-medium text-gray-700">Cliente</label>
                <select id="cliente-destino" wire:model="client_id"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                    @endforeach
                </select>
                @error('client_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            @if ($variables)
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <p class="text-sm font-semibold text-blue-900">Qué cambia en esta copia</p>
                    <p class="mb-3 text-xs text-blue-800">
                        El contenido usa estas variables. Escribe aquí los valores de la sede nueva
                        y el documento quedará listo sin tocar ninguna página.
                    </p>

                    <div class="space-y-2">
                        @foreach ($variables as $i => $variable)
                            <div class="flex items-center gap-2" wire:key="dup-var-{{ $i }}">
                                <code class="w-2/5 shrink-0 truncate rounded bg-white px-2 py-1.5 text-xs text-gray-700">
                                    &#123;&#123;{{ $variable['nombre'] }}&#125;&#125;
                                </code>
                                <input type="text" wire:model="variables.{{ $i }}.valor"
                                    placeholder="Valor para la copia"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <x-slot name="footer" class="flex justify-end gap-x-3">
            <x-button type="button" variante="terciario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-file-copy-line" etiqueta="Duplicar" cargando="duplicar"
                wire:click="duplicar" wire:loading.attr="disabled" wire:target="duplicar" />
        </x-slot>
    </x-wire-modal-card>
</div>
