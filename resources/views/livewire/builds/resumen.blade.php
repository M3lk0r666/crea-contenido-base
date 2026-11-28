{{-- Cifras de construcciones (mismo patrón que el resumen de proyectos) --}}
@php
    $peso = $bytes >= 1073741824
        ? [number_format($bytes / 1073741824, 1), 'GB']
        : [number_format($bytes / 1048576, 1), 'MB'];
@endphp
<section aria-label="Cifras de construcciones" class="grid gap-4 md:grid-cols-3">
    @foreach ([
        ['Construcciones', number_format($total), $total === 1 ? 'archivo' : 'archivos', $hoy ? ['ri-arrow-right-up-line', '+'.$hoy.' hoy', 'text-green-600 dark:text-green-400'] : null, 'ri-stack-line', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400'],
        ['Espacio ocupado', $peso[0], $peso[1].' en el servidor', $reducidas ? ['ri-checkbox-circle-line', $reducidas.' con imágenes reducidas', 'text-slate-500 dark:text-slate-400'] : null, 'ri-hard-drive-2-line', 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400'],
        ['Proyectos con entregable', number_format($proyectos), $proyectos === 1 ? 'proyecto' : 'proyectos', $esteMes ? ['ri-calendar-check-line', $esteMes.' construidos este mes', 'text-slate-500 dark:text-slate-400'] : null, 'ri-rocket-line', 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400'],
    ] as [$titulo, $valor, $unidad, $nota, $icono, $colorIcono])
        <div class="flex items-start justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0 space-y-1">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $titulo }}</p>
                <p class="flex items-baseline gap-2">
                    <span class="text-[32px] font-semibold leading-10 tracking-tight tabular-nums text-slate-900 dark:text-slate-50">{{ $valor }}</span>
                    <span class="truncate text-[13px] text-slate-500 dark:text-slate-400">{{ $unidad }}</span>
                </p>
                @if ($nota)
                    <p class="flex items-center gap-1.5 text-xs font-medium {{ $nota[2] }}">
                        <i class="{{ $nota[0] }} text-sm"></i> {{ $nota[1] }}
                    </p>
                @endif
            </div>
            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl {{ $colorIcono }}">
                <i class="{{ $icono }} text-2xl"></i>
            </span>
        </div>
    @endforeach
</section>
