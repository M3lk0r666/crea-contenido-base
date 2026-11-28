{{-- Celda «Proyecto»: icono, nombre, aviso si no tiene creadores y subtítulo --}}
@if ($proyecto?->getKey())
    <div class="flex min-w-[13rem] max-w-[18rem] items-center gap-3" title="{{ $proyecto->name }}">
        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 transition-transform group-hover:scale-105 dark:bg-indigo-500/10 dark:text-indigo-400">
            <i class="ri-book-2-line text-lg"></i>
        </span>
        <div class="min-w-0">
            <div class="flex items-center gap-1.5">
                <a href="{{ route('admin.projects.show', $proyecto->getKey()) }}"
                    class="truncate font-medium text-slate-900 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400">{{ $proyecto->name }}</a>

                @if ($proyecto->version)
                    <span class="flex-none rounded-md bg-slate-50 px-1.5 py-0.5 font-mono text-[11px] text-slate-500 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700">v{{ ltrim($proyecto->version, 'vV') }}</span>
                @endif

                @if ((int) ($proyecto->creators_count ?? 1) === 0 && auth()->user()?->hasRole('admin'))
                    <span class="inline-flex flex-none items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"
                        title="Hasta que asignes a alguien, solo lo ven los administradores">
                        <i class="ri-user-unfollow-line"></i>sin creadores
                    </span>
                @endif
            </div>

            @if ($proyecto->subtitle)
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $proyecto->subtitle }}</p>
            @endif
        </div>
    </div>
@else
    <span class="font-medium text-slate-900 dark:text-slate-100">{{ $proyecto?->name }}</span>
@endif
