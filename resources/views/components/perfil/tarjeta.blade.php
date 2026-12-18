{{--
    Tarjeta de una sección de Perfil (fase 6.7.6, referencia Stitch 13-perfil):
    cabecera con icono, título y descripción; cuerpo; pie opcional con el
    estado a la izquierda y las acciones a la derecha. Solo presentación: el
    <form> o el componente de Livewire van por fuera, tal como estaban.

        <x-perfil.tarjeta titulo="…" descripcion="…" icono="ri-user-3-line">
            …
            <x-slot name="pie">…</x-slot>
        </x-perfil.tarjeta>
--}}
@props(['titulo', 'descripcion' => null, 'icono' => null, 'pie' => null])

<section {{ $attributes->merge(['class' => 'ui-tarjeta overflow-hidden']) }}>
    <header class="flex items-start gap-3 border-b border-ui-border px-5 py-4 sm:px-6">
        @if ($icono)
            <span class="ui-icono-caja ui-icono-caja-md mt-0.5" aria-hidden="true"><i class="{{ $icono }}"></i></span>
        @endif
        <div class="min-w-0">
            <h2 class="text-ui-title-md text-ui-on-surface">{{ $titulo }}</h2>
            @if ($descripcion)
                <p class="mt-0.5 text-ui-body-sm text-ui-on-surface-muted">{{ $descripcion }}</p>
            @endif
        </div>
    </header>

    <div class="space-y-6 px-5 py-5 sm:px-6">
        {{ $slot }}
    </div>

    @if ($pie)
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-ui-border bg-ui-background px-5 py-3 sm:px-6">
            {{ $pie }}
        </footer>
    @endif
</section>
