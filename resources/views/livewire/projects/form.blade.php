{{--
    Alta y edición de un proyecto. Estilo «Creador Studio», el mismo marco
    y los mismos campos que el modal de clientes.

    Pide bastante dato, así que va en pestañas. Se cambian en el navegador,
    sin ir al servidor: no se pierde nada de lo escrito al moverse entre ellas.
    Al guardar con errores, el componente avisa a qué pestaña saltar.

    Sin selectores de WireUI dentro del modal (se quedaban vacíos y pedían
    dos clics, ver REDISENO-RESTRICCIONES.md): tarjetas, botones y casillas.
--}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 disabled:bg-slate-50 disabled:text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:disabled:bg-slate-800';
    $tarjetaOpcion = 'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500';
    $tarjetaElegida = 'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-500/10';
    $tarjetaLibre = 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600';
@endphp
<div>
    <x-studio.modal wire:model="abierto"
        :titulo="$projectId ? 'Editar proyecto' : 'Nuevo proyecto'"
        :subtitulo="$projectId
            ? 'Los cambios se ven en la siguiente construcción del documento.'
            : 'Cada proyecto es un documento que se escribe, se construye y se entrega al cliente.'">

        <div x-data="{ pestana: 'documento' }" x-on:ir-a-pestana.window="pestana = $event.detail.pestana">

            {{--
                Pestañas. El punto rojo aparece donde hay algo que revisar.

                Van fijas al borde superior: el cuerpo del modal es lo que se
                desplaza, y en una pantalla chica unas pestañas que se van con
                el scroll dejan a la persona sin saber dónde está ni cómo
                cambiar de apartado. El pie con «Guardar» ya está fijo por el
                propio modal, así que con esto los dos extremos se quedan
                quietos y solo se mueven los campos.

                Sin márgenes negativos a propósito: el relleno superior se sacó
                del contenedor que se desplaza (ver studio/modal), así que la
                barra se fija a ras y nada se ve pasar por encima. Además, una
                clase que el proyecto no usaba todavía no estaría compilada en
                el CSS y no haría nada.
            --}}
            <div class="sticky top-0 z-10 mb-6 bg-white dark:bg-slate-900">
            <nav class="sin-barra flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800" role="tablist">
                @foreach ($pestanas as $id => $pestana)
                    @php($conError = $errors->hasAny($pestana['campos']))
                    <button type="button" role="tab" x-on:click="pestana = '{{ $id }}'"
                        x-bind:aria-selected="pestana === '{{ $id }}'"
                        x-bind:class="pestana === '{{ $id }}'
                            ? 'border-indigo-600 text-indigo-700 dark:border-indigo-400 dark:text-indigo-300'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100'"
                        class="-mb-px flex flex-none items-center gap-2 whitespace-nowrap border-b-2 px-3 py-2.5 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <i class="{{ $pestana['icono'] }} text-base"></i>
                        {{ $pestana['nombre'] }}
                        @if ($conError)
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500" title="Hay algo que revisar aquí"></span>
                        @elseif ($id === 'variables' && count($variables))
                            <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-100 px-1.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ count($variables) }}</span>
                        @endif
                    </button>
                @endforeach
            </nav>
            </div>

            {{-- Altura mínima pareja: el modal no brinca al cambiar de pestaña --}}
            <div class="min-h-[24rem]">

                {{-- A · Documento --}}
                <div x-show="pestana === 'documento'" class="space-y-6">
                    <x-studio.seccion letra="A" titulo="El documento">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-studio.campo etiqueta="Cliente" modelo="client_id" requerido>
                                <select wire:model="client_id" @disabled($clienteFijo) class="{{ $control }} h-11 pl-3.5 pr-9 @error('client_id') !border-red-500 @enderror">
                                    <option value="">Selecciona el cliente</option>
                                    @foreach ($clientes as $cliente)
                                        <option value="{{ $cliente['id'] }}">{{ $cliente['name'] }}</option>
                                    @endforeach
                                </select>
                            </x-studio.campo>

                            <x-studio.campo etiqueta="Versión" modelo="version" requerido icono="ri-git-branch-line" placeholder="1.0" />

                            <x-studio.campo etiqueta="Nombre del documento" modelo="name" requerido class="sm:col-span-2"
                                placeholder="Ej. Guía de Administración de Telefonía" />

                            <x-studio.campo etiqueta="Subtítulo" modelo="subtitle" class="sm:col-span-2"
                                placeholder="Ej. UACM · Sede GaDi · Implementado por Netjer Networks"
                                ayuda="Aparece junto al título en el documento entregado." />
                        </div>

                        {{-- Tipo: tarjetas con su descripción --}}
                        <x-studio.campo etiqueta="Tipo de documento" modelo="type">
                            <div class="grid gap-2 sm:grid-cols-2" role="radiogroup">
                                @foreach ($tipos as $tipo)
                                    <label wire:key="tipo-{{ $tipo['id'] }}" @class([$tarjetaOpcion, $type === $tipo['id'] ? $tarjetaElegida : $tarjetaLibre])>
                                        <input type="radio" wire:model.live="type" value="{{ $tipo['id'] }}" class="mt-0.5 h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="min-w-0">
                                            <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $tipo['name'] }}</span>
                                            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $tipo['description'] ?? '' }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </x-studio.campo>

                        {{-- Estado: botones segmentados, como en clientes --}}
                        <x-studio.campo etiqueta="Estado" modelo="status">
                            <div class="grid h-11 grid-cols-3 gap-1 rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800" role="radiogroup">
                                @php($puntos = ['en_edicion' => 'bg-amber-500', 'listo' => 'bg-blue-500', 'entregado' => 'bg-green-600'])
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

                        <x-studio.campo etiqueta="Descripción interna" modelo="description"
                            ayuda="Para qué es este documento. No se muestra al cliente.">
                            <textarea wire:model="description" rows="2" placeholder="Ej. Guía para el equipo de soporte de la sede GaDi."
                                class="{{ $control }} px-3.5 py-2.5"></textarea>
                        </x-studio.campo>
                    </x-studio.seccion>
                </div>

                {{-- Equipo --}}
                <div x-show="pestana === 'equipo'" x-cloak class="space-y-6">
                    <x-studio.seccion letra="A" titulo="Quién lo trabaja">
                        <x-studio.campo etiqueta="Creadores asignados" modelo="creadores"
                            ayuda="Solo ellos (y los administradores, siempre) pueden ver y editar este proyecto.">
                            <div class="max-h-48 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                                @forelse ($usuarios as $usuario)
                                    <label wire:key="creador-{{ $usuario['id'] }}" class="flex cursor-pointer items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                        <input type="checkbox" wire:model="creadores" value="{{ $usuario['id'] }}"
                                            class="h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="min-w-0">
                                            <span class="block truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $usuario['name'] }}</span>
                                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $usuario['description'] }}</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="px-3.5 py-6 text-center text-xs text-slate-500">No hay usuarios para asignar.</p>
                                @endforelse
                            </div>
                        </x-studio.campo>
                    </x-studio.seccion>

                    {{--
                        Solo en el alta: a un proyecto que ya existe no se le
                        siembra nada, y ofrecerlo al editar solo confundiría.
                    --}}
                    @if (! $projectId && $plantilla->disponible())
                        <x-studio.seccion letra="B" titulo="Cómo empezar"
                            descripcion="Un proyecto vacío no dice por dónde entrar. Con el ejemplo puesto, escribir es duplicar y editar.">
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800/60">
                                <input type="checkbox" wire:model="conEjemplo"
                                    class="mt-0.5 h-4 w-4 flex-none rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">Empezar con contenido de ejemplo</span>
                                    <span class="mt-1 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $plantilla->descripcion() }}</span>
                                    <span class="mt-1.5 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        Desmárcala si el contenido va a llegar de otro lado: una importación desde Word o un proyecto que vas a duplicar.
                                    </span>
                                </span>
                            </label>
                        </x-studio.seccion>
                    @endif
                </div>

                {{-- Apariencia --}}
                <div x-show="pestana === 'apariencia'" x-cloak class="space-y-5">
                    <x-studio.seccion letra="A" titulo="Estilo del documento"
                        descripcion="Cómo se ve y cómo se navega: cada estilo trae su forma, su paleta y sus iconos. Se elige según para qué sirve el manual.">
                        <x-selector-estilo :estilos="$estilos" wire:model.live="design"
                            :ver-con-mi-contenido="$vistaPrevia"
                            vacio="Usar el predeterminado"
                            ayuda="Se elige por para qué sirve este documento, no por de quién es: del mismo cliente puede haber una guía rápida y un manual que se vean distinto. Los colores son parte del estilo." />
                    </x-studio.seccion>

                    @if ($estiloElegido->usaLaTipografiaDelTema())
                        <x-studio.seccion letra="B" titulo="Tipografía"
                            descripcion="Lo único elegible del aspecto. Es una decisión de lectura, no de marca.">
                            <x-studio.campo etiqueta="Letra del documento" modelo="font_stack"
                                ayuda="Déjalo en blanco para usar la que trae el estilo.">
                                <select wire:model="font_stack"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                    <option value="">Heredar la del cliente</option>
                                    @foreach ($tipografias as $id => $datos)
                                        <option value="{{ $id }}">{{ $datos['etiqueta'] }}</option>
                                    @endforeach
                                </select>
                            </x-studio.campo>
                        </x-studio.seccion>
                    @else
                        <div class="flex gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[13px] text-slate-600 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-300">
                            <i class="ri-font-size text-lg leading-5 text-slate-400"></i>
                            <p>
                                «{{ $estiloElegido->nombre }}» trae su propia tipografía incrustada,
                                así que no hay nada que elegir aquí: la letra es parte de su diseño.
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Variables --}}
                <div x-show="pestana === 'variables'" x-cloak>
                    <x-studio.seccion letra="A" titulo="Variables del documento">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <p class="max-w-md text-[13px] text-slate-500 dark:text-slate-400">
                                Datos que cambian entre documentos. En el contenido se escriben
                                <code class="rounded bg-slate-100 px-1 font-mono text-xs text-slate-700 dark:bg-slate-800 dark:text-slate-300">&#123;&#123;sede&#125;&#125;</code>
                                y al construir se cambian por su valor.
                            </p>
                            <div class="flex flex-none items-center gap-2">
                                @if ($projectId)
                                    <button type="button" wire:click="detectarVariables"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-[13px] font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                                        <i class="ri-search-eye-line"></i> Detectar en el contenido
                                    </button>
                                @endif
                                <button type="button" wire:click="agregarVariable"
                                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[13px] font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                    <i class="ri-add-line"></i> Agregar
                                </button>
                            </div>
                        </div>

                        @if (count($variables))
                            <div class="flex gap-2 px-1 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <span class="w-2/5">Nombre</span>
                                <span class="flex-1">Valor</span>
                                <span class="w-9"></span>
                            </div>
                        @endif

                        {{-- Con tope: cuarenta variables no pueden estirar el modal --}}
                        <div class="max-h-72 space-y-2 overflow-y-auto">
                            @forelse ($variables as $i => $variable)
                                <div class="flex items-start gap-2" wire:key="var-{{ $i }}">
                                    <div class="w-2/5">
                                        <input type="text" wire:model="variables.{{ $i }}.nombre" placeholder="sede"
                                            class="{{ $control }} h-10 px-3 font-mono @error("variables.{$i}.nombre") border-red-500 @enderror">
                                        @error("variables.{$i}.nombre")
                                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="flex-1">
                                        <input type="text" wire:model="variables.{{ $i }}.valor" placeholder="Centro Histórico"
                                            class="{{ $control }} h-10 px-3 @error("variables.{$i}.valor") border-red-500 @enderror">
                                        @error("variables.{$i}.valor")
                                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <button type="button" wire:click="quitarVariable({{ $i }})" title="Quitar"
                                        class="flex h-10 w-9 flex-none items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600 dark:text-slate-400 dark:hover:bg-red-500/10 dark:hover:text-red-400">
                                        <span class="sr-only">Quitar variable</span>
                                        <i class="ri-close-line text-lg"></i>
                                    </button>
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-slate-300 px-3 py-10 text-center text-[13px] text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                    Sin variables. Útiles cuando la misma guía sirve para otra sede.
                                </p>
                            @endforelse
                        </div>
                    </x-studio.seccion>
                </div>

                {{-- Entrega --}}
                <div x-show="pestana === 'entrega'" x-cloak class="space-y-6">
                    <x-studio.seccion letra="A" titulo="Cómo se entrega"
                        descripcion="La forma habitual de entrega. El PDF y el contenido en Markdown se piden al construir, sin tocar esto.">
                        <x-studio.campo etiqueta="Formato" modelo="output_mode">
                            <div class="grid gap-2 sm:grid-cols-2" role="radiogroup">
                                @foreach ($modos as $modo)
                                    <label wire:key="modo-{{ $modo['id'] }}" @class([$tarjetaOpcion, $output_mode === $modo['id'] ? $tarjetaElegida : $tarjetaLibre])>
                                        <input type="radio" wire:model.live="output_mode" value="{{ $modo['id'] }}" class="mt-0.5 h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="min-w-0">
                                            <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $modo['name'] }}</span>
                                            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $modo['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </x-studio.campo>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-studio.campo etiqueta="Nombre del archivo" modelo="output_filename" icono="ri-file-code-line"
                                placeholder="Se genera a partir del nombre"
                                ayuda="Así se llama lo que recibe el cliente. Ej. Guia-Telefonia-UACM.html" />

                            <x-studio.campo etiqueta="Identificador (slug)" modelo="slug" prefijo="…/"
                                placeholder="se-genera-del-nombre"
                                ayuda="Único dentro del cliente. Solo letras, números y guiones." />
                        </div>
                    </x-studio.seccion>
                </div>
            </div>
        </div>

        <x-slot name="pie">
            <p class="mr-auto text-[13px] text-red-600 dark:text-red-400">
                @if ($errors->any())
                    <i class="ri-error-warning-line"></i> Revisa lo marcado con un punto rojo.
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
                {{ $projectId ? 'Guardar cambios' : 'Guardar proyecto' }}
            </button>
        </x-slot>
    </x-studio.modal>
</div>
