@php($enMarcha = (bool) $construccion?->status?->enProceso())
<div @if ($enMarcha) wire:poll.2s="refrescar" @endif>
    <x-wire-modal-card title="Entregar todo en un archivo" wire:model="abierto" max-width="2xl">
        <p class="text-sm text-gray-600">
            Un solo archivo con los documentos que elijas. {{ $client->name }} lo abre con doble clic
            y se mueve entre todos, con un buscador que los atraviesa. Sin instalar nada.
        </p>

        <div class="mt-4 space-y-2">
            @forelse ($documentos as $documento)
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors
                    {{ in_array($documento['id'], $elegidos) ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}
                    {{ $documento['publicadas'] === 0 ? 'opacity-60' : '' }}">
                    <input type="checkbox" value="{{ $documento['id'] }}" wire:model.live="elegidos"
                        @disabled($documento['publicadas'] === 0)
                        class="mt-0.5 h-4 w-4 flex-none rounded border-gray-300 text-blue-600 focus:ring-blue-500">

                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium text-gray-900">{{ $documento['nombre'] }}</span>
                        @if ($documento['subtitulo'])
                            <span class="block text-xs text-gray-500">{{ $documento['subtitulo'] }}</span>
                        @endif
                        <span class="mt-0.5 block text-xs">
                            @if ($documento['publicadas'] === 0)
                                <span class="text-amber-700">Sin páginas publicadas: no se puede incluir.</span>
                            @else
                                <span class="text-gray-500">{{ $documento['publicadas'] }} páginas publicadas</span>
                                @if ($documento['borradores'])
                                    <span class="text-gray-400">· {{ $documento['borradores'] }} en borrador, se quedan fuera</span>
                                @endif
                            @endif
                        </span>
                    </span>
                </label>
            @empty
                <p class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
                    Este cliente todavía no tiene documentos.
                </p>
            @endforelse
        </div>

        <div class="mt-4 space-y-4 border-t border-gray-200 pt-4">
            {{--
                El estilo se elige aquí y no se hereda: los documentos que entran
                pueden tener estilos distintos y el paquete es un solo archivo.
                Solo se ofrecen los que saben mostrar varios documentos dentro.
            --}}
            <label class="block">
                <span class="mb-1 block text-sm font-medium text-gray-700">Estilo del paquete</span>
                <select wire:model="estilo"
                    class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-blue-600 focus:ring-[3px] focus:ring-blue-600/15">
                    <option value="">Usar el predeterminado</option>
                    @foreach ($estilos as $opcion)
                        <option value="{{ $opcion->id }}">{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-xs text-gray-500">
                    Un paquete reúne documentos que pueden verse distinto; este es el estilo con el que sale el archivo.
                </span>
            </label>

            <x-wire-toggle label="Reducir las capturas grandes" wire:model="comprimirImagenes"
                hint="Recomendado al juntar varios documentos: el archivo pesa bastante menos y se sigue leyendo igual." />
        </div>

        @if ($enMarcha)
            <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-blue-900">
                    <i class="ri-loader-4-line animate-spin"></i>
                    {{ $construccion->status->label() }}: {{ $construccion->filename }}
                </p>
                <p class="mt-1 text-xs text-blue-800">
                    Reúne varios documentos, así que tarda más que uno suelto. Puedes cerrar esta
                    ventana: queda en <a href="{{ route('admin.builds.index') }}" class="underline">Construcciones</a>.
                </p>

                @if ($construccion->status === App\Enums\BuildStatus::EnCola && $construccion->created_at?->diffInSeconds() > 25)
                    <p class="mt-2 rounded-md bg-amber-100 px-3 py-2 text-xs text-amber-900">
                        Lleva un rato esperando y nadie la ha tomado. Suele ser que no hay quien
                        atienda la cola: <code>php artisan queue:work</code>.
                    </p>
                @endif
            </div>
        @elseif ($construccion && $construccion->status === App\Enums\BuildStatus::Fallida)
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4">
                <p class="text-sm font-semibold text-red-900">No se pudo construir</p>
                <p class="mt-1 text-xs text-red-800">{{ $construccion->error ?: 'No quedó un motivo registrado.' }}</p>
            </div>
        @elseif ($construccion)
            <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-green-900">{{ $construccion->filename }}</p>
                        <p class="text-xs text-green-800">
                            {{ $construccion->tamanoLegible() }} · {{ $construccion->pages_count }} páginas
                        </p>
                    </div>

                    <x-button variante="primario" icono="ri-download-2-line" etiqueta="Descargar"
                        href="{{ route('admin.builds.download', $construccion->id) }}" />
                </div>

                @if ($pesado)
                    <p class="mt-3 border-t border-green-200 pt-3 text-xs text-green-900">
                        Pasa de {{ \App\Services\Paquete\ConstructorDePaquete::PESADO_MB }} MB, así que
                        probablemente no entre por correo. Para enviarlo, comprímelo en ZIP o compártelo
                        por USB o carpeta compartida.
                    </p>
                @endif
            </div>
        @endif

        <x-slot name="footer" class="flex justify-end gap-x-3">
            <x-button type="button" variante="terciario" etiqueta="Cerrar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-archive-line" cargando="construir"
                :etiqueta="$enMarcha ? 'En la cola…' : 'Construir el paquete'"
                wire:click="construir" wire:loading.attr="disabled" wire:target="construir"
                :disabled="$enMarcha" />
        </x-slot>
    </x-wire-modal-card>
</div>
