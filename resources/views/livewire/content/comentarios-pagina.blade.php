{{-- Notas de revisión de la página (diseño «Creador Studio»). No salen en el documento. --}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $btnIcono = 'inline-flex h-8 w-8 flex-none items-center justify-center rounded-lg transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl"
        titulo="Notas de revisión"
        subtitulo="Para acordar cambios entre quien escribe y quien revisa. No aparecen en el documento del cliente.">

        <div class="space-y-5">
            {{-- Nueva nota --}}
            <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                <label for="nota-nueva" class="sr-only">Nueva nota</label>
                <textarea id="nota-nueva" wire:model="nuevo" rows="3"
                    placeholder="Ej. Falta la captura del paso 3, y confirmar el rango de extensiones."
                    class="{{ $control }} resize-y border-0 px-1 py-1 focus:ring-0 dark:bg-transparent"></textarea>

                @error('nuevo')
                    <p class="px-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-slate-600 dark:text-slate-400">
                        <input type="checkbox" wire:model.live="verResueltos"
                            class="h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Ver también las resueltas
                    </label>

                    <button type="button" wire:click="comentar" wire:loading.attr="disabled" wire:target="comentar"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 text-[13px] font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                        <i class="ri-chat-new-line text-base"></i> Agregar nota
                    </button>
                </div>
            </div>

            {{-- Lista --}}
            <div class="flex items-center justify-between">
                <p class="text-[13px] font-medium text-slate-900 dark:text-slate-100">
                    {{ $verResueltos ? 'Todas las notas' : 'Pendientes' }}
                </p>
                @if ($pendientes)
                    <span class="inline-flex h-6 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 text-xs font-semibold text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>{{ $pendientes }} {{ $pendientes === 1 ? 'pendiente' : 'pendientes' }}
                    </span>
                @endif
            </div>

            <div class="max-h-96 space-y-2 overflow-y-auto">
                @forelse ($comentarios as $comentario)
                    @php($resuelto = $comentario->estaResuelto())
                    <div wire:key="nota-{{ $comentario->id }}" @class([
                        'flex items-start gap-3 rounded-lg border p-3',
                        'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/50' => $resuelto,
                        'border-amber-200 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-500/10' => ! $resuelto,
                    ])>
                        <span @class([
                            'flex h-8 w-8 flex-none items-center justify-center rounded-full text-xs font-semibold',
                            'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400' => $resuelto,
                            'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' => ! $resuelto,
                        ])>{{ Str::upper(Str::substr($comentario->autor(), 0, 1)) }}</span>

                        <div class="min-w-0 flex-1">
                            <p @class([
                                'whitespace-pre-line text-sm',
                                'text-slate-500 line-through dark:text-slate-500' => $resuelto,
                                'text-slate-900 dark:text-slate-100' => ! $resuelto,
                            ])>{{ $comentario->body }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {{ $comentario->autor() }} · {{ $comentario->created_at->diffForHumans() }}
                                @if ($resuelto)
                                    · <span class="text-green-700 dark:text-green-400">resuelta por {{ $comentario->resolvedBy?->name ?? 'alguien' }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-none items-center gap-0.5">
                            @can('update', $page)
                                @if ($resuelto)
                                    <button type="button" wire:click="reabrir({{ $comentario->id }})" title="Volver a abrir"
                                        class="{{ $btnIcono }} text-slate-500 hover:bg-slate-200 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-100">
                                        <span class="sr-only">Volver a abrir</span><i class="ri-arrow-go-back-line"></i>
                                    </button>
                                @else
                                    <button type="button" wire:click="resolver({{ $comentario->id }})" title="Marcar como resuelta"
                                        class="{{ $btnIcono }} text-green-700 hover:bg-green-100 dark:text-green-400 dark:hover:bg-green-500/10">
                                        <span class="sr-only">Marcar como resuelta</span><i class="ri-check-line text-base"></i>
                                    </button>
                                @endif
                            @endcan

                            @if ($comentario->user_id === auth()->id() || auth()->user()?->hasRole('admin'))
                                <button type="button" wire:click="eliminar({{ $comentario->id }})" title="Eliminar"
                                    class="{{ $btnIcono }} text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400">
                                    <span class="sr-only">Eliminar</span><i class="ri-delete-bin-line"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 px-6 py-10 text-center dark:border-slate-700">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="ri-chat-check-line text-xl"></i>
                        </span>
                        <p class="mt-3 text-sm font-medium text-slate-900 dark:text-slate-100">
                            {{ $verResueltos ? 'No hay notas en esta página.' : 'No hay notas pendientes.' }}
                        </p>
                    </div>
                @endforelse
            </div>
        </div>

        <x-slot name="pie">
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cerrar
            </button>
        </x-slot>
    </x-studio.modal>
</div>
