{{-- Bloque de un formulario: letra, título y sus campos (Editorial Sand, DESIGN_SYSTEM §8.6) --}}
@props(['letra', 'titulo', 'descripcion' => null])

<section {{ $attributes->merge(['class' => 'space-y-5']) }}>
    <div class="flex items-start gap-3">
        <span class="flex h-7 w-7 flex-none items-center justify-center rounded-ui-sm bg-ui-primary text-ui-label-md text-ui-on-primary" aria-hidden="true">{{ $letra }}</span>
        <div class="pt-1">
            <h3 class="text-ui-title-md text-ui-on-surface">{{ $titulo }}</h3>
            @if ($descripcion)
                <p class="mt-0.5 text-ui-body-sm text-ui-on-surface-muted">{{ $descripcion }}</p>
            @endif
        </div>
    </div>
    {{ $slot }}
</section>
