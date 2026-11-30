{{-- Acciones de la fila: botones de solo icono, terciarios (Editorial Sand, .ui-accion en app.css) --}}
<div class="flex items-center justify-end gap-1">
    @can('update', $usuario)
        <button type="button" x-on:click="$dispatch('usuario-editar', { id: {{ $usuario->id }} })"
            class="ui-accion" title="Editar">
            <span class="sr-only">Editar {{ $usuario->name }}</span>
            <i class="ri-pencil-line" aria-hidden="true"></i>
        </button>
    @endcan

    @can('delete', $usuario)
        <button type="button" wire:click="confirmarEliminacion({{ $usuario->id }})"
            class="ui-accion ui-accion-peligro" title="Eliminar">
            <span class="sr-only">Eliminar {{ $usuario->name }}</span>
            <i class="ri-delete-bin-line" aria-hidden="true"></i>
        </button>
    @endcan
</div>
