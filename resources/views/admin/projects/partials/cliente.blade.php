{{-- Celda «Cliente» en la tabla de proyectos: iniciales y nombre --}}
@if ($cliente)
    @php
        $iniciales = collect(preg_split('/\s+/', trim($cliente->name)))
            ->reject(fn ($p) => mb_strlen($p) < 3 && ! ctype_upper($p))
            ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp
    <a href="{{ route('admin.clients.show', $cliente->getRouteKey()) }}" class="group/cliente flex min-w-[8rem] max-w-[10rem] items-center gap-2" title="{{ $cliente->name }}">
        <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-indigo-100 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">{{ $iniciales ?: '—' }}</span>
        <span class="truncate text-[13px] font-medium text-slate-700 group-hover/cliente:text-indigo-600 dark:text-slate-300 dark:group-hover/cliente:text-indigo-400">{{ $cliente->name }}</span>
    </a>
@else
    <span class="text-slate-400">—</span>
@endif
