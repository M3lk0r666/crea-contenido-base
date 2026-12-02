{{-- Proyecto y cliente (Editorial Sand, 6.5.5): nombre como enlace de marca e iniciales del cliente en mono --}}
@if ($build->project)
    @php
        $cliente = $build->project->client?->name;
        $iniciales = $cliente ? Str::upper(collect(preg_split('/\s+/', trim($cliente)))->filter(fn ($p) => mb_strlen($p) > 2)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) : '';
    @endphp
    <div class="min-w-0 max-w-[22rem]">
        <a href="{{ route('admin.projects.show', $build->project->id) }}"
            class="block truncate rounded-ui-xs text-ui-label-lg text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">{{ $build->project->name }}</a>
        @if ($cliente)
            <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-ui-body-sm text-ui-on-surface-muted">
                <span class="flex-none font-ui-mono text-ui-mono-sm font-medium text-ui-on-surface-secondary" aria-hidden="true">{{ $iniciales ?: '·' }}</span>
                <span aria-hidden="true">·</span>
                <span class="truncate">{{ $cliente }}</span>
            </p>
        @endif
    </div>
@else
    <span class="text-ui-on-surface-muted">—</span>
@endif
