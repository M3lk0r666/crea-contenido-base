{{-- Acciones de la fila: botones de solo icono, terciarios (Editorial Sand, .ui-accion en app.css) --}}
<div class="flex items-center justify-end gap-0.5">
    @can('download', $build)
        @if ($build->estaLista())
            <a href="{{ route('admin.builds.download', $build->id) }}" data-tip="Descargar"
                class="ui-accion">
                <span class="sr-only">Descargar</span><i class="ri-download-2-line" aria-hidden="true"></i>
            </a>
            <button type="button" data-tip="Copiar el enlace de descarga (pide iniciar sesión)"
                x-data="{ listo: false }"
                x-on:click="navigator.clipboard?.writeText(@js(route('admin.builds.download', $build->id))); listo = true; setTimeout(() => listo = false, 1500)"
                class="ui-accion">
                <span class="sr-only">Copiar enlace</span>
                <i aria-hidden="true" x-bind:class="listo ? 'ri-check-line text-ui-success' : 'ri-link'"></i>
            </button>
        @endif
    @endcan

    @can('delete', $build)
        <button type="button" wire:click="confirmarEliminacion({{ $build->id }})" data-tip="Eliminar"
            class="ui-accion ui-accion-peligro">
            <span class="sr-only">Eliminar</span><i class="ri-delete-bin-line" aria-hidden="true"></i>
        </button>
    @endcan
</div>
