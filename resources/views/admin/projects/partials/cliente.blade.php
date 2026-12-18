{{-- Celda «Cliente» en la tabla de proyectos: logo o iniciales (ui-identidad) y nombre (Editorial Sand, 6.5.3) --}}
@if ($cliente)
    @php
        $logo = app(App\Services\Media\AlmacenDeLogos::class)->urlSiExiste($cliente->logo_path);
        $iniciales = collect(preg_split('/\s+/', trim($cliente->name)))
            ->reject(fn ($p) => mb_strlen($p) < 3 && ! ctype_upper($p))
            ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp
    <a href="{{ route('admin.clients.show', $cliente->getRouteKey()) }}"
        class="group/cliente flex min-w-[8rem] max-w-[10rem] items-center gap-2 rounded-ui-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary" data-tip="{{ $cliente->name }}">
        <span class="ui-identidad ui-identidad-sm" aria-hidden="true" data-lamina-logo>
            @if ($logo)
                <img src="{{ $logo }}" alt="" data-logo>
            @else
                {{ $iniciales ?: '—' }}
            @endif
        </span>
        <span class="truncate text-ui-body-sm text-ui-on-surface group-hover/cliente:text-ui-primary-text group-hover/cliente:underline">{{ $cliente->name }}</span>
    </a>
@else
    <span class="text-ui-on-surface-muted">—</span>
@endif
