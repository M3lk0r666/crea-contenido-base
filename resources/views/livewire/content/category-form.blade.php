{{-- Nueva / editar categoría. Editorial Sand (fase 6.5.4), como el modal de sección. Mismos campos y eventos. --}}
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
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-check-line" cargando="guardar"
                :etiqueta="$categoryId ? 'Guardar cambios' : 'Crear categoría'"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar" />
        </x-slot>
    </x-studio.modal>
</div>
