{{-- Cifras de construcciones: tarjeta de métrica del Panel (DESIGN_SYSTEM §14.4). Mismos datos y notas. --}}
@php
    $peso = $bytes >= 1073741824
        ? [number_format($bytes / 1073741824, 1), 'GB']
        : [number_format($bytes / 1048576, 1), 'MB'];
@endphp
<section aria-label="Cifras de construcciones" class="grid gap-3 sm:grid-cols-3 sm:gap-4">
    @foreach ([
        ['Construcciones', number_format($total), $total === 1 ? 'archivo' : 'archivos', $hoy ? ['ri-arrow-right-up-line', '+'.$hoy.' hoy', true] : null, 'ri-stack-line'],
        ['Espacio ocupado', $peso[0], $peso[1].' en el servidor', $reducidas ? ['ri-checkbox-circle-line', $reducidas.' con imágenes reducidas', false] : null, 'ri-hard-drive-2-line'],
        ['Proyectos con entregable', number_format($proyectos), $proyectos === 1 ? 'proyecto' : 'proyectos', $esteMes ? ['ri-calendar-check-line', $esteMes.' construidos este mes', false] : null, 'ri-rocket-line'],
    ] as [$titulo, $valor, $unidad, $nota, $icono])
        <article class="ui-tarjeta flex flex-col gap-3 p-4">
            <span class="flex items-center gap-2">
                <span class="ui-icono-caja" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                <span class="truncate text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $titulo }}</span>
            </span>
            <p class="flex items-baseline gap-2">
                <span class="text-ui-headline-lg tabular-nums text-ui-on-surface">{{ $valor }}</span>
                <span class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $unidad }}</span>
            </p>
            @if ($nota)
                <p @class(['flex items-center gap-1.5 truncate text-ui-body-sm', 'font-medium text-ui-success' => $nota[2], 'text-ui-on-surface-muted' => ! $nota[2]])>
                    <i class="{{ $nota[0] }}" aria-hidden="true"></i> {{ $nota[1] }}
                </p>
            @endif
        </article>
    @endforeach
</section>
