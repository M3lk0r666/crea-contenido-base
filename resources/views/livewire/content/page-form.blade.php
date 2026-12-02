{{--
    Nueva página / datos de la página. Editorial Sand (fase 6.5.4), como el modal de proyecto.
    Sin selectores de WireUI dentro del modal: categoría con select nativo y
    estado con ui-segmentado (ver REDISENO-RESTRICCIONES.md).
    Se comparte con el editor («Datos» en la barra del editor): el cambio es solo de aspecto.
--}}
@php
    $puntos = ['borrador' => 'bg-ui-warning', 'publicada' => 'bg-ui-success'];
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="3xl"
        :titulo="$pageId ? 'Datos de la página' : 'Nueva página'"
        :subtitulo="$pageId
            ? 'Cómo se llama, dónde va y con qué palabras se encuentra. El texto se escribe en el editor.'
            : 'Cada página explica una tarea. Después de crearla se escribe su contenido.'">

        <div class="space-y-8">
            <x-studio.seccion letra="A" titulo="La página" descripcion="Lo que lee el cliente en el menú y al abrirla.">
                <x-studio.campo etiqueta="Título" modelo="title" requerido placeholder="Ej. Dar de alta un usuario"
                    ayuda="Empieza con un verbo: lo que el administrador quiere hacer." />

                <x-studio.campo etiqueta="Resumen" modelo="summary" placeholder="Para qué sirve, en una línea"
                    ayuda="Aparece en la tarjeta de inicio y en los resultados de búsqueda." />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-studio.campo etiqueta="Categoría" modelo="category_id">
                        <select wire:model="category_id" @disabled(! $categorias)
                            @error('category_id') aria-invalid="true" @enderror class="ui-control">
                            <option value="">Sin categoría</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria['id'] }}">{{ $categoria['name'] }}</option>
                            @endforeach
                        </select>
                    </x-studio.campo>

                    <x-studio.campo etiqueta="Estado" modelo="status">
                        <div class="ui-segmentado grid h-ui-control w-full grid-cols-2" role="radiogroup" aria-label="Estado de la página">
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
                </div>
            </x-studio.seccion>

            <x-studio.seccion letra="B" titulo="Para encontrarla" descripcion="El buscador del documento y la ruta dentro del portal.">
                <x-studio.campo etiqueta="Etiquetas de búsqueda" modelo="tags">
                    <div class="relative">
                        <i class="ri-price-tag-3-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                        <input type="text" wire:model.live.debounce.300ms="tags" placeholder="alta, nuevo usuario, invitar, licencia"
                            @error('tags') aria-invalid="true" @enderror
                            class="ui-control ui-control-con-icono">
                    </div>
                    <p class="ui-ayuda mt-1.5">Palabras con las que alguien buscaría esto. Separadas por coma.</p>
                    @if ($etiquetasUsadas)
                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            <span class="text-ui-label-sm uppercase text-ui-on-surface-muted">Ya se usan:</span>
                            @foreach ($etiquetasUsadas as $sugerida)
                                <button type="button" wire:click="agregarEtiqueta(@js($sugerida))"
                                    class="inline-flex items-center gap-1 rounded-full border border-ui-border bg-ui-surface-secondary px-2 py-0.5 text-ui-label-md text-ui-on-surface-secondary transition-colors duration-ui-state hover:border-ui-primary hover:bg-ui-primary-soft hover:text-ui-on-primary-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                                    <i class="ri-add-line" aria-hidden="true"></i>{{ $sugerida }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </x-studio.campo>

                <x-studio.campo etiqueta="Ruta en el portal" modelo="portal_path" icono="ri-route-line"
                    placeholder="Ej. Administración de telefonía > Usuarios y salas"
                    ayuda="Separa los menús con >. Se muestra como la ruta a seguir." />

                <x-studio.campo etiqueta="Identificador" modelo="slug" prefijo="#"
                    placeholder="Se genera del título"
                    ayuda="Se usa en los enlaces internos: #seccion/identificador." />
            </x-studio.seccion>

            @if ($plantillas->isNotEmpty())
                <x-studio.seccion letra="C" titulo="Empezar con" descripcion="El contenido arranca con estos apartados puestos. Se puede cambiar después.">
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($plantillas as $plantilla)
                            <label wire:key="plantilla-{{ $plantilla->id }}" @class([
                                'flex cursor-pointer items-start gap-3 rounded-ui border p-3 transition-colors duration-ui-state has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary',
                                'border-ui-primary bg-ui-primary-soft' => $template_id === $plantilla->id,
                                'border-ui-border bg-ui-surface hover:border-ui-border-strong' => $template_id !== $plantilla->id,
                            ])>
                                <input type="radio" value="{{ $plantilla->id }}" wire:model.live="template_id" class="ui-check mt-0.5 flex-none">
                                <span class="min-w-0">
                                    <span class="block text-ui-label-lg text-ui-on-surface">{{ $plantilla->name }}</span>
                                    <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $plantilla->description }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </x-studio.seccion>
            @endif
        </div>

        <x-slot name="pie">
            <p class="ui-error mr-auto" role="status">
                @if ($errors->any())
                    <i class="ri-error-warning-line" aria-hidden="true"></i> Revisa lo marcado en rojo.
                @endif
            </p>
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-check-line" cargando="guardar"
                :etiqueta="$pageId ? 'Guardar cambios' : 'Crear página'"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar" />
        </x-slot>
    </x-studio.modal>
</div>
