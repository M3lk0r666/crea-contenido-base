{{--
    El panel.

    Todo lo que aparece aquí sale de la base de datos y está acotado a lo que
    la persona puede ver: un creador cuenta sus proyectos, no los de los demás.

    Editorial Sand (fase 6.5.1): solo tokens ui-* y los patrones de módulo de
    resources/css/app.css (ui-tarjeta, ui-insignia, ui-progreso…). No depende
    del puente de modo oscuro.
--}}
@php
    $porcentaje = fn (int $parte, int $total) => $total > 0 ? (int) round($parte * 100 / $total) : 0;

    // Insignia de cada estado (DESIGN_SYSTEM §2.4): el texto dice el estado,
    // el color y el punto solo lo refuerzan.
    $estados = [
        'en_edicion' => 'ui-insignia-aviso',
        'listo' => 'ui-insignia-info',
        'entregado' => 'ui-insignia-exito',
    ];

    $recientes = $resumen['recientes'];
    $conteo = $recientes->countBy(fn ($p) => $p->status->value);

    $paraEditar = $recientes->first(fn ($p) => auth()->user()->can('editContent', $p));

    $pendientes = $resumen['paginas']['borradores'];
@endphp

<x-admin-layout title="Panel" :breadcrumbs="[['name' => 'Panel']]">

    <div class="min-w-0 space-y-6">

        {{-- Saludo y lo que se hace más seguido --}}
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="space-y-1">
                <h1 class="font-ui-display text-ui-display-lg-mobile text-ui-on-background sm:text-ui-display-lg">
                    Hola, {{ auth()->user()->name }}
                </h1>
                <p class="max-w-2xl text-ui-body-md text-ui-on-surface-muted">
                    Aquí están tus clientes, sus documentos y lo que se ha entregado.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('create', App\Models\Client::class)
                    <x-button type="button" variante="secundario" icono="ri-building-2-line" etiqueta="Nuevo cliente"
                        x-on:click="$dispatch('cliente-crear')" />
                @endcan

                @can('create', App\Models\Project::class)
                    <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nuevo proyecto"
                        x-on:click="$dispatch('proyecto-crear')" />
                @endcan
            </div>
        </header>

        {{-- Las cuatro cifras --}}
        <section aria-label="Cifras" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                [
                    'Clientes', 'ri-building-2-line', $resumen['clientes']['total'], 'organizaciones',
                    $resumen['clientes']['nuevos'] ? '+'.$resumen['clientes']['nuevos'].' este mes' : null, 'ui-insignia-marca',
                    'Con documentos a su nombre.', route('admin.clients.index'),
                ],
                [
                    'Proyectos', 'ri-book-2-line', $resumen['proyectos']['total'], 'documentos',
                    $resumen['proyectos']['enEdicion'] ? $resumen['proyectos']['enEdicion'].' en edición' : null, 'ui-insignia-aviso',
                    'Manuales, guías y tutoriales.', route('admin.projects.index'),
                ],
                [
                    'Contenido', 'ri-article-line', $resumen['paginas']['total'], 'páginas',
                    $resumen['paginas']['borradores'] ? $resumen['paginas']['borradores'].' en borrador' : null, '',
                    'Procedimientos escritos.', null,
                ],
                [
                    'Construcciones', 'ri-archive-2-line', $resumen['construcciones']['total'], 'archivos',
                    $resumen['construcciones']['total'] ? $resumen['construcciones']['legible'].' en disco' : null, 'ui-insignia-info',
                    $resumen['construcciones']['ultima']
                        ? 'La última, '.$resumen['construcciones']['ultima']->diffForHumans().'.'
                        : 'Todavía no se construye nada.',
                    route('admin.builds.index'),
                ],
            ] as [$nombre, $icono, $valor, $unidad, $nota, $tonoNota, $pie, $enlace])
                <article class="ui-tarjeta relative flex flex-col justify-between gap-3 p-4 transition-colors duration-ui-state {{ $enlace ? 'hover:border-ui-border-strong' : '' }}">
                    {{-- Si no caben juntos, la insignia baja de renglón en vez de cortar el rótulo --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <span class="ui-icono-caja" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                            <span class="whitespace-nowrap text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $nombre }}</span>
                        </span>

                        @if ($nota)
                            <span class="ui-insignia {{ $tonoNota }} tabular-nums">{{ $nota }}</span>
                        @endif
                    </div>

                    <div>
                        <p class="flex items-baseline gap-2">
                            <span class="text-ui-headline-lg tabular-nums text-ui-on-surface">{{ number_format($valor) }}</span>
                            <span class="text-ui-body-sm text-ui-on-surface-muted">{{ $unidad }}</span>
                        </p>
                        <p class="mt-0.5 truncate text-ui-body-sm text-ui-on-surface-muted">{{ $pie }}</p>
                    </div>

                    @if ($enlace)
                        {{-- Toda la tarjeta es el enlace; el texto de arriba se sigue seleccionando. --}}
                        <a href="{{ $enlace }}" class="absolute inset-0 rounded-ui focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                            <span class="sr-only">Ver {{ strtolower($nombre) }}</span>
                        </a>
                    @endif
                </article>
            @endforeach
        </section>

        {{-- T-15 (7.0): en pantallas anchas (3xl, 2200 px) Avance y Proyectos recientes van lado
             a lado en vez de estirarse a todo lo ancho; debajo de 2200 px no cambia nada. --}}
        <div class="space-y-6 3xl:grid 3xl:grid-cols-12 3xl:items-start 3xl:gap-6 3xl:space-y-0">
        {{-- Avance --}}
        <section class="ui-tarjeta p-4 sm:p-5 3xl:col-span-5" aria-labelledby="titulo-avance">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <div class="flex items-center gap-3">
                    <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="ri-checkbox-circle-line"></i></span>
                    <div>
                        <h2 id="titulo-avance" class="text-ui-title-md text-ui-on-surface">Avance del contenido</h2>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Cuánto está listo y cuánto falta por cerrar.</p>
                    </div>
                </div>

                @if ($resumen['paginas']['total'])
                    @if ($pendientes)
                        <span class="ui-insignia ui-insignia-aviso self-start lg:self-auto">
                            <span class="ui-insignia-punto" aria-hidden="true"></span>
                            {{ $pendientes }} {{ $pendientes === 1 ? 'página por publicar' : 'páginas por publicar' }}
                        </span>
                    @else
                        <span class="ui-insignia ui-insignia-exito self-start lg:self-auto">
                            <span class="ui-insignia-punto" aria-hidden="true"></span>
                            Todo el contenido publicado
                        </span>
                    @endif
                @endif
            </div>

            {{-- Dos grupos: lo que se cuenta en páginas y lo que se cuenta en proyectos --}}
            <div class="mt-4 grid gap-4 xl:grid-cols-2 3xl:grid-cols-1">
                @foreach ([
                    ['Páginas', $resumen['paginas']['total'], 'páginas', [
                        ['Páginas publicadas', $resumen['paginas']['publicadas'], 'bg-ui-success', 'text-ui-success'],
                        ['Páginas en borrador', $resumen['paginas']['borradores'], 'bg-ui-warning', 'text-ui-warning'],
                    ]],
                    ['Proyectos', $resumen['proyectos']['total'], 'proyectos', [
                        ['Listos para entregar', $resumen['proyectos']['listos'], 'bg-ui-info', 'text-ui-info'],
                        ['Ya entregados', $resumen['proyectos']['entregados'], 'bg-ui-primary', 'text-ui-primary-text'],
                    ]],
                ] as [$grupo, $total, $unidad, $filas])
                    <div class="ui-tarjeta-interior p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $grupo }}</span>
                            <span class="font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted">{{ number_format($total) }} {{ $unidad }} en total</span>
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($filas as [$titulo, $parte, $barra, $color])
                                @php $pct = $porcentaje($parte, $total); @endphp
                                <div class="ui-tarjeta flex flex-col gap-2 p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-ui-label-md text-ui-on-surface-muted">{{ $titulo }}</span>
                                        <span class="text-ui-label-md tabular-nums {{ $color }}">{{ $pct }}%</span>
                                    </div>
                                    <p class="flex items-baseline gap-1.5">
                                        <span class="text-ui-headline-md tabular-nums text-ui-on-surface">{{ number_format($parte) }}</span>
                                        <span class="text-ui-body-sm tabular-nums text-ui-on-surface-muted">de {{ number_format($total) }} {{ $unidad }}</span>
                                    </p>
                                    <div class="ui-progreso" role="progressbar" aria-label="{{ $titulo }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
                                        <span class="{{ $barra }}" style="width: {{ $pct }}%"></span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Proyectos recientes --}}
        <section class="ui-tarjeta overflow-hidden 3xl:col-span-7" x-data="{ filtro: 'todos', texto: '' }" aria-labelledby="titulo-recientes">
            <div class="flex flex-col justify-between gap-3 border-b border-ui-border p-4 sm:p-5 xl:flex-row xl:items-center">
                <div class="flex min-w-0 flex-col gap-3 lg:flex-row lg:items-center lg:gap-4">
                    <div class="flex-none">
                        <h2 id="titulo-recientes" class="whitespace-nowrap text-ui-title-md text-ui-on-surface">Proyectos recientes</h2>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Los últimos que se tocaron.</p>
                    </div>

                    @if ($recientes->isNotEmpty())
                        <div class="sin-barra max-w-full overflow-x-auto">
                            <div class="ui-segmentado" role="group" aria-label="Filtrar por estado">
                                @foreach (array_merge(['todos' => 'Todos'], collect(App\Enums\ProjectStatus::cases())->mapWithKeys(fn ($e) => [$e->value => $e->label()])->all()) as $valor => $etiqueta)
                                    @php $cuantos = $valor === 'todos' ? $recientes->count() : ($conteo[$valor] ?? 0); @endphp
                                    <button type="button" x-on:click="filtro = '{{ $valor }}'"
                                        x-bind:aria-pressed="filtro === '{{ $valor }}'">
                                        {{ $etiqueta }} ({{ $cuantos }})
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if ($recientes->isNotEmpty())
                        <div class="relative w-full xl:w-64">
                            <i class="ri-filter-3-line pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
                            <input type="text" x-model="texto" placeholder="Filtrar por nombre o cliente…" aria-label="Filtrar por nombre o cliente"
                                class="ui-control ui-control-buscador ui-control-con-icono">
                        </div>
                    @endif
                    <a href="{{ route('admin.projects.index') }}" class="ui-enlace flex-none whitespace-nowrap">
                        Ver todos
                    </a>
                </div>
            </div>

            @if ($recientes->isEmpty())
                <p class="ui-vacio">
                    Todavía no hay proyectos.
                    @can('create', App\Models\Project::class)
                        <button type="button" x-on:click="$dispatch('proyecto-crear')" class="ui-enlace">
                            Crear el primero
                        </button>
                    @endcan
                </p>
            @else
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-ui-body-sm">
                        <thead class="border-b border-ui-border bg-ui-background">
                            <tr class="text-ui-label-md text-ui-on-surface-muted">
                                <th class="px-2.5 py-2 pl-4 sm:pl-5">Proyecto</th>
                                <th class="px-2.5 py-2">Cliente</th>
                                <th class="hidden px-2.5 py-2 md:table-cell">Tipo</th>
                                <th class="hidden px-2.5 py-2 text-center sm:table-cell">Versión</th>
                                <th class="px-2.5 py-2">Estado</th>
                                <th class="hidden px-2.5 py-2 lg:table-cell">Modificado</th>
                                <th class="px-2.5 py-2 pr-4 text-right sm:pr-5">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ui-border">
                            @foreach ($recientes as $proyecto)
                                @php
                                    $insignia = $estados[$proyecto->status->value] ?? '';
                                    $buscable = mb_strtolower($proyecto->name.' '.$proyecto->subtitle.' '.$proyecto->client?->name);
                                @endphp
                                <tr class="transition-colors duration-ui-state hover:bg-ui-surface-secondary"
                                    x-show="(filtro === 'todos' || filtro === '{{ $proyecto->status->value }}') && (texto.trim() === '' || @js($buscable).includes(texto.trim().toLowerCase()))">
                                    <td class="px-2.5 py-2.5 pl-4 sm:pl-5">
                                        <div class="flex min-w-[13rem] max-w-[16rem] items-center gap-3">
                                            <span class="ui-icono-caja" aria-hidden="true"><i class="ri-book-2-line"></i></span>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.projects.show', $proyecto) }}"
                                                    class="block truncate rounded-ui-xs text-ui-title-sm text-ui-on-surface hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                                                    {{ $proyecto->name }}
                                                </a>
                                                @if ($proyecto->subtitle)
                                                    <p class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $proyecto->subtitle }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-2.5">
                                        <span class="block max-w-[10rem] truncate text-ui-on-surface" data-tip="{{ $proyecto->client?->name }}">{{ $proyecto->client?->name ?? '—' }}</span>
                                    </td>
                                    <td class="hidden px-2.5 py-2.5 md:table-cell">
                                        <span class="ui-etiqueta whitespace-normal">{{ $proyecto->type->label() }}</span>
                                    </td>
                                    <td class="hidden px-2.5 py-2.5 text-center font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface sm:table-cell">{{ $proyecto->version }}</td>
                                    <td class="px-2.5 py-2.5">
                                        <span class="ui-insignia {{ $insignia }}">
                                            <span class="ui-insignia-punto" aria-hidden="true"></span>
                                            {{ $proyecto->status->label() }}
                                        </span>
                                    </td>
                                    <td class="hidden whitespace-nowrap px-2.5 py-2.5 lg:table-cell">
                                        <span class="block tabular-nums text-ui-on-surface">{{ $proyecto->updated_at->diffForHumans() }}</span>
                                        <span class="block font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted">{{ $proyecto->updated_at->format('d/m/Y H:i') }}</span>
                                    </td>
                                    <td class="px-2.5 py-2.5 pr-4 sm:pr-5">
                                        <div class="flex items-center justify-end gap-1">
                                            @can('preview', $proyecto)
                                                <a href="{{ route('admin.projects.preview', $proyecto) }}" target="_blank" data-tip="Vista previa del documento" class="ui-accion">
                                                    <span class="sr-only">Vista previa de {{ $proyecto->name }}</span>
                                                    <i class="ri-eye-line" aria-hidden="true"></i>
                                                </a>
                                            @endcan
                                            @can('editContent', $proyecto)
                                                <a href="{{ route('admin.projects.content', $proyecto) }}" data-tip="Editar el contenido" class="ui-accion">
                                                    <span class="sr-only">Editar el contenido de {{ $proyecto->name }}</span>
                                                    <i class="ri-edit-box-line" aria-hidden="true"></i>
                                                </a>
                                            @endcan
                                            @can('build', $proyecto)
                                                <a href="{{ route('admin.projects.show', ['project' => $proyecto, 'construir' => 1]) }}" data-tip="Construir el documento" class="ui-accion">
                                                    <span class="sr-only">Construir {{ $proyecto->name }}</span>
                                                    <i class="ri-hammer-line" aria-hidden="true"></i>
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-ui-border bg-ui-background px-4 py-2.5 sm:px-5">
                    <span class="text-ui-body-sm tabular-nums text-ui-on-surface-muted">Mostrando los {{ $recientes->count() }} más recientes</span>
                    <a href="{{ route('admin.projects.index') }}" class="ui-enlace inline-flex items-center gap-1">
                        Todos los proyectos <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </section>
        </div>

        <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Acciones rápidas --}}
            <div class="ui-tarjeta flex min-w-0 flex-col gap-4 p-4 sm:p-5 lg:col-span-7">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-ui-title-md text-ui-on-surface">
                        <i class="ri-flashlight-line text-base text-ui-primary" aria-hidden="true"></i>
                        Acciones rápidas
                    </h2>
                    <span class="text-ui-body-sm text-ui-on-surface-muted">Lo que se hace casi a diario</span>
                </div>

                @php
                    $atajos = [];
                    $atajos[] = auth()->user()->can('create', App\Models\Client::class)
                        ? ['ri-building-2-line', 'Nuevo cliente', 'Dar de alta una organización.', null, 'cliente-crear']
                        : ['ri-building-2-line', 'Clientes', 'Los clientes y sus documentos.', route('admin.clients.index'), null];
                    $atajos[] = auth()->user()->can('create', App\Models\Project::class)
                        ? ['ri-folder-add-line', 'Crear proyecto', 'Empezar un manual, guía o tutorial.', null, 'proyecto-crear']
                        : ['ri-book-2-line', 'Proyectos', 'Abrir un documento y su contenido.', route('admin.projects.index'), null];
                    $atajos[] = $paraEditar
                        ? ['ri-file-edit-line', 'Continuar edición', 'Ir a '.$paraEditar->name.' (modificado '.$paraEditar->updated_at->diffForHumans().').', route('admin.projects.content', $paraEditar), null]
                        : ['ri-book-open-line', 'Cómo escribir', 'La guía de sintaxis y buenas prácticas.', null, 'ayuda-abrir'];
                    $atajos[] = ['ri-archive-2-line', 'Ver construcciones', 'Descargar lo que ya se generó.', route('admin.builds.index'), null];

                    // Tarjeta de acción (DESIGN_SYSTEM §8.4): el filete pasa a primary al pasar el cursor.
                    $clasesAtajo = 'ui-tarjeta-interior group flex flex-col justify-between gap-3 p-3 text-left transition-colors duration-ui-state hover:border-ui-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary';
                @endphp

                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($atajos as [$icono, $titulo, $texto, $enlace, $evento])
                        @if ($evento)
                            <button type="button" x-on:click="$dispatch('{{ $evento }}')" class="{{ $clasesAtajo }}">
                        @else
                            <a href="{{ $enlace }}" class="{{ $clasesAtajo }}">
                        @endif
                            <span class="flex w-full items-center justify-between">
                                <span class="ui-icono-caja ui-icono-caja-md border border-ui-border bg-ui-surface" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                                <i class="ri-arrow-right-line text-ui-on-surface-muted transition-transform duration-ui-state group-hover:translate-x-0.5" aria-hidden="true"></i>
                            </span>
                            <span>
                                <span class="block text-ui-title-sm text-ui-on-surface">{{ $titulo }}</span>
                                <span class="mt-0.5 block text-ui-body-sm text-ui-on-surface-muted">{{ $texto }}</span>
                            </span>
                        @if ($evento)
                            </button>
                        @else
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Actividad reciente --}}
            <div class="ui-tarjeta flex min-w-0 flex-col gap-3 p-4 sm:p-5 lg:col-span-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-ui-title-md text-ui-on-surface">
                        <i class="ri-time-line text-base text-ui-primary" aria-hidden="true"></i>
                        Actividad reciente
                    </h2>
                    <a href="{{ route('admin.builds.index') }}" class="ui-enlace">Construcciones</a>
                </div>

                @if ($resumen['actividad']->isEmpty())
                    <p class="ui-vacio flex-1">
                        Todavía no hay actividad: aquí aparecen las páginas que se guardan, las notas de revisión y lo que se construye.
                    </p>
                @else
                    @php
                        // El título ya dice qué pasó («Construcción: …»); el punto solo lo refuerza.
                        $puntos = [
                            'edicion' => 'bg-ui-primary',
                            'restauracion' => 'bg-ui-warning',
                            'comentario' => 'bg-ui-info',
                            'construccion' => 'bg-ui-success',
                        ];
                    @endphp
                    <ul class="flex-1 divide-y divide-ui-border">
                        @foreach ($resumen['actividad'] as $evento)
                            <li class="flex items-center gap-3 py-2">
                                <span class="h-2 w-2 flex-none rounded-full {{ $puntos[$evento['tipo']] ?? 'bg-ui-on-surface-muted' }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    @if ($evento['url'])
                                        <a href="{{ $evento['url'] }}" class="block truncate rounded-ui-xs text-ui-title-sm text-ui-on-surface hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">{{ $evento['titulo'] }}</a>
                                    @else
                                        <p class="truncate text-ui-title-sm text-ui-on-surface">{{ $evento['titulo'] }}</p>
                                    @endif
                                    <p class="truncate text-ui-body-sm tabular-nums text-ui-on-surface-muted">
                                        {{ $evento['cuando']->diffForHumans() }} · {{ $evento['detalle'] }}
                                    </p>
                                </div>
                                @if ($evento['descarga'])
                                    <a href="{{ $evento['descarga'] }}" data-tip="Descargar" class="ui-accion">
                                        <span class="sr-only">Descargar</span>
                                        <i class="ri-download-2-line" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="ui-tarjeta-interior flex items-center justify-between gap-3 px-3 py-2">
                    <span class="flex items-center gap-2 text-ui-body-sm text-ui-on-surface-muted">
                        <i class="ri-hard-drive-2-line text-base" aria-hidden="true"></i>
                        Construcciones guardadas
                    </span>
                    <span class="text-ui-label-md tabular-nums text-ui-primary-text">
                        {{ $resumen['construcciones']['legible'] ?? '0 B' }} en disco
                    </span>
                </div>
            </div>
        </section>
    </div>

    {{-- Los formularios viven fuera de los botones: el modal de WireUI se
         teletransporta y dejaría el wire:model huérfano. --}}
    @can('create', App\Models\Client::class)
        <livewire:clients.form />
    @endcan

    @can('create', App\Models\Project::class)
        <livewire:projects.form />
    @endcan
</x-admin-layout>
