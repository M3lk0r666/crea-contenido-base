<section aria-label="Cifras de clientes" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['Clientes', $total, null, 'ri-building-2-line'],
        ['Activos', $activos, $total ? $porcentaje.'%' : null, 'ri-checkbox-circle-line'],
        ['Proyectos', $proyectos, null, 'ri-book-2-line'],
        ['En edición', $enEdicion, null, 'ri-edit-2-line'],
    ] as [$titulo, $valor, $pildora, $icono])
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900">
            <div class="space-y-1">
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $titulo }}</p>
                <p class="flex items-center gap-2">
                    <span class="text-[32px] font-semibold leading-10 tracking-tight tabular-nums text-slate-900 dark:text-slate-50">{{ number_format($valor) }}</span>
                    @if ($pildora)
                        <span class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $pildora }}</span>
                    @endif
                </p>
            </div>
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                <i class="{{ $icono }} text-xl"></i>
            </span>
        </div>
    @endforeach
</section>
