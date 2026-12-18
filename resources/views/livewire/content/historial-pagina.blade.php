{{--
    Historial de la página (Editorial Sand, fase 6.6.7).

    La lógica de versiones, la comparación y los permisos no cambian. Lo nuevo
    es la confirmación antes de restaurar (T-37): el botón le pregunta al
    editor si tiene cambios sin guardar y se lo pasa a confirmarRestaurar(),
    que abre el diálogo; solo al aceptar se llama a restaurar(), el mecanismo
    de siempre.

    Las diferencias no dependen solo del color (DESIGN_SYSTEM §13): cada línea
    lleva su signo (+ / −), lo quitado va tachado y hay un texto oculto para
    lectores de pantalla.
--}}
<div>
    <x-studio.modal wire:model="abierto" ancho="5xl"
        titulo="Historial de la página"
        subtitulo="Se guarda una versión cada vez que el contenido cambia. Elige una para ver qué cambió desde entonces.">

        @if ($versiones->isEmpty())
            <div class="ui-vacio rounded-ui border border-dashed border-ui-border-strong" data-historial-vacio>
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-ui bg-ui-surface-secondary text-ui-on-surface-muted">
                    <i class="ri-history-line text-xl" aria-hidden="true"></i>
                </span>
                <p class="mt-3 text-ui-label-md text-ui-on-surface">Todavía no hay versiones anteriores.</p>
                <p class="mt-1 text-ui-body-sm text-ui-on-surface-muted">Se guarda una cada vez que el contenido cambia.</p>
            </div>
        @else
            <div class="grid gap-5 lg:grid-cols-[17rem_minmax(0,1fr)]">
                {{-- Cuándo y quién --}}
                <nav aria-label="Versiones anteriores"
                    class="barra-discreta flex max-h-[28rem] flex-col gap-1 overflow-y-auto rounded-ui border border-ui-border bg-ui-background/40 p-2">
                    @foreach ($versiones as $version)
                        @php
                            $elegido = $version->id === $versionId;
                        @endphp
                        <button type="button" wire:click="ver({{ $version->id }})" wire:key="version-{{ $version->id }}"
                            data-version="{{ $version->id }}"
                            @if ($elegido) aria-current="true" @endif
                            @class([
                                'flex w-full items-start gap-3 rounded-ui-sm border px-3 py-2.5 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
                                'border-ui-primary/30 bg-ui-primary-soft' => $elegido,
                                'border-transparent hover:bg-ui-surface-secondary' => ! $elegido,
                            ])>
                            <i aria-hidden="true" @class([
                                'mt-0.5 flex-none text-base',
                                'ri-arrow-go-back-line text-ui-warning' => $version->esRestauracion(),
                                'ri-time-line' => ! $version->esRestauracion(),
                                'text-ui-primary' => $elegido && ! $version->esRestauracion(),
                                'text-ui-on-surface-muted' => ! $elegido && ! $version->esRestauracion(),
                            ])></i>
                            <span class="min-w-0">
                                <span @class([
                                    'block font-mono text-ui-mono-sm tabular-nums',
                                    'font-semibold text-ui-on-primary-soft' => $elegido,
                                    'text-ui-on-surface' => ! $elegido,
                                ])>
                                    {{-- T-44 (7.0): con segundos, para distinguir dos versiones del mismo minuto --}}
                                    {{ $version->created_at->format('d/m/Y H:i:s') }}
                                </span>
                                <span class="block truncate text-ui-body-sm text-ui-on-surface-muted">
                                    {{ $version->autor() }}
                                    @if ($version->esRestauracion())
                                        · restauración
                                    @endif
                                </span>
                            </span>
                        </button>
                    @endforeach
                </nav>

                {{-- Qué cambió desde entonces --}}
                <div class="min-w-0">
                    @if ($elegida)
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2 text-ui-body-sm text-ui-on-surface-muted">
                                <span>Diferencias entre esa versión y lo que hay ahora:</span>
                                <span class="ui-insignia ui-insignia-exito font-mono tabular-nums" data-resumen="agregadas">
                                    +{{ $resumen['agregadas'] }}<span class="sr-only"> agregadas</span>
                                </span>
                                <span class="ui-insignia ui-insignia-error font-mono tabular-nums" data-resumen="quitadas">
                                    −{{ $resumen['quitadas'] }}<span class="sr-only"> quitadas</span>
                                </span>
                                <span>líneas</span>
                            </div>

                            @can('update', $page)
                                {{--
                                    Antes de restaurar se pregunta (T-37). Los cambios sin guardar
                                    se miran en el editor, que es otro componente de la página.
                                --}}
                                <x-button type="button" variante="secundario" icono="ri-arrow-go-back-line"
                                    etiqueta="Restaurar esta versión" cargando="confirmarRestaurar,restaurar"
                                    data-restaurar
                                    x-on:click="$wire.confirmarRestaurar((window.Livewire?.getByName('content.page-editor') ?? []).some(e => e.body_md !== e.guardado))"
                                    wire:loading.attr="disabled" wire:target="confirmarRestaurar,restaurar" />
                            @endcan
                        </div>

                        @if ($lineas)
                            <div class="barra-discreta max-h-[26rem] overflow-auto rounded-ui border border-ui-border bg-ui-background py-1 font-mono text-ui-mono-sm leading-relaxed"
                                data-diferencias>
                                @foreach ($lineas as $linea)
                                    @php
                                        $estilo = match ($linea['tipo']) {
                                            'agregada' => 'bg-ui-success-soft text-ui-on-success-soft',
                                            'quitada' => 'bg-ui-error-soft text-ui-on-error-soft line-through decoration-ui-error/60',
                                            'salto' => 'bg-ui-surface-secondary text-ui-on-surface-muted',
                                            default => 'text-ui-on-surface-muted',
                                        };
                                        $signo = match ($linea['tipo']) {
                                            'agregada' => '+',
                                            'quitada' => '−',
                                            'salto' => '',
                                            default => ' ',
                                        };
                                        $leido = match ($linea['tipo']) {
                                            'agregada' => 'Agregada: ',
                                            'quitada' => 'Quitada: ',
                                            'salto' => 'Líneas sin cambios omitidas: ',
                                            default => '',
                                        };
                                    @endphp

                                    <div class="flex gap-2 px-3 py-0.5 {{ $estilo }}" data-linea="{{ $linea['tipo'] }}">
                                        <span class="w-3 flex-none select-none font-semibold" aria-hidden="true">{{ $signo }}</span>
                                        <span class="whitespace-pre-wrap break-words">@if ($leido)<span class="sr-only">{{ $leido }}</span>@endif{{ $linea['texto'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <p class="mt-2 text-ui-body-sm text-ui-on-surface-muted">
                                Con <span class="font-mono font-semibold text-ui-success">+</span> y en verde lo que se agregó después;
                                con <span class="font-mono font-semibold text-ui-error">−</span>, tachado y en rojo lo que se quitó.
                            </p>
                        @else
                            <p class="ui-vacio rounded-ui border border-dashed border-ui-border-strong">
                                El contenido es idéntico al actual.
                            </p>
                        @endif
                    @else
                        <div class="ui-vacio flex h-full min-h-[12rem] items-center justify-center rounded-ui border border-dashed border-ui-border-strong">
                            Elige una versión de la lista para ver qué cambió.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <x-slot name="pie">
            <x-button type="button" variante="secundario" etiqueta="Cerrar" x-on:click="close" />
        </x-slot>
    </x-studio.modal>
</div>
