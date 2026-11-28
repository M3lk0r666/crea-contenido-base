{{--
    Modal con el diseño «Creador Studio» (DESIGN.md, nivel 4).

    Por debajo sigue siendo el modal de WireUI: él abre, cierra, atrapa el
    foco y se entiende con wire:model. Aquí solo se pone el marcado de dentro.
    Recordatorio: el modal se teletransporta, así que el botón que lo abre va
    en la vista padre y dispara un evento (ver REDISENO-RESTRICCIONES.md).

    Uso:
        <x-studio.modal wire:model="abierto" titulo="Nuevo cliente" subtitulo="…">
            …campos…
            <x-slot name="pie">…botones…</x-slot>
        </x-studio.modal>
--}}
@props([
    'titulo',
    'subtitulo' => null,
    'ancho' => '3xl',
    'pie' => null,
])

<x-wire-modal {{ $attributes->whereStartsWith('wire:model') }} :width="$ancho" align="center" blur="sm">
    <div class="flex max-h-[calc(100vh-2rem)] w-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_20px_25px_-5px_rgba(15,23,42,0.1),0_8px_10px_-6px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900">
        <header class="flex flex-none items-start justify-between gap-4 border-b border-slate-200 px-6 py-5 sm:px-8 dark:border-slate-800">
            <div class="min-w-0">
                <h2 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 dark:text-slate-50">{{ $titulo }}</h2>
                @if ($subtitulo)
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $subtitulo }}</p>
                @endif
            </div>
            <button type="button" x-on:click="close" title="Cerrar"
                class="-mr-2 flex h-9 w-9 flex-none items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                <span class="sr-only">Cerrar</span>
                <i class="ri-close-line text-xl"></i>
            </button>
        </header>

        <div class="barra-discreta flex-1 overflow-y-auto px-6 py-6 sm:px-8">
            {{ $slot }}
        </div>

        @if ($pie)
            <footer class="flex flex-none flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:px-8 dark:border-slate-800 dark:bg-slate-900/60">
                {{ $pie }}
            </footer>
        @endif
    </div>
</x-wire-modal>
