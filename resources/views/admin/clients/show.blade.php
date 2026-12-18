{{--
    Ficha de un cliente: su expediente y sus proyectos.
    Editorial Sand (fase 6.5.2): tokens ui-* y patrones de módulo y de gestión.

    Las cifras se cuentan sobre los proyectos que la persona puede ver (un
    creador solo los suyos), igual que la tabla de abajo.
--}}
@php
    $usuario = auth()->user();
    $logo = app(App\Services\Media\AlmacenDeLogos::class)->urlSiExiste($client->logo_path);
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

@endphp

<x-admin-layout :title="$client->name" :breadcrumbs="[
    ['name' => 'Clientes', 'href' => route('admin.clients.index')],
    ['name' => $client->name],
]">
    <div class="min-w-0 space-y-6">

        {{-- Encabezado: nombre, estado, identificador y acciones --}}
        <header class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h1 class="text-ui-headline-lg text-ui-on-background">{{ $client->name }}</h1>
                    @if ($client->is_active)
                        <span class="ui-insignia ui-insignia-exito"><span class="ui-insignia-punto" aria-hidden="true"></span> Cliente activo</span>
                    @else
                        <span class="ui-insignia"><span class="ui-insignia-punto" aria-hidden="true"></span> Inactivo</span>
                    @endif
                    <span class="ui-etiqueta font-ui-mono">{{ $client->slug }}</span>
                </div>
                <p class="text-ui-body-md text-ui-on-surface-muted">Expediente del cliente, la marca de sus documentos y sus proyectos.</p>
            </div>

            <div class="flex flex-none flex-wrap items-center gap-2">
                @can('update', $client)
                    <x-button type="button" variante="secundario" icono="ri-pencil-line" etiqueta="Editar cliente"
                        x-on:click="$dispatch('cliente-editar', { id: {{ $client->id }} })" />
                @endcan
                @can('create', App\Models\Project::class)
                    <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nuevo proyecto"
                        x-on:click="$dispatch('proyecto-crear', { clientId: {{ $client->id }} })" />
                @endcan
            </div>
        </header>

        {{-- Expediente: identidad, contacto, notas y cifras --}}
        <section class="ui-tarjeta grid grid-cols-1 divide-y divide-ui-border lg:grid-cols-3 lg:divide-x lg:divide-y-0" aria-label="Expediente">

            {{-- Identidad --}}
            <div class="min-w-0 space-y-4 p-4 sm:p-5">
                <div class="flex items-center gap-4">
                    <span class="ui-identidad ui-identidad-lg" data-lamina-logo>
                        @if ($logo)
                            <img src="{{ $logo }}" alt="Logo de {{ $client->name }}" data-logo>
                        @else
                            <span aria-hidden="true">{{ $iniciales ?: '—' }}</span>
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-ui-title-md text-ui-on-surface">{{ $client->name }}</p>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Cliente desde {{ $client->created_at?->translatedFormat('F Y') }}</p>
                    </div>
                </div>

                <dl class="border-t border-ui-border pt-3">
                    <dt class="text-ui-label-sm uppercase text-ui-on-surface-muted">Dirección</dt>
                    <dd class="mt-1 truncate font-ui-mono text-ui-mono-sm text-ui-on-surface">…/clientes/{{ $client->slug }}</dd>
                </dl>
            </div>

            {{-- Contacto --}}
            <div class="min-w-0 space-y-3 p-4 sm:p-5">
                <h2 class="text-ui-label-sm uppercase text-ui-on-surface-muted">Contacto</h2>
                <ul class="space-y-2.5 text-ui-body-md">
                    <li class="flex items-start gap-2.5">
                        <i class="ri-user-line mt-0.5 text-ui-on-surface-muted" aria-hidden="true"></i>
                        <span class="sr-only">Contacto:</span>
                        <span class="text-ui-on-surface">{{ $client->contact_name ?: 'Sin contacto registrado' }}</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="ri-mail-line text-ui-on-surface-muted" aria-hidden="true"></i>
                        <span class="sr-only">Correo:</span>
                        @if ($client->contact_email)
                            <a href="mailto:{{ $client->contact_email }}" class="ui-enlace truncate text-ui-body-md">{{ $client->contact_email }}</a>
                        @else
                            <span class="text-ui-on-surface-muted">—</span>
                        @endif
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="ri-phone-line text-ui-on-surface-muted" aria-hidden="true"></i>
                        <span class="sr-only">Teléfono:</span>
                        <span class="font-ui-mono text-ui-mono-sm text-ui-on-surface">{{ $client->contact_phone ?: '—' }}</span>
                    </li>
                </ul>
            </div>

            {{-- Notas y cifras --}}
            <div class="min-w-0 space-y-3 p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-ui-label-sm uppercase text-ui-on-surface-muted">Notas</h2>
                    <span class="text-ui-body-sm text-ui-on-surface-muted">Actualizado {{ $client->updated_at?->diffForHumans() }}</span>
                </div>
                <p class="whitespace-pre-line text-ui-body-sm text-ui-on-surface">{{ $client->notes ?: 'Sin notas.' }}</p>

                <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3 border-t border-ui-border pt-3">
                    <div>
                        <p class="text-ui-headline-md tabular-nums text-ui-on-surface">{{ $totalProyectos }}</p>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Proyectos{{ $enEdicion ? ' · '.$enEdicion.' en edición' : '' }}</p>
                    </div>
                    <div>
                        <p class="text-ui-headline-md tabular-nums text-ui-on-surface">{{ number_format($paginas) }}</p>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Páginas</p>
                    </div>
                    <div>
                        <p class="text-ui-title-sm tabular-nums text-ui-on-surface">{{ $ultima ? $ultima->created_at->translatedFormat('d M Y') : '—' }}</p>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">Última construcción</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Proyectos del cliente (la tabla es del módulo Proyectos: aquí solo cambia su marco) --}}
        <section class="ui-tarjeta overflow-hidden" aria-labelledby="titulo-proyectos-cliente">
            <div class="flex flex-col justify-between gap-3 border-b border-ui-border p-4 sm:flex-row sm:items-center sm:p-5">
                <h2 id="titulo-proyectos-cliente" class="flex items-center gap-2 text-ui-title-md text-ui-on-surface">
                    Proyectos de este cliente
                    <span class="ui-insignia tabular-nums">{{ $totalProyectos }}</span>
                </h2>

                <x-button type="button" variante="secundario" icono="ri-archive-2-line" etiqueta="Entregar todo en un archivo"
                    x-on:click="$dispatch('paquete-abrir')" class="self-start sm:self-auto" />
            </div>

            <div class="p-4 sm:p-5">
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
