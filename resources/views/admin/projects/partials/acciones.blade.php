{{--
    Acciones de un proyecto: botones de solo icono, terciarios (Editorial Sand,
    .ui-accion en app.css).
    El nombre del proyecto ya abre su ficha; aquí van vista previa, editar,
    duplicar y eliminar.
--}}
<div class="flex items-center justify-end gap-1">
    @can('preview', $proyecto)
        <a href="{{ route('admin.projects.preview', $proyecto->getKey()) }}" target="_blank" data-tip="Vista previa del documento"
            class="ui-accion">
            <span class="sr-only">Vista previa de {{ $proyecto->name }}</span>
            <i class="ri-external-link-line" aria-hidden="true"></i>
        </a>
    @endcan

    @can('update', $proyecto)
        <button type="button" x-on:click="$dispatch('proyecto-editar', { id: {{ $proyecto->id }} })" data-tip="Editar datos" class="ui-accion">
            <span class="sr-only">Editar {{ $proyecto->name }}</span>
            <i class="ri-pencil-line" aria-hidden="true"></i>
        </button>
    @endcan

    @can('create', App\Models\Project::class)
        <button type="button" x-on:click="$dispatch('proyecto-duplicar', { id: {{ $proyecto->id }} })" data-tip="Duplicar para otra sede o cliente" class="ui-accion">
            <span class="sr-only">Duplicar {{ $proyecto->name }}</span>
            <i class="ri-file-copy-line" aria-hidden="true"></i>
        </button>
    @endcan

    @can('delete', $proyecto)
        <button type="button" wire:click="confirmarEliminacion({{ $proyecto->id }})" data-tip="Eliminar"
            class="ui-accion ui-accion-peligro">
            <span class="sr-only">Eliminar {{ $proyecto->name }}</span>
            <i class="ri-delete-bin-line" aria-hidden="true"></i>
        </button>
    @endcan
</div>
