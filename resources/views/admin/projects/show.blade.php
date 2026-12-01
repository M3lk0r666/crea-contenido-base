{{--
    Ficha de un proyecto: sus datos, las tres cosas que se hacen con él
    (escribir, ver, entregar), qué tan listo está y su última construcción.
    Editorial Sand (fase 6.5.3): tokens ui-* y patrones de módulo; mismos
    datos, mismos permisos y mismas acciones que antes.
--}}
@php
    $ultimaConstruccion = $project->builds()->with('user')->first();
    $estado = app(App\Services\Estado\EstadoDelContenido::class)->de($project);
    $actividad = app(App\Services\Panel\ResumenDelPanel::class)->actividad(collect([$project->id]), 5);
    $imagenes = App\Models\Media::where('project_id', $project->id)->where('kind', App\Models\Media::IMAGEN)->latest()->take(4)->get();
    $totalImagenes = $estado['imagenes'];

    $porcentaje = fn (int $parte, int $total) => $total > 0 ? round($parte * 100 / $total, 1) : 0;
    $pctPublicadas = $porcentaje($estado['publicadas'], $estado['paginas']);

    // Estado del proyecto: En edición → aviso · Listo → info · Entregado → éxito
    $insigniaEstado = match ($project->status->value) {
        'en_edicion' => 'ui-insignia-aviso',
        'listo' => 'ui-insignia-info',
        'entregado' => 'ui-insignia-exito',
        default => '',
    };

    $iniciales = fn (string $nombre) => collect(preg_split('/\s+/', trim($nombre)))
        ->reject(fn ($p) => mb_strlen($p) < 3 && ! ctype_upper($p))
        ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

    // Dato de la cabecera: etiqueta atenuada y valor (Stitch, expediente del proyecto)
    $chip = 'flex min-w-0 max-w-full items-center gap-1.5 rounded-ui-sm border border-ui-border bg-ui-surface px-2.5 py-1 text-ui-body-sm text-ui-on-surface-muted';
@endphp

<x-admin-layout :title="$project->name.' | '.config('app.name')" :breadcrumbs="[
    ['name' => 'Clientes', 'href' => route('admin.clients.index')],
    ['name' => $project->client->name, 'href' => route('admin.clients.show', $project->client)],
    ['name' => $project->name],
]">
    <div class="min-w-0 space-y-6">

        {{-- Cabecera: título headline-lg (R-36), estado, datos y acciones --}}
        <header class="space-y-3">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ui-headline-lg text-ui-on-background">{{ $project->name }}</h1>
                        <span class="ui-insignia {{ $insigniaEstado }}"><span class="ui-insignia-punto" aria-hidden="true"></span> {{ $project->status->label() }}</span>
                    </div>
                    @if ($project->subtitle)
                        <p class="text-ui-body-md text-ui-on-surface-muted">{{ $project->subtitle }}</p>
                    @endif
                </div>

                <div class="flex flex-none flex-wrap items-center gap-2">
                    @can('update', $project)
                        <x-button type="button" variante="secundario" icono="ri-pencil-line" etiqueta="Editar datos"
                            x-on:click="$dispatch('proyecto-editar', { id: {{ $project->id }} })" />
                    @endcan
                    @can('create', App\Models\Project::class)
                        <x-button type="button" variante="secundario" icono="ri-file-copy-line" etiqueta="Duplicar"
                            x-on:click="$dispatch('proyecto-duplicar', { id: {{ $project->id }} })" />
                    @endcan
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.clients.show', $project->client) }}"
                    class="{{ $chip }} transition-colors duration-ui-state hover:border-ui-border-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                    <i class="ri-building-2-line" aria-hidden="true"></i>
                    <span>Cliente:</span>
                    <span class="max-w-[16rem] truncate font-medium text-ui-on-surface">{{ $project->client->name }}</span>
                </a>
                <span class="{{ $chip }}">
                    <i class="ri-book-2-line" aria-hidden="true"></i>
                    <span>Tipo:</span> <span class="font-medium text-ui-on-surface">{{ $project->type->label() }}</span>
                </span>
                <span class="{{ $chip }}">
                    <i class="ri-price-tag-3-line" aria-hidden="true"></i>
                    <span>Versión:</span>
                    <span class="font-ui-mono text-ui-mono-sm text-ui-on-surface">v{{ ltrim($project->version, 'vV') }}</span>
                </span>
                <span class="{{ $chip }}">
                    <i class="ri-file-code-line" aria-hidden="true"></i>
                    <span>Archivo:</span>
                    <code class="max-w-[16rem] truncate font-ui-mono text-ui-mono-sm text-ui-on-surface">{{ $project->nombreArchivo() }}</code>
                </span>
                <span class="{{ $chip }}">
                    <i class="ri-team-line" aria-hidden="true"></i>
                    <span>Creadores:</span>
                    @if ($project->creators->isEmpty())
                        <span class="ui-insignia ui-insignia-aviso">nadie todavía (solo lo ven los administradores)</span>
                    @else
                        <span class="flex -space-x-1.5">
                            @foreach ($project->creators->take(4) as $creador)
                                <span title="{{ $creador->name }}" class="flex h-5 w-5 items-center justify-center rounded-full bg-ui-primary-soft text-ui-label-sm text-ui-on-primary-soft ring-2 ring-ui-surface">{{ $iniciales($creador->name) }}</span>
                            @endforeach
                        </span>
                        <span class="truncate font-medium text-ui-on-surface">{{ $project->creators->pluck('name')->take(2)->join(', ') }}{{ $project->creators->count() > 2 ? ' y '.($project->creators->count() - 2).' más' : '' }}</span>
                    @endif
                </span>
            </div>

            @if ($project->description)
                <p class="whitespace-pre-line text-ui-body-sm text-ui-on-surface-muted"><span class="font-medium text-ui-on-surface">Descripción interna:</span> {{ $project->description }}</p>
            @endif
        </header>

        {{-- Las tres acciones --}}
        <section class="grid gap-4 md:grid-cols-3" aria-label="Qué hacer con el proyecto">
            @php
                $acciones = [
                    [
                        'ri-article-line', 'Contenido',
                        'Escribe y ordena las secciones, categorías y páginas del documento.',
                        'ri-node-tree', $estado['secciones'].' '.($estado['secciones'] === 1 ? 'sección' : 'secciones').' · '.$estado['paginas'].' '.($estado['paginas'] === 1 ? 'página' : 'páginas'),
                        'bg-ui-primary-soft text-ui-on-primary-soft',
                    ],
                    [
                        'ri-eye-line', 'Vista previa',
                        'El documento completo, tal como lo verá el cliente: menú, buscador y capturas.',
                        'ri-information-line', 'Incluye borradores; se puede ver solo lo publicado',
                        'border border-ui-border bg-ui-background text-ui-on-surface-muted',
                    ],
                    [
                        'ri-archive-2-line', 'Entregar al cliente',
                        'Revisa el documento y genera el archivo que se abre con doble clic, sin instalar nada.',
                        'ri-checkbox-circle-line', 'Formato: '.$project->output_mode->label(),
                        'bg-ui-success-soft text-ui-on-success-soft',
                    ],
                ];
            @endphp
            @foreach ($acciones as $i => [$icono, $titulo, $texto, $iconoDato, $dato, $colorDato])
                <article class="ui-tarjeta flex flex-col justify-between gap-4 p-4">
                    <div class="space-y-3">
                        <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                        <div class="space-y-1">
                            <h2 class="text-ui-title-md text-ui-on-surface">{{ $titulo }}</h2>
                            <p class="text-ui-body-sm text-ui-on-surface-muted">{{ $texto }}</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <p class="flex items-center gap-2 rounded-ui-sm px-2.5 py-1.5 text-ui-label-md {{ $colorDato }}">
                            <i class="{{ $iconoDato }} text-sm" aria-hidden="true"></i> {{ $dato }}
                        </p>
                        @if ($i === 0)
                            @can('editContent', $project)
                                <x-button variante="primario" class="w-full" href="{{ route('admin.projects.content', $project->id) }}">
                                    Abrir contenido <i class="ri-arrow-right-line" aria-hidden="true"></i>
                                </x-button>
                            @endcan
                        @elseif ($i === 1)
                            @can('preview', $project)
                                <x-button variante="secundario" icono="ri-external-link-line" etiqueta="Ver documento" class="w-full"
                                    href="{{ route('admin.projects.preview', $project->id) }}" target="_blank" rel="noopener" />
                            @endcan
                        @else
                            @can('build', $project)
                                <x-button type="button" variante="primario" icono="ri-hammer-line" etiqueta="Construir documento" class="w-full"
                                    x-on:click="$dispatch('construccion-abrir')" />
                            @endcan
                        @endif
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Estado del contenido --}}
        <section class="ui-tarjeta space-y-5 p-4 sm:p-5" aria-labelledby="estado-contenido">
            <div class="flex flex-col justify-between gap-2 md:flex-row md:items-end">
                <div class="space-y-0.5">
                    <p class="text-ui-label-sm uppercase text-ui-on-surface-muted">Qué tan listo está</p>
                    <h2 id="estado-contenido" class="text-ui-title-md text-ui-on-surface">Estado del contenido</h2>
                </div>
                <p class="text-ui-body-sm text-ui-on-surface">
                    <span class="font-medium">{{ $estado['publicadas'] }} de {{ $estado['paginas'] }} páginas publicadas</span>
                    <span class="tabular-nums text-ui-on-surface-muted">({{ $pctPublicadas }}%)</span>
                </p>
            </div>

            <div class="space-y-2">
                <div class="ui-progreso flex [&>span]:rounded-none" role="img" aria-label="{{ $estado['publicadas'] }} publicadas y {{ $estado['borradores'] }} en borrador de {{ $estado['paginas'] }} páginas">
                    <span class="bg-ui-success" style="width: {{ $pctPublicadas }}%"></span>
                    <span class="bg-ui-warning" style="width: {{ $porcentaje($estado['borradores'], $estado['paginas']) }}%"></span>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-ui-body-sm text-ui-on-surface-muted">
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-ui-success" aria-hidden="true"></span> {{ $estado['publicadas'] }} publicadas</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-ui-warning" aria-hidden="true"></span> {{ $estado['borradores'] }} en borrador</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                @foreach ([
                    ['Secciones', $estado['secciones'], 'Del documento', null],
                    ['Páginas', $estado['paginas'], 'En total', null],
                    ['Publicadas', $estado['publicadas'], 'Salen al cliente', $estado['paginas'] ? ['ui-insignia-exito', round($pctPublicadas).'%'] : null],
                    ['En borrador', $estado['borradores'], 'Aún no salen', $estado['paginas'] ? ['ui-insignia-aviso', round($porcentaje($estado['borradores'], $estado['paginas'])).'%'] : null],
                    ['Imágenes', $estado['imagenes'], 'Capturas y diagramas', null],
                    ['Palabras', number_format($estado['palabras']), '~'.max(1, (int) ceil($estado['palabras'] / 200)).' min de lectura', null],
                ] as [$etiqueta, $valor, $nota, $pct])
                    <div class="ui-tarjeta-interior flex flex-col justify-between gap-1 p-3">
                        <span class="text-ui-body-sm text-ui-on-surface-muted">{{ $etiqueta }}</span>
                        <span class="flex items-baseline justify-between gap-2">
                            <span class="text-ui-headline-md tabular-nums text-ui-on-surface">{{ $valor }}</span>
                            @if ($pct)
                                <span class="ui-insignia {{ $pct[0] }} tabular-nums">{{ $pct[1] }}</span>
                            @endif
                        </span>
                        <span class="text-ui-label-md font-normal text-ui-on-surface-muted">{{ $nota }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Lo que falta revisar --}}
            @if ($estado['pendientes'] || $estado['notas_pendientes'])
                <div class="space-y-2">
                    @if ($estado['notas_pendientes'])
                        <p class="ui-aviso ui-aviso-info">
                            <i class="ri-chat-3-line" aria-hidden="true"></i>
                            <span>{{ $estado['notas_pendientes'] }} {{ $estado['notas_pendientes'] === 1 ? 'nota de revisión sin resolver' : 'notas de revisión sin resolver' }}.</span>
                        </p>
                    @endif

                    @foreach ($estado['pendientes'] as $hueco)
                        <details class="group ui-aviso ui-aviso-aviso block" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-ui-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary [&::-webkit-details-marker]:hidden">
                                <span class="flex items-start gap-2.5">
                                    <i class="ri-error-warning-line text-base leading-[18px]" aria-hidden="true"></i>
                                    <span>
                                        <span class="block text-ui-title-sm">
                                            {{ $hueco['titulo'] }}: {{ $hueco['total'] }} {{ $hueco['total'] === 1 ? 'página' : 'páginas' }}
                                        </span>
                                        <span class="block text-ui-body-sm">{{ $hueco['porque'] }}</span>
                                    </span>
                                </span>
                                <i class="ri-arrow-down-s-line text-xl transition-transform duration-ui-state group-open:rotate-180" aria-hidden="true"></i>
                            </summary>

                            <ul class="mt-3 space-y-1.5">
                                @foreach ($hueco['ejemplos'] as $ejemplo)
                                    <li class="flex items-center justify-between gap-3 rounded-ui-sm border border-ui-border bg-ui-surface px-3 py-2">
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span class="h-1.5 w-1.5 flex-none rounded-full bg-ui-warning" aria-hidden="true"></span>
                                            <span class="truncate text-ui-body-sm text-ui-on-surface">{{ $ejemplo['titulo'] }}</span>
                                        </span>
                                        <a href="{{ route('admin.pages.edit', $ejemplo['id']) }}" class="ui-enlace flex flex-none items-center gap-0.5">
                                            Editar página <i class="ri-arrow-right-up-line" aria-hidden="true"></i>
                                        </a>
                                    </li>
                                @endforeach
                                @if ($hueco['total'] > count($hueco['ejemplos']))
                                    <li class="px-3 text-ui-body-sm">
                                        y {{ $hueco['total'] - count($hueco['ejemplos']) }} más…
                                    </li>
                                @endif
                            </ul>
                        </details>
                    @endforeach
                </div>
            @else
                <p class="ui-aviso ui-aviso-exito">
                    <i class="ri-checkbox-circle-line" aria-hidden="true"></i>
                    <span>Todas las páginas tienen resumen, etiquetas y capturas.</span>
                </p>
            @endif
        </section>

        {{-- Construcción y entrega --}}
        <section class="ui-tarjeta space-y-4 p-4 sm:p-5" aria-labelledby="construccion-entrega">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="ri-archive-2-line"></i></span>
                    <div>
                        <h2 id="construccion-entrega" class="text-ui-title-md text-ui-on-surface">Construcción y entrega</h2>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Lo que recibe el cliente y la última vez que se generó.</p>
                    </div>
                </div>
                @if ($ultimaConstruccion?->estaLista())
                    <span class="ui-insignia ui-insignia-exito self-start sm:self-auto"><i class="ri-checkbox-circle-line" aria-hidden="true"></i> Lista para descargar</span>
                @elseif ($ultimaConstruccion)
                    <span class="ui-insignia self-start sm:self-auto"><i class="ri-file-unknow-line" aria-hidden="true"></i> El archivo ya no está en el servidor</span>
                @else
                    <span class="ui-insignia ui-insignia-aviso self-start sm:self-auto"><span class="ui-insignia-punto" aria-hidden="true"></span> Todavía no se construye</span>
                @endif
            </div>

            <dl class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="ui-tarjeta-interior p-3">
                    <dt class="mb-1 text-ui-body-sm text-ui-on-surface-muted">Formato habitual</dt>
                    <dd class="text-ui-title-sm text-ui-on-surface">{{ $project->output_mode->label() }}</dd>
                </div>
                <div class="ui-tarjeta-interior min-w-0 p-3">
                    <dt class="mb-1 text-ui-body-sm text-ui-on-surface-muted">Nombre del archivo</dt>
                    <dd class="truncate font-ui-mono text-ui-mono-sm text-ui-primary-text" title="{{ $project->nombreArchivo() }}">{{ $project->nombreArchivo() }}</dd>
                </div>
                <div class="ui-tarjeta-interior p-3">
                    <dt class="mb-1 text-ui-body-sm text-ui-on-surface-muted">Última construcción</dt>
                    <dd class="flex items-center gap-1.5 text-ui-title-sm text-ui-on-surface">
                        <i class="ri-time-line font-normal text-ui-on-surface-muted" aria-hidden="true"></i>
                        @if ($ultimaConstruccion)
                            {{ $ultimaConstruccion->created_at->translatedFormat('d M Y, H:i') }}
                        @else
                            —
                        @endif
                    </dd>
                    @if ($ultimaConstruccion?->user)
                        <dd class="mt-0.5 text-ui-body-sm text-ui-on-surface-muted">por {{ $ultimaConstruccion->user->name }} · {{ $ultimaConstruccion->output_mode->label() }}</dd>
                    @endif
                </div>
                <div class="ui-tarjeta-interior p-3">
                    <dt class="mb-1 text-ui-body-sm text-ui-on-surface-muted">Tamaño</dt>
                    <dd class="flex flex-wrap items-center gap-1.5 text-ui-title-sm text-ui-on-surface">
                        <i class="ri-hard-drive-2-line font-normal text-ui-on-surface-muted" aria-hidden="true"></i>
                        @if ($ultimaConstruccion)
                            {{ $ultimaConstruccion->tamanoLegible() }}
                            <span class="text-ui-body-sm text-ui-on-surface-muted">({{ $ultimaConstruccion->images_count }} imágenes{{ $ultimaConstruccion->compressed_images ? ', comprimidas' : '' }})</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="flex flex-col items-start justify-between gap-3 border-t border-ui-border pt-4 sm:flex-row sm:items-center">
                <p class="flex items-start gap-2 text-ui-body-sm text-ui-on-surface-muted">
                    <i class="ri-information-line mt-px" aria-hidden="true"></i>
                    El PDF y el contenido en Markdown se piden al construir, sin cambiar el formato habitual.
                </p>
                <div class="flex w-full flex-none items-center gap-2 sm:w-auto">
                    <x-button variante="secundario" icono="ri-history-line" etiqueta="Construcciones" class="flex-1 sm:flex-none"
                        href="{{ route('admin.builds.index') }}" />
                    @if ($ultimaConstruccion?->estaLista())
                        @can('download', $ultimaConstruccion)
                            <x-button variante="primario" icono="ri-download-2-line" etiqueta="Descargar la última" class="flex-1 sm:flex-none"
                                href="{{ route('admin.builds.download', $ultimaConstruccion) }}" />
                        @endcan
                    @endif
                </div>
            </div>
        </section>

        {{-- Imágenes recientes y actividad --}}
        <section class="grid gap-4 lg:grid-cols-3 lg:items-start">
            <div class="ui-tarjeta min-w-0 space-y-4 p-4 sm:p-5 lg:col-span-2">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-ui-title-md text-ui-on-surface">Imágenes del documento</h2>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Las últimas que se subieron · {{ $totalImagenes }} en total</p>
                    </div>
                    @can('editContent', $project)
                        <a href="{{ route('admin.projects.content', $project->id) }}" class="ui-enlace flex flex-none items-center gap-1">
                            Ir al contenido <i class="ri-arrow-right-line" aria-hidden="true"></i>
                        </a>
                    @endcan
                </div>
                @if ($imagenes->isEmpty())
                    <p class="ui-vacio rounded-ui border border-dashed border-ui-border-strong">
                        Todavía no hay imágenes. Se suben desde el editor de cada página.
                    </p>
                @else
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($imagenes as $imagen)
                            <a href="{{ $imagen->url() }}" target="_blank"
                                class="group/img ui-tarjeta-interior block overflow-hidden transition-colors duration-ui-state hover:border-ui-border-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                                <img src="{{ $imagen->urlMiniatura() }}" alt="{{ $imagen->original_name }}" loading="lazy"
                                    class="h-28 w-full bg-ui-surface object-cover">
                                <span class="block truncate border-t border-ui-border px-2.5 py-2 font-ui-mono text-ui-mono-sm text-ui-on-surface-muted">{{ $imagen->original_name ?: basename($imagen->path) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="ui-tarjeta flex min-w-0 flex-col gap-4 p-4 sm:p-5">
                <div>
                    <h2 class="text-ui-title-md text-ui-on-surface">Actividad</h2>
                    <p class="text-ui-body-sm text-ui-on-surface-muted">Lo último que pasó en este proyecto</p>
                </div>
                @forelse ($actividad as $evento)
                    <div class="flex items-start gap-3">
                        <span class="ui-icono-caja mt-0.5" aria-hidden="true">
                            <i class="{{ ['edicion' => 'ri-edit-line', 'restauracion' => 'ri-history-line', 'comentario' => 'ri-chat-3-line', 'construccion' => 'ri-archive-2-line'][$evento['tipo']] ?? 'ri-time-line' }}"></i>
                        </span>
                        <div class="min-w-0">
                            @if ($evento['url'])
                                <a href="{{ $evento['url'] }}" class="block truncate rounded-ui-xs text-ui-label-lg text-ui-on-surface hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">{{ $evento['titulo'] }}</a>
                            @else
                                <p class="truncate text-ui-label-lg text-ui-on-surface">{{ $evento['titulo'] }}</p>
                            @endif
                            <p class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $evento['cuando']->diffForHumans() }} · {{ $evento['detalle'] }}</p>
                        </div>
                    </div>
                @empty
                    <p class="ui-vacio flex-1 py-6">Todavía no hay actividad en este proyecto.</p>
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
