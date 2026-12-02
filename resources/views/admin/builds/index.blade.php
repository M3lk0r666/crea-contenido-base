{{-- Lista de construcciones. Editorial Sand (fase 6.5.5): tokens ui-* y patrones de módulo; mismas consultas y permisos. --}}
@php
    $usuario = auth()->user();
    $visibles = App\Models\Build::query()->unless(
        $usuario->veTodoElContenido(),
        fn ($q) => $q->whereIn('project_id', $usuario->projects()->select('projects.id'))
    );
    $total = $visibles->count();

    // Para «Nueva construcción»: los proyectos que esta persona puede construir.
    $construibles = App\Models\Project::query()->with('client:id,name')
        ->unless($usuario->veTodoElContenido(), fn ($q) => $q->whereHas('creators', fn ($c) => $c->whereKey($usuario->getKey())))
        ->orderByDesc('updated_at')->get(['id', 'name', 'client_id'])
        ->filter(fn ($proyecto) => $usuario->can('build', $proyecto))->values();
@endphp
<x-admin-layout title="Construcciones | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Construcciones']]">
    <div class="min-w-0 space-y-6">
        {{-- Encabezado de módulo: título headline-lg (R-36), conteo y acción --}}
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-ui-headline-lg text-ui-on-background">Construcciones</h1>
                    <span class="ui-insignia tabular-nums">{{ $total }} {{ $total === 1 ? 'entregable' : 'entregables' }}</span>
                </div>
                <p class="max-w-2xl text-ui-body-md text-ui-on-surface-muted">
                    Los documentos generados y listos para entregar al cliente. Se construyen desde la ficha de cada proyecto.
                </p>
            </div>

            @if ($construibles->isNotEmpty())
                {{-- Lleva a la ficha del proyecto y abre ahí el diálogo de siempre (?construir=1) --}}
                <div class="relative self-start md:self-auto" x-data="{ abierto: false, filtro: '' }"
                    x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">
                    <x-button type="button" variante="primario" icono="ri-rocket-line"
                        x-on:click="abierto = ! abierto; $nextTick(() => $refs.filtro?.focus())" x-bind:aria-expanded="abierto" aria-haspopup="true">
                        Nueva construcción
                        <i class="ri-arrow-down-s-line transition-transform duration-ui-state" aria-hidden="true" x-bind:class="abierto ? 'rotate-180' : ''"></i>
                    </x-button>

                    <div x-show="abierto" x-cloak x-transition.opacity.duration.100ms
                        class="ui-menu absolute left-0 top-full z-30 mt-2 w-80 max-w-[calc(100vw-2rem)] p-2 md:left-auto md:right-0">
                        <p class="px-2 pb-2 pt-1 text-ui-body-sm text-ui-on-surface-muted">¿De qué proyecto?</p>
                        @if ($construibles->count() > 6)
                            <div class="relative mb-2">
                                <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                                <input type="search" x-ref="filtro" x-model="filtro" placeholder="Buscar proyecto…" aria-label="Buscar proyecto"
                                    class="ui-control ui-control-buscador ui-control-con-icono">
                            </div>
                        @endif
                        <ul class="barra-discreta max-h-72 space-y-0.5 overflow-y-auto">
                            @foreach ($construibles as $proyecto)
                                <li x-show="filtro === '' || @js(Str::lower(Str::ascii($proyecto->name.' '.$proyecto->client?->name))).includes(filtro.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))">
                                    <a href="{{ route('admin.projects.show', $proyecto->id) }}?construir=1" class="ui-menu-item items-start py-2">
                                        <i class="ri-folder-2-line mt-px" aria-hidden="true"></i>
                                        <span class="min-w-0">
                                            <span class="block truncate text-ui-label-lg text-ui-on-surface">{{ $proyecto->name }}</span>
                                            <span class="block truncate text-ui-body-sm font-normal text-ui-on-surface-muted">{{ $proyecto->client?->name }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </header>

        {{-- Va antes de la tabla: al montarse rescata lo olvidado, así la tabla ya dibuja el estado al día. --}}
        <livewire:builds.aviso-de-la-cola />

        {{-- Cifras encima de la tabla, como en Clientes y Proyectos (fase 6.5.5). Montadas después del aviso. --}}
        <livewire:builds.resumen />

        <section class="ui-tarjeta p-4 sm:p-5" aria-label="Lista de construcciones">
            <livewire:builds.table />
        </section>
    </div>
</x-admin-layout>
