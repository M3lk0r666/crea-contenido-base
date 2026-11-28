{{-- Lista de construcciones. Diseño «Creador Studio», con sus propias clases dark: --}}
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
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">Construcciones</h1>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $total }} {{ $total === 1 ? 'entregable' : 'entregables' }}</span>
                </div>
                <p class="max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                    Los documentos generados y listos para entregar al cliente. Se construyen desde la ficha de cada proyecto.
                </p>
            </div>

            @if ($construibles->isNotEmpty())
                {{-- Lleva a la ficha del proyecto y abre ahí el diálogo de siempre (?construir=1) --}}
                <div class="relative self-start md:self-auto" x-data="{ abierto: false, filtro: '' }"
                    x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">
                    <button type="button" x-on:click="abierto = ! abierto; $nextTick(() => $refs.filtro?.focus())" x-bind:aria-expanded="abierto"
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                        <i class="ri-rocket-line text-base"></i> Nueva construcción
                        <i class="ri-arrow-down-s-line text-base transition-transform" x-bind:class="abierto ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="abierto" x-cloak x-transition.opacity.duration.100ms
                        class="absolute right-0 top-full z-30 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-2 shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900">
                        <p class="px-2 pb-2 pt-1 text-xs text-slate-500 dark:text-slate-400">¿De qué proyecto?</p>
                        @if ($construibles->count() > 6)
                            <div class="relative mb-2">
                                <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="search" x-ref="filtro" x-model="filtro" placeholder="Buscar proyecto…" aria-label="Buscar proyecto"
                                    class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                        @endif
                        <ul class="max-h-72 space-y-0.5 overflow-y-auto">
                            @foreach ($construibles as $proyecto)
                                <li x-show="filtro === '' || @js(Str::lower(Str::ascii($proyecto->name.' '.$proyecto->client?->name))).includes(filtro.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))">
                                    <a href="{{ route('admin.projects.show', $proyecto->id) }}?construir=1"
                                        class="flex items-center gap-3 rounded-lg px-2.5 py-2 transition-colors hover:bg-slate-50 dark:hover:bg-slate-800">
                                        <i class="ri-folder-2-line text-base text-slate-400"></i>
                                        <span class="min-w-0">
                                            <span class="block truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $proyecto->name }}</span>
                                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $proyecto->client?->name }}</span>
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

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] sm:p-6 dark:border-slate-800 dark:bg-slate-900">
            <livewire:builds.table />
        </section>

        <livewire:builds.resumen />
    </div>
</x-admin-layout>
