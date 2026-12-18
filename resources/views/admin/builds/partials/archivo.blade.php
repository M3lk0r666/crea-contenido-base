{{-- Archivo: icono por formato, nombre y detalles (Editorial Sand, 6.5.5). Mismas condiciones de antes. --}}
@php
    $icono = match ($build->output_mode) {
        App\Enums\OutputMode::Pdf => 'ri-file-pdf-2-line',
        App\Enums\OutputMode::Folder, App\Enums\OutputMode::Markdown => 'ri-folder-zip-line',
        default => 'ri-html5-line',
    };
    $existe = $build->archivoExiste();
    $enMarcha = (bool) $build->status?->enProceso();
@endphp
<div class="flex min-w-0 max-w-[26rem] items-center gap-3">
    <span class="ui-icono-caja ui-icono-caja-md" data-tip="{{ $build->output_mode?->label() }}" aria-hidden="true"><i class="{{ $icono }}"></i></span>
    <div class="min-w-0">
        @if ($existe)
            @can('download', $build)
                <a href="{{ route('admin.builds.download', $build->id) }}"
                    class="block truncate rounded-ui-xs font-ui-mono text-ui-mono-sm text-ui-on-surface hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary"
                    data-tip="Descargar {{ $build->filename }}">{{ $build->filename }}</a>
            @else
                <span class="block truncate font-ui-mono text-ui-mono-sm text-ui-on-surface" data-tip="{{ $build->filename }}">{{ $build->filename }}</span>
            @endcan
        @elseif ($enMarcha)
            <span class="block truncate font-ui-mono text-ui-mono-sm text-ui-on-surface-muted" data-tip="{{ $build->filename }}">{{ $build->filename }}</span>
        @else
            <span class="block truncate font-ui-mono text-ui-mono-sm text-ui-on-surface-muted line-through" data-tip="{{ $build->filename }}">{{ $build->filename }}</span>
        @endif
        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-ui-body-sm text-ui-on-surface-muted">
            <span class="tabular-nums">{{ $build->tamanoLegible() }}</span>
            <span aria-hidden="true">·</span>
            <span class="tabular-nums">{{ $build->pages_count }} {{ $build->pages_count === 1 ? 'página' : 'páginas' }}</span>
            @if ($build->compressed_images)
                <span aria-hidden="true">·</span>
                <span class="font-medium text-ui-primary-text">Imágenes reducidas</span>
            @endif
            @unless ($existe || $enMarcha)
                <span class="ui-insignia"
                    data-tip="{{ $build->fueDepurada() ? 'Se borró para liberar disco; el registro de la construcción se conserva.' : 'El archivo ya no está en el servidor.' }}">{{ $build->fueDepurada() ? 'Archivo depurado' : 'Archivo borrado' }}</span>
            @endunless
        </p>
    </div>
</div>
