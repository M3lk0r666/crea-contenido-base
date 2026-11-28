@if ($activo)
    <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 text-xs font-medium text-green-700 dark:bg-green-500/10 dark:text-green-300">
        <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span> Activo
    </span>
@else
    <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Inactivo
    </span>
@endif
