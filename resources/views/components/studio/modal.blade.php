{{--
    Modal con el diseño Editorial Sand (DESIGN_SYSTEM §8.6, fase 6.3.2).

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

<x-wire-modal {{ $attributes->whereStartsWith('wire:model') }} :width="$ancho" align="center" blurless>
    <div class="ui-modal flex max-h-[90vh] w-full flex-col overflow-hidden rounded-ui-lg border border-ui-border bg-ui-surface text-ui-on-surface shadow-ui-overlay">
        <header class="flex flex-none items-start justify-between gap-4 border-b border-ui-border px-6 py-4 sm:px-8">
            <div class="min-w-0">
                <h2 class="text-ui-headline-md text-ui-on-surface">{{ $titulo }}</h2>
                @if ($subtitulo)
                    <p class="mt-1 text-ui-body-sm text-ui-on-surface-muted">{{ $subtitulo }}</p>
                @endif
            </div>
            <x-button type="button" variante="terciario" icono="ri-close-line" x-on:click="close"
                title="Cerrar" aria-label="Cerrar" class="-mr-2 flex-none" />
        </header>

        {{--
            El relleno vertical va DENTRO, no en el contenedor que se
            desplaza. Así, un elemento «sticky» dentro del modal se fija a ras
            del borde superior en vez de quedar un relleno más abajo, que
            dejaría una ventana por donde se vería pasar el contenido.
            Visualmente no cambia nada para los modales que no lo usan.
        --}}
        <div class="barra-discreta flex-1 overflow-y-auto px-6 sm:px-8">
            <div class="py-6">
                {{ $slot }}
            </div>
        </div>

        @if ($pie)
            <footer class="flex flex-none flex-wrap items-center justify-end gap-3 border-t border-ui-border bg-ui-surface px-6 py-4 sm:px-8">
                {{ $pie }}
            </footer>
        @endif
    </div>
</x-wire-modal>
