{{-- Píldora de estado del proyecto (DESIGN.md §4) --}}
@php
    $colores = [
        'amber' => ['bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300', 'bg-amber-500'],
        'blue' => ['bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300', 'bg-blue-500'],
        'green' => ['bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300', 'bg-green-600'],
    ];
    [$pildora, $punto] = $colores[$estado->color()] ?? ['bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300', 'bg-slate-400'];
@endphp
<span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-xs font-medium {{ $pildora }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $punto }}"></span>
    {{ $estado->label() }}
</span>
