{{-- Cuándo y quién --}}
<div class="whitespace-nowrap">
    <span class="font-medium tabular-nums text-slate-900 dark:text-slate-100" title="{{ $build->created_at?->diffForHumans() }}">
        {{ $build->created_at?->format('d/m/Y H:i') }}
    </span>
    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $build->user?->name ?? 'Usuario dado de baja' }}</p>
</div>
