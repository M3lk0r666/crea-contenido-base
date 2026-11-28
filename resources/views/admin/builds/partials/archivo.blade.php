{{-- Archivo: icono por formato, nombre y detalles --}}
@php
    $estilo = match ($build->output_mode) {
        App\Enums\OutputMode::Pdf => ['ri-file-pdf-2-line', 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400'],
        App\Enums\OutputMode::Folder, App\Enums\OutputMode::Markdown => ['ri-folder-zip-line', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400'],
        default => ['ri-html5-line', 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400'],
    };
    $existe = $build->archivoExiste();
    $enMarcha = (bool) $build->status?->enProceso();
@endphp
<div class="flex min-w-0 max-w-[26rem] items-center gap-3">
    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg {{ $estilo[1] }}" title="{{ $build->output_mode?->label() }}">
        <i class="{{ $estilo[0] }} text-lg"></i>
    </span>
    <div class="min-w-0">
        @if ($existe)
            @can('download', $build)
                <a href="{{ route('admin.builds.download', $build->id) }}"
                    class="block truncate font-medium text-slate-900 hover:text-indigo-700 dark:text-slate-100 dark:hover:text-indigo-300"
                    title="Descargar {{ $build->filename }}">{{ $build->filename }}</a>
            @else
                <span class="block truncate font-medium text-slate-900 dark:text-slate-100">{{ $build->filename }}</span>
            @endcan
        @elseif ($enMarcha)
            <span class="block truncate font-medium text-slate-500 dark:text-slate-400" title="{{ $build->filename }}">{{ $build->filename }}</span>
        @else
            <span class="block truncate font-medium text-slate-400 line-through decoration-slate-300 dark:text-slate-500" title="{{ $build->filename }}">{{ $build->filename }}</span>
        @endif
        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 dark:text-slate-400">
            <span class="tabular-nums">{{ $build->tamanoLegible() }}</span>
            <span class="h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
            <span class="tabular-nums">{{ $build->pages_count }} {{ $build->pages_count === 1 ? 'página' : 'páginas' }}</span>
            @if ($build->compressed_images)
                <span class="h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                <span class="font-medium text-indigo-600 dark:text-indigo-400">Imágenes reducidas</span>
            @endif
            @unless ($existe || $enMarcha)
                <span class="inline-flex h-5 items-center rounded-full bg-slate-100 px-2 font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400"
                    title="{{ $build->fueDepurada() ? 'Se borró para liberar disco; el registro de la construcción se conserva.' : 'El archivo ya no está en el servidor.' }}">{{ $build->fueDepurada() ? 'Archivo depurado' : 'Archivo borrado' }}</span>
            @endunless
        </p>
    </div>
</div>
