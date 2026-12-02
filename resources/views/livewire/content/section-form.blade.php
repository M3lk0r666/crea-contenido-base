{{--
    Nueva / editar sección. Editorial Sand (fase 6.5.4), como el modal de proyecto.
    Sin selectores de WireUI dentro del modal: el estado va en ui-segmentado.
    Mismos campos, valores iniciales, validaciones y eventos.
--}}
@php
    $puntos = ['activa' => 'bg-ui-success', 'preparacion' => 'bg-ui-warning'];
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="2xl"
        :titulo="$sectionId ? 'Editar sección' : 'Nueva sección'"
        subtitulo="Cada sección es un botón del menú del documento, como «Zoom Phone» o «Uso de teléfonos».">

        <div class="space-y-8">
            <x-studio.seccion letra="A" titulo="La sección" descripcion="Lo que verá el cliente en el menú y al entrar.">
                <x-studio.campo etiqueta="Nombre" modelo="name" requerido placeholder="Ej. Zoom Phone"
                    ayuda="Es el botón que verá el cliente en el menú del documento." />

                <x-studio.campo etiqueta="Descripción" modelo="description"
                    placeholder="Ej. Administración diaria del portal de Zoom"
                    ayuda="Se muestra bajo el buscador, en el inicio de la sección." />
            </x-studio.seccion>

            <x-studio.seccion letra="B" titulo="En el documento" descripcion="Cómo aparece y cómo se enlaza.">
                <x-studio.campo etiqueta="Estado" modelo="status"
                    ayuda="«En preparación» se muestra al cliente con esa leyenda junto al nombre.">
                    <div class="ui-segmentado grid h-ui-control w-full grid-cols-2" role="radiogroup" aria-label="Estado de la sección">
                        @foreach ($estados as $estado)
                            <button type="button" role="radio" aria-checked="{{ $status === $estado['id'] ? 'true' : 'false' }}"
                                wire:click="$set('status', '{{ $estado['id'] }}')"
                                class="flex h-full min-w-0 items-center justify-center gap-1.5 text-ui-label-lg">
                                <span class="h-1.5 w-1.5 flex-none rounded-full {{ $puntos[$estado['id']] ?? 'bg-ui-on-surface-muted' }}" aria-hidden="true"></span>
                                <span class="truncate">{{ $estado['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </x-studio.campo>

                <x-studio.campo etiqueta="Ejemplo del buscador" modelo="search_placeholder" icono="ri-search-line"
                    placeholder="Ej. dar de alta usuario, cambiar extensión…"
                    ayuda="El texto gris que aparece dentro del campo de búsqueda." />

                <x-studio.campo etiqueta="Identificador" modelo="slug" prefijo="#"
                    placeholder="Se genera a partir del nombre"
                    ayuda="Se usa en los enlaces internos: #identificador/pagina." />
            </x-studio.seccion>
        </div>

        <x-slot name="pie">
            <p class="ui-error mr-auto" role="status">
                @if ($errors->any())
                    <i class="ri-error-warning-line" aria-hidden="true"></i> Revisa lo marcado en rojo.
                @endif
            </p>
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-check-line" cargando="guardar"
                :etiqueta="$sectionId ? 'Guardar cambios' : 'Crear sección'"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar" />
        </x-slot>
    </x-studio.modal>
</div>
