{{-- Lista de proyectos. Editorial Sand (fase 6.5.3): tokens ui-* y patrones de módulo. --}}
@php
    $usuario = auth()->user();
    $total = App\Models\Project::query()->unless(
        $usuario->veTodoElContenido(),
        fn ($q) => $q->whereHas('creators', fn ($c) => $c->whereKey($usuario->getKey()))
    )->count();
@endphp
<x-admin-layout title="Proyectos | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Proyectos']]">
    <div class="min-w-0 space-y-6">
        {{-- Encabezado de módulo: título headline-lg (R-36), conteo y acciones --}}
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-ui-headline-lg text-ui-on-background">Proyectos</h1>
                    <span class="ui-insignia tabular-nums">{{ $total }} {{ $total === 1 ? 'proyecto' : 'proyectos' }}</span>
                </div>
                <p class="text-ui-body-md text-ui-on-surface-muted">Cada proyecto es un documento que se construye y se entrega.</p>
            </div>

            @can('create', App\Models\Project::class)
                <div class="flex flex-wrap items-center gap-2">
                    {{-- Traer una guía que ya existe en Word, sin volver a escribirla --}}
                    <x-button type="button" variante="secundario" icono="ri-file-word-2-line" etiqueta="Importar de Word"
                        x-on:click="$dispatch('importar-word')" />

                    <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nuevo proyecto"
                        x-on:click="$dispatch('proyecto-crear')" />
                </div>
            @endcan
        </header>

        <livewire:projects.resumen />

        <section class="ui-tarjeta p-4 sm:p-5" aria-label="Lista de proyectos">
            <livewire:projects.table />
        </section>
    </div>

    @can('create', App\Models\Project::class)
        <livewire:projects.form />
        <livewire:projects.duplicar />
        <livewire:import.desde-word />
    @endcan
</x-admin-layout>
