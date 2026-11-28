<div class="flex items-center gap-2">
    @can('update', $usuario)
        <button type="button" x-on:click="$dispatch('usuario-editar', { id: {{ $usuario->id }} })"
            class="accion-fila accion-fila-icono" title="Editar">
            <i class="ri-pencil-line"></i>
        </button>
    @endcan

    @can('delete', $usuario)
        <button type="button" wire:click="confirmarEliminacion({{ $usuario->id }})"
            class="accion-fila accion-fila-icono accion-fila-peligro" title="Eliminar">
            <i class="ri-delete-bin-line"></i>
        </button>
    @endcan
</div>
