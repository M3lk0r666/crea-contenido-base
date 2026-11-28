{{--
    Ficha de un proyecto: sus datos, las tres cosas que se hacen con él
    (escribir, ver, entregar), qué tan listo está y su última construcción.
    Diseño «Creador Studio», con sus propias clases dark:.
--}}
@php
    $ultimaConstruccion = $project->builds()->with('user')->first();
    $estado = app(App\Services\Estado\EstadoDelContenido::class)->de($project);
    $actividad = app(App\Services\Panel\ResumenDelPanel::class)->actividad(collect([$project->id]), 5);
    $imagenes = App\Models\Media::where('project_id', $project->id)->where('kind', App\Models\Media::IMAGEN)->latest()->take(4)->get();
    $totalImagenes = $estado['imagenes'];

    $porcentaje = fn (int $parte, int $total) => $total > 0 ? round($parte * 100 / $total, 1) : 0;
    $pctPublicadas = $porcentaje($estado['publicadas'], $estado['paginas']);

    $estados = [
        'amber' => ['bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300', 'bg-amber-500'],
        'blue' => ['bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300', 'bg-blue-500'],
        'green' => ['bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300', 'bg-green-600'],
    ];
    [$pildora, $punto] = $estados[$project->status->color()] ?? ['bg-slate-100 text-slate-700', 'bg-slate-400'];

    $iniciales = fn (string $nombre) => collect(preg_split('/\s+/', trim($nombre)))
        ->reject(fn ($p) => mb_strlen($p) < 3 && ! ctype_upper($p))
        ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

    $tarjeta = 'rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900';
    $chip = 'flex min-w-0 items-center gap-1.5 rounded-md bg-slate-50 px-2.5 py-1 text-[13px] text-slate-600 dark:bg-slate-800/60 dark:text-slate-400';
    $btnSecundario = 'inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950';
@endphp

<x-admin-layout :title="$project->name.' | '.config('app.name')" :breadcrumbs="[
    ['name' => 'Clientes', 'href' => route('admin.clients.index')],
    ['name' => $project->client->name, 'href' => route('admin.clients.show', $project->client)],
    ['name' => $project->name],
]">
    <div class="min-w-0 space-y-6 xl:space-y-8">

        {{-- Cabecera --}}
        <section class="{{ $tarjeta }} space-y-4 p-6">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">{{ $project->name }}</h1>
                        <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-xs font-medium {{ $pildora }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $punto }}"></span> {{ $project->status->label() }}
                        </span>
                    </div>
                    @if ($project->subtitle)
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ $project->subtitle }}</p>
                    @endif
                </div>

                <div class="flex flex-none flex-wrap items-center gap-2">
                    @can('update', $project)
                        <button type="button" x-on:click="$dispatch('proyecto-editar', { id: {{ $project->id }} })" class="{{ $btnSecundario }}">
                            <i class="ri-pencil-line text-slate-500 dark:text-slate-400"></i> Editar datos
                        </button>
                    @endcan
                    @can('create', App\Models\Project::class)
                        <button type="button" x-on:click="$dispatch('proyecto-duplicar', { id: {{ $project->id }} })" class="{{ $btnSecundario }}">
                            <i class="ri-file-copy-line text-slate-500 dark:text-slate-400"></i> Duplicar
                        </button>
                    @endcan
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <a href="{{ route('admin.clients.show', $project->client) }}" class="{{ $chip }} hover:text-indigo-600 dark:hover:text-indigo-400">
                    <i class="ri-building-2-line text-indigo-600 dark:text-indigo-400"></i>
                    <span class="font-medium text-slate-900 dark:text-slate-100">Cliente:</span>
                    <span class="max-w-[16rem] truncate">{{ $project->client->name }}</span>
                </a>
                <span class="{{ $chip }}">
                    <i class="ri-book-2-line text-indigo-600 dark:text-indigo-400"></i>
                    <span class="font-medium text-slate-900 dark:text-slate-100">Tipo:</span> {{ $project->type->label() }}
                </span>
                <span class="{{ $chip }}">
                    <i class="ri-price-tag-3-line text-indigo-600 dark:text-indigo-400"></i>
                    <span class="font-medium text-slate-900 dark:text-slate-100">Versión:</span>
                    <span class="font-semibold text-indigo-600 dark:text-indigo-400">v{{ ltrim($project->version, 'vV') }}</span>
                </span>
                <span class="{{ $chip }}">
                    <i class="ri-file-code-line text-indigo-600 dark:text-indigo-400"></i>
                    <span class="font-medium text-slate-900 dark:text-slate-100">Archivo:</span>
                    <code class="max-w-[16rem] truncate rounded bg-white px-1 py-0.5 font-mono text-xs text-slate-700 dark:bg-slate-900 dark:text-slate-300">{{ $project->nombreArchivo() }}</code>
                </span>
                <span class="{{ $chip }}">
                    <i class="ri-team-line text-indigo-600 dark:text-indigo-400"></i>
                    <span class="font-medium text-slate-900 dark:text-slate-100">Creadores:</span>
                    @if ($project->creators->isEmpty())
                        <span class="text-amber-700 dark:text-amber-300">nadie todavía (solo lo ven los administradores)</span>
                    @else
                        <span class="flex -space-x-1.5">
                            @foreach ($project->creators->take(4) as $creador)
                                <span title="{{ $creador->name }}" class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-900">{{ $iniciales($creador->name) }}</span>
                            @endforeach
                        </span>
                        <span class="truncate text-xs">{{ $project->creators->pluck('name')->take(2)->join(', ') }}{{ $project->creators->count() > 2 ? ' y '.($project->creators->count() - 2).' más' : '' }}</span>
                    @endif
                </span>
            </div>

            @if ($project->description)
                <p class="whitespace-pre-line text-[13px] text-slate-500 dark:text-slate-400"><span class="font-medium text-slate-700 dark:text-slate-300">Descripción interna:</span> {{ $project->description }}</p>
            @endif
        </section>

        {{-- Las tres acciones --}}
        <section class="grid gap-6 md:grid-cols-3">
            @php
                $acciones = [
                    [
                        'ri-article-line', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400', 'Contenido',
                        'Escribe y ordena las secciones, categorías y páginas del documento.',
                        'ri-node-tree', $estado['secciones'].' '.($estado['secciones'] === 1 ? 'sección' : 'secciones').' · '.$estado['paginas'].' '.($estado['paginas'] === 1 ? 'página' : 'páginas'),
                        'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300',
                    ],
                    [
                        'ri-eye-line', 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300', 'Vista previa',
                        'El documento completo, tal como lo verá el cliente: menú, buscador y capturas.',
                        'ri-flashlight-line', 'Incluye borradores; se puede ver solo lo publicado',
                        'bg-slate-50 text-slate-600 dark:bg-slate-800/60 dark:text-slate-400',
                    ],
                    [
                        'ri-archive-2-line', 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400', 'Entregar al cliente',
                        'Revisa el documento y genera el archivo que se abre con doble clic, sin instalar nada.',
                        'ri-checkbox-circle-line', 'Formato: '.$project->output_mode->label(),
                        'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300',
                    ],
                ];
            @endphp
            @foreach ($acciones as $i => [$icono, $colorIcono, $titulo, $texto, $iconoDato, $dato, $colorDato])
                <div class="{{ $tarjeta }} group flex flex-col justify-between gap-5 p-6 transition-shadow hover:shadow-[0_4px_6px_-1px_rgba(15,23,42,0.07),0_2px_4px_-2px_rgba(15,23,42,0.05)]">
                    <div>
                        <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl transition-transform group-hover:scale-105 {{ $colorIcono }}">
                            <i class="{{ $icono }} text-2xl"></i>
                        </span>
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">{{ $titulo }}</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">{{ $texto }}</p>
                    </div>
                    <div class="space-y-4">
                        <p class="flex items-center gap-2 rounded-lg p-2.5 text-[13px] font-medium {{ $colorDato }}">
                            <i class="{{ $iconoDato }} text-base"></i> {{ $dato }}
                        </p>
                        @if ($i === 0)
                            @can('editContent', $project)
                                <a href="{{ route('admin.projects.content', $project->id) }}"
                                    class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                                    Abrir contenido <i class="ri-arrow-right-line"></i>
                                </a>
                            @endcan
                        @elseif ($i === 1)
                            @can('preview', $project)
                                <a href="{{ route('admin.projects.preview', $project->id) }}" target="_blank" rel="noopener"
                                    class="flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-indigo-200 bg-white text-sm font-medium text-indigo-700 transition-colors hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-indigo-500/30 dark:bg-slate-900 dark:text-indigo-300 dark:hover:bg-indigo-500/10">
                                    <i class="ri-external-link-line"></i> Ver documento
                                </a>
                            @endcan
                        @else
                            @can('build', $project)
                                <button type="button" x-on:click="$dispatch('construccion-abrir')"
                                    class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-green-600 text-sm font-medium text-white shadow-sm transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                                    <i class="ri-hammer-line"></i> Construir documento
                                </button>
                            @endcan
                        @endif
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Estado del contenido --}}
        <section class="{{ $tarjeta }} space-y-6 p-6">
            <div class="flex flex-col justify-between gap-2 md:flex-row md:items-end">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Qué tan listo está</p>
                    <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Estado del contenido</h2>
                </div>
                <p class="text-sm">
                    <span class="font-medium text-slate-900 dark:text-slate-100">{{ $estado['publicadas'] }} de {{ $estado['paginas'] }} páginas publicadas</span>
                    <span class="text-xs text-slate-500 dark:text-slate-400">({{ $pctPublicadas }}%)</span>
                </p>
            </div>

            <div class="space-y-1.5">
                <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div class="h-full bg-green-500" style="width: {{ $pctPublicadas }}%"></div>
                    <div class="h-full bg-amber-400" style="width: {{ $porcentaje($estado['borradores'], $estado['paginas']) }}%"></div>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-green-500"></span> {{ $estado['publicadas'] }} publicadas</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-400"></span> {{ $estado['borradores'] }} en borrador</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
                @foreach ([
                    ['Secciones', $estado['secciones'], 'Del documento', null, null],
                    ['Páginas', $estado['paginas'], 'En total', null, null],
                    ['Publicadas', $estado['publicadas'], 'Salen al cliente', 'text-green-600 dark:text-green-400', $estado['paginas'] ? round($pctPublicadas).'%' : null],
                    ['En borrador', $estado['borradores'], 'Aún no salen', 'text-amber-600 dark:text-amber-400', $estado['paginas'] ? round($porcentaje($estado['borradores'], $estado['paginas'])).'%' : null],
                    ['Imágenes', $estado['imagenes'], 'Capturas y diagramas', null, null],
                    ['Palabras', number_format($estado['palabras']), '~'.max(1, (int) ceil($estado['palabras'] / 200)).' min de lectura', null, null],
                ] as [$etiqueta, $valor, $nota, $color, $pct])
                    <div class="flex flex-col justify-between rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60">
                        <span class="text-[13px] text-slate-500 dark:text-slate-400">{{ $etiqueta }}</span>
                        <span class="mt-2 flex items-baseline justify-between gap-2">
                            <span class="text-[28px] font-semibold leading-9 tracking-tight tabular-nums {{ $color ?? 'text-slate-900 dark:text-slate-50' }}">{{ $valor }}</span>
                            @if ($pct)
                                <span class="rounded px-1.5 py-0.5 text-xs font-medium {{ str_contains((string) $color, 'green') ? 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' }}">{{ $pct }}</span>
                            @endif
                        </span>
                        <span class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $nota }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Lo que falta revisar --}}
            @if ($estado['pendientes'] || $estado['notas_pendientes'])
                <div class="space-y-2">
                    @if ($estado['notas_pendientes'])
                        <p class="flex items-center gap-2 rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:bg-blue-500/10 dark:text-blue-300">
                            <i class="ri-chat-3-line text-base"></i>
                            {{ $estado['notas_pendientes'] }} {{ $estado['notas_pendientes'] === 1 ? 'nota de revisión sin resolver' : 'notas de revisión sin resolver' }}.
                        </p>
                    @endif

                    @foreach ($estado['pendientes'] as $hueco)
                        <details class="group rounded-xl bg-amber-50/70 p-4 dark:bg-amber-500/5" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
                                <span class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                        <i class="ri-error-warning-line text-lg"></i>
                                    </span>
                                    <span>
                                        <span class="block text-sm font-semibold text-amber-900 dark:text-amber-200">
                                            {{ $hueco['titulo'] }}: {{ $hueco['total'] }} {{ $hueco['total'] === 1 ? 'página' : 'páginas' }}
                                        </span>
                                        <span class="block text-xs text-amber-800 dark:text-amber-300/80">{{ $hueco['porque'] }}</span>
                                    </span>
                                </span>
                                <i class="ri-arrow-down-s-line text-xl text-amber-800 transition-transform group-open:rotate-180 dark:text-amber-300"></i>
                            </summary>

                            <ul class="mt-4 space-y-2">
                                @foreach ($hueco['ejemplos'] as $ejemplo)
                                    <li class="flex items-center justify-between gap-3 rounded-lg bg-white/80 px-3 py-2 transition-colors hover:bg-white dark:bg-slate-900/60 dark:hover:bg-slate-900">
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span class="h-1.5 w-1.5 flex-none rounded-full bg-amber-500"></span>
                                            <span class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ $ejemplo['titulo'] }}</span>
                                        </span>
                                        <a href="{{ route('admin.pages.edit', $ejemplo['id']) }}"
                                            class="flex flex-none items-center gap-0.5 text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                            Editar página <i class="ri-arrow-right-up-line"></i>
                                        </a>
                                    </li>
                                @endforeach
                                @if ($hueco['total'] > count($hueco['ejemplos']))
                                    <li class="px-3 text-xs text-amber-800 dark:text-amber-300/80">
                                        y {{ $hueco['total'] - count($hueco['ejemplos']) }} más…
                                    </li>
                                @endif
                            </ul>
                        </details>
                    @endforeach
                </div>
            @else
                <p class="flex items-center gap-2 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-300">
                    <i class="ri-checkbox-circle-line text-base"></i>
                    Todas las páginas tienen resumen, etiquetas y capturas.
                </p>
            @endif
        </section>

        {{-- Construcción y entrega --}}
        <section class="{{ $tarjeta }} space-y-4 p-6">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <i class="ri-archive-2-line text-xl"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Construcción y entrega</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Lo que recibe el cliente y la última vez que se generó.</p>
                    </div>
                </div>
                @if ($ultimaConstruccion?->estaLista())
                    <span class="inline-flex h-6 items-center gap-1.5 self-start rounded-full bg-green-50 px-2.5 text-xs font-medium text-green-700 sm:self-auto dark:bg-green-500/10 dark:text-green-300">
                        <i class="ri-checkbox-circle-line"></i> Lista para descargar
                    </span>
                @elseif ($ultimaConstruccion)
                    <span class="inline-flex h-6 items-center gap-1.5 self-start rounded-full bg-slate-100 px-2.5 text-xs font-medium text-slate-600 sm:self-auto dark:bg-slate-800 dark:text-slate-400">
                        <i class="ri-file-unknow-line"></i> El archivo ya no está en el servidor
                    </span>
                @else
                    <span class="inline-flex h-6 items-center gap-1.5 self-start rounded-full bg-amber-50 px-2.5 text-xs font-medium text-amber-700 sm:self-auto dark:bg-amber-500/10 dark:text-amber-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Todavía no se construye
                    </span>
                @endif
            </div>

            <dl class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg bg-slate-50 p-4 dark:bg-slate-800/60">
                    <dt class="mb-1 text-xs text-slate-500 dark:text-slate-400">Formato habitual</dt>
                    <dd class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $project->output_mode->label() }}</dd>
                </div>
                <div class="min-w-0 rounded-lg bg-slate-50 p-4 dark:bg-slate-800/60">
                    <dt class="mb-1 text-xs text-slate-500 dark:text-slate-400">Nombre del archivo</dt>
                    <dd class="truncate font-mono text-sm text-indigo-600 dark:text-indigo-400" title="{{ $project->nombreArchivo() }}">{{ $project->nombreArchivo() }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4 dark:bg-slate-800/60">
                    <dt class="mb-1 text-xs text-slate-500 dark:text-slate-400">Última construcción</dt>
                    <dd class="flex items-center gap-1.5 text-sm font-medium text-slate-900 dark:text-slate-100">
                        <i class="ri-time-line text-slate-400"></i>
                        @if ($ultimaConstruccion)
                            {{ $ultimaConstruccion->created_at->translatedFormat('d M Y, H:i') }}
                        @else
                            —
                        @endif
                    </dd>
                    @if ($ultimaConstruccion?->user)
                        <dd class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">por {{ $ultimaConstruccion->user->name }} · {{ $ultimaConstruccion->output_mode->label() }}</dd>
                    @endif
                </div>
                <div class="rounded-lg bg-slate-50 p-4 dark:bg-slate-800/60">
                    <dt class="mb-1 text-xs text-slate-500 dark:text-slate-400">Tamaño</dt>
                    <dd class="flex items-center gap-1.5 text-sm font-medium text-slate-900 dark:text-slate-100">
                        <i class="ri-hard-drive-2-line text-slate-400"></i>
                        @if ($ultimaConstruccion)
                            {{ $ultimaConstruccion->tamanoLegible() }}
                            <span class="text-xs font-normal text-slate-500 dark:text-slate-400">({{ $ultimaConstruccion->images_count }} imágenes{{ $ultimaConstruccion->compressed_images ? ', comprimidas' : '' }})</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="flex flex-col items-center justify-between gap-3 pt-1 sm:flex-row">
                <p class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <i class="ri-information-line text-sm"></i>
                    El PDF y el contenido en Markdown se piden al construir, sin cambiar el formato habitual.
                </p>
                <div class="flex w-full flex-none items-center gap-2 sm:w-auto">
                    <a href="{{ route('admin.builds.index') }}" class="{{ $btnSecundario }} flex-1 justify-center sm:flex-none">
                        <i class="ri-history-line text-slate-500 dark:text-slate-400"></i> Construcciones
                    </a>
                    @if ($ultimaConstruccion?->estaLista())
                        @can('download', $ultimaConstruccion)
                            <a href="{{ route('admin.builds.download', $ultimaConstruccion) }}"
                                class="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 sm:flex-none dark:focus-visible:ring-offset-slate-900">
                                <i class="ri-download-2-line"></i> Descargar la última
                            </a>
                        @endcan
                    @endif
                </div>
            </div>
        </section>

        {{-- Imágenes recientes y actividad --}}
        <section class="grid gap-6 lg:grid-cols-3 lg:items-start">
            <div class="{{ $tarjeta }} min-w-0 space-y-4 p-6 lg:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Imágenes del documento</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Las últimas que se subieron · {{ $totalImagenes }} en total</p>
                    </div>
                    @can('editContent', $project)
                        <a href="{{ route('admin.projects.content', $project->id) }}" class="flex flex-none items-center gap-1 text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                            Ir al contenido <i class="ri-arrow-right-line"></i>
                        </a>
                    @endcan
                </div>
                @if ($imagenes->isEmpty())
                    <p class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        Todavía no hay imágenes. Se suben desde el editor de cada página.
                    </p>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        @foreach ($imagenes as $imagen)
                            <a href="{{ $imagen->url() }}" target="_blank" class="group/img overflow-hidden rounded-lg bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-slate-700">
                                <img src="{{ $imagen->urlMiniatura() }}" alt="{{ $imagen->original_name }}" loading="lazy"
                                    class="h-28 w-full object-cover transition-transform duration-300 group-hover/img:scale-105">
                                <span class="block truncate px-2.5 py-2 text-xs font-medium text-slate-700 dark:text-slate-300">{{ $imagen->original_name ?: basename($imagen->path) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="{{ $tarjeta }} flex min-w-0 flex-col gap-4 p-6">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Actividad</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Lo último que pasó en este proyecto</p>
                </div>
                @forelse ($actividad as $evento)
                    <div class="flex items-start gap-3">
                        <span @class([
                            'mt-0.5 flex h-7 w-7 flex-none items-center justify-center rounded-full text-sm',
                            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' => in_array($evento['tipo'], ['edicion', 'restauracion']),
                            'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' => $evento['tipo'] === 'comentario',
                            'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400' => $evento['tipo'] === 'construccion',
                        ])>
                            <i class="{{ ['edicion' => 'ri-edit-line', 'restauracion' => 'ri-history-line', 'comentario' => 'ri-chat-3-line', 'construccion' => 'ri-archive-2-line'][$evento['tipo']] ?? 'ri-time-line' }}"></i>
                        </span>
                        <div class="min-w-0">
                            @if ($evento['url'])
                                <a href="{{ $evento['url'] }}" class="block truncate text-[13px] font-medium text-slate-900 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400">{{ $evento['titulo'] }}</a>
                            @else
                                <p class="truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $evento['titulo'] }}</p>
                            @endif
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $evento['cuando']->diffForHumans() }} · {{ $evento['detalle'] }}</p>
                        </div>
                    </div>
                @empty
                    <p class="flex-1 py-6 text-center text-sm text-slate-500 dark:text-slate-400">Todavía no hay actividad en este proyecto.</p>
                @endforelse
            </div>
        </section>
    </div>

    @can('update', $project)
        <livewire:projects.form />
    @endcan

    @can('create', App\Models\Project::class)
        <livewire:projects.duplicar />
    @endcan

    @can('build', $project)
        <livewire:builds.launcher :project="$project" />

        {{-- Desde el panel, «Construir» trae aquí con ?construir=1 y abre el diálogo de siempre --}}
        @if (request()->boolean('construir'))
            @push('scripts')
                <script>
                    document.addEventListener('livewire:initialized', () => Livewire.dispatch('construccion-abrir'));
                </script>
            @endpush
        @endif
    @endcan
</x-admin-layout>
