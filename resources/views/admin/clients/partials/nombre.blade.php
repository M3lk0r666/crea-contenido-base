{{-- Celda «Cliente»: logo o iniciales, nombre y slug --}}
@php
    $logo = filled($cliente?->logo_path) ? app(App\Services\Media\AlmacenDeLogos::class)->url($cliente->logo_path) : null;
    $iniciales = collect(preg_split('/\s+/', trim((string) $cliente?->name)))
        ->reject(fn ($p) => mb_strlen($p) < 3 && ! ctype_upper($p))
        ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp
<div class="flex min-w-[14rem] items-center gap-3">
    @if ($logo)
        <img src="{{ $logo }}" alt="" class="h-10 w-10 flex-none rounded-lg border border-slate-200 bg-white object-contain p-1 dark:border-slate-700">
    @else
        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
            {{ $iniciales ?: '—' }}
        </span>
    @endif
    <div class="min-w-0">
        @if ($cliente?->getRouteKey())
            <a href="{{ route('admin.clients.show', $cliente->getRouteKey()) }}"
                class="block truncate font-semibold text-slate-900 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400">{{ $cliente->name }}</a>
        @else
            <span class="block truncate font-semibold text-slate-900 dark:text-slate-100">{{ $cliente?->name }}</span>
        @endif
        <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $cliente?->slug }}</span>
    </div>
</div>
