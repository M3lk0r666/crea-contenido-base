{{--
    El panel.

    Todo lo que aparece aquí sale de la base de datos y está acotado a lo que
    la persona puede ver: un creador cuenta sus proyectos, no los de los demás.

    Diseño «Creador Studio», con sus propias clases dark: (no depende del
    puente de modo oscuro).
--}}
@php
    $porcentaje = fn (int $parte, int $total) => $total > 0 ? (int) round($parte * 100 / $total) : 0;

    // Píldoras de estado (DESIGN.md §4): fondo suave, texto y micro-punto.
    $estados = [
        'en_edicion' => ['bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300', 'bg-amber-500'],
        'listo' => ['bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300', 'bg-blue-500'],
        'entregado' => ['bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300', 'bg-green-600'],
    ];

    $tarjeta = 'rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900';

    $recientes = $resumen['recientes'];
    $conteo = $recientes->countBy(fn ($p) => $p->status->value);

    $paraEditar = $recientes->first(fn ($p) => auth()->user()->can('editContent', $p));

    $pendientes = $resumen['paginas']['borradores'];
@endphp

<x-admin-layout title="Panel | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Panel']]">

    <div class="min-w-0 space-y-6 xl:space-y-8">

        {{-- Saludo y lo que se hace más seguido --}}
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div class="space-y-1">
                <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">
                    Hola, {{ auth()->user()->name }}
                </h1>
                <p class="max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                    Aquí están tus clientes, sus documentos y lo que se ha entregado.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('create', App\Models\Client::class)
                    <button type="button" x-on:click="$dispatch('cliente-crear')"
                        class="group inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950">
                        <i class="ri-building-2-line text-indigo-600 transition-transform group-hover:scale-110 dark:text-indigo-400"></i>
                        Nuevo cliente
                    </button>
                @endcan

                @can('create', App\Models\Project::class)
                    <button type="button" x-on:click="$dispatch('proyecto-crear')"
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                        <i class="ri-add-line text-base"></i>
                        Nuevo proyecto
                    </button>
                @endcan
            </div>
        </header>

        {{-- Las cuatro cifras --}}
        <section aria-label="Cifras" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                [
                    'Clientes', 'ri-building-2-line', $resumen['clientes']['total'], 'organizaciones',
                    $resumen['clientes']['nuevos'] ? '+'.$resumen['clientes']['nuevos'].' este mes' : null,
                    'Con documentos a su nombre.', route('admin.clients.index'),
                ],
                [
                    'Proyectos', 'ri-book-2-line', $resumen['proyectos']['total'], 'documentos',
                    $resumen['proyectos']['enEdicion'] ? $resumen['proyectos']['enEdicion'].' en edición' : null,
                    'Manuales, guías y tutoriales.', route('admin.projects.index'),
                ],
                [
                    'Contenido', 'ri-article-line', $resumen['paginas']['total'], 'páginas',
                    $resumen['paginas']['borradores'] ? $resumen['paginas']['borradores'].' en borrador' : null,
                    'Procedimientos escritos.', null,
                ],
                [
                    'Construcciones', 'ri-archive-2-line', $resumen['construcciones']['total'], 'archivos',
                    $resumen['construcciones']['total'] ? $resumen['construcciones']['legible'].' en disco' : null,
                    $resumen['construcciones']['ultima']
                        ? 'La última, '.$resumen['construcciones']['ultima']->diffForHumans().'.'
                        : 'Todavía no se construye nada.',
                    route('admin.builds.index'),
                ],
            ] as [$nombre, $icono, $valor, $unidad, $nota, $pie, $enlace])
                <div class="{{ $tarjeta }} group relative overflow-hidden p-5 transition-shadow hover:shadow-[0_4px_6px_-1px_rgba(15,23,42,0.07),0_2px_4px_-2px_rgba(15,23,42,0.05)]">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                            <i class="{{ $icono }} text-xl"></i>
                        </span>

                        @if ($nota)
                            <span class="inline-flex h-6 items-center rounded-full bg-indigo-50 px-2 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                                {{ $nota }}
                            </span>
                        @endif
                    </div>

                    <p class="mt-4 text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $nombre }}</p>

                    <p class="mt-0.5 flex items-baseline gap-2">
                        <span class="text-[32px] font-semibold leading-10 tracking-tight tabular-nums text-slate-900 dark:text-slate-50">{{ number_format($valor) }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $unidad }}</span>
                    </p>

                    <p class="mt-1 truncate text-xs text-slate-400">{{ $pie }}</p>

                    <i class="{{ $icono }} pointer-events-none absolute -bottom-4 -right-3 text-[96px] leading-none text-indigo-600 opacity-[0.05] dark:text-indigo-400" aria-hidden="true"></i>

                    @if ($enlace)
                        {{-- Toda la tarjeta es el enlace; el texto de arriba se sigue seleccionando. --}}
                        <a href="{{ $enlace }}" class="absolute inset-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <span class="sr-only">Ver {{ strtolower($nombre) }}</span>
                        </a>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- Avance --}}
        <section class="{{ $tarjeta }} p-6">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-4 lg:flex-row lg:items-center dark:border-slate-800">
                <div class="flex items-center gap-4">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <i class="ri-checkbox-circle-line text-2xl"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Avance del contenido</h2>
                        <p class="text-[13px] text-slate-500 dark:text-slate-400">Cuánto está listo y cuánto falta por cerrar.</p>
                    </div>
                </div>

                @if ($resumen['paginas']['total'])
                    @if ($pendientes)
                        <span class="inline-flex h-6 items-center gap-1.5 self-start rounded-full bg-amber-50 px-2.5 text-xs font-medium text-amber-700 lg:self-auto dark:bg-amber-500/10 dark:text-amber-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            {{ $pendientes }} {{ $pendientes === 1 ? 'página por publicar' : 'páginas por publicar' }}
                        </span>
                    @else
                        <span class="inline-flex h-6 items-center gap-1.5 self-start rounded-full bg-green-50 px-2.5 text-xs font-medium text-green-700 lg:self-auto dark:bg-green-500/10 dark:text-green-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                            Todo el contenido publicado
                        </span>
                    @endif
                @endif
            </div>

            <div class="grid gap-4 pt-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['Páginas publicadas', $resumen['paginas']['publicadas'], $resumen['paginas']['total'], 'páginas', 'bg-green-500', 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300'],
                    ['Páginas en borrador', $resumen['paginas']['borradores'], $resumen['paginas']['total'], 'páginas', 'bg-amber-500', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
                    ['Listos para entregar', $resumen['proyectos']['listos'], $resumen['proyectos']['total'], 'proyectos', 'bg-blue-500', 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300'],
                    ['Ya entregados', $resumen['proyectos']['entregados'], $resumen['proyectos']['total'], 'proyectos', 'bg-indigo-600', 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'],
                ] as [$titulo, $parte, $total, $unidad, $barra, $pildora])
                    <div class="flex flex-col rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $titulo }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $pildora }}">{{ $porcentaje($parte, $total) }}%</span>
                        </div>
                        <p class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-xl font-semibold tabular-nums text-slate-900 dark:text-slate-50">{{ number_format($parte) }}</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">de {{ number_format($total) }} {{ $unidad }}</span>
                        </p>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                            <div class="h-full rounded-full {{ $barra }}" style="width: {{ $porcentaje($parte, $total) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Proyectos recientes --}}
        <section class="{{ $tarjeta }} overflow-hidden" x-data="{ filtro: 'todos', texto: '' }">
            <div class="flex flex-col justify-between gap-4 p-6 md:flex-row md:items-center">
                <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
                    <div>
                        <h2 class="whitespace-nowrap text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Proyectos recientes</h2>
                        <p class="text-[13px] text-slate-500 dark:text-slate-400">Los últimos que se tocaron.</p>
                    </div>

                    @if ($recientes->isNotEmpty())
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0" role="group" aria-label="Filtrar por estado">
                            @foreach (array_merge(['todos' => 'Todos'], collect(App\Enums\ProjectStatus::cases())->mapWithKeys(fn ($e) => [$e->value => $e->label()])->all()) as $valor => $etiqueta)
                                @php $cuantos = $valor === 'todos' ? $recientes->count() : ($conteo[$valor] ?? 0); @endphp
                                <button type="button" x-on:click="filtro = '{{ $valor }}'"
                                    x-bind:class="filtro === '{{ $valor }}'
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800'"
                                    x-bind:aria-pressed="filtro === '{{ $valor }}'"
                                    class="h-8 flex-none whitespace-nowrap rounded-lg border px-3 text-xs font-medium transition-colors">
                                    {{ $etiqueta }} ({{ $cuantos }})
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if ($recientes->isNotEmpty())
                        <div class="relative w-full md:w-64">
                            <i class="ri-filter-3-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" x-model="texto" placeholder="Filtrar por nombre o cliente…"
                                class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900">
                        </div>
                    @endif
                    <a href="{{ route('admin.projects.index') }}" class="flex-none whitespace-nowrap text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                        Ver todos
                    </a>
                </div>
            </div>

            @if ($recientes->isEmpty())
                <p class="border-t border-slate-100 p-10 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    Todavía no hay proyectos.
                    @can('create', App\Models\Project::class)
                        <button type="button" x-on:click="$dispatch('proyecto-crear')" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                            Crear el primero
                        </button>
                    @endcan
                </p>
            @else
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                                <th class="px-6 py-3">Proyecto</th>
                                <th class="px-4 py-3">Cliente</th>
                                <th class="hidden px-4 py-3 md:table-cell">Tipo</th>
                                <th class="hidden px-4 py-3 text-center sm:table-cell">Versión</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="hidden px-4 py-3 lg:table-cell">Modificado</th>
                                <th class="px-6 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($recientes as $proyecto)
                                @php
                                    [$pildora, $punto] = $estados[$proyecto->status->value] ?? ['bg-slate-100 text-slate-700', 'bg-slate-400'];
                                    $buscable = mb_strtolower($proyecto->name.' '.$proyecto->subtitle.' '.$proyecto->client?->name);
                                @endphp
                                <tr class="group transition-colors duration-150 hover:bg-slate-50 dark:hover:bg-slate-800/40"
                                    x-show="(filtro === 'todos' || filtro === '{{ $proyecto->status->value }}') && (texto.trim() === '' || @js($buscable).includes(texto.trim().toLowerCase()))">
                                    <td class="px-6 py-3.5">
                                        <div class="flex min-w-[14rem] items-center gap-3">
                                            <span class="flex h-8 w-8 flex-none items-center justify-center rounded-md bg-indigo-50 text-indigo-600 transition-colors group-hover:bg-indigo-600 group-hover:text-white dark:bg-indigo-500/10 dark:text-indigo-400">
                                                <i class="ri-book-2-line"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.projects.show', $proyecto) }}"
                                                    class="block truncate font-medium text-slate-900 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400">
                                                    {{ $proyecto->name }}
                                                </a>
                                                @if ($proyecto->subtitle)
                                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $proyecto->subtitle }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="block max-w-[200px] truncate text-xs font-medium text-slate-700 dark:text-slate-300">{{ $proyecto->client?->name ?? '—' }}</span>
                                    </td>
                                    <td class="hidden px-4 py-3.5 md:table-cell">
                                        <span class="inline-flex items-center whitespace-nowrap rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $proyecto->type->label() }}
                                        </span>
                                    </td>
                                    <td class="hidden px-4 py-3.5 text-center text-xs font-medium text-slate-500 sm:table-cell dark:text-slate-400">{{ $proyecto->version }}</td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-xs font-medium {{ $pildora }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $punto }}"></span>
                                            {{ $proyecto->status->label() }}
                                        </span>
                                    </td>
                                    <td class="hidden whitespace-nowrap px-4 py-3.5 lg:table-cell">
                                        <span class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ $proyecto->updated_at->diffForHumans() }}</span>
                                        <span class="block text-xs text-slate-400">{{ $proyecto->updated_at->format('d/m/Y H:i') }}</span>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <div class="flex items-center justify-end gap-1">
                                            @can('preview', $proyecto)
                                                <a href="{{ route('admin.projects.preview', $proyecto) }}" target="_blank" title="Vista previa del documento"
                                                    class="flex h-8 w-8 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                                                    <span class="sr-only">Vista previa de {{ $proyecto->name }}</span>
                                                    <i class="ri-eye-line text-base"></i>
                                                </a>
                                            @endcan
                                            @can('editContent', $proyecto)
                                                <a href="{{ route('admin.projects.content', $proyecto) }}" title="Editar el contenido"
                                                    class="flex h-8 w-8 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                                                    <span class="sr-only">Editar el contenido de {{ $proyecto->name }}</span>
                                                    <i class="ri-edit-box-line text-base"></i>
                                                </a>
                                            @endcan
                                            @can('build', $proyecto)
                                                <a href="{{ route('admin.projects.show', ['project' => $proyecto, 'construir' => 1]) }}" title="Construir el documento"
                                                    class="flex h-8 w-8 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                                                    <span class="sr-only">Construir {{ $proyecto->name }}</span>
                                                    <i class="ri-hammer-line text-base"></i>
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between border-t border-slate-100 px-6 py-3 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    <span>Mostrando los {{ $recientes->count() }} más recientes</span>
                    <a href="{{ route('admin.projects.index') }}" class="inline-flex items-center gap-1 font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                        Todos los proyectos <i class="ri-arrow-right-s-line"></i>
                    </a>
                </div>
            @endif
        </section>

        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Acciones rápidas --}}
            <div class="{{ $tarjeta }} min-w-0 space-y-4 p-6 lg:col-span-7">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                        <i class="ri-flashlight-line text-xl text-indigo-600 dark:text-indigo-400"></i>
                        Acciones rápidas
                    </h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400">Lo que se hace casi a diario</span>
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
                @endphp

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($atajos as [$icono, $titulo, $texto, $enlace, $evento])
                        @php
                            $clases = 'group flex flex-col justify-between gap-3 rounded-xl border border-transparent bg-slate-50 p-4 text-left transition-colors hover:border-indigo-200 hover:bg-indigo-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:bg-slate-800/60 dark:hover:border-indigo-500/30 dark:hover:bg-indigo-500/5';
                        @endphp
                        @if ($evento)
                            <button type="button" x-on:click="$dispatch('{{ $evento }}')" class="{{ $clases }}">
                        @else
                            <a href="{{ $enlace }}" class="{{ $clases }}">
                        @endif
                            <span class="flex w-full items-center justify-between">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-indigo-600 shadow-sm transition-transform group-hover:scale-105 dark:bg-slate-900 dark:text-indigo-400">
                                    <i class="{{ $icono }} text-lg"></i>
                                </span>
                                <i class="ri-arrow-right-line text-slate-400 transition-all group-hover:translate-x-0.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400"></i>
                            </span>
                            <span>
                                <span class="block text-sm font-medium text-slate-900 group-hover:text-indigo-600 dark:text-slate-100 dark:group-hover:text-indigo-400">{{ $titulo }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $texto }}</span>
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
            <div class="{{ $tarjeta }} flex min-w-0 flex-col gap-4 p-6 lg:col-span-5">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                        <i class="ri-time-line text-xl text-indigo-600 dark:text-indigo-400"></i>
                        Actividad reciente
                    </h2>
                    <a href="{{ route('admin.builds.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">Construcciones</a>
                </div>

                @if ($resumen['actividad']->isEmpty())
                    <p class="flex-1 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        Todavía no hay actividad: aquí aparecen las páginas que se guardan, las notas de revisión y lo que se construye.
                    </p>
                @else
                    @php
                        $puntos = [
                            'edicion' => 'bg-indigo-600',
                            'restauracion' => 'bg-amber-500',
                            'comentario' => 'bg-blue-500',
                            'construccion' => 'bg-green-600',
                        ];
                    @endphp
                    <ol class="relative flex-1 space-y-4 before:absolute before:bottom-2 before:left-3 before:top-2 before:w-0.5 before:-translate-x-1/2 before:bg-slate-200 dark:before:bg-slate-700">
                        @foreach ($resumen['actividad'] as $evento)
                            <li class="relative flex items-start gap-4">
                                <span class="z-10 flex h-6 w-6 flex-none items-center justify-center rounded-full border-2 border-white bg-slate-50 dark:border-slate-900 dark:bg-slate-800">
                                    <span class="h-2 w-2 rounded-full {{ $puntos[$evento['tipo']] ?? 'bg-slate-400' }}"></span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    @if ($evento['url'])
                                        <a href="{{ $evento['url'] }}" class="block truncate text-[13px] font-medium text-slate-900 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400">{{ $evento['titulo'] }}</a>
                                    @else
                                        <p class="truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $evento['titulo'] }}</p>
                                    @endif
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $evento['cuando']->diffForHumans() }} · {{ $evento['detalle'] }}
                                    </p>
                                </div>
                                @if ($evento['descarga'])
                                    <a href="{{ $evento['descarga'] }}" title="Descargar"
                                        class="flex h-7 w-7 flex-none items-center justify-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400">
                                        <span class="sr-only">Descargar</span>
                                        <i class="ri-download-2-line"></i>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif

                <div class="flex items-center justify-between rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                    <span class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                        <i class="ri-hard-drive-2-line text-base text-slate-400"></i>
                        Construcciones guardadas
                    </span>
                    <span class="text-xs font-medium text-indigo-600 dark:text-indigo-400">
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
