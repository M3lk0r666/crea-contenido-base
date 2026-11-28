{{-- Botones «fantasma» del DESIGN.md: discretos hasta pasar el ratón --}}
@php
    $boton = 'flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400';
@endphp
<div class="flex items-center justify-end gap-1">
    <a href="{{ route('admin.clients.show', $cliente->getRouteKey()) }}" title="Ver proyectos"
        class="{{ $boton }} hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-slate-100">
        <span class="sr-only">Ver {{ $cliente->name }}</span>
        <i class="ri-eye-line text-base"></i>
    </a>

    @can('update', $cliente)
        <button type="button" x-on:click="$dispatch('cliente-editar', { id: {{ $cliente->id }} })" title="Editar"
            class="{{ $boton }} hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-slate-100">
            <span class="sr-only">Editar {{ $cliente->name }}</span>
            <i class="ri-pencil-line text-base"></i>
        </button>
    @endcan

    @can('delete', $cliente)
        <button type="button" wire:click="confirmarEliminacion({{ $cliente->id }})" title="Eliminar"
            class="{{ $boton }} hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400">
            <span class="sr-only">Eliminar {{ $cliente->name }}</span>
            <i class="ri-delete-bin-line text-base"></i>
        </button>
    @endcan
</div>
