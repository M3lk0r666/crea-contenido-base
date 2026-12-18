{{-- Cifras de proyectos: tarjeta de métrica del Panel (DESIGN_SYSTEM §14.4). Mismos datos y notas. --}}
<section aria-label="Cifras de proyectos" class="grid gap-3 sm:grid-cols-3 sm:gap-4">
    @foreach ([
        ['Proyectos', $total, $construidosEsteMes ? $construidosEsteMes.' construidos este mes' : 'Ninguno construido este mes', 'ri-folder-2-line'],
        ['En edición', $enEdicion, $listos ? $listos.' listos para entregar' : 'Ninguno listo para entregar', 'ri-edit-2-line'],
        ['Entregados', $entregados, $total ? round($entregados * 100 / $total).'% del total' : '—', 'ri-checkbox-circle-line'],
    ] as [$titulo, $valor, $nota, $icono])
        <article class="ui-tarjeta flex flex-col gap-3 p-4">
            <span class="flex items-center gap-2">
                <span class="ui-icono-caja" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                <span class="whitespace-nowrap text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $titulo }}</span>
            </span>
            <p class="text-ui-headline-lg tabular-nums text-ui-on-surface">{{ number_format($valor) }}</p>
            <p class="truncate text-ui-body-sm text-ui-on-surface-muted" data-tip="{{ $nota }}">{{ $nota }}</p>
        </article>
    @endforeach
</section>
