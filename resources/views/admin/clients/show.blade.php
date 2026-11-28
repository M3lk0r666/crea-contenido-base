{{--
    Ficha de un cliente: su expediente y sus proyectos.
    Diseño «Creador Studio», con sus propias clases dark:.

    Las cifras se cuentan sobre los proyectos que la persona puede ver (un
    creador solo los suyos), igual que la tabla de abajo.
--}}
@php
    $usuario = auth()->user();
    $logo = app(App\Services\Media\AlmacenDeLogos::class)->url($client->logo_path);
    $iniciales = collect(preg_split('/\s+/', trim($client->name)))
        ->reject(fn ($p) => mb_strlen($p) < 3 && ! ctype_upper($p))
        ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

    $proyectos = $client->projects()->unless(
        $usuario->veTodoElContenido(),
        fn ($q) => $q->whereHas('creators', fn ($c) => $c->whereKey($usuario->getKey()))
    );
    $idsProyectos = (clone $proyectos)->pluck('id');
    $totalProyectos = $idsProyectos->count();
    $enEdicion = (clone $proyectos)->where('status', App\Enums\ProjectStatus::EnEdicion->value)->count();
    $paginas = App\Models\Page::whereHas('section', fn ($q) => $q->whereIn('project_id', $idsProyectos))->count();
    $ultima = App\Models\Build::whereIn('project_id', $idsProyectos)->latest()->first();

    $tarjeta = 'rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900';
    $btnSecundario = 'inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950';
    $btnPrimario = 'inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950';
@endphp

<x-admin-layout :title="$client->name.' | '.config('app.name')" :breadcrumbs="[
    ['name' => 'Clientes', 'href' => route('admin.clients.index')],
    ['name' => $client->name],
]">
    <div class="min-w-0 space-y-6 xl:space-y-8">

        {{-- Encabezado --}}
        <header class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">{{ $client->name }}</h1>
                    @if ($client->is_active)
                        <span class="inline-flex h-6 items-center gap-1.5 rounded-full bg-green-50 px-2.5 text-xs font-medium text-green-700 dark:bg-green-500/10 dark:text-green-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span> Cliente activo
                        </span>
                    @else
                        <span class="inline-flex h-6 items-center gap-1.5 rounded-full bg-slate-100 px-2.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Inactivo
                        </span>
                    @endif
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $client->slug }}</span>
                </div>
                <p class="text-sm text-slate-500 dark:text-slate-400">Expediente del cliente, la marca de sus documentos y sus proyectos.</p>
            </div>

            <div class="flex flex-none flex-wrap items-center gap-2">
                @can('update', $client)
                    <button type="button" x-on:click="$dispatch('cliente-editar', { id: {{ $client->id }} })" class="{{ $btnSecundario }}">
                        <i class="ri-pencil-line text-slate-500 dark:text-slate-400"></i> Editar cliente
                    </button>
                @endcan
                @can('create', App\Models\Project::class)
                    <button type="button" x-on:click="$dispatch('proyecto-crear', { clientId: {{ $client->id }} })" class="{{ $btnPrimario }}">
                        <i class="ri-add-line text-base"></i> Nuevo proyecto
                    </button>
                @endcan
            </div>
        </header>

        {{-- Expediente: identidad, contacto, notas y cifras --}}
        <section class="{{ $tarjeta }} p-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:divide-x lg:divide-slate-100 dark:lg:divide-slate-800">

                {{-- Identidad --}}
                <div class="min-w-0 space-y-4 lg:pr-6">
                    <div class="flex items-center gap-4">
                        @if ($logo)
                            <img src="{{ $logo }}" alt="Logo de {{ $client->name }}"
                                class="h-14 w-14 flex-none rounded-xl border border-slate-200 bg-white object-contain p-1.5 dark:border-slate-700">
                        @else
                            <span class="flex h-14 w-14 flex-none items-center justify-center rounded-xl bg-indigo-50 text-base font-bold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">{{ $iniciales ?: '—' }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-base font-semibold text-slate-900 dark:text-slate-100">{{ $client->name }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Cliente desde {{ $client->created_at?->translatedFormat('F Y') }}</p>
                        </div>
                    </div>

                    <dl class="space-y-2 text-[13px]">
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <dt class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400"><i class="ri-link"></i> Dirección</dt>
                            <dd class="min-w-0 truncate font-mono text-xs text-indigo-600 dark:text-indigo-400">…/clientes/{{ $client->slug }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Contacto --}}
                <div class="min-w-0 space-y-3 lg:px-6">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900 dark:text-slate-100">
                        <i class="ri-contacts-line text-indigo-600 dark:text-indigo-400"></i> Contacto
                    </h2>
                    <ul class="space-y-2.5 text-sm">
                        <li class="flex items-start gap-2.5">
                            <i class="ri-user-line mt-0.5 text-slate-400"></i>
                            <span class="font-medium text-slate-900 dark:text-slate-100">{{ $client->contact_name ?: 'Sin contacto registrado' }}</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="ri-mail-line text-slate-400"></i>
                            @if ($client->contact_email)
                                <a href="mailto:{{ $client->contact_email }}" class="truncate text-indigo-600 hover:underline dark:text-indigo-400">{{ $client->contact_email }}</a>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="ri-phone-line text-slate-400"></i>
                            <span class="text-slate-700 dark:text-slate-300">{{ $client->contact_phone ?: '—' }}</span>
                        </li>
                    </ul>
                </div>

                {{-- Notas y cifras --}}
                <div class="min-w-0 space-y-3 lg:pl-6">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900 dark:text-slate-100">
                            <i class="ri-sticky-note-line text-indigo-600 dark:text-indigo-400"></i> Notas
                        </h2>
                        <span class="text-xs text-slate-400">Actualizado {{ $client->updated_at?->diffForHumans() }}</span>
                    </div>
                    <p class="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-[13px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">{{ $client->notes ?: 'Sin notas.' }}</p>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div>
                            <p class="text-lg font-semibold tabular-nums text-indigo-600 dark:text-indigo-400">{{ $totalProyectos }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Proyectos{{ $enEdicion ? ' · '.$enEdicion.' en edición' : '' }}</p>
                        </div>
                        <span class="h-8 w-px bg-slate-200 dark:bg-slate-700"></span>
                        <div>
                            <p class="text-lg font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($paginas) }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Páginas</p>
                        </div>
                        <span class="h-8 w-px bg-slate-200 dark:bg-slate-700"></span>
                        <div>
                            <p class="text-xs font-medium text-slate-900 dark:text-slate-100">{{ $ultima ? $ultima->created_at->translatedFormat('d M Y') : '—' }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Última construcción</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Proyectos --}}
        <section class="space-y-4">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <h2 class="flex items-center gap-2 text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                    Proyectos de este cliente
                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $totalProyectos }}</span>
                </h2>

                <button type="button" x-on:click="$dispatch('paquete-abrir')"
                    class="inline-flex h-10 items-center gap-2 self-start rounded-lg border border-indigo-200 bg-indigo-50 px-4 text-sm font-medium text-indigo-700 transition-colors hover:bg-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 sm:self-auto dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20">
                    <i class="ri-archive-2-line text-base"></i> Entregar todo en un archivo
                </button>
            </div>

            <div class="{{ $tarjeta }} p-4 sm:p-6">
                <livewire:projects.table :client-id="$client->id" />
            </div>
        </section>
    </div>

    @can('update', $client)
        <livewire:clients.form />
    @endcan

    @can('create', App\Models\Project::class)
        <livewire:projects.form :cliente-fijo="$client->id" />
        {{-- La tabla de esta pantalla también ofrece duplicar --}}
        <livewire:projects.duplicar />
    @endcan

    <livewire:paquete.constructor :client="$client" />
</x-admin-layout>
