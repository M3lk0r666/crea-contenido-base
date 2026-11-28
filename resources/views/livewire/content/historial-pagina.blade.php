{{-- Historial de la página (diseño «Creador Studio»). La lógica de versiones y restauración no cambia. --}}
<div>
    <x-studio.modal wire:model="abierto" ancho="5xl"
        titulo="Historial de la página"
        subtitulo="Se guarda una versión cada vez que el contenido cambia. Elige una para ver qué cambió desde entonces.">

        @if ($versiones->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 px-6 py-12 text-center dark:border-slate-700">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800">
                    <i class="ri-history-line text-xl"></i>
                </span>
                <p class="mt-3 text-sm font-medium text-slate-900 dark:text-slate-100">Todavía no hay versiones anteriores.</p>
                <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400">Se guarda una cada vez que el contenido cambia.</p>
            </div>
        @else
            <div class="grid gap-5 lg:grid-cols-[17rem_minmax(0,1fr)]">
                {{-- Cuándo y quién --}}
                <div class="max-h-[28rem] divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                    @foreach ($versiones as $version)
                        @php
                            $elegido = $version->id === $versionId;
                        @endphp
                        <button type="button" wire:click="ver({{ $version->id }})" wire:key="version-{{ $version->id }}"
                            @if ($elegido) aria-current="true" @endif
                            @class([
                                'relative flex w-full items-start gap-3 px-4 py-3 text-left transition-colors',
                                'bg-indigo-50 dark:bg-indigo-500/10' => $elegido,
                                'hover:bg-slate-50 dark:hover:bg-slate-800/60' => ! $elegido,
                            ])>
                            @if ($elegido)
                                <span class="absolute inset-y-2 left-0 w-1 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                            @endif
                            <i @class([
                                'mt-0.5 text-base',
                                'ri-arrow-go-back-line text-amber-500' => $version->esRestauracion(),
                                'ri-time-line text-slate-400' => ! $version->esRestauracion(),
                            ])></i>
                            <span class="min-w-0">
                                <span @class(['block text-sm font-medium tabular-nums', 'text-indigo-700 dark:text-indigo-300' => $elegido, 'text-slate-900 dark:text-slate-100' => ! $elegido])>
                                    {{ $version->created_at->format('d/m/Y H:i') }}
                                </span>
                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $version->autor() }}
                                    @if ($version->esRestauracion())
                                        · restauración
                                    @endif
                                </span>
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Qué cambió desde entonces --}}
                <div class="min-w-0">
                    @if ($elegida)
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2 text-[13px] text-slate-600 dark:text-slate-400">
                                <span>Diferencias entre esa versión y lo que hay ahora:</span>
                                <span class="inline-flex h-6 items-center rounded-full bg-green-50 px-2.5 text-xs font-semibold text-green-600 dark:bg-green-500/10 dark:text-green-300">+{{ $resumen['agregadas'] }}</span>
                                <span class="inline-flex h-6 items-center rounded-full bg-red-50 px-2.5 text-xs font-semibold text-red-600 dark:bg-red-500/10 dark:text-red-300">−{{ $resumen['quitadas'] }}</span>
                                <span>líneas</span>
                            </div>

                            @can('update', $page)
                                <button type="button" wire:click="restaurar" wire:loading.attr="disabled" wire:target="restaurar"
                                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[13px] font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                    <i class="ri-loader-4-line animate-spin" wire:loading wire:target="restaurar"></i>
                                    <i class="ri-arrow-go-back-line text-base" wire:loading.remove wire:target="restaurar"></i>
                                    Restaurar esta versión
                                </button>
                            @endcan
                        </div>

                        @if ($lineas)
                            <div class="max-h-[26rem] overflow-auto rounded-xl border border-slate-200 bg-slate-50 py-1 font-mono text-xs dark:border-slate-700 dark:bg-slate-950">
                                @foreach ($lineas as $linea)
                                    @php
                                        $estilo = match ($linea['tipo']) {
                                            'agregada' => 'bg-green-50 text-green-900 dark:bg-green-500/10 dark:text-green-200',
                                            'quitada' => 'bg-red-50 text-red-900 line-through decoration-red-300 dark:bg-red-500/10 dark:text-red-200',
                                            'salto' => 'bg-slate-100 text-slate-400 text-center dark:bg-slate-800',
                                            default => 'text-slate-600 dark:text-slate-400',
                                        };
                                        $signo = match ($linea['tipo']) {
                                            'agregada' => '+',
                                            'quitada' => '−',
                                            'salto' => '',
                                            default => ' ',
                                        };
                                    @endphp

                                    <div class="flex gap-2 px-3 py-0.5 {{ $estilo }}">
                                        <span class="w-3 flex-none select-none">{{ $signo }}</span>
                                        <span class="whitespace-pre-wrap break-words">{{ $linea['texto'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                En verde lo que se agregó después; tachado en rojo lo que se quitó.
                            </p>
                        @else
                            <p class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                El contenido es idéntico al actual.
                            </p>
                        @endif
                    @else
                        <div class="flex h-full min-h-[12rem] items-center justify-center rounded-xl border border-dashed border-slate-300 px-4 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                            Elige una versión de la lista para ver qué cambió.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <x-slot name="pie">
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cerrar
            </button>
        </x-slot>
    </x-studio.modal>
</div>
