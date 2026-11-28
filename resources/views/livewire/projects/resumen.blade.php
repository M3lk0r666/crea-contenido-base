<section aria-label="Cifras de proyectos" class="grid gap-4 md:grid-cols-3">
    @foreach ([
        ['Proyectos', $total, $construidosEsteMes ? $construidosEsteMes.' construidos este mes' : 'Ninguno construido este mes', 'ri-folder-2-line', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400'],
        ['En edición', $enEdicion, $listos ? $listos.' listos para entregar' : 'Ninguno listo para entregar', 'ri-edit-2-line', 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'],
        ['Entregados', $entregados, $total ? round($entregados * 100 / $total).'% del total' : '—', 'ri-checkbox-circle-line', 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400'],
    ] as [$titulo, $valor, $nota, $icono, $colorIcono])
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900">
            <div class="min-w-0 space-y-1">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $titulo }}</p>
                <p class="flex items-baseline gap-2">
                    <span class="text-[32px] font-semibold leading-10 tracking-tight tabular-nums text-slate-900 dark:text-slate-50">{{ number_format($valor) }}</span>
                    <span class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $nota }}</span>
                </p>
            </div>
            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl {{ $colorIcono }}">
                <i class="{{ $icono }} text-2xl"></i>
            </span>
        </div>
    @endforeach
</section>
