{{-- Cuándo y quién (Editorial Sand, 6.5.5) --}}
<div class="whitespace-nowrap">
    <span class="text-ui-label-lg tabular-nums text-ui-on-surface" data-tip="{{ $build->created_at?->diffForHumans() }}">
        {{ $build->created_at?->format('d/m/Y H:i') }}
    </span>
    <p class="mt-0.5 text-ui-body-sm text-ui-on-surface-muted">{{ $build->user?->name ?? 'Usuario dado de baja' }}</p>
</div>
