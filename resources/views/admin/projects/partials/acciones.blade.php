{{--
    Acciones de un proyecto como botones fantasma (DESIGN.md §1).
    El nombre del proyecto ya abre su ficha; aquí van vista previa, editar,
    duplicar y eliminar.
--}}
@php
    $boton = 'flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400';
    $normal = 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-slate-100';
@endphp
<div class="flex items-center justify-end gap-1">
    @can('preview', $proyecto)
        <a href="{{ route('admin.projects.preview', $proyecto->getKey()) }}" target="_blank" title="Vista previa del documento"
            class="{{ $boton }} hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-400">
            <span class="sr-only">Vista previa de {{ $proyecto->name }}</span>
            <i class="ri-external-link-line text-base"></i>
        </a>
    @endcan

    @can('update', $proyecto)
        <button type="button" x-on:click="$dispatch('proyecto-editar', { id: {{ $proyecto->id }} })" title="Editar datos" class="{{ $boton }} {{ $normal }}">
            <span class="sr-only">Editar {{ $proyecto->name }}</span>
            <i class="ri-pencil-line text-base"></i>
        </button>
    @endcan

    @can('create', App\Models\Project::class)
        <button type="button" x-on:click="$dispatch('proyecto-duplicar', { id: {{ $proyecto->id }} })" title="Duplicar para otra sede o cliente" class="{{ $boton }} {{ $normal }}">
            <span class="sr-only">Duplicar {{ $proyecto->name }}</span>
            <i class="ri-file-copy-line text-base"></i>
        </button>
    @endcan

    @can('delete', $proyecto)
        <button type="button" wire:click="confirmarEliminacion({{ $proyecto->id }})" title="Eliminar"
            class="{{ $boton }} hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400">
            <span class="sr-only">Eliminar {{ $proyecto->name }}</span>
            <i class="ri-delete-bin-line text-base"></i>
        </button>
    @endcan
</div>
