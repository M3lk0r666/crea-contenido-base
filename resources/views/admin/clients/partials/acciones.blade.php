{{-- Acciones de la fila: botones de solo icono, terciarios (Editorial Sand, .ui-accion en app.css) --}}
<div class="flex items-center justify-end gap-1">
    <a href="{{ route('admin.clients.show', $cliente->getRouteKey()) }}" data-tip="Ver proyectos"
        class="ui-accion">
        <span class="sr-only">Ver {{ $cliente->name }}</span>
        <i class="ri-eye-line" aria-hidden="true"></i>
    </a>

    @can('update', $cliente)
        <button type="button" x-on:click="$dispatch('cliente-editar', { id: {{ $cliente->id }} })" data-tip="Editar"
            class="ui-accion">
            <span class="sr-only">Editar {{ $cliente->name }}</span>
            <i class="ri-pencil-line" aria-hidden="true"></i>
        </button>
    @endcan

    @can('delete', $cliente)
        <button type="button" wire:click="confirmarEliminacion({{ $cliente->id }})" data-tip="Eliminar"
            class="ui-accion ui-accion-peligro">
            <span class="sr-only">Eliminar {{ $cliente->name }}</span>
            <i class="ri-delete-bin-line" aria-hidden="true"></i>
        </button>
    @endcan
</div>
