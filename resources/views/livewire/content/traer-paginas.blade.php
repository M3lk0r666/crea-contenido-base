<div>
    <x-wire-modal-card title="Traer páginas de otro documento" wire:model="abierto" max-width="2xl">
        <p class="text-sm text-gray-600">
            Se copiarán a la sección <strong>{{ $nombreSeccion }}</strong> con sus imágenes y archivos.
            El documento de origen no se toca.
        </p>

        <div class="mt-4 space-y-4">
            <div>
                <label for="origen" class="mb-1 block text-sm font-medium text-gray-700">Documento de origen</label>
                <select id="origen" wire:model.live="proyectoOrigen"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Elige un documento…</option>
                    @foreach ($proyectos as $proyecto)
                        <option value="{{ $proyecto->id }}">
                            {{ $proyecto->name }} · {{ $proyecto->client?->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($proyectoOrigen)
                <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por título…"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">

                <div class="max-h-80 overflow-y-auto rounded-lg border border-gray-200 divide-y divide-gray-100">
                    @forelse ($paginas as $pagina)
                        <label class="flex cursor-pointer items-start gap-3 p-3 hover:bg-gray-50">
                            <input type="checkbox" value="{{ $pagina->id }}" wire:model="elegidas"
                                class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-900">{{ $pagina->title }}</span>
                                <span class="block text-xs text-gray-500">
                                    {{ $pagina->section?->name }}
                                    @if ($pagina->summary) · {{ Str::limit($pagina->summary, 70) }} @endif
                                </span>
                            </span>
                        </label>
                    @empty
                        <p class="p-4 text-center text-sm text-gray-500">
                            {{ $buscar !== '' ? 'Ninguna página coincide con la búsqueda.' : 'Ese documento no tiene páginas.' }}
                        </p>
                    @endforelse
                </div>

                @if ($elegidas)
                    <p class="text-xs text-gray-600">{{ count($elegidas) }} página(s) elegida(s).</p>
                @endif
            @endif
        </div>

        <x-slot name="footer" class="flex justify-end gap-x-3">
            <x-button type="button" variante="terciario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-file-copy-line" etiqueta="Traer a esta sección" cargando="traer"
                wire:click="traer" wire:loading.attr="disabled" wire:target="traer" />
        </x-slot>
    </x-wire-modal-card>
</div>
