{{-- Celda «Proyecto»: icono, nombre, versión, aviso si no tiene creadores y subtítulo (Editorial Sand, 6.5.3) --}}
@if ($proyecto?->getKey())
    <div class="flex min-w-[13rem] max-w-[18rem] items-center gap-3" data-tip="{{ $proyecto->name }}">
        <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="ri-book-2-line"></i></span>
        <div class="min-w-0">
            <div class="flex items-center gap-1.5">
                <a href="{{ route('admin.projects.show', $proyecto->getKey()) }}"
                    class="truncate rounded-ui-xs text-ui-title-sm text-ui-on-surface hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">{{ $proyecto->name }}</a>

                @if ($proyecto->version)
                    <span class="ui-etiqueta flex-none font-ui-mono">v{{ ltrim($proyecto->version, 'vV') }}</span>
                @endif

                @if ((int) ($proyecto->creators_count ?? 1) === 0 && auth()->user()?->hasRole('admin'))
                    <span class="ui-insignia ui-insignia-aviso" data-tip="Hasta que asignes a alguien, solo lo ven los administradores">
                        <i class="ri-user-unfollow-line" aria-hidden="true"></i>sin creadores
                    </span>
                @endif
            </div>

            @if ($proyecto->subtitle)
                <p class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $proyecto->subtitle }}</p>
            @endif
        </div>
    </div>
@else
    <span class="text-ui-title-sm text-ui-on-surface">{{ $proyecto?->name }}</span>
@endif
