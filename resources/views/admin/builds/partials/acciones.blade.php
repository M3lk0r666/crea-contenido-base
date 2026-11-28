{{-- Acciones de la fila: botones fantasma, como en las otras tablas --}}
@php
    $btn = 'inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400';
@endphp
<div class="flex items-center justify-end gap-0.5">
    @can('download', $build)
        @if ($build->estaLista())
            <a href="{{ route('admin.builds.download', $build->id) }}" title="Descargar"
                class="{{ $btn }} hover:bg-slate-100 hover:text-indigo-600 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                <span class="sr-only">Descargar</span><i class="ri-download-2-line text-base"></i>
            </a>
            <button type="button" title="Copiar el enlace de descarga (pide iniciar sesión)"
                x-data="{ listo: false }"
                x-on:click="navigator.clipboard?.writeText(@js(route('admin.builds.download', $build->id))); listo = true; setTimeout(() => listo = false, 1500)"
                class="{{ $btn }} hover:bg-slate-100 hover:text-indigo-600 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                <span class="sr-only">Copiar enlace</span>
                <i class="text-base" x-bind:class="listo ? 'ri-check-line text-green-600' : 'ri-link'"></i>
            </button>
        @endif
    @endcan

    @can('delete', $build)
        <button type="button" wire:click="confirmarEliminacion({{ $build->id }})" title="Eliminar"
            class="{{ $btn }} hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400">
            <span class="sr-only">Eliminar</span><i class="ri-delete-bin-line text-base"></i>
        </button>
    @endcan
</div>
