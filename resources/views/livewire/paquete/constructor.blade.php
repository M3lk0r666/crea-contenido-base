{{--
    Entregar todo en un archivo: el paquete de un cliente.

    Editorial Sand (fase 6.5.2): pasó de x-wire-modal-card a x-studio.modal.
    Solo lo abre el expediente del cliente (evento «paquete-abrir»). Los
    eventos, el sondeo mientras se construye y wire:model son los de antes.
--}}
@php
    // Bloque y no «@php(...)»: Blade no admite las dos formas en el mismo archivo.
    $enMarcha = (bool) $construccion?->status?->enProceso();
@endphp
<div @if ($enMarcha) wire:poll.2s="refrescar" @endif>
    <x-studio.modal wire:model="abierto" titulo="Entregar todo en un archivo" ancho="2xl">
        <div class="space-y-5">
            <p class="text-ui-body-md text-ui-on-surface-muted">
                Un solo archivo con los documentos que elijas. {{ $client->name }} lo abre con doble clic
                y se mueve entre todos, con un buscador que los atraviesa. Sin instalar nada.
            </p>

            <fieldset class="space-y-2">
                <legend class="sr-only">Documentos que entran en el paquete</legend>
                @forelse ($documentos as $documento)
                    @php
                        $sinPublicar = $documento['publicadas'] === 0;
                        $elegido = in_array($documento['id'], $elegidos);
                    @endphp
                    <label @class([
                        'flex items-start gap-3 rounded-ui border p-3 transition-colors duration-ui-state',
                        'cursor-pointer border-ui-primary bg-ui-primary-soft/50' => $elegido,
                        'cursor-pointer border-ui-border bg-ui-surface hover:bg-ui-surface-secondary' => ! $elegido && ! $sinPublicar,
                        'cursor-not-allowed border-ui-border bg-ui-surface-secondary' => $sinPublicar,
                    ])>
                        <input type="checkbox" value="{{ $documento['id'] }}" wire:model.live="elegidos"
                            @disabled($sinPublicar)
                            class="ui-check mt-0.5 flex-none">

                        <span class="min-w-0 flex-1">
                            <span @class(['block text-ui-title-sm', 'text-ui-on-surface' => ! $sinPublicar, 'text-ui-on-surface-muted' => $sinPublicar])>{{ $documento['nombre'] }}</span>
                            @if ($documento['subtitulo'])
                                <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $documento['subtitulo'] }}</span>
                            @endif
                            <span class="mt-0.5 block text-ui-body-sm">
                                @if ($sinPublicar)
                                    <span class="inline-flex items-center gap-1 text-ui-warning">
                                        <i class="ri-alert-line" aria-hidden="true"></i> Sin páginas publicadas: no se puede incluir.
                                    </span>
                                @else
                                    <span class="tabular-nums text-ui-on-surface-muted">{{ $documento['publicadas'] }} páginas publicadas</span>
                                    @if ($documento['borradores'])
                                        <span class="tabular-nums text-ui-on-surface-muted">· {{ $documento['borradores'] }} en borrador, se quedan fuera</span>
                                    @endif
                                @endif
                            </span>
                        </span>
                    </label>
                @empty
                    <p class="ui-vacio rounded-ui border border-dashed border-ui-border-strong py-6">
                        Este cliente todavía no tiene documentos.
                    </p>
                @endforelse
            </fieldset>

            <div class="space-y-4 border-t border-ui-border pt-4">
                {{--
                    El estilo se elige aquí y no se hereda: los documentos que entran
                    pueden tener estilos distintos y el paquete es un solo archivo.
                    Solo se ofrecen los que saben mostrar varios documentos dentro.
                --}}
                <x-studio.campo etiqueta="Estilo del paquete" modelo="estilo" id="paquete-estilo"
                    ayuda="Un paquete reúne documentos que pueden verse distinto; este es el estilo con el que sale el archivo.">
                    <select id="paquete-estilo" wire:model="estilo" class="ui-control">
                        <option value="">Usar el predeterminado</option>
                        @foreach ($estilos as $opcion)
                            <option value="{{ $opcion->id }}">{{ $opcion->nombre }}</option>
                        @endforeach
                    </select>
                </x-studio.campo>

                <x-wire-toggle label="Reducir las capturas grandes" wire:model="comprimirImagenes"
                    hint="Recomendado al juntar varios documentos: el archivo pesa bastante menos y se sigue leyendo igual." />
            </div>

            @if ($enMarcha)
                <div class="ui-aviso ui-aviso-info flex-col gap-1" role="status">
                    <p class="flex items-center gap-2 text-ui-title-sm">
                        <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i>
                        {{ $construccion->status->label() }}: {{ $construccion->filename }}
                    </p>
                    <p class="text-ui-body-sm">
                        Reúne varios documentos, así que tarda más que uno suelto. Puedes cerrar esta
                        ventana: queda en <a href="{{ route('admin.builds.index') }}" class="underline">Construcciones</a>.
                    </p>

                    @if ($construccion->status === App\Enums\BuildStatus::EnCola && $construccion->created_at?->diffInSeconds() > 25)
                        <p class="ui-aviso ui-aviso-aviso mt-2 text-ui-body-sm">
                            Lleva un rato esperando y nadie la ha tomado. Suele ser que no hay quien
                            atienda la cola: <code class="font-ui-mono">php artisan queue:work</code>.
                        </p>
                    @endif
                </div>
            @elseif ($construccion && $construccion->status === App\Enums\BuildStatus::Fallida)
                <div class="ui-aviso ui-aviso-error flex-col gap-1" role="alert">
                    <p class="text-ui-title-sm">No se pudo construir</p>
                    <p class="text-ui-body-sm">{{ $construccion->error ?: 'No quedó un motivo registrado.' }}</p>
                </div>
            @elseif ($construccion)
                <div class="ui-aviso ui-aviso-exito flex-col gap-0" role="status">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-ui-title-sm">{{ $construccion->filename }}</p>
                            <p class="text-ui-body-sm tabular-nums">
                                {{ $construccion->tamanoLegible() }} · {{ $construccion->pages_count }} páginas
                            </p>
                        </div>

                        <x-button variante="primario" icono="ri-download-2-line" etiqueta="Descargar"
                            href="{{ route('admin.builds.download', $construccion->id) }}" />
                    </div>

                    @if ($pesado)
                        <p class="mt-3 border-t border-ui-success/25 pt-3 text-ui-body-sm">
                            Pasa de {{ \App\Services\Paquete\ConstructorDePaquete::PESADO_MB }} MB, así que
                            probablemente no entre por correo. Para enviarlo, comprímelo en ZIP o compártelo
                            por USB o carpeta compartida.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <x-slot name="pie">
            <x-button type="button" variante="terciario" etiqueta="Cerrar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-archive-line" cargando="construir"
                :etiqueta="$enMarcha ? 'En la cola…' : 'Construir el paquete'"
                wire:click="construir" wire:loading.attr="disabled" wire:target="construir"
                :disabled="$enMarcha" />
        </x-slot>
    </x-studio.modal>
</div>
