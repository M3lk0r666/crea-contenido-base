{{-- Nueva / editar categoría (diseño «Creador Studio», como el modal de sección). --}}
<div>
    <x-studio.modal wire:model="abierto" ancho="xl"
        :titulo="$categoryId ? 'Editar categoría' : 'Nueva categoría'"
        subtitulo="Agrupa páginas dentro de la sección. Es el encabezado del menú.">

        <div class="space-y-5">
            <x-studio.campo etiqueta="Nombre" modelo="name" requerido placeholder="Ej. Teléfonos y aprovisionamiento"
                ayuda="Así aparece como encabezado en el menú de la sección." />

            <x-studio.campo etiqueta="Identificador" modelo="slug" prefijo="#"
                placeholder="Se genera a partir del nombre" />
        </div>

        <x-slot name="pie">
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cancelar
            </button>
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                <i class="ri-check-line" wire:loading.remove wire:target="guardar"></i>
                {{ $categoryId ? 'Guardar cambios' : 'Crear categoría' }}
            </button>
        </x-slot>
    </x-studio.modal>
</div>
