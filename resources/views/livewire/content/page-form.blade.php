{{--
    Nueva página / datos de la página (diseño «Creador Studio», como el modal de proyecto).
    Sin selectores de WireUI dentro del modal: categoría con select nativo y
    estado con botones segmentados (ver REDISENO-RESTRICCIONES.md).
--}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $puntos = ['borrador' => 'bg-amber-500', 'publicada' => 'bg-green-600'];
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
                            class="{{ $control }} h-11 pl-3.5 pr-9 disabled:bg-slate-50 disabled:text-slate-500 dark:disabled:bg-slate-800 @error('category_id') !border-red-500 @enderror">
                            <option value="">Sin categoría</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria['id'] }}">{{ $categoria['name'] }}</option>
                            @endforeach
                        </select>
                    </x-studio.campo>

                    <x-studio.campo etiqueta="Estado" modelo="status">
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
                </div>
            </x-studio.seccion>

            <x-studio.seccion letra="B" titulo="Para encontrarla" descripcion="El buscador del documento y la ruta dentro del portal.">
                <x-studio.campo etiqueta="Etiquetas de búsqueda" modelo="tags">
                    <div class="relative">
                        <i class="ri-price-tag-3-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" wire:model.live.debounce.300ms="tags" placeholder="alta, nuevo usuario, invitar, licencia"
                            class="{{ $control }} h-11 pl-10 pr-3.5 @error('tags') !border-red-500 @enderror">
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Palabras con las que alguien buscaría esto. Separadas por coma.</p>
                    @if ($etiquetasUsadas)
                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            <span class="text-xs text-slate-500 dark:text-slate-400">Ya se usan:</span>
                            @foreach ($etiquetasUsadas as $sugerida)
                                <button type="button" wire:click="agregarEtiqueta(@js($sugerida))"
                                    class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs text-slate-600 transition-colors hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-indigo-500/60 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                    <i class="ri-add-line"></i>{{ $sugerida }}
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
                                'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500',
                                'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-500/10' => $template_id === $plantilla->id,
                                'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600' => $template_id !== $plantilla->id,
                            ])>
                                <input type="radio" value="{{ $plantilla->id }}" wire:model.live="template_id"
                                    class="mt-0.5 h-4 w-4 flex-none border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $plantilla->name }}</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $plantilla->description }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </x-studio.seccion>
            @endif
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
                {{ $pageId ? 'Guardar cambios' : 'Crear página' }}
            </button>
        </x-slot>
    </x-studio.modal>
</div>
