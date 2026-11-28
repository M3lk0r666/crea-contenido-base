{{--
    Nueva / editar sección (diseño «Creador Studio», como el modal de proyecto).
    Sin selectores de WireUI dentro del modal: el estado va en botones segmentados.
--}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $puntos = ['activa' => 'bg-green-600', 'preparacion' => 'bg-amber-500'];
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
                    <div class="grid h-11 grid-cols-2 gap-1 rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800" role="radiogroup">
                        @foreach ($estados as $estado)
                            <button type="button" role="radio" aria-checked="{{ $status === $estado['id'] ? 'true' : 'false' }}"
                                wire:click="$set('status', '{{ $estado['id'] }}')"
                                @class([
                                    'flex min-w-0 items-center justify-center gap-1.5 rounded-md px-2 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-slate-100' => $status === $estado['id'],
                                    'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => $status !== $estado['id'],
                                ])>
                                <span class="h-1.5 w-1.5 flex-none rounded-full {{ $puntos[$estado['id']] ?? 'bg-slate-400' }}"></span>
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
            <p class="mr-auto text-[13px] text-red-600 dark:text-red-400">
                @if ($errors->any())
                    <i class="ri-error-warning-line"></i> Revisa lo marcado en rojo.
                @endif
            </p>
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cancelar
            </button>
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                <i class="ri-check-line" wire:loading.remove wire:target="guardar"></i>
                {{ $sectionId ? 'Guardar cambios' : 'Crear sección' }}
            </button>
        </x-slot>
    </x-studio.modal>
</div>
