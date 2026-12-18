{{--
    Lanzador de construcción. Editorial Sand (fase 6.5.5): x-studio.modal en
    lugar de x-wire-modal-card. Mismos datos, opciones, enlaces con Livewire
    (modo, comprimirImagenes, construir, refrescar), mismo sondeo mientras la
    construcción está en proceso y mismos textos y condiciones de los avisos.
--}}
@php($enMarcha = (bool) $construccion?->status?->enProceso())
<div @if ($enMarcha) wire:poll.2s="refrescar" @endif>
    <x-studio.modal wire:model="abierto" ancho="2xl" titulo="Construir el documento">
        <div class="space-y-4">
            {{-- Lo que se va a entregar --}}
            <div class="ui-tarjeta-interior p-4">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ([
                        'Secciones' => $resumen['secciones'] ?? 0,
                        'Páginas' => $resumen['paginas'] ?? 0,
                        'Imágenes' => $resumen['imagenes'] ?? 0,
                        'Adjuntos' => $resumen['adjuntos'] ?? 0,
                    ] as $etiqueta => $valor)
                        <div>
                            <div class="text-ui-headline-md tabular-nums text-ui-on-surface">{{ $valor }}</div>
                            <div class="text-ui-body-sm text-ui-on-surface-muted">{{ $etiqueta }}</div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 border-t border-ui-border pt-3 text-ui-body-sm text-ui-on-surface-muted">
                    @if ($this->modoElegido()?->paraElCliente() ?? true)
                        Solo se incluye lo publicado. Los borradores se quedan fuera.
                    @else
                        El contenido en texto sí lleva los borradores: es el fuente, no lo que ve el cliente.
                    @endif
                </p>
            </div>

            @if ($impedimentos)
                <div class="ui-aviso ui-aviso-error" role="alert">
                    <i class="ri-close-circle-line" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <p class="mb-1 text-ui-title-sm">
                            Falta algo para poder entregar
                            @if (count($impedimentos) > 1)
                                <span class="font-normal">({{ count($impedimentos) }})</span>
                            @endif
                        </p>

                        {{-- Con tope: la lista no puede empujar las opciones fuera de la pantalla. --}}
                        <ul class="barra-discreta max-h-40 list-disc space-y-1 overflow-y-auto pl-5 pr-2">
                            @foreach ($impedimentos as $problema)
                                <li>{{ $problema }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if ($advertencias)
                <div class="ui-aviso ui-aviso-aviso">
                    <i class="ri-alert-line" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <p class="mb-1 text-ui-title-sm">
                            @if (count($advertencias) === 1)
                                Conviene revisar esto
                            @else
                                Conviene revisar estos {{ count($advertencias) }} puntos
                            @endif
                        </p>

                        {{-- Los avisos pueden ser decenas; con tope y scroll propio, las
                             opciones de entrega siguen a la vista sin tener que recorrerlos. --}}
                        <ul @class([
                            'list-disc space-y-1 pl-5',
                            'barra-discreta max-h-44 overflow-y-auto pr-2' => count($advertencias) > 6,
                        ])>
                            @foreach ($advertencias as $aviso)
                                <li>{{ $aviso }}</li>
                            @endforeach
                        </ul>

                        <p class="mt-2 border-t border-ui-warning/25 pt-2 text-ui-body-sm">
                            Se puede construir de todos modos; el cliente verá el documento tal como está.
                        </p>
                    </div>
                </div>
            @elseif (! $impedimentos)
                <p class="ui-aviso ui-aviso-exito">
                    <i class="ri-checkbox-circle-line" aria-hidden="true"></i>
                    <span>Sin pendientes: no faltan imágenes ni hay enlaces rotos.</span>
                </p>
            @endif

            {{-- Mientras construye: construir es síncrono y puede tardar, así que
                 el único aviso de que algo pasa tiene que estar aquí. --}}
            <div wire:loading.flex wire:target="construir" style="display: none"
                class="ui-aviso ui-aviso-info items-center">
                <i class="ri-loader-4-line animate-spin text-xl" aria-hidden="true"></i>
                <div class="min-w-0">
                    <p class="text-ui-title-sm">Construyendo el documento…</p>
                    <p class="text-ui-body-sm">
                        @if (($resumen['imagenes'] ?? 0) > 0)
                            Son {{ $resumen['imagenes'] }} imágenes que hay que incrustar{{ $this->modoElegido() === \App\Enums\OutputMode::Pdf ? ' y maquetar para papel' : '' }}:
                            puede tardar un poco.
                        @else
                            Puede tardar un poco.
                        @endif
                        No cierres esta ventana.
                    </p>
                </div>
            </div>

            {{-- Opciones --}}
            <div class="space-y-4"
                wire:loading.class="pointer-events-none opacity-40" wire:target="construir">
                {{-- Cada opción con sus consecuencias a la vista, sin desplegar --}}
                @foreach ([
                    'Lo que recibe el cliente' => $modos['cliente'] ?? [],
                    'Para nosotros' => $modos['fuente'] ?? [],
                ] as $grupo => $opciones)
                    @if ($opciones)
                        <div>
                            <span class="ui-label mb-2 block">{{ $grupo }}</span>

                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($opciones as $opcion)
                                    <label @class([
                                        'flex cursor-pointer gap-3 rounded-ui border p-3 transition-colors duration-ui-state has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary',
                                        'border-ui-primary bg-ui-primary-soft' => $modo === $opcion['id'],
                                        'border-ui-border bg-ui-surface hover:border-ui-border-strong' => $modo !== $opcion['id'],
                                    ])>
                                        <input type="radio" value="{{ $opcion['id'] }}" wire:model.live="modo" class="ui-check mt-0.5 flex-none">
                                        <span class="min-w-0">
                                            <span class="block text-ui-label-lg text-ui-on-surface">{{ $opcion['name'] }}</span>
                                            <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $opcion['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach

                @if ($this->modoElegido() === \App\Enums\OutputMode::Pdf)
                    <p class="ui-ayuda">
                        En el PDF las capturas se reducen siempre: en papel no se nota y el archivo se vuelve
                        inmanejable si no se hace.
                    </p>
                @elseif ($this->modoElegido()?->paraElCliente() ?? true)
                    <x-wire-toggle label="Reducir las capturas grandes" wire:model="comprimirImagenes"
                        hint="Las imágenes de más de 1600 px se reducen a esa medida. Pesa menos y se sigue leyendo bien." />
                @endif
            </div>

            {{-- Resultado. T-24 (7.0): al aparecer (y al cambiar de estado) se desplaza a la vista
                 dentro del modal; mientras sigue en el mismo estado no vuelve a mover nada. --}}
            @if ($enMarcha)
                <div class="ui-aviso ui-aviso-info" wire:key="resultado-en-marcha" x-init="setTimeout(() => $el.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }), 150)">
                    <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <p class="text-ui-title-sm">
                            {{ $construccion->status->label() }}: <span class="font-ui-mono text-ui-mono-sm">{{ $construccion->filename }}</span>
                        </p>
                        <p class="mt-1 text-ui-body-sm">
                            Se arma fuera del navegador. Puedes cerrar esta ventana sin perderla: queda en
                            <a href="{{ route('admin.builds.index') }}" class="underline">Construcciones</a>.
                        </p>

                        @if ($construccion->status === App\Enums\BuildStatus::EnCola && $construccion->created_at?->diffInSeconds() > 25)
                            <p class="ui-aviso ui-aviso-aviso mt-2 text-ui-body-sm">
                                <i class="ri-terminal-box-line" aria-hidden="true"></i>
                                <span>Lleva un rato esperando y nadie la ha tomado. Suele ser que no hay quien
                                atienda la cola: <code class="rounded-ui-xs border border-ui-border bg-ui-surface px-1 font-ui-mono text-ui-mono-sm text-ui-on-surface">php artisan queue:work</code>.</span>
                            </p>
                        @endif
                    </div>
                </div>
            @elseif ($construccion && $construccion->status === App\Enums\BuildStatus::Fallida)
                <div class="ui-aviso ui-aviso-error" role="alert" wire:key="resultado-fallida" x-init="setTimeout(() => $el.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }), 150)">
                    <i class="ri-close-circle-line" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <p class="text-ui-title-sm">No se pudo construir</p>
                        <p class="mt-1 text-ui-body-sm">{{ $construccion->error ?: 'No quedó un motivo registrado.' }}</p>
                    </div>
                </div>
            @elseif ($construccion)
                <div class="ui-aviso ui-aviso-exito flex-wrap items-center justify-between" wire:key="resultado-lista" x-init="setTimeout(() => $el.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }), 150)">
                    <div class="flex min-w-0 items-start gap-2.5">
                        <i class="ri-checkbox-circle-line" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <p class="truncate font-ui-mono text-ui-mono-sm font-medium">{{ $construccion->filename }}</p>
                            <p class="text-ui-body-sm">
                                {{ $construccion->tamanoLegible() }} ·
                                {{ $construccion->pages_count }} páginas ·
                                {{ $construccion->output_mode->label() }}
                            </p>
                        </div>
                    </div>

                    <x-button variante="primario" icono="ri-download-2-line" etiqueta="Descargar"
                        href="{{ route('admin.builds.download', $construccion->id) }}" />
                </div>
            @endif

            @if ($ultimas->isNotEmpty() && ! $construccion)
                <div class="border-t border-ui-border pt-3">
                    <p class="mb-2 text-ui-label-sm uppercase text-ui-on-surface-muted">Construcciones recientes</p>
                    <ul class="divide-y divide-ui-border">
                        @foreach ($ultimas as $anterior)
                            <li class="flex items-center justify-between gap-3 py-1.5">
                                <span class="truncate text-ui-body-sm text-ui-on-surface">
                                    <span class="tabular-nums">{{ $anterior->created_at->format('d/m/Y H:i') }}</span> ·
                                    <span class="tabular-nums">{{ $anterior->tamanoLegible() }}</span>
                                    @if ($anterior->user)
                                        · {{ $anterior->user->name }}
                                    @endif
                                </span>
                                @if ($anterior->estaLista())
                                    <a href="{{ route('admin.builds.download', $anterior->id) }}"
                                        class="ui-enlace flex flex-none items-center gap-1"><i class="ri-download-2-line" aria-hidden="true"></i> Descargar</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <x-slot name="pie">
            <a href="{{ route('admin.builds.index') }}" class="ui-enlace mr-auto">
                Ver todas las construcciones
            </a>

            <x-button type="button" variante="secundario" etiqueta="Cerrar" x-on:click="close"
                wire:loading.attr="disabled" wire:target="construir" />

            <x-button type="button" variante="primario" icono="ri-box-3-line" cargando="construir"
                wire:click="construir" wire:loading.attr="disabled" wire:target="construir"
                :disabled="! $this->sePuedeConstruir() || $enMarcha">
                <span wire:loading.remove wire:target="construir">{{ $enMarcha ? 'En la cola…' : 'Construir ahora' }}</span>
                <span wire:loading wire:target="construir">Mandando a la cola…</span>
            </x-button>
        </x-slot>
    </x-studio.modal>
</div>
