{{-- Proyecto y cliente --}}
@if ($build->project)
    @php
        $cliente = $build->project->client?->name;
        $iniciales = $cliente ? Str::upper(collect(preg_split('/\s+/', trim($cliente)))->filter(fn ($p) => mb_strlen($p) > 2)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) : '';
    @endphp
    <div class="min-w-0 max-w-[22rem]">
        <a href="{{ route('admin.projects.show', $build->project->id) }}"
            class="block truncate font-medium text-indigo-700 hover:underline dark:text-indigo-300">{{ $build->project->name }}</a>
        @if ($cliente)
            <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                <span class="flex h-4 min-w-4 flex-none items-center justify-center rounded bg-slate-100 px-0.5 text-[9px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $iniciales ?: '·' }}</span>
                <span class="truncate">{{ $cliente }}</span>
            </p>
        @endif
    </div>
@else
    <span class="text-slate-400">—</span>
@endif
