@php($enMarcha = (bool) $construccion?->status?->enProceso())
<div @if ($enMarcha) wire:poll.2s="refrescar" @endif>
    <x-wire-modal-card title="Construir el documento" wire:model="abierto" max-width="2xl">
        {{-- Lo que se va a entregar --}}
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    'Secciones' => $resumen['secciones'] ?? 0,
                    'Páginas' => $resumen['paginas'] ?? 0,
                    'Imágenes' => $resumen['imagenes'] ?? 0,
                    'Adjuntos' => $resumen['adjuntos'] ?? 0,
                ] as $etiqueta => $valor)
                    <div>
                        <div class="text-xl font-bold text-gray-900">{{ $valor }}</div>
                        <div class="text-xs text-gray-500">{{ $etiqueta }}</div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-500">
                @if ($this->modoElegido()?->paraElCliente() ?? true)
                    Solo se incluye lo publicado. Los borradores se quedan fuera.
                @else
                    El contenido en texto sí lleva los borradores: es el fuente, no lo que ve el cliente.
                @endif
            </p>
        </div>

        @if ($impedimentos)
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4">
                <p class="mb-1 text-sm font-semibold text-red-900">
                    Falta algo para poder entregar
                    @if (count($impedimentos) > 1)
                        <span class="font-normal">({{ count($impedimentos) }})</span>
                    @endif
                </p>

                {{-- Con tope: la lista no puede empujar las opciones fuera de la pantalla. --}}
                <ul class="max-h-40 list-disc space-y-1 overflow-y-auto pl-5 pr-2 text-sm text-red-800">
                    @foreach ($impedimentos as $problema)
                        <li>{{ $problema }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($advertencias)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
                <p class="mb-1 text-sm font-semibold text-amber-900">
                    @if (count($advertencias) === 1)
                        Conviene revisar esto
                    @else
                        Conviene revisar estos {{ count($advertencias) }} puntos
                    @endif
                </p>

                {{-- Los avisos pueden ser decenas; con tope y scroll propio, las
                     opciones de entrega siguen a la vista sin tener que recorrerlos. --}}
                <ul @class([
                    'list-disc space-y-1 pl-5 text-sm text-amber-900',
                    'max-h-44 overflow-y-auto pr-2' => count($advertencias) > 6,
                ])>
                    @foreach ($advertencias as $aviso)
                        <li>{{ $aviso }}</li>
                    @endforeach
                </ul>

                <p class="mt-2 text-xs text-amber-800">
                    Se puede construir de todos modos; el cliente verá el documento tal como está.
                </p>
            </div>
        @elseif (! $impedimentos)
            <p class="mt-4 flex items-center gap-2 text-sm text-green-700">
                <i class="ri-checkbox-circle-line text-base"></i>
                Sin pendientes: no faltan imágenes ni hay enlaces rotos.
            </p>
        @endif

        {{-- Mientras construye: construir es síncrono y puede tardar, así que
             el único aviso de que algo pasa tiene que estar aquí. --}}
        <div wire:loading.flex wire:target="construir" style="display: none"
            class="mt-4 items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4">
            <svg class="h-6 w-6 flex-none animate-spin text-blue-600" viewBox="0 0 24 24" fill="none">
                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle>
                <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
            </svg>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-blue-900">Construyendo el documento…</p>
                <p class="text-xs text-blue-800">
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
        <div class="mt-5 space-y-4 border-t border-gray-200 pt-4"
            wire:loading.class="pointer-events-none opacity-40" wire:target="construir">
            <div>
                {{-- Cada opción con sus consecuencias a la vista, sin desplegar --}}
                @foreach ([
                    'Lo que recibe el cliente' => $modos['cliente'] ?? [],
                    'Para nosotros' => $modos['fuente'] ?? [],
                ] as $grupo => $opciones)
                    @if ($opciones)
                        <span class="mb-2 block text-sm font-medium text-gray-700">{{ $grupo }}</span>

                        <div class="mb-4 grid gap-2 sm:grid-cols-2">
                            @foreach ($opciones as $opcion)
                                <label class="flex cursor-pointer gap-3 rounded-lg border p-3 transition-colors
                                    {{ $modo === $opcion['id']
                                        ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500'
                                        : 'border-gray-200 hover:border-blue-300 hover:bg-gray-50' }}">
                                    <input type="radio" value="{{ $opcion['id'] }}" wire:model.live="modo"
                                        class="mt-0.5 h-4 w-4 flex-none border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-gray-900">{{ $opcion['name'] }}</span>
                                        <span class="block text-xs text-gray-500">{{ $opcion['description'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>

            @if ($this->modoElegido() === \App\Enums\OutputMode::Pdf)
                <p class="text-xs text-gray-500">
                    En el PDF las capturas se reducen siempre: en papel no se nota y el archivo se vuelve
                    inmanejable si no se hace.
                </p>
            @elseif ($this->modoElegido()?->paraElCliente() ?? true)
                <x-wire-toggle label="Reducir las capturas grandes" wire:model="comprimirImagenes"
                    hint="Las imágenes de más de 1600 px se reducen a esa medida. Pesa menos y se sigue leyendo bien." />
            @endif
        </div>

        {{-- Resultado --}}
        @if ($enMarcha)
            <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-blue-900">
                    <i class="ri-loader-4-line animate-spin"></i>
                    {{ $construccion->status->label() }}: {{ $construccion->filename }}
                </p>
                <p class="mt-1 text-xs text-blue-800">
                    Se arma fuera del navegador. Puedes cerrar esta ventana sin perderla: queda en
                    <a href="{{ route('admin.builds.index') }}" class="underline">Construcciones</a>.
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
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 p-4">
                <div>
                    <p class="text-sm font-semibold text-green-900">{{ $construccion->filename }}</p>
                    <p class="text-xs text-green-800">
                        {{ $construccion->tamanoLegible() }} ·
                        {{ $construccion->pages_count }} páginas ·
                        {{ $construccion->output_mode->label() }}
                    </p>
                </div>

                <x-button variante="primario" icono="ri-download-2-line" etiqueta="Descargar"
                    href="{{ route('admin.builds.download', $construccion->id) }}" />
            </div>
        @endif

        @if ($ultimas->isNotEmpty() && ! $construccion)
            <div class="mt-4 border-t border-gray-200 pt-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Construcciones recientes</p>
                <ul class="space-y-1 text-sm">
                    @foreach ($ultimas as $anterior)
                        <li class="flex items-center justify-between gap-3">
                            <span class="truncate text-gray-700">
                                {{ $anterior->created_at->format('d/m/Y H:i') }} ·
                                {{ $anterior->tamanoLegible() }}
                                @if ($anterior->user)
                                    · {{ $anterior->user->name }}
                                @endif
                            </span>
                            @if ($anterior->estaLista())
                                <a href="{{ route('admin.builds.download', $anterior->id) }}"
                                    class="flex-none text-blue-700 hover:underline">Descargar</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-slot name="footer" class="flex justify-between gap-x-3">
            <a href="{{ route('admin.builds.index') }}" class="self-center text-sm text-gray-600 hover:underline">
                Ver todas las construcciones
            </a>

            <div class="flex gap-x-3">
                <x-button type="button" variante="terciario" etiqueta="Cerrar" x-on:click="close"
                    wire:loading.attr="disabled" wire:target="construir" />

                <x-button type="button" variante="primario" icono="ri-box-3-line" cargando="construir"
                    wire:click="construir" wire:loading.attr="disabled" wire:target="construir"
                    :disabled="! $this->sePuedeConstruir() || $enMarcha">
                    <span wire:loading.remove wire:target="construir">{{ $enMarcha ? 'En la cola…' : 'Construir ahora' }}</span>
                    <span wire:loading wire:target="construir">Mandando a la cola…</span>
                </x-button>
            </div>
        </x-slot>
    </x-wire-modal-card>
</div>
