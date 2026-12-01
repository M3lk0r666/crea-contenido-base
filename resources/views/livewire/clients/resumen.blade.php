{{-- Cifras de clientes: tarjeta de métrica del Panel (DESIGN_SYSTEM §14.4) --}}
<section aria-label="Cifras de clientes" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    @foreach ([
        ['Clientes', $total, null, 'ri-building-2-line'],
        ['Activos', $activos, $total ? $porcentaje.'%' : null, 'ri-checkbox-circle-line'],
        ['Proyectos', $proyectos, null, 'ri-book-2-line'],
        ['En edición', $enEdicion, null, 'ri-edit-2-line'],
    ] as [$titulo, $valor, $pildora, $icono])
        <article class="ui-tarjeta flex flex-col gap-3 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="flex items-center gap-2">
                    <span class="ui-icono-caja" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                    <span class="whitespace-nowrap text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $titulo }}</span>
                </span>
                @if ($pildora)
                    <span class="ui-insignia ui-insignia-exito tabular-nums">{{ $pildora }}</span>
                @endif
            </div>
            <p class="text-ui-headline-lg tabular-nums text-ui-on-surface">{{ number_format($valor) }}</p>
        </article>
    @endforeach
</section>
