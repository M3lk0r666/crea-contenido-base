{{-- Acciones de la fila: botones de solo icono, terciarios (.ui-accion), con tooltip propio (R-58) y nombre accesible --}}
<div class="flex items-center justify-end gap-1">
    @can('update', $usuario)
        <button type="button" x-on:click="$dispatch('usuario-editar', { id: {{ $usuario->id }} })"
            class="ui-accion" data-tip="Editar">
            <span class="sr-only">Editar {{ $usuario->name }}</span>
            <i class="ri-pencil-line" aria-hidden="true"></i>
        </button>
    @endcan

    @can('delete', $usuario)
        <button type="button" wire:click="confirmarEliminacion({{ $usuario->id }})"
            class="ui-accion ui-accion-peligro" data-tip="Eliminar">
            <span class="sr-only">Eliminar {{ $usuario->name }}</span>
            <i class="ri-delete-bin-line" aria-hidden="true"></i>
        </button>
    @endcan
</div>
