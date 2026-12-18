{{--
    Alta y edición de un proyecto. Editorial Sand (fase 6.5.3): el mismo
    marco que el modal de clientes, pestañas ui-pestanas y controles
    ui-control / ui-check dentro de x-studio.campo. Campos, valores
    iniciales, validaciones y enlaces con Livewire, sin cambios.

    Pide bastante dato, así que va en pestañas. Se cambian en el navegador,
    sin ir al servidor: no se pierde nada de lo escrito al moverse entre ellas.
    Al guardar con errores, el componente avisa a qué pestaña saltar.

    Sin selectores de WireUI dentro del modal (se quedaban vacíos y pedían
    dos clics, ver REDISENO-RESTRICCIONES.md): tarjetas, botones y casillas.
--}}
@php
    // Tarjeta de opción (tipo de documento, formato de entrega): la elegida en primary-soft.
    $tarjetaOpcion = 'flex cursor-pointer items-start gap-3 rounded-ui border p-3 transition-colors duration-ui-state has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary';
    $tarjetaElegida = 'border-ui-primary bg-ui-primary-soft';
    $tarjetaLibre = 'border-ui-border bg-ui-surface hover:border-ui-border-strong';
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
            <div class="sticky top-0 z-10 mb-6 bg-ui-surface">
            <nav class="ui-pestanas" role="tablist">
                @foreach ($pestanas as $id => $pestana)
                    @php($conError = $errors->hasAny($pestana['campos']))
                    <button type="button" role="tab" x-on:click="pestana = '{{ $id }}'"
                        x-bind:aria-selected="pestana === '{{ $id }}'">
                        <i class="{{ $pestana['icono'] }}" aria-hidden="true"></i>
                        {{ $pestana['nombre'] }}
                        @if ($conError)
                            <span class="h-1.5 w-1.5 rounded-full bg-ui-error" data-tip="Hay algo que revisar aquí" role="img" aria-label="Hay algo que revisar aquí"></span>
                            <span class="sr-only">(hay algo que revisar)</span>
                        @elseif ($id === 'variables' && count($variables))
                            <span class="ui-insignia tabular-nums">{{ count($variables) }}</span>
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
                            <x-studio.campo etiqueta="Cliente" modelo="client_id" id="campo-proyecto-cliente" requerido>
                                <select id="campo-proyecto-cliente" wire:model="client_id" @disabled($clienteFijo) @error('client_id') aria-invalid="true" @enderror class="ui-control">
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
                                        <input type="radio" wire:model.live="type" value="{{ $tipo['id'] }}" class="ui-check mt-0.5">
                                        <span class="min-w-0">
                                            <span class="block text-ui-label-lg text-ui-on-surface">{{ $tipo['name'] }}</span>
                                            <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $tipo['description'] ?? '' }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </x-studio.campo>

                        {{-- Estado: control segmentado a todo lo ancho, como en clientes --}}
                        <x-studio.campo etiqueta="Estado" modelo="status">
                            <div class="ui-segmentado grid h-ui-control w-full grid-cols-3" role="radiogroup" aria-label="Estado del proyecto">
                                @php($puntos = ['en_edicion' => 'bg-ui-warning', 'listo' => 'bg-ui-info', 'entregado' => 'bg-ui-success'])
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

                        <x-studio.campo etiqueta="Descripción interna" modelo="description"
                            ayuda="Para qué es este documento. No se muestra al cliente.">
                            <textarea wire:model="description" rows="2" placeholder="Ej. Guía para el equipo de soporte de la sede GaDi."
                                @error('description') aria-invalid="true" @enderror
                                class="ui-control"></textarea>
                        </x-studio.campo>
                    </x-studio.seccion>
                </div>

                {{-- Equipo --}}
                <div x-show="pestana === 'equipo'" x-cloak class="space-y-6">
                    <x-studio.seccion letra="A" titulo="Quién lo trabaja">
                        <x-studio.campo etiqueta="Creadores asignados" modelo="creadores"
                            ayuda="Solo ellos (y los administradores, siempre) pueden ver y editar este proyecto.">
                            <div class="barra-discreta max-h-48 divide-y divide-ui-border overflow-y-auto rounded-ui border border-ui-border">
                                @forelse ($usuarios as $usuario)
                                    <label wire:key="creador-{{ $usuario['id'] }}" class="flex cursor-pointer items-center gap-3 px-3.5 py-2.5 transition-colors duration-ui-state hover:bg-ui-surface-secondary">
                                        <input type="checkbox" wire:model="creadores" value="{{ $usuario['id'] }}" class="ui-check">
                                        <span class="min-w-0">
                                            <span class="block truncate text-ui-label-lg text-ui-on-surface">{{ $usuario['name'] }}</span>
                                            <span class="block truncate text-ui-body-sm text-ui-on-surface-muted">{{ $usuario['description'] }}</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="ui-vacio py-6">No hay usuarios para asignar.</p>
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
                            <label class="flex cursor-pointer items-start gap-3 rounded-ui border border-ui-border p-4 transition-colors duration-ui-state hover:bg-ui-surface-secondary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary">
                                <input type="checkbox" wire:model="conEjemplo" class="ui-check mt-0.5 flex-none">
                                <span class="min-w-0">
                                    <span class="block text-ui-label-lg text-ui-on-surface">Empezar con contenido de ejemplo</span>
                                    <span class="mt-1 block text-ui-body-sm text-ui-on-surface-muted">{{ $plantilla->descripcion() }}</span>
                                    <span class="mt-1.5 block text-ui-body-sm text-ui-on-surface-muted">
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
                            <x-studio.campo etiqueta="Letra del documento" modelo="font_stack" id="campo-proyecto-letra"
                                ayuda="Déjalo en blanco para usar la que trae el estilo.">
                                <select id="campo-proyecto-letra" wire:model="font_stack" class="ui-control">
                                    <option value="">Heredar la del cliente</option>
                                    @foreach ($tipografias as $id => $datos)
                                        <option value="{{ $id }}">{{ $datos['etiqueta'] }}</option>
                                    @endforeach
                                </select>
                            </x-studio.campo>
                        </x-studio.seccion>
                    @else
                        <div class="ui-aviso">
                            <i class="ri-font-size" aria-hidden="true"></i>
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
                            <p class="max-w-md text-ui-body-sm text-ui-on-surface-muted">
                                Datos que cambian entre documentos. En el contenido se escriben
                                <code class="rounded-ui-xs bg-ui-surface-secondary px-1 font-ui-mono text-ui-mono-sm text-ui-on-surface">&#123;&#123;sede&#125;&#125;</code>
                                y al construir se cambian por su valor.
                            </p>
                            <div class="flex flex-none items-center gap-2">
                                @if ($projectId)
                                    <x-button type="button" variante="terciario" icono="ri-search-eye-line" etiqueta="Detectar en el contenido"
                                        cargando="detectarVariables" wire:click="detectarVariables" />
                                @endif
                                <x-button type="button" variante="secundario" icono="ri-add-line" etiqueta="Agregar"
                                    wire:click="agregarVariable" />
                            </div>
                        </div>

                        @if (count($variables))
                            <div class="flex gap-2 px-1 text-ui-label-md text-ui-on-surface-muted">
                                <span class="w-2/5">Nombre</span>
                                <span class="flex-1">Valor</span>
                                <span class="w-9"></span>
                            </div>
                        @endif

                        {{-- Con tope: cuarenta variables no pueden estirar el modal --}}
                        <div class="barra-discreta max-h-72 space-y-2 overflow-y-auto">
                            @forelse ($variables as $i => $variable)
                                <div class="flex items-start gap-2" wire:key="var-{{ $i }}">
                                    <div class="w-2/5">
                                        <input type="text" wire:model="variables.{{ $i }}.nombre" placeholder="sede" aria-label="Nombre de la variable"
                                            @error("variables.{$i}.nombre") aria-invalid="true" @enderror
                                            class="ui-control font-ui-mono">
                                        @error("variables.{$i}.nombre")
                                            <p class="ui-error mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="flex-1">
                                        <input type="text" wire:model="variables.{{ $i }}.valor" placeholder="Centro Histórico" aria-label="Valor de la variable"
                                            @error("variables.{$i}.valor") aria-invalid="true" @enderror
                                            class="ui-control">
                                        @error("variables.{$i}.valor")
                                            <p class="ui-error mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <button type="button" wire:click="quitarVariable({{ $i }})" data-tip="Quitar"
                                        class="ui-accion ui-accion-peligro mt-0.5 flex-none">
                                        <span class="sr-only">Quitar variable</span>
                                        <i class="ri-close-line" aria-hidden="true"></i>
                                    </button>
                                </div>
                            @empty
                                <p class="ui-vacio rounded-ui border border-dashed border-ui-border-strong bg-ui-background">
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
                                        <input type="radio" wire:model.live="output_mode" value="{{ $modo['id'] }}" class="ui-check mt-0.5">
                                        <span class="min-w-0">
                                            <span class="block text-ui-label-lg text-ui-on-surface">{{ $modo['name'] }}</span>
                                            <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $modo['description'] }}</span>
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
            <p class="ui-error mr-auto" role="status">
                @if ($errors->any())
                    <i class="ri-error-warning-line" aria-hidden="true"></i> Revisa lo marcado con un punto rojo.
                @endif
            </p>
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-check-line" cargando="guardar"
                :etiqueta="$projectId ? 'Guardar cambios' : 'Guardar proyecto'"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar" />
        </x-slot>
    </x-studio.modal>
</div>
